<?php

namespace app\controller\admin\deploy;

use app\common\exception\ApiException;
use app\common\form\FormBuilder;
use app\controller\admin\BaseAdminController;
use app\model\BaseModel;
use app\model\deploy\DeployProjectKeyModel;
use app\model\deploy\DeployProjectModel;
use app\Request;
use app\service\deploy\DeployProjectKeyService;

class DeployProjectKeyController extends BaseAdminController
{
    protected $service;

    public function __construct(Request $request)
    {
        $this->model = new DeployProjectKeyModel();
        parent::__construct($request);
        $this->service = new DeployProjectKeyService();
    }

    public function index()
    {
        try {
            $page = (int)$this->request->param('page', 1);
            $limit = (int)$this->request->param('limit', 20);
            $keyword = trim((string)$this->request->param('keyword', ''));
            $roleId = (int)$this->request->info['role_id'];
            $uid = (int)$this->request->uid;

            $query = DeployProjectKeyModel::alias('k')
                ->leftJoin('deploy_project p', 'p.project_key = k.project_key')
                ->field([
                    'k.id', 'k.project_key', 'k.key_name', 'k.fingerprint', 'k.status',
                    'k.last_used_at', 'k.remark', 'k.create_time', 'k.update_time',
                    'p.project_name'
                ])
                ->order('k.id desc');

            if ($roleId !== 1) {
                $query->where('p.uid', $uid);
            }

            if ($keyword !== '') {
                $query->where(function ($query) use ($keyword) {
                    $query->whereLike('k.project_key', "%{$keyword}%")
                        ->whereOrLike('k.key_name', "%{$keyword}%")
                        ->whereOrLike('k.fingerprint', "%{$keyword}%")
                        ->whereOrLike('p.project_name', "%{$keyword}%");
                });
            }

            $list = $query->paginate([
                'list_rows' => max(1, $limit),
                'page' => max(1, $page),
            ])->toArray();

            return $this->success([
                'total' => $list['total'] ?? 0,
                'list' => $list['data'] ?? [],
            ]);
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }

    public function GetForm($id = 0)
    {
        try {
            $info = new DeployProjectKeyModel();
            $roleId = (int)$this->request->info['role_id'];
            $uid = (int)$this->request->uid;

            if ($id) {
                $info = DeployProjectKeyModel::FindTips($id, '获取密钥信息失败');
                if ($roleId !== 1) {
                    $project = DeployProjectModel::where('project_key', $info->project_key)
                        ->where('uid', $uid)
                        ->find();
                    if (!$project) {
                        throw new ApiException('权限不足');
                    }
                }
            }

            $projectList = DeployProjectModel::when($roleId !== 1, function ($query) use ($uid) {
                $query->where('uid', $uid);
            })->field('project_key as value,project_name as label')->select()->toArray();

            $rule = [
                FormBuilder::hidden('id', $id),
                FormBuilder::select('project_key', '项目', $info->project_key ?? '', $projectList)->required(),
                FormBuilder::input('key_name', '密钥名称', $info->key_name ?? '')->required()->tip('例如：本地开发机 / GitHub Actions / 打包机'),
                FormBuilder::textarea('public_key', '公钥', $info->public_key ?? '')->required()->tip('请粘贴完整 PEM 公钥内容'),
                FormBuilder::radio('status', '状态', $info->status ?? 1, ['禁用', '启用'])->required(),
                FormBuilder::input('remark', '备注', $info->remark ?? ''),
            ];

            $res = FormBuilder::make($id ? '编辑项目密钥' : '新增项目密钥', 'post', 'DeployProjectKey/save', $rule);
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }

    public function beforeSave(array $data, BaseModel $info)
    {
        $uid = (int)$this->request->uid;
        $roleId = (int)$this->request->info['role_id'];
        $projectKey = trim((string)($data['project_key'] ?? ''));
        $keyName = trim((string)($data['key_name'] ?? ''));
        $publicKey = trim((string)($data['public_key'] ?? ''));

        if ($projectKey === '') {
            throw new ApiException('项目不能为空');
        }
        if ($keyName === '') {
            throw new ApiException('密钥名称不能为空');
        }
        if ($publicKey === '') {
            throw new ApiException('公钥不能为空');
        }

        $project = DeployProjectModel::where('project_key', $projectKey)->find();
        if (!$project) {
            throw new ApiException('项目不存在');
        }
        if ($roleId !== 1 && (int)$project->uid !== $uid) {
            throw new ApiException('权限不足');
        }

        $exists = DeployProjectKeyModel::where('project_key', $projectKey)
            ->where('key_name', $keyName)
            ->where('id', '<>', $info->id ?: 0)
            ->find();
        if ($exists) {
            throw new ApiException('该项目下已存在同名密钥');
        }

        $data['public_key'] = $this->normalizePublicKey($publicKey);
        $data['fingerprint'] = sha1($data['public_key']);
        $data['uid'] = (int)$project->uid;

        return $data;
    }

    protected function normalizePublicKey(string $publicKey): string
    {
        if (str_contains($publicKey, 'BEGIN PUBLIC KEY')) {
            return $publicKey;
        }

        $body = chunk_split(preg_replace('/\s+/', '', $publicKey), 64, "\n");
        return "-----BEGIN PUBLIC KEY-----\n" . trim($body) . "\n-----END PUBLIC KEY-----";
    }
}
