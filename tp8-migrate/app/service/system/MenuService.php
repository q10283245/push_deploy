<?php

namespace app\service\system;

use app\common\exception\ApiException;
use app\model\system\SystemMenuModel;
use app\model\system\SystemRuleModel;
use app\service\BaseService;


class MenuService extends BaseService
{
    public function __construct()
    {
        $this->model = app()->make(SystemMenuModel::class);
    }

    /**
     * 获取菜单option选项列表
     * @param $RoleId
     * @return array
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */

    public function OptionList($RoleId)
    {
        $RuleModel = app()->make(SystemRuleModel::class);
        return $this->model->field('id as value,title as label')->select()->toArray();
    }

    /**
     * 新增/编辑菜单
     * @param $data
     * @return bool
     * @throws ApiException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function AddMenu($data)
    {
        if ($data['id']) {
            $MenuInfo = $this->model->find($data['id']);
            if (!$MenuInfo) throw new ApiException("获取菜单信息失败");
        } else {
            $MenuInfo = new SystemMenuModel();
        }
        unset($data['id']);
        return $MenuInfo->save($data);
    }

    /**
     * 完整菜单列表
     * @return array
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function GetAllMenu()
    {
        $list = $this->model->select()->toArray();
        return list_to_tree($list, 'id', 'pid', 'children');
    }

    /**
     * 根据角色id获取菜单列表
     * @param $roleId
     * @return array
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function GetRuleMenuList($roleId)
    {
        if (!is_numeric($roleId) || $roleId < 1) {
            throw new ApiException('角色ID必须为正整数');
        }
        $roleId = (int)$roleId;

        // 超管：全部菜单
        if ($roleId === 1) {
            $list = SystemMenuModel::where('status', 1)
                ->order('pid asc, sort desc')
                ->select()
                ->toArray();
            return list_to_tree($list, 'id', 'pid', 'children');
        }

        // 1) 角色绑定的菜单ID（seed）
        $ruleModel = app()->make(SystemRuleModel::class);
        $seedIds = $ruleModel->where([
            'role_id' => $roleId,
            'is_del' => 0
        ])->column('menu_id');

        $seedIds = array_values(array_unique(array_filter(array_map('intval', $seedIds))));
        if (empty($seedIds)) return [];

        // 2) 先扩展子孙菜单（支持 2~3 层，实际上可无限层：循环扩展）
        $ids = $seedIds;
        $queue = $seedIds;

        while (!empty($queue)) {
            $children = SystemMenuModel::where('status', 1)
                ->whereIn('pid', $queue)
                ->column('id');

            $children = array_values(array_unique(array_filter(array_map('intval', $children))));
            $new = array_values(array_diff($children, $ids));
            if (empty($new)) break;

            $ids = array_values(array_unique(array_merge($ids, $new)));
            $queue = $new;
        }

        // 3) ✅ 自动补齐父级菜单（把 pid 链一路向上捞）
        // 先把当前 ids 对应的 pid 拿出来
        $pids = SystemMenuModel::where('status', 1)
            ->whereIn('id', $ids)
            ->column('pid');

        $pids = array_values(array_unique(array_filter(array_map('intval', $pids))));
        $parentQueue = array_values(array_diff($pids, $ids)); // 去掉已经在 ids 里的

        while (!empty($parentQueue)) {
            // 把这一批父ID加进去
            $ids = array_values(array_unique(array_merge($ids, $parentQueue)));

            // 继续向上找父的父
            $nextPids = SystemMenuModel::where('status', 1)
                ->whereIn('id', $parentQueue)
                ->column('pid');

            $nextPids = array_values(array_unique(array_filter(array_map('intval', $nextPids))));
            $parentQueue = array_values(array_diff($nextPids, $ids));
        }

        // 4) 一次性取全量菜单数据，转树
        $list = SystemMenuModel::where('status', 1)
            ->whereIn('id', $ids)
            ->order('pid asc, sort desc')
            ->select()
            ->toArray();

        return list_to_tree($list, 'id', 'pid', 'children');
    }


    /**
     * 获取菜单详情
     * @param $MenuId
     * @return array
     * @throws ApiException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function GetMenuInfo($MenuId)
    {
        $Info = $this->model->find($MenuId);
        if (!$Info) throw new ApiException("获取菜单详情失败");
        if ($Info['pid'] > 0) {
            $parentInfo = SystemMenuModel::where('id', $Info['pid'])->find();
            $parentTitle = $parentInfo['title'];
        } else {
            $parentTitle = '顶级菜单';
        }
        $info['titleTop'] = $parentTitle;
        return $info;
    }
    //设置规则还没做......

}