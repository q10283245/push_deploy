<?php
// app/common/form/FormItem.php

namespace app\common\form;

use think\console\output\formatter\Style;

/**
 * 单个表单项封装（链式调用）
 */
class FormItem
{
    /**
     * 最终要返回给前端的 rule 数组
     * @var array
     */
    protected array $data = [];

    /**
     * 支持直接传初始数组（兼容旧写法：new FormItem([...])）
     */
    public function __construct(array $data = [])
    {
        $this->data = $data;
    }

    /**
     * cascader 的 props.props（注意：element-ui cascader 的 props 是一个对象，常用：value/label/children/emitPath/multiple/checkStrictly）
     */
    public function cascaderProps(array $props): self
    {
        $current = $this->data['props']['props'] ?? [];
        $this->data['props']['props'] = array_merge($current, $props);
        return $this;
    }

    /**
     * 是否多选
     */
    public function cascaderMultiple(bool $multiple = true): self
    {
        return $this->cascaderProps(['multiple' => $multiple]);
    }

    /**
     * 是否返回完整路径（emitPath=true 返回 [1,2,3]；false 返回最后一级 3）
     */
    public function cascaderEmitPath(bool $emitPath = true): self
    {
        return $this->cascaderProps(['emitPath' => $emitPath]);
    }

    /**
     * 联动：当前字段变化 -> 拉取接口 -> 更新目标字段 options/value
     *
     * @param string $targetField 目标字段名，比如 store_id
     * @param string $url 拉取 options 的接口，比如 /admin/store/options
     * @param array $map 可选：字段映射 ['label'=>'name','value'=>'id']
     * @param array $extra 可选：额外参数、清空逻辑等
     *
     * $extra 支持：
     * - param: string 默认 'id'，表示接口参数名（一般用当前 field 作为参数名更合理）
     * - method: 'get'|'post' 默认 'get'
     * - clearValueOnChange: bool 默认 true
     * - emptyText: string 默认 '请先选择...'
     * - initFetch: bool 默认 false（编辑回填时是否根据当前 value 自动拉一次）
     */
    public function linkage(string $targetField, string $url, array $map = [], array $extra = []): self
    {
        $this->data['linkage'] = [
            'target' => $targetField,
            'url' => $url,
            'map' => array_merge(['label' => 'label', 'value' => 'value'], $map),
            'extra' => array_merge([
                'method' => 'get',
                'param' => $this->data['field'] ?? 'id', // 默认用当前字段名做参数名
                'clearValueOnChange' => true,
                'emptyText' => '',
                'initFetch' => false,
            ], $extra),
        ];
        return $this;
    }


    /**
     * 父子是否严格（true 允许选择任意一级）
     */
    public function cascaderCheckStrictly(bool $strict = true): self
    {
        return $this->cascaderProps(['checkStrictly' => $strict]);
    }

    /**
     * 动态加载（懒加载）—— 这里仅负责透传 props，具体 lazyLoad 函数前端需要配合
     */
    public function cascaderLazy(bool $lazy = true): self
    {
        return $this->cascaderProps(['lazy' => $lazy]);
    }

    /**
     * 自定义字段映射（value/label/children）
     */
    public function cascaderMap(string $value = 'value', string $label = 'label', string $children = 'children'): self
    {
        return $this->cascaderProps([
            'value' => $value,
            'label' => $label,
            'children' => $children,
        ]);
    }


    /**
     * ✅ 新增：工厂方法，类似 CRMEB 的 create('input')
     */
    public static function create(string $type): self
    {
        $item = new self();
        $item->data['type'] = $type;
        return $item;
    }

    /**
     * ✅ 新增：设置字段名（field）
     */
    public function field(string $field): self
    {
        $this->data['field'] = $field;
        return $this;
    }

    /**
     * ✅ 新增：设置标题（title）
     */
    public function title(string $title): self
    {
        $this->data['title'] = $title;
        return $this;
    }

    /**
     * 设置默认值
     */
    public function value($value): self
    {
        $this->data['value'] = $value;
        return $this;
    }

    /**
     * 追加 props（传给组件的属性）
     */
    public function props(array $props): self
    {
        $this->data['props'] = array_merge($this->data['props'] ?? [], $props);
        return $this;
    }

    /**
     * 快捷 placeholder
     */
    public function placeholder(string $text): self
    {
        return $this->props(['placeholder' => $text]);
    }

    /**
     * 设置 options（select / radio 等）
     */
    public function options(array $options): self
    {
        $this->data['options'] = $options;
        return $this;
    }

    /**
     * icon（主要用于 frame / 上传 等）
     */
    public function icon(string $icon): self
    {
        $this->data['props'] = array_merge($this->data['props'] ?? [], [
            'icon' => $icon,
        ]);
        return $this;
    }

    /**
     * 宽度（一般给 frame / 自定义组件 用）
     */
    public function width(string $width): self
    {
        $this->data['props'] = array_merge($this->data['props'] ?? [], [
            'width' => $width,
        ]);
        return $this;
    }

    /**
     * 高度（一般给 frame / 自定义组件 用）
     */
    public function height(string $height): self
    {
        $this->data['props'] = array_merge($this->data['props'] ?? [], [
            'height' => $height,
        ]);
        return $this;
    }

    /**
     * 设置列宽（用于多列表单布局）
     * 使用 form-create 官方 col 配置：col => ['span' => 12]
     */
    public function col(int $span): self
    {
        // 24 栅格系统，12 = 一半，8 = 三分之一，6 = 四分之一...
        $this->data['col'] = ['span' => $span];

        return $this;
    }

    /**
     * 追加校验规则
     */
    public function validate(array $rules): self
    {
        $this->data['validate'] = array_merge($this->data['validate'] ?? [], $rules);
        return $this;
    }

    /**
     * 是否禁用 默认禁用
     * @param bool $disabled //true
     * @return $this
     */
    public function disabled(bool $disabled = true): self
    {
        $this->data['disabled'] = $disabled;
        return $this;
    }

    /**
     * 快捷必填
     */
    public function required(bool $bool = true, string $message = null, string $trigger = 'blur'): self
    {
        $msg = $message ?: ($this->data['title'] ?? '该字段') . '不能为空';
        $rule = [
            'required' => $bool,
            'message' => $msg,
            'trigger' => $trigger,
        ];
        return $this->validate([$rule]);
    }

    /**
     * 条件渲染：当当前字段的值为 $value 时，显示一组子字段
     * 对应 form-create 的 control 语法：
     * control: [ ['value' => xxx, 'rule' => [ ...子表单规则... ]] ]
     *
     * 示例：
     * FormBuilder::switch('is_open','开启',$info['is_open'] ?? 0)
     *     ->when(1, [
     *         FormBuilder::input('open_text','显示文本'),
     *         FormBuilder::uploadImage('open_img','显示图片'),
     *     ]);
     */
    public function when($value, array $rules): self
    {
        $controlRules = [];
        foreach ($rules as $rule) {
            if ($rule instanceof self) {
                $controlRules[] = $rule->toArray();
            } else {
                $controlRules[] = $rule;
            }
        }

        $this->data['control'][] = [
            'value' => $value,
            'rule' => $controlRules,
        ];

        return $this;
    }

    /**
     * whenIn：当值在给定集合内时显示
     * @param array $values
     * @param array $rules
     */
    public function whenIn(array $values, array $rules): self
    {
        foreach ($values as $v) {
            $this->when($v, $rules);
        }
        return $this;
    }

    /**
     * whenNot：当值 != $value 时显示
     *
     * ⚠️ 注意：需要能推导“所有可能值”，优先从 options 推导；
     * 对 switch，会从 props 的 activeValue/inactiveValue 推导；
     * 如果推导不到，会抛异常（避免你以为生效其实没生效）。
     *
     * @param mixed $value
     * @param array $rules
     */
    public function whenNot($value, array $rules): self
    {
        $all = $this->inferAllPossibleValues();
        $values = array_values(array_diff($all, [$value]));
        return $this->whenIn($values, $rules);
    }

    /**
     * whenNotIn：当值不在集合内时显示
     */
    public function whenNotIn(array $notInValues, array $rules): self
    {
        $all = $this->inferAllPossibleValues();
        $values = array_values(array_diff($all, $notInValues));
        return $this->whenIn($values, $rules);
    }

    /**
     * whenTruthy：常用语义糖（对 switch/单选更直观）
     * - 对 switch：相当于 when(activeValue)
     * - 否则：默认 when(1)
     */
    public function whenTruthy(array $rules): self
    {
        $type = strtolower((string)($this->data['type'] ?? ''));
        if ($type === 'switch') {
            $active = $this->data['props']['activeValue'] ?? 1;
            return $this->when($active, $rules);
        }
        return $this->when(1, $rules);
    }

    /**
     * whenFalsy：常用语义糖
     * - 对 switch：相当于 when(inactiveValue)
     * - 否则：默认 when(0)
     */
    public function whenFalsy(array $rules): self
    {
        $type = strtolower((string)($this->data['type'] ?? ''));
        if ($type === 'switch') {
            $inactive = $this->data['props']['inactiveValue'] ?? 0;
            return $this->when($inactive, $rules);
        }
        return $this->when(0, $rules);
    }

    /**
     * 推导“所有可能值”（给 whenNot / whenNotIn 用）
     *
     * 规则：
     *  1) 优先 options
     *  2) switch 用 activeValue/inactiveValue
     *  3) 推导不到就抛异常（让你开发期立刻发现问题）
     */
    protected function inferAllPossibleValues(): array
    {
        // 1) select/radio 等：从 options 推导
        if (!empty($this->data['options']) && is_array($this->data['options'])) {
            $vals = [];
            foreach ($this->data['options'] as $opt) {
                if (is_array($opt) && array_key_exists('value', $opt)) {
                    $vals[] = $opt['value'];
                }
            }
            $vals = array_values(array_unique($vals));
            if (!empty($vals)) return $vals;
        }

        // 2) switch：从 props 推导
        $type = strtolower((string)($this->data['type'] ?? ''));
        if ($type === 'switch') {
            $active = $this->data['props']['activeValue'] ?? 1;
            $inactive = $this->data['props']['inactiveValue'] ?? 0;
            return [$inactive, $active];
        }

        throw new \RuntimeException("whenNot/whenNotIn 需要 options 或 switch 的 active/inactiveValue 才能推导全部取值");
    }

    /**
     * 导出为数组（给 FormBuilder::make 使用）
     */
    public function toArray(): array
    {
        return $this->data;
    }

    /**
     * ✅ 新增：动态方法 ->limit(5)、->maxLength(9) 之类的自动进 props
     * 例如：$item->limit(5) => props['limit'] = 5
     */
    public function __call(string $name, array $arguments): self
    {
        $value = $arguments[0] ?? true;

        $this->data['props'] = array_merge($this->data['props'] ?? [], [
            $name => $value,
        ]);

        return $this;
    }

    /**
     * 转为级联列表使用的 options
     * @param array $options
     * @return $this
     */
    public function cascaderOptions(array $options): self
    {
        $this->data['props'] = array_merge($this->data['props'] ?? [], [
            'options' => $options,
        ]);
        return $this;
    }


    /**
     * 在表单项后/下方显示一段说明（使用 form-create 的 suffix）
     * @param string $html 支持 HTML（你已经在用 innerHTML）
     * @param array $style 自定义 style，方便你写样式
     */
    public function tip(
        string $html,
        array  $style = [
            'color' => '#ccc',
            'font-size' => '12px',
        ]): self
    {
        $this->data['suffix'] = [
            'type' => 'div',
            'style' => $style,
//            'class' => $class,
            'domProps' => [
                'innerHTML' => $html,
            ],
        ];
        return $this;
    }
}
