<?php

namespace app\controller\admin\deploy;

use app\controller\admin\BaseAdminController;
use app\service\deploy\DeployRollbackLogService;
use app\model\deploy\DeployRollbackLogModel;
use app\Request;
use app\model\BaseModel;

/**
 * DeployRollbackLog 控制器
 */
class DeployRollbackLogController extends BaseAdminController
{
    /**
     * @var DeployRollbackLogService
     */
    protected $service;

    public function __construct(Request $request)
    {
        $this->model=new DeployRollbackLogModel();
        parent::__construct($request);
        $this->service = new DeployRollbackLogService();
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

            $query = DeployRollbackLogModel::alias('l')
                ->leftJoin('deploy_project p', 'p.project_key = l.project_id')
                ->field([
                    'l.id', 'l.project_id', 'l.env_key', 'l.rollback_file', 'l.deploy_path',
                    'l.backup_before_rollback', 'l.status', 'l.message',
                    'l.create_time', 'l.update_time', 'p.project_name', 'p.project_key'
                ])
                ->order('l.id desc');

            if ($roleId !== 1) {
                $query->where('p.uid', $uid);
            }

            if ($keyword !== '') {
                $query->where(function ($query) use ($keyword) {
                    $query->whereLike('l.env_key', "%{$keyword}%")
                        ->whereOrLike('l.rollback_file', "%{$keyword}%")
                        ->whereOrLike('l.message', "%{$keyword}%")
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
            $res = $rule;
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
    public function beforeSave($data)
    {
        unset($data['username']);
        unset($data['supplier_sn']);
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
