<?php

namespace app\controller\admin\system;

use app\common\exception\ApiException;
use app\common\form\FormBuilder;
use app\controller\admin\BaseAdminController;
use app\model\BaseModel;
use app\model\system\SystemRoleModel;
use app\Request;
use app\service\system\RoleService;
use think\facade\Db;

class RoleController extends BaseAdminController
{
    public function __construct(Request $request)
    {
        parent::__construct($request);
        $this->model = new SystemRoleModel();
        $this->service = app()->make(RoleService::class);
    }

    /**
     * 获取快速表单
     * @param $id
     * @return \think\response\Json
     */
    public function GetForm($id = 0)
    {
        try {
            $Info = new SystemRoleModel();
            if ($id) $Info = SystemRoleModel::FindTips($id, '获取角色信息失败');
            $roleId = $this->request->info['role_id'];
            $roleList = SystemRoleModel::whereIn('id', SystemRoleModel::RecursionList($roleId))->field('id as value,role_name as label')->select()->toArray();
            $rule = [
                FormBuilder::hidden('id', $id),
                FormBuilder::select('pid', '上级角色', (string)$Info->pid ?? 0, $roleList)->required(),
                FormBuilder::input('role_name', '角色名称', $Info->role_name ?? '')->required()->tip('角色重复校验还没有写，需要一个保存前置拦截'),
                FormBuilder::radio('status', '状态', $Info->status ?? 0, ['禁用', '启用'])
            ];
            $res = FormBuilder::make($id ? "编辑角色" : "新增角色", 'post', 'system/role/save', $rule);
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }

    /**
     * 保存前置拦截器
     * @param array $data
     * @param BaseModel $Info
     * @return array
     * @throws ApiException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function beforeSave(array $data, BaseModel $Info)
    {
        if ($this->isEdit) {
            $RoleInfo = SystemRoleModel::where('id', '<>', $Info->id)->where('role_name', $data['role_name'])->find();
            if ($RoleInfo) throw new ApiException("该角色名称已存在");
        }
        return $data;
    }


    /**
     * 获取下级角色列表
     * @return \think\response\Json
     */
    public function list()
    {
        try {
            $res = $this->service->list($this->request->info['role_id']);
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }

    /**
     * 获取我的或指定角色的权限ids
     * @param $role_id
     * @return \think\response\Json
     */
    public function MyRuleList($role_id)
    {
        try {
            $res = $this->service->GetMyRuleIds($role_id ?? $this->request->info['role_id']);
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }

    }

    /**
     * 新建角色
     * @return \think\response\Json
     */
    public function AddRole()
    {
        [$pid, $roleName, $is_del, $id] = $this->request->postMore([
            'pid', ['role_name', ''], ['is_del', 0], 'id'
        ], true);
        try {
            $res = $this->service->AddRole($pid, $roleName, $is_del, $id);
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }

    /**
     * 分配角色权限
     * @return \think\response\Json
     */
    public function AssignRole()
    {
        [$oValue, $nVlaue, $RoleId] = $this->request->postMore([
            ['ovalue', []], ['nvalue', []], 'role_id'
        ], true);
        Db::startTrans();
        try {
            $res = $this->service->AssignRole($oValue, $nVlaue, $RoleId);
            Db::commit();
            return $this->success($res);
        } catch (\Exception $e) {
            Db::rollback();
            return $this->error($e);
        }
    }

    /**
     * 获取自己与下级的角色列表
     * @return \think\response\Json
     */
    public function getSelfAndNextRoleList()
    {
        try {
            $res = $this->service->getSelfAndNextRoleList($this->request->info['role_id']);
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }

    }

}