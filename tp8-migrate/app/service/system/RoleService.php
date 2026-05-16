<?php

namespace app\service\system;

use app\common\constant\ConstRole;
use app\common\exception\ApiException;
use app\model\system\SystemMenuModel;
use app\model\system\SystemRoleModel;
use app\model\system\SystemRuleModel;
use app\service\BaseService;
use think\facade\Db;

class RoleService extends BaseService
{
    public function __construct()
    {
        $this->model = new SystemRoleModel();
    }

    /**
     * 新增或编辑角色
     */
    public function AddRole($pid, $roleName, $is_del, $id)
    {
        $pid = (int)$pid;
        $id = (int)$id;
        $is_del = (int)$is_del;

        $roleName = trim((string)$roleName);
        if ($roleName === '') {
            throw new ApiException('角色名称不能为空');
        }

        if ($id > 0) {
            $RoleInfo = SystemRoleModel::find($id);
            if (!$RoleInfo) throw new ApiException("获取角色信息失败");
        } else {
            $RoleInfo = new SystemRoleModel();
        }

        $RoleInfo->pid = $pid;
        $RoleInfo->role_name = $roleName;
        $RoleInfo->is_del = $is_del;

        $ok = $RoleInfo->save();
        if (!$ok) throw new ApiException('保存角色失败');

        return $ok;
    }

    /**
     * 分配角色权限（先清空再写入，最稳）
     * @param array $OValue 旧值（可不传/可空，这版不使用）
     * @param array $NValue 新值（菜单ID数组）
     * @param int $RoleId
     * @return array
     */
    public function AssignRole($OValue, $NValue, $RoleId)
    {
        $RoleId = (int)$RoleId;
        if ($RoleId <= 0) throw new ApiException('角色ID不合法');

        $RoleInfo = $this->model->find($RoleId);
        if (!$RoleInfo) throw new ApiException("获取角色信息失败");

        // 规范化菜单ID：去重、过滤空、转 int、去掉非正数
        $menuIds = array_values(array_unique(array_filter(array_map('intval', (array)$NValue))));
        $menuIds = array_values(array_filter($menuIds, fn($x) => $x > 0));

        /** @var SystemRuleModel $RuleModel */
        $RuleModel = new SystemRuleModel();
        return Db::transaction(function () use ($RuleModel, $RoleId, $menuIds) {

            // 1) 清空旧权限
            // 你原来是 delete()，这里保持一致（硬删除）
            SystemRuleModel::where('role_id', $RoleId)->delete();

            // 2) 没有新权限 -> 直接返回空数组（表示已清空）
            if (empty($menuIds)) {
                return [];
            }

            // 3) 批量写入
            $rows = [];
            foreach ($menuIds as $menuId) {
                $rows[] = [
                    'menu_id' => $menuId,
                    'role_id' => $RoleId,
                    // 如果你表里有 is_del 默认 0，可显式写：
                    // 'is_del' => 0,
                ];
            }

            $res = $RuleModel->saveAll($rows);

            // saveAll 返回 Collection，一般可直接 toArray
            return $res ? $res->toArray() : [];
        });
    }

    /**
     * 获取下级角色列表
     * 注意：你的 getList() 返回 [total,list]，这里保持一致
     */
    public function list($roleId): array
    {
        $roleId = (int)$roleId;

        $where = [
            ['is_del', '=', 0],
        ];

        if ($roleId !== (int)ConstRole::ADMIN_ROLE_ID) {
            $childRoleIdArr = get_child_role_id($roleId);
            if (empty($childRoleIdArr)) {
                return ['total' => 0, 'list' => []];
            }
            $where[] = ['id', 'in', $childRoleIdArr];
        }

        return $this->model->getList($where);
    }

    /**
     * 获取角色的已分配“叶子权限ID”
     * 你原来逻辑：只要 pid>0（排除根节点）
     */
    public function GetMyRuleIds($RoleId): array
    {
        $RoleId = (int)$RoleId;
        if ($RoleId <= 0) throw new ApiException('角色ID不合法');

        /** @var SystemRuleModel $RuleModel */
        $RuleModel = app()->make(SystemRuleModel::class);

        $menuIds = $RuleModel->where('role_id', $RoleId)->column('menu_id');
        $menuIds = array_values(array_unique(array_filter(array_map('intval', (array)$menuIds))));

        if (empty($menuIds)) return [];

        // 避免 whereIn([]) / 并过滤掉根节点（pid<=0）
        return SystemMenuModel::whereIn('id', $menuIds)
            ->where('pid', '>', 0)
            ->column('id');
    }

    /**
     * 获取自己和下级的角色列表
     * @param $RoleId
     * @return array
     * @throws ApiException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function getSelfAndNextRoleList($RoleId): array
    {
        $RoleId = (int)$RoleId;

        if ($RoleId <= 0) throw new ApiException('角色ID不合法');

        $childRoleIdArr = get_child_role_id($RoleId);
        $ids = array_values(array_unique(array_merge((array)$childRoleIdArr, [$RoleId])));

        return $this->model
            ->whereIn('id', $ids)
            ->field('id as value, role_name as label, id, pid, is_del')
            ->select()
            ->toArray();
    }
}
