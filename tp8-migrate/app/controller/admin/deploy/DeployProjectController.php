<?php

namespace app\controller\admin\deploy;

use app\common\exception\ApiException;
use app\common\form\FormBuilder;
use app\controller\admin\BaseAdminController;
use app\model\BaseModel;
use app\service\deploy\DeployProjectService;
use app\service\deploy\DeployProjectInitService;
use app\model\deploy\DeployProjectModel;
use app\Request;

/**
 * DeployProject 控制器
 */
class DeployProjectController extends BaseAdminController
{
    /**
     * @var DeployProjectService
     */
    protected $service;
    protected $saveResponsePayload = null;

    public function __construct(Request $request)
    {
        $this->model = new DeployProjectModel();
        parent::__construct($request);
        $this->service = new DeployProjectService();
    }

    /**
     * 列表
     */
    public function index()
    {
        try {
            $page = (int)$this->request->param('page', 1);
            $limit = (int)$this->request->param('limit', 20);
            $keyword = trim((string)$this->request->param('keyword', ''));
            $roleId = (int)$this->request->info['role_id'];
            $uid = (int)$this->request->uid;

            $query = DeployProjectModel::order('id desc');

            if ($roleId !== 1) {
                $query->where('uid', $uid);
            }

            if ($keyword !== '') {
                $query->where(function ($query) use ($keyword) {
                    $query->whereLike('project_name', "%{$keyword}%")
                        ->whereOrLike('project_key', "%{$keyword}%")
                        ->whereOrLike('remark', "%{$keyword}%");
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

    /**
     * 获取快速表单
     * @param $id
     * @return \think\response\Json|void
     */
    public function GetForm($id = 0)
    {
        try {
            $Info = new DeployProjectModel();
            $uid = $this->request->uid;
            $roleId = $this->request->info['role_id'];
            $where = ['id' => $id];
            if ($roleId != 1) {
                $where['uid'] = $uid;
            }
            if ($id) $Info = DeployProjectModel::FindTips($where, '获取项目信息失败');
            $rule = [
                FormBuilder::hidden('id', $id),
                FormBuilder::input('project_key', '项目 Key', $Info->project_key ?? '')->disabled(true)->tip('项目 Key 在创建时自动生成'),
                FormBuilder::input('project_name', '项目名称', $Info->project_name ?? '')->required(),
                FormBuilder::select('project_type', '项目类型', $Info->project_type ?? 0, ['后台管理', 'h5', '纯静态', 'Php??'])->required(),
                FormBuilder::radio('status', '状态', $Info->status ?? 0, ['禁用', '启用']),
                FormBuilder::input('remark', '备注', $Info->remark ?? ''),
            ];
            $res = FormBuilder::make($id ? "编辑项目" : "新增项目", 'POST', 'DeployProject/save', $rule);
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }

    /**
     * 编辑/新增数据前置处理器
     * @param $data
     * @return mixed
     */
    public function beforeSave($data, $Info)
    {
        $roleId = $this->request->info['role_id'];
        $uid = $this->request->uid;
        $projectKey = $uid . bin2hex(random_bytes(16));

        if ($roleId != 1 && $this->isEdit && (int)$Info->uid !== (int)$uid) {
            throw new ApiException("权限不足,无法编辑");
        }

        if ($this->isEdit) {
            unset($data['project_key']);
        } else {
            $data['project_key'] = $projectKey;
            $data['uid'] = $uid;
        }

        if (empty($data['status'])) {
            $data['status'] = 0;
        }

        if (empty($data['project_name'])) {
            throw new ApiException("项目名称不能为空");
        }

        return $data;
    }

    public function afterSave(BaseModel $Info)
    {
        if ($this->isEdit) {
            $this->saveResponsePayload = [
                'id' => (int)$Info->id,
                'project_key' => (string)$Info->project_key,
                'project_name' => (string)$Info->project_name,
                'is_edit' => true,
            ];
            return;
        }

        $this->saveResponsePayload = app()->make(DeployProjectInitService::class)
            ->buildInitInfo($Info, $this->request);
    }

    public function initInfo($id)
    {
        try {
            $id = (int)$id;
            if ($id <= 0) {
                throw new ApiException('参数错误');
            }

            $roleId = (int)$this->request->info['role_id'];
            $uid = (int)$this->request->uid;

            $query = DeployProjectModel::where('id', $id);
            if ($roleId !== 1) {
                $query->where('uid', $uid);
            }

            $info = $query->find();
            if (!$info) {
                throw new ApiException('项目不存在');
            }

            $res = app()->make(DeployProjectInitService::class)
                ->buildInitInfo($info, $this->request);
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }
}
