<?php

namespace app\service\utils;

use app\common\constant\ApiRedisKey;
use app\common\form\FormBuilder;
use app\model\utlis\ConfigGroupModel;
use app\model\utlis\ConfigItemModel;
use app\service\BaseService;
use think\facade\Cache;

/**
 * 配置分组服务层 包含一些需要用到的工具
 */
class ConfigGroupService extends BaseService
{
    public function __construct()
    {
        $this->model = new ConfigGroupModel();
    }

    /**
     * 获取系统配置项信息
     * @param $groupKey
     * @param $configKey
     * @param $cache
     * @return mixed
     */
    public static function GetConfig($groupKey, $configKey, $cache = false)
    {
        if ($cache) {
            //走缓存
            $Redis = Cache::store('redis')->handler();
            $key = sprintf(ApiRedisKey::SYSTEM_CONFIG_CACHE, $groupKey, $configKey);
            return $Redis->get($key);
        } else {
            return ConfigItemModel::where(['group_key' => $groupKey, 'config_key' => $configKey])->value('value', '');
        }
    }

    /**
     * 将单个 config_item 转成 FormBuilder 字段
     */
    public static function itemToField(ConfigItemModel $item)
    {
        // 统一类型
        $type = strtolower($item->form_type ?: 'input');

        // form_props → 数组
        $props = $item->form_props;
//        $props = json_decode($item->form_props ?: '[]', true);
        if (!is_array($props)) {
            $props = [];
        }
        if (!isset($props['must'])) $props['must'] = 0;
        // 回显数据优先级：value > default_value
        $value = $item->value ?? $item->default_value;

        switch ($type) {
            case 'textarea':
                $field = FormBuilder::textarea($item->config_key, $item->title)
                    ->value((string)$value)->required($props['must']);
                break;

            case 'inputnumber':
            case 'number':
                $field = FormBuilder::input($item->config_key, $item->title)
                    ->props(['type' => 'number'])
                    ->value($value === null ? null : (0 + $value))->required($props['must']); // 数字
                break;

            case 'switch':
                // 开关只用 0/1
                $field = FormBuilder::switch($item->config_key, $item->title, (int)($value ?? 0))->required($props['must']);
                break;

            case 'radio':
            case 'select':
                // -------- 统一从 form_props 里解析 options --------
                $options = [];
                // 1) 优先：options_raw 字符串（你在表里维护的那种）
                if (!empty($item->options_raw ?? '')) {
                    $options = self::parseOptionsString((string)$item->options_raw);
                }

                if ($type === 'radio') {
                    // ✅ 这里用你 FormBuilder::radio 的签名（第四个参数传 options）
                    $field = FormBuilder::radio($item->config_key, $item->title, (string)$value, $options)->required($props['must']);
                } else {
                    $field = FormBuilder::select($item->config_key, $item->title, (string)$value, $options)->required($props['must']);
                }
                break;

            case 'image':
            case 'frame':
                $field = FormBuilder::uploadImage($item->config_key, $item->title)
                    ->value($value)->required($props['must']);
                break;

            default:
                $field = FormBuilder::input($item->config_key, $item->title)
                    ->value($value)->required($props['must']);
        }
        /**
         * 关键：处理“显示条件”
         * 我们约定在 form_props 里这样写：
         *
         * {
         *   "visible_when": {
         *      "field": "wechat_app_type",
         *      "op": "in",          // = | != | in | not_in
         *      "value": [0,1]
         *   }
         * }
         */
        if (!empty($props['visible_when']) && is_array($props['visible_when'])) {
            $vw = $props['visible_when'];

            $ctrlField = $vw['field'] ?? null;
            $op = strtolower($vw['op'] ?? '=');
            $val = $vw['value'] ?? null;

            if ($ctrlField) {
                switch ($op) {
                    case 'in':
                        $field->whenIn($ctrlField, (array)$val);
                        break;
                    case 'not_in':
                        $field->whenNotIn($ctrlField, (array)$val);
                        break;
                    case '!=':
                    case '<>':
                        $field->whenNot($ctrlField, $val);
                        break;
                    case '=':
                    default:
                        $field->when($ctrlField, $val);
                        break;
                }
            }

            unset($props['visible_when']);
        }


        // 挂载其他 props，如 placeholder、disabled 等
        if (!empty($props)) {
            $field->props($props);
        }

        // intro 显示为提示信息
        if (!empty($item->intro)) {
            $field->tip($item->intro, [
                'color' => '#909399',
                'fontSize' => '12px',
                'marginTop' => '4px',
            ]);
        }

        // 默认栅格
        $field->col(13);

        return $field;
    }

    /**
     * 解析 options_raw 字符串为标准 options 数组
     *
     * 支持格式：
     * 1) PHP 数组式： [0 => "小程序", 2 => "公众号"]
     * 2) JSON：["小程序","公众号","App"] / [{"label":"xx","value":"yy"}]
     * 3) 逗号分隔："小程序","公众号","App" / 小程序,公众号,App
     * 4) 按行 value|label / value:label / value=label
     */
    protected static function parseOptionsString(string $raw): array
    {
        $raw = trim($raw);
        if ($raw === '') return [];

        //
        // ===== 1. PHP 数组式 =====
        //
        if (preg_match('/^\s*\[.*=>.*\]\s*$/s', $raw)) {
            $inner = preg_replace('/^\[|\]$/', '', $raw);
            $parts = array_map('trim', explode(',', $inner));

            $options = [];
            foreach ($parts as $part) {
                if (preg_match('/^\s*([^\s=]+)\s*=>\s*[\'"]?(.*?)[\'"]?\s*$/u', $part, $m)) {
                    $key = trim($m[1]);
                    $label = trim($m[2]);
                    $options[] = [
                        'label' => $label,
                        'value' => (string)$key,
                    ];
                }
            }
            if ($options) return $options;
        }

        //
        // ===== 2. JSON =====
        //
        if (substr($raw, 0, 1) === '[') {
            $arr = json_decode($raw, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($arr)) {

                // ["小程序","公众号"]
                if (isset($arr[0]) && !is_array($arr[0])) {
                    $opt = [];
                    foreach ($arr as $i => $v) {
                        $opt[] = [
                            'label' => (string)$v,
                            'value' => (string)$i,
                        ];
                    }
                    return $opt;
                }

                // [{"label":..,"value":..}]
                return array_map(function ($item) {
                    return [
                        'label' => (string)($item['label'] ?? $item['text'] ?? $item['title'] ?? $item['value'] ?? ''),
                        'value' => (string)($item['value'] ?? $item['key'] ?? $item['label'] ?? ''),
                    ];
                }, $arr);
            }
        }


        //
        // ===== 3. 逗号分隔 =====
        //
        if (strpos($raw, ',') !== false && strpos($raw, "\n") === false) {
            $clean = trim($raw, " \t\n\r\0\x0B\"'");
            $parts = array_map('trim', explode(',', $clean));

            $options = [];
            foreach ($parts as $i => $p) {
                if ($p === '') continue;
                $p = trim($p, " \t\n\r\0\x0B\"'");
                $options[] = [
                    'label' => $p,
                    'value' => (string)$i,
                ];
            }
            if ($options) return $options;
        }


        //
        // ===== 4. fallback：按行解析 =====
        //
        $lines = preg_split('/\r\n|\r|\n/', $raw);
        $options = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') continue;

            if (preg_match('/(.+)[\|\:\=](.+)/', $line, $m)) {
                $options[] = [
                    'value' => trim($m[1]),
                    'label' => trim($m[2]),
                ];
            } else {
                // 单字段：value = label
                $options[] = [
                    'value' => $line,
                    'label' => $line,
                ];
            }
        }

        return $options;
    }

    /**
     * 获取分组下的所有字段
     */
    public static function groupFields(int $groupId): array
    {
        $items = ConfigItemModel::where('group_id', $groupId)
            ->where('is_show', 1)
            ->where('status', 1)
            ->order('sort desc,id asc')
            ->select();
        $fields = [];
        foreach ($items as $item) {
            $fields[] = self::itemToField($item);
        }
        return $fields;
    }


}