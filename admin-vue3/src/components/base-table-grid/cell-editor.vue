<template>
  <el-input
    v-if="editorType === 'input'"
    :model-value="modelValue"
    v-bind="editorProps"
    @update:model-value="emit('update:modelValue', $event)"
    @blur="emit('commit')"
  />

  <el-input
    v-else-if="editorType === 'textarea'"
    :model-value="modelValue"
    type="textarea"
    v-bind="editorProps"
    @update:model-value="emit('update:modelValue', $event)"
    @blur="emit('commit')"
  />

  <el-input-number
    v-else-if="editorType === 'number'"
    :model-value="modelValue"
    v-bind="editorProps"
    @update:model-value="emit('update:modelValue', $event)"
    @change="emit('commit')"
  />

  <el-switch
    v-else-if="editorType === 'switch'"
    :model-value="modelValue"
    v-bind="editorProps"
    @update:model-value="emit('update:modelValue', $event)"
    @change="emit('commit')"
  />

  <el-select
    v-else-if="editorType === 'select'"
    :model-value="modelValue"
    v-bind="editorProps"
    @update:model-value="emit('update:modelValue', $event)"
    @change="emit('commit')"
  >
    <el-option
      v-for="option in normalizedOptions"
      :key="option.value"
      :label="option.label"
      :value="option.value"
      :disabled="option.disabled"
    />
  </el-select>

  <el-date-picker
    v-else-if="editorType === 'date'"
    :model-value="modelValue"
    v-bind="editorProps"
    @update:model-value="emit('update:modelValue', $event)"
    @change="emit('commit')"
  />

  <el-time-picker
    v-else-if="editorType === 'time'"
    :model-value="modelValue"
    v-bind="editorProps"
    @update:model-value="emit('update:modelValue', $event)"
    @change="emit('commit')"
  />

  <el-input
    v-else
    :model-value="modelValue"
    v-bind="editorProps"
    @update:model-value="emit('update:modelValue', $event)"
    @blur="emit('commit')"
  />
</template>

<script setup>
import { computed } from "vue";

const props = defineProps({
  column: {
    type: Object,
    required: true,
  },
  modelValue: {
    type: [String, Number, Boolean, Array, Object, Date, null],
    default: "",
  },
});

const emit = defineEmits(["update:modelValue", "commit"]);

const editorType = computed(() => {
  const type = String(props.column.editor || "input").toLowerCase();
  if (type === "input-number") return "number";
  if (type === "datepicker") return "date";
  if (type === "timepicker") return "time";
  return type;
});

const editorProps = computed(() => {
  const propsMap = props.column.editorProps || {};
  if (editorType.value === "select") {
    return {
      clearable: true,
      style: "width: 100%",
      ...propsMap,
    };
  }
  if (editorType.value === "date" || editorType.value === "time") {
    return {
      style: "width: 100%",
      ...propsMap,
    };
  }
  return propsMap;
});

const normalizedOptions = computed(() => {
  const options = props.column.editorOptions || [];
  const valueKey = props.column.editorValueKey || "value";
  const labelKey = props.column.editorLabelKey || "label";
  return options.map((item) => ({
    label: item?.[labelKey] ?? item?.label ?? item?.title ?? String(item),
    value: item?.[valueKey] ?? item?.value ?? item,
    disabled: Boolean(item?.disabled),
  }));
});
</script>
