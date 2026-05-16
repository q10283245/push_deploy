<?php

namespace app\controller\admin\config;

use app\BaseController;
use app\common\exception\ApiException;
use app\controller\admin\BaseAdminController;
use app\model\BaseModel;
use app\model\utlis\ConfigGroupModel;
use app\model\utlis\ConfigItemModel;
use app\common\form\FormBuilder;
use think\Request;

/**
 * 配置项定义管理
 * - 列表
 * - 新增 / 编辑（返回 formbuild schema，前端用 modalForm）
 * - 保存
 * - 删除
 */
class ConfigItemController extends BaseAdminController
{
    public function __construct(\app\Request $request)
    {
        $this->model = new ConfigItemModel();
        parent::__construct($request);
    }

    /**
     * 根据分组获取配置项列表
     * @return \think\response\Json
     */
    public function GetItemList()
    {
        try {
            [$groupId, $groupKey, $keyword] = $this->request->getMore([
                ['group_id', 0],
                ['group_key', ''],
                ['keyword', ''],
            ], true);

            $where = [];

            // 推荐优先用 group_id，如果你的 item 表有 group_id 字段
            if ($groupId) {
                $where[] = ['group_id', '=', (int)$groupId];
            } elseif ($groupKey) {
                // 兼容老结构：用 group_key 关联
                $where[] = ['group_key', '=', $groupKey];
            } else {
                throw new ApiException("查询失败");
            }
            if ($keyword) {
                // 按你的字段来：name / key / remark / tips 等
                $where[] = ['name|key|remark|tips', 'like', "%{$keyword}%"];
            }

            $res = $this->searchPage(ConfigItemModel::class, [
                'where' => $where,
                'order' => 'sort asc, id asc',
            ]);

            return $this->success($res);
        } catch (\Throwable $e) {
            return $this->error($e);
        }
    }


    /**
     * 列表接口
     * GET /admin/config_item/index
     *
     * 支持筛选：
     * - group_key
     * - keyword（模糊匹配 config_key / title）
     */
    public function index()
    {
        try {
            [$groupKey, $keyword, $GroupId] = $this->request->getMore([
                ['group_key/s', ''],
                ['keyword/s', ''],
                ['group_id/d', 0],
            ], true);
            $where = [];
            if ($groupKey) $where[] = ['group_key', $groupKey];
            if ($keyword) $where[] = ['config_key|title', 'like', "%{$keyword}%"];
            if ($GroupId) $where[] = ['group_id', $GroupId];
            $res = $this->searchPage(ConfigItemModel::class, [
                'where' => $where,
            ]);
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }

    /**
     * 表单 schema（新增/编辑）
     * GET /admin/config_item/form?id=xxx
     *
     * 前端用 modalForm('/admin/config_item/form?id=1')
     */
    public function form($id = 0)
    {
        try {
            $Info = new ConfigItemModel();
            if ($id) $Info = ConfigItemModel::FindTips($id, "获取配置信息失败");
            // 字段（用你的 FormBuild 静态方法）
            $Option = ConfigGroupModel::field('id as value,name as label')->select()->toArray();
            $groupId = $this->request->get("group_id", 0);
            $ConfigOptions = [];
            if ($groupId) {
                //已经有分组id了那么获取已经配置的配置项目作为选项key
                $ConfigOptions = ConfigItemModel::where('group_id', $groupId)->field('config_key as value,title as label')->select()->toArray();
            } elseif ($id) {
                //编辑配置 获取当前配置分组内的其他配置
                $ConfigOptions = ConfigItemModel::where('group_key', $Info->group_key)->field('config_key as value,title as label')->select()->toArray();
            }
            $fields = [
                FormBuilder::hidden('id', $id),
                FormBuilder::select('group_id', '分组标识', $Info->group_id ?? (int)$groupId, $Option)
                    ->required(),
                FormBuilder::input('config_key', '配置键名')
                    ->props(['placeholder' => '例如 tengxun_map_key'])
                    ->value($Info->config_key ?? '')
                    ->required(),

                FormBuilder::input('title', '配置名称')
                    ->props(['placeholder' => '例如 腾讯地图 KEY'])
                    ->value($Info->title ?? '')
                    ->required(),

                FormBuilder::input('intro', '配置说明')
                    ->props(['placeholder' => '对该配置的说明，显示在表单下方', 'type' => 'textarea'])
                    ->value($Info->intro ?? ''),

                FormBuilder::select('form_type', '表单类型')
                    ->options([
                        ['label' => '单行文本 input', 'value' => 'input'],
                        ['label' => '多行文本 textarea', 'value' => 'textarea'],
                        ['label' => '数字 number', 'value' => 'number'],
                        ['label' => '开关 switch', 'value' => 'switch'],
                        ['label' => '下拉 select', 'value' => 'select'],
                        ['label' => '单选', 'value' => 'radio'],
                        ['label' => '图片上传 image', 'value' => 'image'],
                    ])
                    ->value($Info->form_type ?: 'input')->whenIn(['select', 'radio', 'checkbox', 'switch'], [
                        FormBuilder::textarea('options_raw', '选项配置', $Info->options_raw)
                            ->placeholder("每行一个，例如：\nwechat|微信支付\nalipay|支付宝支付")
                    ]),
                FormBuilder::radio('enabled', '条件显示', $Info->form_props['visible_on']['enabled'] ?? 0, ['否', '是'])->when(1, [
                    //如果选择了条件显示那么就加入一条配置
                    //字段名
                    FormBuilder::select('show_field', '配置键名', $Info->form_props['visible_on']['field'] ?? '', $ConfigOptions)->required(),
                    FormBuilder::select('show_term', '条件', $Info->form_props['visible_on']['op'] ?? 'eq', [
                        ['value' => 'eq', 'label' => '等于'],
                        ['value' => 'neq', 'label' => '不等于'],
                        ['value' => 'in', 'label' => '介于'],
                        ['value' => 'not_in', 'label' => '不介于']
                    ])->required()->tip('与配置键名和配置值搭配使用,不支持设置配置自身为条件配置')->whenIn(['eq', 'neq'], [
                        FormBuilder::input("show_value", '条件值', $Info->form_props['visible_on']['value'] ?? '')->tip("值为固定值,不需要额外的字符,如果需要为空就不要输入任何东西")
                    ])->whenIn(['in', 'not_in'], [
                        FormBuilder::input("show_value", '条件值', $Info->form_props['visible_on']['value'] ?? '')->required()->tip("值为数组写法,示例：[1,2,3] or ['a','b','c']"),
                    ]),
                ])->tip("如果开启了条件显示那么只有指定字段为设置的值的时候才会显示附属表单"),
//                FormBuilder::input('form_props', '表单属性 JSON', $Info->form_props ?? '')
//                    ->props([
//                        'type' => 'textarea',
//                        'rows' => 4,
//                        'placeholder' => '例如 {"placeholder":"请输入..."} 或 {"options":[{"label":"是","value":1},{"label":"否","value":0}]}',
//                    ]),
                FormBuilder::input('default_value', '默认值', $Info->default_value ?? ''),
                FormBuilder::radio('must', '必填', $Info->form_props['must'] ?? 0, ['否', '是']),
                FormBuilder::input('value', '当前值', $Info->value ?? ''),
                FormBuilder::number('sort', '排序', $Info->sort ?? 0),
                FormBuilder::switch('is_show', '配置显示', $Info->is_show ?? 1, ['屏蔽', '显示'])->tip("如果设置为不显示只是在配置页面不展示但是实际上还是有它的"),
                FormBuilder::switch('status', '启用状态', $Info->status ?? 1, ['禁用', '启用'])->tip("配置项的状态、如果配置显示为不展示那么就算这里开启在配置页面也不会看到这个配置")
            ];

            $res = FormBuilder::make(
                $id ? "编辑配置" : "新增配置",
                'POST',
                // 提交到 save，带上 id
                'config_item/save',
                $fields,
                [
//                    'formData' => $Info->toArray(),
                    'auto_col' => false
                ]
            );
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }

    /**
     * 保存数据前置处理器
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
        $NewData = [];
        if (!isset($data['config_key']) || !$data['config_key']) throw new ApiException("配置键名不能为空");
        if (!isset($data['title']) || !$data['title']) throw new ApiException("配置标题不可为空");
        if (!isset($data['group_id']) || !$data['group_id']) throw new ApiException("请选择配置分组");
        $GroupInfo = ConfigGroupModel::FindTips($data['group_id'], "获取分组信息失败");
        $data['group_key'] = $GroupInfo->group_key;
        //检查配置是否唯一
        if (!isset($data['id']) || !$data['id']) {
            //新增的 判断下key是否唯一
            $ItemInfo = ConfigItemModel::where(['group_id' => $data['group_id'], 'group_key' => $GroupInfo->group_key, 'config_key' => $data['config_key']])->find();
            if ($ItemInfo) throw new ApiException("该key已存在请换一个");
        }
        if (!isset($data['form_props'])) $data['form_props'] = [];
        if (isset($data['must'])) {
            $data['form_props'] = array_merge($data['form_props'] ?? [], ['must' => $data['must']]);
        }
        if (isset($data['enabled']) && $data['enabled']) {
            $data['form_props'] = array_merge($data['form_props'] ?? [], [
                'visible_on' => [
                    'enabled' => 1,
                    'field' => $data['show_field'],
                    'op' => $data['show_term'],
                    'value' => $data['show_value'],
                ]
            ]);
        } else {
            //如果没有设置enabled或enabled不为真 那么就关掉它
            $data['form_props'] = array_merge($data['form_props'] ?? [], [
                'visible_on' => [
                    'enabled' => 0,
                    'field' => $data['show_field'] ?? '',
                    'op' => $data['show_term'] ?? '',
                    'value' => $data['show_value'] ?? '',
                ]
            ]);
        }
        //卸载掉没用的参数
        unset($data['show_field']);
        unset($data['show_term']);
        unset($data['show_value']);
        unset($data['must']);
        return $data;
    }

    /**
     * 保存配置项（新增/编辑）
     * POST /admin/config_item/save?id=xxx
     */
    public function save_back(Request $request)
    {
        try {
            $id = (int)$request->get('id/d', 0);
            $post = $request->post();
            if (empty($post['group_key'] ?? '')) throw new ApiException("分组标识不能为空");
            if (empty($post['config_key'] ?? '')) throw new ApiException("配置键名不能为空");
            if (empty($post['title'] ?? '')) throw new ApiException("配置名称不能为空");
            //校验分组是否存在
            if (!$post['group_key']) throw new ApiException("请选择配置分组");
            ConfigItemModel::FindTips(['group_key' => $post['group_key']], "不存在的配置分组");
            // 校验唯一：group_key + config_key
            $uniqueWhere = [
                ['group_key', '=', $post['group_key']],
                ['config_key', '=', $post['config_key']],
                ['delete_time', '=', 0],
            ];

            $existsQuery = ConfigItemModel::where($uniqueWhere);
            if ($id > 0) {
                $existsQuery->where('id', '<>', $id);
            }
            $exists = $existsQuery->find();
            if ($exists) throw new ApiException("同一分组下 config_key 已存在");

            // form_props / extra 尝试保证是合法 JSON（可选）
            foreach (['form_props', 'extra'] as $jsonField) {
                if (!empty($post[$jsonField])) {
                    $tmp = json_decode($post[$jsonField], true);
                    if (json_last_error() !== JSON_ERROR_NONE) throw new ApiException("不是合法的 JSON");
                }
            }
            if ($id > 0) {
                $item = ConfigItemModel::where('delete_time', 0)->find($id);
                if (!$item) throw new ApiException("配置项不存在");
            } else {
                $item = new ConfigItemModel();
            }

            $item->group_id = (int)($post['group_id'] ?? 0);
            $item->group_key = (string)$post['group_key'];
            $item->config_key = (string)$post['config_key'];
            $item->title = (string)$post['title'];
            $item->intro = (string)($post['intro'] ?? '');
            $item->form_type = (string)($post['form_type'] ?? 'input');
            $item->options_raw = (string)$post['options_raw'] ?? '';
            $item->form_props = (string)($post['form_props'] ?? '');
            $item->default_value = (string)($post['default_value'] ?? '');
            $item->value = (string)($post['value'] ?? '');
            $item->sort = (int)($post['sort'] ?? 0);
            $item->is_show = (int)($post['is_show'] ?? 1);
            $item->status = (int)($post['status'] ?? 1);
            $item->save();
            return $this->success("保存成功");
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }

    /**
     * 删除（软删）
     * POST /admin/config_item/delete
     * body: {id: 1}
     */
    public function delete($id)
    {
        try {
            if (!$id) throw new ApiException("删除失败");
            $res = $this->model->destroy($id);
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }
}
