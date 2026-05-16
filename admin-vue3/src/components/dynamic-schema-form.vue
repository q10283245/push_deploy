<template>
  <el-form
    ref="formRef"
    :model="formData"
    label-position="right"
    :label-width="labelWidth"
    class="schema-form"
  >
    <el-row :gutter="18">
      <el-col
        v-for="rule in visibleRules"
        :key="ruleKey(rule)"
        :span="getSpan(rule)"
      >
        <el-form-item
          v-if="!isHidden(rule)"
          :label="normalizeTitle(rule.title)"
          :prop="rule.field"
          :rules="mapRules(rule)"
        >
          <div class="field-body">
            <el-select
              v-if="rule.type === 'select'"
              v-model="formData[rule.field]"
              v-bind="getComponentProps(rule)"
            >
              <el-option
                v-for="option in rule.options || []"
                :key="String(option.value)"
                :label="option.label"
                :value="normalizeOptionValue(option.value)"
              />
            </el-select>

            <el-radio-group
              v-else-if="rule.type === 'radio'"
              v-model="formData[rule.field]"
              v-bind="getComponentProps(rule)"
            >
              <el-radio
                v-for="option in rule.options || []"
                :key="String(option.value)"
                :label="normalizeOptionValue(option.value)"
              >
                {{ option.label }}
              </el-radio>
            </el-radio-group>

            <el-checkbox-group
              v-else-if="rule.type === 'checkbox'"
              v-model="formData[rule.field]"
              v-bind="getComponentProps(rule)"
            >
              <el-checkbox
                v-for="option in rule.options || []"
                :key="String(option.value)"
                :label="normalizeOptionValue(option.value)"
              >
                {{ option.label }}
              </el-checkbox>
            </el-checkbox-group>

            <el-switch
              v-else-if="rule.type === 'switch'"
              v-model="formData[rule.field]"
              v-bind="getComponentProps(rule)"
            />

            <component
              :is="resolveComponent(rule)"
              v-else
              v-model="formData[rule.field]"
              v-bind="getComponentProps(rule)"
            />
            <div v-if="rule.info?.type === 'text'" class="field-tip" v-html="rule.info.text" />
            <div v-if="getSuffixHtml(rule)" class="field-tip" v-html="getSuffixHtml(rule)" />
          </div>
        </el-form-item>
      </el-col>
    </el-row>

    <div class="schema-actions">
      <el-button type="primary" :loading="submitting" @click="submit">保存配置</el-button>
      <el-button @click="resetToSchemaDefaults">重置</el-button>
    </div>
  </el-form>
</template>

<script setup>
import { computed, defineAsyncComponent, reactive, ref, watch } from "vue";
import {
  ElCascader,
  ElCheckboxGroup,
  ElColorPicker,
  ElDatePicker,
  ElInput,
  ElInputNumber,
  ElRadioGroup,
  ElSelect,
  ElSlider,
  ElSwitch,
  ElTimePicker,
} from "element-plus";
import { ElMessage } from "element-plus";
import request from "@/api/request";
import MediaUpload from "@/components/media-upload.vue";

const WangEditor = defineAsyncComponent(() => import("@/components/wang-editor.vue"));

const props = defineProps({
  schema: {
    type: Object,
    default: () => ({}),
  },
});

const emit = defineEmits(["submitted"]);

const formRef = ref();
const submitting = ref(false);
const formData = reactive({});

const labelWidth = computed(() => props.schema?.config?.form?.labelWidth || "120px");

watch(
  () => props.schema,
  (schema) => {
    const defaults = buildDefaultValues(schema?.rules || []);
    Object.keys(formData).forEach((key) => {
      delete formData[key];
    });
    Object.assign(formData, defaults);
  },
  { immediate: true, deep: true }
);

const visibleRules = computed(() => flattenVisibleRules(props.schema?.rules || [], formData));

function buildDefaultValues(rules, target = {}) {
  for (const rule of rules) {
    if (rule.field) {
      target[rule.field] = cloneValue(rule.value);
    }
    if (Array.isArray(rule.control)) {
      for (const control of rule.control) {
        buildDefaultValues(control.rule || [], target);
      }
    }
  }
  return target;
}

function flattenVisibleRules(rules, model) {
  const result = [];
  for (const rule of rules) {
    if (!isRuleVisible(rule, model)) {
      continue;
    }
    result.push(rule);
    if (Array.isArray(rule.control)) {
      const currentValue = model[rule.field];
      const controls = rule.control.filter((item) => String(item.value) === String(currentValue));
      for (const control of controls) {
        result.push(...flattenVisibleRules(control.rule || [], model));
      }
    }
  }
  return result;
}

function cloneValue(value) {
  if (Array.isArray(value)) {
    return JSON.parse(JSON.stringify(value));
  }
  if (value && typeof value === "object") {
    return JSON.parse(JSON.stringify(value));
  }
  return value ?? "";
}

function normalizeTitle(title = "") {
  return String(title).replace(/[：:]$/, "");
}

function getSpan(rule) {
  return Number(rule?.col?.span || 24);
}

function isHidden(rule) {
  return rule.type === "hidden";
}

function isRuleVisible(rule, model) {
  const visibleConfig = rule?.props?.visible_on || rule?.props?.visible_when;
  if (!visibleConfig || typeof visibleConfig !== "object") {
    return true;
  }

  const enabled = visibleConfig.enabled;
  if (enabled !== undefined && !Number(enabled)) {
    return true;
  }

  const field = visibleConfig.field;
  if (!field) {
    return true;
  }

  const op = String(visibleConfig.op || "eq").toLowerCase();
  const currentValue = model[field];
  const expectedValue = visibleConfig.value;

  if (op === "in" || op === "not_in") {
    const list = normalizeVisibleList(expectedValue);
    const matched = list.some((item) => compareVisibleValue(currentValue, item));
    return op === "in" ? matched : !matched;
  }

  if (op === "neq" || op === "!=" || op === "<>") {
    return !compareVisibleValue(currentValue, expectedValue);
  }

  return compareVisibleValue(currentValue, expectedValue);
}

function resolveComponent(rule) {
  if (rule.type === "textarea") return ElInput;
  if (rule.type === "input") return ElInput;
  if (rule.type === "select") return ElSelect;
  if (rule.type === "radio") return ElRadioGroup;
  if (rule.type === "checkbox") return ElCheckboxGroup;
  if (rule.type === "switch") return ElSwitch;
  if (rule.type === "MediaUpload") return MediaUpload;
  if (rule.type === "frame") return MediaUpload;
  if (rule.type === "image") return MediaUpload;
  if (rule.type === "WangEditor") return WangEditor;
  if (rule.type === "inputNumber" || rule.type === "number" || rule.props?.type === "number") {
    return ElInputNumber;
  }
  if (rule.type === "datePicker") return ElDatePicker;
  if (rule.type === "timePicker") return ElTimePicker;
  if (rule.type === "cascader") return ElCascader;
  if (rule.type === "slider") return ElSlider;
  if (rule.type === "colorPicker") return ElColorPicker;
  return ElInput;
}

function getComponentProps(rule) {
  const props = { ...(rule.props || {}) };

  if (rule.type === "textarea" || props.type === "textarea") {
    return {
      ...props,
      type: "textarea",
      rows: props.rows || 4,
      placeholder: props.placeholder || `请输入${normalizeTitle(rule.title)}`,
      disabled: Boolean(rule.disabled),
    };
  }

  if (rule.type === "select") {
    return {
      ...props,
      placeholder: props.placeholder || `请选择${normalizeTitle(rule.title)}`,
      disabled: Boolean(rule.disabled),
      class: "full-width",
    };
  }

  if (rule.type === "radio") {
    return {
      ...props,
      disabled: Boolean(rule.disabled),
    };
  }

  if (rule.type === "checkbox") {
    return {
      ...props,
      disabled: Boolean(rule.disabled),
    };
  }

  if (rule.type === "switch") {
    const [inactiveText, activeText] = getSwitchTexts(rule);
    return {
      activeValue: props.activeValue ?? 1,
      inactiveValue: props.inactiveValue ?? 0,
      activeText: props.activeText ?? activeText,
      inactiveText: props.inactiveText ?? inactiveText,
      disabled: Boolean(rule.disabled),
    };
  }

  if (rule.type === "MediaUpload") {
    return {
      ...props,
      disabled: Boolean(rule.disabled),
    };
  }

  if (rule.type === "frame") {
    return {
      ...props,
      fileType: props.type === "file" ? "file" : "image",
      uploadLimit: props.maxLength || 1,
      disabled: Boolean(rule.disabled),
    };
  }

  if (rule.type === "WangEditor") {
    return {
      ...props,
      height: Number(props.height || 400),
      placeholder: props.placeholder || `请输入${normalizeTitle(rule.title)}`,
      disabled: Boolean(rule.disabled),
    };
  }

  if (rule.type === "inputNumber" || rule.type === "number" || rule.props?.type === "number") {
    return {
      ...props,
      controlsPosition: "right",
      class: "full-width",
      disabled: Boolean(rule.disabled),
    };
  }

  if (
    rule.type === "datePicker" ||
    rule.type === "timePicker" ||
    rule.type === "cascader" ||
    rule.type === "slider" ||
    rule.type === "colorPicker"
  ) {
    return {
      ...props,
      class: "full-width",
      disabled: Boolean(rule.disabled),
    };
  }

  return {
    ...props,
    placeholder: props.placeholder || `请输入${normalizeTitle(rule.title)}`,
    disabled: Boolean(rule.disabled),
  };
}

function mapRules(rule) {
  return (rule.validate || []).map((item) => ({
    required: Boolean(item.required),
    message: item.message,
    trigger: item.trigger || "blur",
  }));
}

function ruleKey(rule) {
  return `${rule.field || rule.title}-${rule.type}`;
}

function getSuffixHtml(rule) {
  return rule?.suffix?.domProps?.innerHTML || "";
}

function normalizeOptionValue(value) {
  if (typeof value === "number" || typeof value === "boolean") {
    return value;
  }
  return String(value ?? "");
}

function normalizeVisibleList(value) {
  if (Array.isArray(value)) {
    return value;
  }
  if (typeof value === "string") {
    const text = value.trim();
    if (!text) {
      return [];
    }
    if (text.startsWith("[") && text.endsWith("]")) {
      try {
        const parsed = JSON.parse(text);
        return Array.isArray(parsed) ? parsed : [parsed];
      } catch {
        return [text];
      }
    }
    return text.split(",").map((item) => item.trim()).filter(Boolean);
  }
  return value === undefined || value === null ? [] : [value];
}

function compareVisibleValue(actual, expected) {
  return String(actual ?? "") === String(expected ?? "");
}

function getSwitchTexts(rule) {
  const options = Array.isArray(rule.options) ? rule.options : [];
  if (options.length >= 2) {
    return [String(options[0]?.label || ""), String(options[1]?.label || "")];
  }
  return ["", ""];
}

function resetToSchemaDefaults() {
  const defaults = buildDefaultValues(props.schema?.rules || []);
  Object.keys(formData).forEach((key) => {
    formData[key] = cloneValue(defaults[key]);
  });
}

async function submit() {
  const valid = await formRef.value?.validate().catch(() => false);
  if (!valid) {
    return;
  }

  submitting.value = true;
  try {
    const method = String(props.schema?.method || "POST").toLowerCase();
    const action = props.schema?.action;
    if (!action) {
      throw new Error("表单提交地址缺失");
    }

    const response = await request({
      url: action,
      method,
      data: { ...formData },
    });
    ElMessage.success(response.msg || "保存成功");
    emit("submitted", { ...formData });
  } finally {
    submitting.value = false;
  }
}
</script>

<style scoped>
.schema-form {
  padding-top: 18px;
}

.field-tip {
  display: block;
  width: 100%;
  margin-top: 6px;
  color: var(--text-soft);
  font-size: 12px;
  line-height: 1.6;
}

.field-body {
  width: 100%;
  display: flex;
  flex-direction: column;
  align-items: flex-start;
}

.schema-actions {
  display: flex;
  gap: 12px;
  padding-top: 16px;
}

.full-width {
  width: 100%;
}
</style>
