<?php

namespace app\controller\admin\deploy;

use app\common\form\FormBuilder;
use app\controller\admin\BaseAdminController;
use app\model\deploy\DeployProjectModel;
use app\service\deploy\DeployProjectEnvService;
use app\model\deploy\DeployProjectEnvModel;
use app\Request;
use app\model\BaseModel;

/**
 * DeployProjectEnv 控制器
 */
class DeployProjectEnvController extends BaseAdminController
{
    /**
     * @var DeployProjectEnvService
     */
    protected $service;

    public function __construct(Request $request)
    {
        $this->model = new DeployProjectEnvModel();
        parent::__construct($request);
        $this->service = new DeployProjectEnvService();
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

            $query = DeployProjectEnvModel::alias('e')
                ->leftJoin('deploy_project p', 'p.project_key = e.project_id')
                ->field([
                    'e.id', 'e.uid', 'e.project_id', 'e.env_key', 'e.env_name', 'e.deploy_type',
                    'e.server_host', 'e.server_port', 'e.server_user', 'e.deploy_path',
                    'e.backup_path', 'e.backup_keep_count', 'e.auto_release',
                    'e.pre_deploy_command', 'e.post_deploy_command', 'e.status', 'e.remark',
                    'e.create_time', 'e.update_time', 'p.project_name', 'p.project_key'
                ])
                ->order('e.id desc');

            if ($roleId !== 1) {
                $query->where('e.uid', $uid);
            }

            if ($keyword !== '') {
                $query->where(function ($query) use ($keyword) {
                    $query->whereLike('e.env_key', "%{$keyword}%")
                        ->whereOrLike('e.env_name', "%{$keyword}%")
                        ->whereOrLike('e.server_host', "%{$keyword}%")
                        ->whereOrLike('e.deploy_path', "%{$keyword}%")
                        ->whereOrLike('p.project_name', "%{$keyword}%")
                        ->whereOrLike('p.project_key', "%{$keyword}%");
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
            $rule = [];
            $Info = new DeployProjectEnvModel();
            $roleId = $this->request->info['role_id'];
            $uid = $this->request->uid;
            if ($id) {
                $where = ['id' => $id];
                if ($roleId != 1) $where['uid'] = $uid;
                $Info = DeployProjectEnvModel::FindTips($where, '获取环境配置信息失败');
            }

            $projectList = DeployProjectModel::when($roleId != 1, function ($query) use ($roleId, $uid) {
                $query->where('uid', $uid);
            })->field('project_key as value,project_name as label')->select()->toArray();

            $rule = [
                FormBuilder::hidden('id', $id),
                FormBuilder::select('project_id', '项目', $Info->project_id ?? '', $projectList)->required()->tip('请选择项目'),
                FormBuilder::input('env_key', '环境标识', $Info->env_key ?? '')->required()->tip('如果项目涉及多环境发布，此标识将作为发布环境标识'),
                FormBuilder::input('env_name', '环境名称', $Info->env_name ?? '')->required()->tip('中文环境名称，方便区分'),
                FormBuilder::select('deploy_type', '部署方式', $Info->deploy_type ?? 0, ['ssh账号密码', 'ssh证书', 'ftp', 'Api待开放'])->required()->tip('目前先开放 ssh 和 ftp，Api 方式后续再补')->whenIn([0, 2], [
                    FormBuilder::input('server_user', '用户名', $Info->server_user ?? '')->required(),
                    FormBuilder::password('server_password', '密码', $Info->server_password ?? '')->required(),
                ])->when(1, [
                    FormBuilder::input('server_user', '用户名', $Info->server_user ?? '')->required(),
                    FormBuilder::textarea('server_password', '证书', $Info->server_password ?? '')->required(),
                ]),
                FormBuilder::input('server_host', '主机', $Info->server_host ?? '')->required()->tip('例如 127.0.0.1'),
                FormBuilder::number('server_port', '端口号', $Info->server_port ?? 22)->required()->tip('ssh 默认 22，ftp 默认 21'),
                FormBuilder::input('deploy_path', '部署路径', $Info->deploy_path ?? '')->required(),
                FormBuilder::input('backup_path', '备份路径', $Info->backup_path ?? '../back')->required()->tip('相对部署目录的备份位置，支持 ../自定义目录'),
                FormBuilder::number('backup_keep_count', '最大备份数量', $Info->backup_keep_count ?? 0)->required()->tip('部署端服务器保留的最大备份数量'),
                FormBuilder::textarea('pre_deploy_command', '部署前命令', $Info->pre_deploy_command ?? '')->tip('可选，在目标服务器部署目录中执行。多条命令可用 && 连接'),
                FormBuilder::textarea('post_deploy_command', '部署后命令', $Info->post_deploy_command ?? '')->tip('可选，在目标服务器部署目录中执行，例如 npm install / php think migrate'),
                FormBuilder::radio('auto_release', '自动发布', $Info->auto_release ?? 0, ['关闭', '开启'])->required()->tip('开启后上传成功会直接进入自动发布流程'),
                FormBuilder::radio('status', '状态', $Info->status ?? 0, ['禁用', '启用'])->required(),
                FormBuilder::input('remark', '备注', $Info->remark ?? ''),
            ];
            $res = FormBuilder::make($id ? "编辑环境" : "新增环境", 'post', 'DeployProjectEnv/save', $rule);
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
        $uid = $this->request->uid;
        $roleId = (int)$this->request->info['role_id'];

        if ($this->isEdit) {
            if ($roleId !== 1 && (int)$Info->uid !== (int)$uid) {
                throw new \app\common\exception\ApiException("权限不足,无法编辑");
            }
            unset($data['uid']);
        } else {
            $data['uid'] = $uid;
        }
        if (!isset($data['auto_release'])) {
            $data['auto_release'] = 0;
        }
        if ($this->isEdit && array_key_exists('server_password', $data) && trim((string)$data['server_password']) === '') {
            unset($data['server_password']);
        }
        return $data;
    }

    /**
     * 编辑/新增数据后置处理器
     * @param BaseModel $Info
     * @return BaseModel
     */
    public function afterSave(BaseModel $Info)
    {
        return $Info;
    }
}
