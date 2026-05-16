<?php
// app/common/form/FormBuilder.php

namespace app\common\form;


/**
 * 轻量版 FormBuilder（生成 form-create 规则）
 */
class FormBuilder
{
    /**
     * 需要“默认整行显示”的 type
     */
    protected static array $autoFullTypes = [
        'textarea',
        'mediaupload', // 你自定义的上传组件
        'frame',
        'editor',
        'wangeditor',
        'datepicker'
    ];

    /**
     * 组件是否可见
     * @param string $field
     * @param $value
     * @return FormItem
     */
    public static function hidden(string $field, $value = ''): FormItem
    {
        return new FormItem([
            'type' => 'hidden',
            'field' => $field,
            'value' => $value
        ]);
    }

    /**
     * 规范化 options：
     * - 已经是 [['label'=>..,'value'=>..], ...] 形式：原样返回
     * - 键值对形式：['1'=>'启用', '0'=>'禁用'] => [['label'=>'启用','value'=>1], ...]
     * - 索引数组形式：['启用','禁用'] => [['label'=>'启用','value'=>0], ...]
     */
    protected static function buildOptions(array $options): array
    {
        if (empty($options)) {
            return [];
        }

        // 如果已经是 label/value 数组，直接返回
        $first = reset($options);
        if (is_array($first) && array_key_exists('label', $first) && array_key_exists('value', $first)) {
            return $options;
        }

        $normalized = [];

        foreach ($options as $value => $label) {
            // 如果本身就是 ['label'=>...,'value'=>...] 这种，直接丢进去
            if (is_array($label) && array_key_exists('label', $label) && array_key_exists('value', $label)) {
                $normalized[] = $label;
                continue;
            }

            // 普通标量：键当 value，值当 label
            $normalized[] = [
                'label' => (string)$label,
                'value' => $value,
            ];
        }

        return $normalized;
    }

    /**
     * 对 rule 进行自动布局：没写 col 的自动补上
     *
     * @param array $rules 每一项是 FormItem::toArray() 后的数组
     * @param array $config 一些可选配置，比如 ['default_span' => 12]
     * @return array
     */
    protected static function autoLayout(array $rules, array $config = []): array
    {
        $defaultSpan = $config['default_span'] ?? 12; // 普通字段默认占一半
        $fullSpan = $config['full_span'] ?? 24;    // 整行

        foreach ($rules as &$rule) {
            // 已经手动设置过 col 的，跳过
            if (!empty($rule['col'])) {
                continue;
            }

            $type = strtolower($rule['type'] ?? '');
            $title = (string)($rule['title'] ?? '');
            $len = mb_strlen($title, 'UTF-8');

            // 1. 属于“特殊类型” => 默认整行
            if (in_array($type, static::$autoFullTypes, true)) {
                $rule['col'] = ['span' => $fullSpan];
                continue;
            }

            // 2. 标题太长（比如 ≥ 7 个字），整行显示好看一点
            if ($len >= 7) {
                $rule['col'] = ['span' => $fullSpan];
                continue;
            }

            // 3. 其它普通字段 => 默认两列
            $rule['col'] = ['span' => $defaultSpan];
        }

        return $rules;
    }


    /**
     * 构建最终返回给前端的表单结构
     *
     * @param string $title 弹窗标题
     * @param string $method 请求方法
     * @param string $action 提交地址
     * @param array $fields FormItem[] | 数组
     * @param array $config 额外配置：
     *                        - auto_col: bool 是否自动布局，默认 true
     *                        - auto_col_config: ['default_span'=>12,'full_span'=>24]
     *                        - 其它全部会进 config 传给 form-create
     */
    public static function make(string $title, string $method, string $action, array $fields, array $config = []): array
    {
        // 1. 先处理顶层 fields（普通单页表单用）
        $rules = [];
        foreach ($fields as $field) {
            if ($field instanceof FormItem) {
                $rules[] = $field->toArray();
            } else {
                $rules[] = $field;
            }
        }

        // 2. 处理 tabs（你现在是从 $config['tabs'] 传进来的）
        $tabs = [];
        if (!empty($config['tabs']) && is_array($config['tabs'])) {
            foreach ($config['tabs'] as $tab) {
                // tab 结构：name / label / icon / desc / rules
                $tabName = $tab['name'] ?? null;
                $tabLabel = $tab['label'] ?? '';
                $tabIcon = $tab['icon'] ?? null;
                $tabDesc = $tab['desc'] ?? null;
                $tabRules = $tab['rules'] ?? [];

                $normRules = [];
                foreach ($tabRules as $field) {
                    if ($field instanceof FormItem) {
                        $normRules[] = $field->toArray();
                    } else {
                        $normRules[] = $field;
                    }
                }

                $tabs[] = [
                    'name' => $tabName,
                    'label' => $tabLabel,
                    'icon' => $tabIcon,
                    'desc' => $tabDesc,
                    'rules' => $normRules,
                ];
            }

            // 防止 config 里再带一份 tabs，前端不需要
            unset($config['tabs']);
        }

        // 3. 自动布局（auto_col）——对顶层 rules 和每个 tab.rules 都生效
        $autoCol = isset($config['auto_col']) && $config['auto_col'];
        $autoColConfig = $config['auto_col_config'] ?? [];

        if ($autoCol) {
            if (!empty($rules)) {
                $rules = static::autoLayout($rules, $autoColConfig);
            }
            if (!empty($tabs)) {
                foreach ($tabs as &$tab) {
                    if (!empty($tab['rules'])) {
                        $tab['rules'] = static::autoLayout($tab['rules'], $autoColConfig);
                    }
                }
                unset($tab);
            }
        }

        // 4. 默认 form 配置
        $defaultConfig = [
            'form' => [
                'labelWidth' => '105px',
                'labelPosition' => 'right',
            ],
            'formData' => [],
        ];

        $config = array_replace_recursive($defaultConfig, $config);

        // 5. 返回结构：注意 tabs 放在顶层
        return [
            'title' => $title,
            'method' => strtoupper($method),
            'action' => $action,
            'rules' => $rules,
            'tabs' => $tabs,
            'config' => $config,
        ];
    }


    /**
     * 把 FormItem / 数组统一成数组
     */
    protected static function normalizeField($field): array
    {
        if ($field instanceof FormItem) {
            return $field->toArray();
        }
        return $field;
    }

    /**
     * 带 Tabs 的表单（支持图标 + 描述 + 自动布局）
     *
     * $tabs 参数支持两种写法：
     *
     * 1. 简单写法（无图标/描述）：
     * [
     *   '基础信息' => [
     *       FormBuilder::input(...),
     *       FormBuilder::number(...),
     *   ],
     *   '收款信息|el-icon-bank-card' => [
     *       FormBuilder::uploadImage(...),
     *   ],
     * ]
     *
     * 2. 完整写法（可带 icon + desc）：
     * [
     *   '基础信息' => [
     *       'icon'   => 'el-icon-user',
     *       'desc'   => '填写用户基础信息',
     *       'fields' => [
     *           FormBuilder::input(...),
     *           FormBuilder::number(...),
     *       ],
     *   ],
     * ]
     */
    public static function tabs(
        string $title,
        string $method,
        string $action,
        array  $tabs,
        array  $config = []
    ): array
    {
        $tabList = [];
        $i = 0;

        $autoCol = !isset($config['auto_col']) || $config['auto_col'] !== false;
        $autoColConfig = $config['auto_col_config'] ?? [];

        foreach ($tabs as $labelKey => $fieldsConfig) {
            $i++;

            // 解析 label 和 icon（支持 "标题|el-icon-xxx" 写法）
            $rawLabel = (string)$labelKey;
            $icon = null;
            if (strpos($rawLabel, '|') !== false) {
                [$rawLabel, $iconPart] = explode('|', $rawLabel, 2);
                $rawLabel = trim($rawLabel);
                $icon = trim($iconPart) ?: null;
            }

            $tabLabel = $rawLabel ?: ('Tab ' . $i);
            $tabName = 'tab_' . $i;
            $tabDesc = null;

            // 判断是“简单写法”还是“完整写法”
            if (is_array($fieldsConfig) && array_key_exists('fields', $fieldsConfig)) {
                $tabDesc = $fieldsConfig['desc'] ?? null;
                $icon = $fieldsConfig['icon'] ?? $icon;
                $fields = $fieldsConfig['fields'] ?? [];
            } else {
                $fields = $fieldsConfig;
            }

            // 组装规则
            $rules = [];
            foreach ($fields as $field) {
                $rules[] = self::normalizeField($field);
            }

            // 自动布局
            if ($autoCol) {
                $rules = static::autoLayout($rules, $autoColConfig);
            }

            $tabList[] = [
                'name' => $tabName,
                'label' => $tabLabel,
                'icon' => $icon,
                'desc' => $tabDesc,
                'rules' => $rules,
            ];
        }

        $defaultConfig = [
            'form' => [
                'labelWidth' => '105px',
                'labelPosition' => 'right',
            ],
            'formData' => [],
        ];

        $config = array_replace_recursive($defaultConfig, $config);

        return [
            'title' => $title,
            'method' => strtoupper($method),
            'action' => $action,
            'rules' => [],      // tabs 模式下，不用顶层 rules
            'tabs' => $tabList,
            'config' => $config,
        ];
    }

    /**
     * 开关组件（el-switch）
     *
     * @param string $field 字段名
     * @param string $title 标题
     * @param mixed $value 默认值（一般 0 / 1）
     * @param array $props 额外 props，如 ['activeText' => '是', 'inactiveText' => '否']
     */
    public static function switch(string $field, string $title, $value = 0, array $props = []): FormItem
    {
        $data = [
            'type' => 'switch',   // form-create 对应 el-switch
            'field' => $field,
            'title' => $title,
            'value' => $value,
            'props' => array_merge([
                'activeValue' => 1,
                'inactiveValue' => 0,
            ], $props),
        ];

        return new FormItem($data);
    }

    /**
     * 通用字段构造
     */
    public static function field(string $type, string $field, string $title, $value = null): FormItem
    {
        return new FormItem([
            'type' => $type,
            'field' => $field,
            'title' => $title,
            'value' => $value,
        ]);
    }

    /**
     * 单行输入框
     */
    public static function input(string $field, string $title, $value = ''): FormItem
    {
        return self::field('input', $field, $title, $value)->props([
            'clearable' => true,
        ]);
    }

    /**
     * 密码输入框
     */
    public static function password(string $field, string $title, $value = ''): FormItem
    {
        return self::field('input', $field, $title, $value)->props([
            'type' => 'password',
            'clearable' => true,
        ]);
    }

    /**
     * 数字输入框（inputNumber）
     */
    public static function number(string $field, string $title, $value = 0): FormItem
    {
        return self::field('inputNumber', $field, $title, $value);
    }

    /**
     * 文本域
     */
    public static function textarea(string $field, string $title, $value = ''): FormItem
    {
        return self::field('input', $field, $title, $value)
            ->props(['rows' => 4, 'type' => 'textarea']);
    }

    /**
     * 下拉选择（select）
     * @param array $options 同 radio/checkbox：三种写法都支持
     */
    public static function select(string $field, string $title, $value = null, array $options = []): FormItem
    {
        $item = self::field('select', $field, $title, $value)->props(['clearable' => true, 'filterable' => true]);

        if (!empty($options)) {
            $item->options(self::buildOptions($options));
        }

        return $item;
    }

    /**
     * 日期选择器（el-date-picker type=date）
     */
    public static function date(string $field, string $title, $value = '', array $props = []): FormItem
    {
        $data = [
            'type' => 'datePicker',
            'field' => $field,
            'title' => $title,
            'value' => $value,
            'props' => array_merge([
                'type' => 'date',
                'placeholder' => '请选择日期',
                'valueFormat' => 'yyyy-MM-dd',
                'format' => 'yyyy-MM-dd',
                'clearable' => true,
            ], $props),
        ];

        return new FormItem($data);
    }

    /**
     * 时间选择器（el-time-picker）
     */
    public static function time(string $field, string $title, $value = '', array $props = []): FormItem
    {
        $data = [
            'type' => 'timePicker',
            'field' => $field,
            'title' => $title,
            'value' => $value,
            'props' => array_merge([
                'placeholder' => '请选择时间',
                'valueFormat' => 'HH:mm:ss',
                'format' => 'HH:mm:ss',
                'clearable' => true,
            ], $props),
        ];

        return new FormItem($data);
    }


    /**
     * 单选框（radio）
     *
     * @param string $field 字段名
     * @param string $title 标题
     * @param mixed $value 默认值
     * @param array $options 选项：[ ['label'=>'是','value'=>1], ['label'=>'否','value'=>0] ]
     */
    public static function radio(string $field, string $title, $value = null, array $options = []): FormItem
    {
        $item = self::field('radio', $field, $title, $value);

        if (!empty($options)) {
            $item->options(self::buildOptions($options));
        }

        return $item;
    }

    /**
     * 多选框（checkbox）—— 返回值为数组
     *
     * @param string $field 字段名
     * @param string $title 标题
     * @param array $value 默认值（数组，如 [1,2]）
     * @param array $options 选项（同 radio 的写法）
     */
    public static function checkbox(string $field, string $title, array $value = [], array $options = []): FormItem
    {
        $item = self::field('checkbox', $field, $title, $value);

        if (!empty($options)) {
            $item->options(self::buildOptions($options));
        }

        return $item;
    }


    /**
     * 日期时间选择器（el-date-picker type=datetime）
     *
     * @param string $field 字段名
     * @param string $title 标题
     * @param mixed $value 默认值（字符串，如：2025-11-20 12:30:00）
     * @param array $props 额外 props，可覆盖默认配置
     */
    public static function datetime(string $field, string $title, $value = '', array $props = []): FormItem
    {
        $data = [
            'type' => 'datePicker',
            'field' => $field,
            'title' => $title,
            'value' => $value,
            'props' => array_merge([
                'type' => 'datetime',
                'placeholder' => '请选择日期时间',
                'valueFormat' => 'yyyy-MM-dd HH:mm:ss',
                'format' => 'yyyy-MM-dd HH:mm:ss',
                'clearable' => true,
            ], $props),
        ];

        return new FormItem($data);
    }

    /**
     * 文件上传（使用自定义 MediaUpload，fileType=file）
     */
    public static function uploadFile(
        string $field,
        string $title,
               $value = '',
        int    $limit = 1,
        string $width = '120px',
        string $height = '120px'
    ): FormItem
    {
        return FormItem::create('MediaUpload')
            ->field($field)
            ->title($title)
            ->value($value)
            ->props([
                'fileType' => 'file',    // 与 uploadImage 唯一不同点
                'uploadLimit' => $limit,
                'initialFiles' => $value,
                'div_width' => $width,
                'div_height' => $height,
            ]);
    }


    /**
     * 富文本编辑器 - WangEditor
     */
    public
    static function wangEditor(string $field, string $title, $value = '', array $props = []): FormItem
    {
        return FormItem::create('WangEditor')
            ->field($field)
            ->title($title)
            ->value($value)
            ->props([
                'height' => 400,            // 可选：组件支持的更多 props 都可以加
                'placeholder' => '请输入内容',
            ]);

        $data = [
            'type' => 'WangEditor',   // 与前端注册的名称一致
            'field' => $field,
            'title' => $title,
            'value' => $value,
            'props' => array_merge([
                'height' => 400,            // 可选：组件支持的更多 props 都可以加
                'placeholder' => '请输入内容',
            ], $props),
        ];

        return new FormItem($data);
    }

    /**
     * 图片上传组件（使用自定义 MediaUpload）
     *
     * @param string $field 字段名
     * @param string $title 标题
     * @param mixed $value 默认值（字符串 或 数组）
     * @param int $limit 数量限制
     * @param string $width 预览宽度
     * @param string $height 预览高度
     * @return FormItem
     */
    public
    static function uploadImage(
        string $field,
        string $title,
               $value = '',
        int    $limit = 1,
        string $width = '120px',
        string $height = '120px'
    ): FormItem
    {
        return FormItem::create('MediaUpload')
            ->field($field)
            ->title($title)
            ->value($value)
            ->props([
                'fileType' => 'image',      // 组件内部用这个区分图片/视频
                'uploadLimit' => $limit,      // 上传数量限制
                'initialFiles' => $value,      // 初始值（兼容以前）
                'div_width' => $width,
                'div_height' => $height,
            ]);
    }

    /**
     * Cascader 级联选择器
     *
     * @param string $field
     * @param string $title
     * @param mixed $value
     * @param array $options 级联数据 options（ElementUI Cascader 的 options 结构）
     *
     * 说明：
     * - type 用 form-create 对 element-ui 的 cascader：'cascader'
     * - options 放在 rule.options
     * - 其它属性走 props（比如 props/clearable/filterable/show-all-levels）
     */
    public static function cascader(string $field, string $title, $value = null, array $options = []): FormItem
    {
        $item = FormItem::create('cascader')
            ->field($field)
            ->title($title)
            ->value($value)
            ->props([
                'clearable' => true,
                'filterable' => true,
                'showAllLevels' => true,
            ]);

        if (!empty($options)) {
            $item->cascaderOptions($options); // ✅ 走 props.options
        }

        return $item;
    }


}
