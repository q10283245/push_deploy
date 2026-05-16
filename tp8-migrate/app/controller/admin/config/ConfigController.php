<?php

namespace app\controller\admin\config;

use app\common\constant\ApiRedisKey;
use app\common\exception\ApiException;
use app\controller\admin\BaseAdminController;
use app\model\BaseModel;
use app\model\utlis\ConfigGroupModel;
use app\model\utlis\ConfigItemModel;
use app\service\utils\ConfigGroupService;
use app\common\form\FormBuilder;
use think\facade\Cache;
use think\Request;

/**
 * 整页系统配置中心（仿 crmeb）
 * - GET  /admin/config/header：返回 tabs（一级 + 二级）
 * - GET  /admin/config/form  ：返回某个 tab 下的表单 schema
 * - POST /admin/config/save  ：保存配置值
 */
class ConfigController extends BaseAdminController
{

    public function __construct(\app\Request $request)
    {
        $this->model = new ConfigGroupModel();
        parent::__construct($request);
    }

    /**
     * 删除配置分组
     * @param $id
     * @return \think\response\Json
     */
    public function Delete($id)
    {
        try {
            ConfigGroupModel::FindTips($id, '获取分组信息失败');
            ConfigGroupModel::destroy($id);
            ConfigItemModel::destroy(function ($query) use ($id) {
                $query->where('group_id', $id);
            });
            return $this->success();
        } catch (\Exception $e) {
            return $this->error($e);
        }

    }


    /**
     * 编辑/新增配置分组
     * @param $id
     * @return \think\response\Json
     */
    public function GetForm($id = 0)
    {
        try {
            $Info = new ConfigGroupModel();
            if ($id) $Info = ConfigGroupModel::FindTips($id, "获取配置分组失败");
            $rule = [];
            $rule[] = FormBuilder::hidden('id', $id);
            $Options = $this->model->where('parent_id', 0)->field('id as value,name as label')->select()->toArray();
            array_unshift($Options, ["value" => 0, 'label' => '顶级分组']);
            $rule[] = FormBuilder::select('parent_id', "上级分组", $Info->parent_id ?? 0, $Options)->required();
            $rule[] = FormBuilder::input("group_key", "配置key", $Info->group_key ?? '')->disabled($id)->required();
            $rule[] = FormBuilder::input("name", "配置名称", $Info->name ?? '')->required();
            $rule[] = FormBuilder::input("icon", "图标", $Info->icon ?? '')->tip("请参考element-UI的图标库(可选)");
            $rule[] = FormBuilder::input("sort", "权重", $Info->sort ?? 0)->props(['type' => 'number'])->required();
            $rule[] = FormBuilder::radio('status', "状态", $Info->status ?? 1, ['禁用', '启用'])->required();
            $rule[] = FormBuilder::input("remark", "备注", $Info->remark ?? '');
            $rule[] = FormBuilder::input("scene", "场景", $Info->scene ?? '');
            $res = FormBuilder::make($id ? "编辑分组" : "新增分组", 'POST', "config/save", $rule, ['auto_col' => false]);
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }

    }

    /**
     * 获取树形结构配置数据
     * 根节点：config_group
     * 叶子节点：config_item
     * @return \think\response\Json
     */
    public function GetTree()
    {
        try {
            // 这里参数名我保持你的写法不动
            [$groupKey, $groupMakr, $keyword, $scene] = $this->request->getMore([
                ['group_key', ''],   // 分组标识（group_key）
                ['group_mark', ''],  // 分组备注 / 名称
                ['keyword', ''],     // 关键字（同时作用于 group & item）
                ['scene', '']        // 场景
            ], true);

            // ---------- 1. 先查出所有分组 ----------
            $where = [];
            if ($groupKey) $where[] = ['group_key', 'like', "%{$groupKey}%"];
            if ($groupMakr) $where[] = ['remark', 'like', "%{$groupMakr}%"];  // 或者改成 name，看你表结构
            if ($scene) $where[] = ['scene', 'like', "%{$scene}%"];
            // 关键字这里先只作用在 group 上的 name
            if ($keyword) $where[] = ['name', 'like', "%{$keyword}%"];
            $res = $this->searchPage(ConfigGroupModel::class, [
                'where' => $where,
                'order' => 'sort asc, id asc',
            ]);
            $groupList = $res['list'] ?? [];
            if (empty($groupList)) {
                // 没有分组，直接返回空结果
                $res['list'] = [];
                return $this->success($res);
            }
            $res['list'] = list_to_tree($res['list'], 'id', 'parent_id', 'children');
            return $this->success($res);
        } catch (\Throwable $e) {
            // 建议直接返回错误信息字符串，避免把整个异常对象暴露出去
            return $this->error($e);
        }
    }

    /**
     * 保存前置处理器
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
        $ConfigInfo = $this->model->where('group_key', $data['group_key'])
            ->when($Info->id > 0, function ($query) use ($data) {
                $query->where('id', '<>', $data['id']);
            })
            ->find();
        if ($ConfigInfo) throw new ApiException("该配置key已存在");
        return $data;
    }

    /**
     * 获取配置分组 Tabs（一级 + 二级）
     *
     * GET /admin/config/header
     *
     * 可选参数：
     * - scene: 用来区分不同配置场景（例如 system / map / share ...）
     *   如果你在 config_group 表里加了 scene 字段，就可以按 scene 过滤；
     *   没加的话，先忽略 scene，当全部配置使用。
     */
    public function header(Request $request)
    {
        try {
            $scene = $request->get('scene/s', '');

            $Info = ConfigGroupModel::FindTips(['group_key' => $scene], "获取分组配置失败");
            $Ids = array_merge(ConfigGroupModel::RecursionList($Info->id, 'id', 'parent_id'), [$Info->id]);
            $list = ConfigGroupModel::whereIn('id', $Ids)->where('status', 1)->order('sort desc,id asc')->select()->toArray();
            if (!$list || count($list) < 1) {
                return $this->success([
                    'config_tab' => [],
                ]);
            }
            // 如果你需要树形，可以按 parent_id 转树
            $tree = list_to_tree($list, 'id', 'parent_id', 'children');
            $tabs = $this->buildTabs($tree);
            return $this->success([
                'config_tab' => $tabs,
            ]);
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }

    /**
     * 把分组树转为前端 Tabs 结构
     */
    protected function buildTabs(array $tree): array
    {
        $tabs = [];
        foreach ($tree as $node) {
            $tab = [
                'id' => $node['id'],
                'value' => (string)$node['id'],
                'label' => $node['name'] ?? $node['group_key'] ?? ('分组' . $node['id']),
            ];
            if (!empty($node['children'])) {
                $tab['children'] = $this->buildTabs($node['children']);
            } else {
                $tab['children'] = [];
            }
            $tabs[] = $tab;
        }
        return $tabs;
    }


    /**
     * 获取某个 tab 下的配置表单 schema
     *
     * GET /admin/config/form
     *
     * 前端会传：
     * - tab_id: Number(...)，优先用二级 tab 的 id，没有二级就用一级的 id（由 childrenList 里处理）
     *
     * 我们这里用 tab_id 对应 config_group.id，然后通过 group_key 找到 config_item
     */
    public function form(Request $request)
    {
        $tabId = (int)$request->get('tab_id/d', 0);
        if (!$tabId) throw new ApiException("不存在的配置信息");
        $GroupInfo = ConfigGroupModel::FindTips(['id' => $tabId], '配置分组不存在');
        $groupKey = $GroupInfo->group_key;
        $fields = ConfigGroupService::groupFields($tabId);
        $schema = FormBuilder::make(
            $GroupInfo->name,
            'POST',
            (string)url('/config/save_item', ['group_key' => $groupKey]),
            $fields,
            [
                'form' => [
                    'labelWidth' => '120px',
                ],
            ]
        );

        return $this->success($schema);
    }


    /**
     * 保存配置值
     *
     * POST /admin/config/save?group_key=xxx
     *
     * form-create 提交的就是一个扁平的 formData：
     * {
     *   tengxun_map_key: 'xxxx',
     *   system_official_img: 'xxx',
     *   ...
     * }
     */
    public function saveItem(Request $request)
    {
        try {
            $groupKey = $request->get('group_key/s', '');
            $data = $request->post();

            if ($groupKey === '') {
                throw new ApiException("group_key 参数缺失");
            }

            if (empty($data) || !is_array($data)) {
                throw new ApiException("提交数据不可为空");
            }

            foreach ($data as $key => $value) {
                ConfigItemModel::where('group_key', $groupKey)
                    ->where('config_key', $key)
                    ->update(['value' => $value]);
                $Redis = Cache::store('redis')->handler();
                $key = sprintf(ApiRedisKey::SYSTEM_CONFIG_CACHE, $groupKey, $key);
                $Redis->set($key, $value);
            }

            return $this->success("保存成功");
        } catch (\Throwable $e) {
            // 这里你自己的 BaseAdminController::error 应该已经封装了日志和 code
            return $this->error($e);
        }
    }
}
