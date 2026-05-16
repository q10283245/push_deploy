<?php

namespace app\controller\admin\system;

use app\common\exception\ApiException;
use app\controller\admin\BaseAdminController;
use app\model\system\SystemMenuModel;
use app\Request;
use app\service\system\MenuService;

/**
 * 菜单控制器
 */
class MenuController extends BaseAdminController
{
    /**
     * @var MenuService
     */
    protected $service;

    public function __construct(Request $request)
    {
        parent::__construct($request);
        $this->service = app()->make(MenuService::class);
    }

    /**
     * 删除菜单（软删除：status=2）
     * 同时把第一层子菜单也标记为删除
     * @param int $id
     * @return \think\response\Json
     */
    public function DelMenu($id)
    {
        try {
            $id = (int)$id;
            if ($id <= 0) {
                throw new ApiException('参数错误');
            }

            // 这里只处理本级 + 第一层子菜单，深层级可交给 Service 做递归
            SystemMenuModel::where('id', $id)->update(['status' => 2]);
            SystemMenuModel::where('pid', $id)->update(['status' => 2]);

            return $this->success();
        } catch (\Throwable $e) {
            return $this->error($e);
        }
    }

    /**
     * 获取菜单选项 option 数据
     * @return \think\response\Json
     */
    public function OptionList()
    {
        try {
            $res = $this->service->OptionList($this->request->info['role_id']);
            return $this->success($res);
        } catch (\Throwable $e) {
            return $this->error($e);
        }
    }

    /**
     * 新增 / 编辑 菜单
     * 前端传 id>0 时视为编辑，否则视为新增
     * @return \think\response\Json
     */
    public function Add()
    {
        $data = $this->request->postMore([
            'id',
            ['component', 'Layout'],
            ['href', ''],
            ['icon', ''],
            ['is_cache', 0],
            ['is_hide_bread', 0],
            ['is_hide_menu', 0],
            ['name', ''],
            ['path', ''],
            ['pid', 0],
            ['redirect', ''],
            ['sort', 100],
            ['status', 1],
            ['title', ''],
            ['type', 1],
            ['group_key', ''],
        ]);

        try {
            // 统一做一些前置整理

            $data['pid'] = (int)($data['pid'] ?? 0);
            $data['type'] = (int)($data['type'] ?? 1);
            $data['sort'] = (int)($data['sort'] ?? 100);
            $data['status'] = (int)($data['status'] ?? 1);

            // 顶级菜单允许 component 为空，默认 Layout
            if ($data['type'] === 1 && $data['pid'] === 0 && empty($data['component'])) {
                $data['component'] = 'Layout';
            }

            // 按钮 / 接口 类型不需要路由信息，避免生成无效路由
            if (in_array($data['type'], [2, 3], true)) {
                $data['path'] = '';
                $data['component'] = '';
                $data['redirect'] = '';
            }
            $res = $this->service->AddMenu($data);

            return $this->success($res);
        } catch (\Throwable $e) {
            return $this->error($e);
        }
    }

    /**
     * 获取自己的菜单列表（树）
     * @return \think\response\Json
     */
    public function GetSelfMenuList()
    {
        try {
            $res = $this->service->GetRuleMenuList($this->request->info['role_id']);
            return $this->success($res);
        } catch (\Throwable $e) {
            return $this->error($e);
        }
    }

    /**
     * 获取我的已分配权限 ID 列表
     * @return \think\response\Json
     */
    public function GetMyRuleIds()
    {
        try {
            $res = $this->service->GetMyRuleIds($this->request->info['role_id']);
            return $this->success($res);
        } catch (\Throwable $e) {
            return $this->error($e);
        }
    }

    /**
     * 获取全部菜单列表（用于分配权限等场景）
     * @return \think\response\Json
     */
    public function GetMenusAllList()
    {
        try {
            $res = $this->service->GetRuleMenuList(0);
            return $this->success($res);
        } catch (\Throwable $e) {
            return $this->error($e);
        }
    }
}
