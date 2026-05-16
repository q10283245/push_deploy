<template>
  <div v-if="normalizedSchema" class="form-create-renderer">
    <el-tabs
      v-if="hasTabs"
      v-model="activeTab"
      type="card"
      class="fc-renderer-tabs"
    >
      <el-tab-pane
        v-for="tab in normalizedSchema.tabs"
        :key="tab.name"
        :name="tab.name"
        :label="tab.label"
      >
        <div v-if="tab.desc" class="fc-tab-desc">{{ tab.desc }}</div>
        <form-create
          :rule="tab.rules || []"
          :option="formOption"
          :api="tabApis[tab.name]"
          @update:api="setTabApi(tab.name, $event)"
          @change="handleTabChange(tab.name)"
          @submit="handleSubmit"
        />
      </el-tab-pane>
    </el-tabs>

    <form-create
      v-else
      v-model:api="singleApi"
      :rule="normalizedSchema.rules || []"
      :option="formOption"
      @change="handleSingleChange"
      @submit="handleSubmit"
    />
  </div>
</template>

<script setup>
import { computed, nextTick, ref, watch } from "vue";
import { ElMessage } from "element-plus";
import request from "@/api/request";
import { normalizeFormSchema } from "@/utils/form-schema";

const props = defineProps({
  schema: {
    type: Object,
    default: () => null,
  },
  submitText: {
    type: String,
    default: "",
  },
  resetText: {
    type: String,
    default: "",
  },
  hideDefaultActions: {
    type: Boolean,
    default: false,
  },
  formData: {
    type: Object,
    default: () => ({}),
  },
});

const emit = defineEmits(["submitted"]);

const singleApi = ref();
const tabApis = ref({});
const activeTab = ref("");

const normalizedSchema = computed(() =>
  props.schema
    ? normalizeFormSchema(props.schema, {
        formData: props.formData,
        hideDefaultButtons: props.hideDefaultActions,
      })
    : null
);
const hasTabs = computed(() => Array.isArray(normalizedSchema.value?.tabs) && normalizedSchema.value.tabs.length > 0);

const formOption = computed(() => {
  const config = normalizedSchema.value?.config || {};
  const submitBtn = {
    show: !props.hideDefaultActions,
    innerText: props.submitText || config?.submitBtn?.innerText || "保存配置",
    ...(config.submitBtn || {}),
  };
  const resetBtn = {
    show: !props.hideDefaultActions,
    innerText: props.resetText || config?.resetBtn?.innerText || "重置",
    ...(config.resetBtn || {}),
  };

  return {
    ...config,
    submitBtn,
    resetBtn,
  };
});

watch(
  normalizedSchema,
  (schema) => {
    if (Array.isArray(schema?.tabs) && schema.tabs.length > 0) {
      activeTab.value = schema.tabs[0]?.name || "tab_1";
      tabApis.value = {};
    } else {
      activeTab.value = "";
      nextTick(() => applySingleVisibility());
    }
  },
  { immediate: true }
);

function setTabApi(name, api) {
  tabApis.value = {
    ...tabApis.value,
    [name]: api,
  };
  nextTick(() => applyTabVisibility(name, api));
}

function evaluateVisibleOn(condition, formData = {}) {
  if (!condition?.enabled) {
    return true;
  }

  const fieldValue = formData?.[condition.field];
  const targetValue = condition.value;
  const op = String(condition.op || "eq").toLowerCase();

  switch (op) {
    case "neq":
    case "!=":
    case "<>":
      return String(fieldValue ?? "") !== String(targetValue ?? "");
    case "in":
      try {
        const list = Array.isArray(targetValue) ? targetValue : JSON.parse(targetValue || "[]");
        return list.map((item) => String(item)).includes(String(fieldValue ?? ""));
      } catch {
        return false;
      }
    case "not_in":
      try {
        const list = Array.isArray(targetValue) ? targetValue : JSON.parse(targetValue || "[]");
        return !list.map((item) => String(item)).includes(String(fieldValue ?? ""));
      } catch {
        return true;
      }
    case "eq":
    default:
      return String(fieldValue ?? "") === String(targetValue ?? "");
  }
}

function applyRuleVisibility(api, rules = []) {
  if (!api || !Array.isArray(rules) || rules.length === 0) {
    return;
  }

  const formData = api.formData ? api.formData() : {};
  rules.forEach((rule) => {
    if (!rule?.field || !rule.__visibleOn) {
      return;
    }
    api.hidden(!evaluateVisibleOn(rule.__visibleOn, formData), rule.field);
  });
}

function applySingleVisibility() {
  applyRuleVisibility(singleApi.value, normalizedSchema.value?.rules || []);
}

function applyTabVisibility(name, api) {
  const tab = (normalizedSchema.value?.tabs || []).find((item) => item.name === name);
  applyRuleVisibility(api, tab?.rules || []);
}

function handleSingleChange() {
  applySingleVisibility();
}

function handleTabChange(name) {
  applyTabVisibility(name, tabApis.value[name]);
}

watch(singleApi, () => {
  nextTick(() => applySingleVisibility());
});

async function handleSubmit(formData) {
  const action = normalizedSchema.value?.action;
  const method = String(normalizedSchema.value?.method || "POST").toLowerCase();
  const transformSubmit = normalizedSchema.value?.transformSubmit;
  if (!action) {
    ElMessage.error("表单提交地址缺失");
    return false;
  }

  try {
    const submitData = typeof transformSubmit === "function" ? await transformSubmit(formData) : formData;
    const response = await request({
      url: action,
      method,
      data: submitData,
    });
    ElMessage.success(response.msg || "保存成功");
    emit("submitted", submitData, response);
    return true;
  } catch (error) {
    ElMessage.error(error?.msg || error?.message || "保存失败");
    return false;
  }
}

async function submitSingle() {
  if (!singleApi.value) {
    return false;
  }

  return singleApi.value.submit((formData) => handleSubmit(formData), () => false);
}

async function submitTabs() {
  const tabNames = (normalizedSchema.value?.tabs || []).map((item) => item.name).filter(Boolean);
  const mergedData = {};

  for (const name of tabNames) {
    const api = tabApis.value[name];
    if (!api) {
      continue;
    }

    const currentData = await new Promise((resolve, reject) => {
      api.submit((formData) => resolve(formData || {}), () => reject(new Error("表单校验失败")));
    });
    Object.assign(mergedData, currentData);
  }

  return handleSubmit(mergedData);
}

function getSingleData() {
  if (singleApi.value?.formData) {
    return singleApi.value.formData();
  }
  return normalizedSchema.value?.config?.formData || {};
}

function getTabsData() {
  const mergedData = {};
  for (const name of Object.keys(tabApis.value)) {
    const api = tabApis.value[name];
    if (api?.formData) {
      Object.assign(mergedData, api.formData());
    }
  }
  return mergedData;
}

function getFormData() {
  return hasTabs.value ? getTabsData() : getSingleData();
}

function resetSingle() {
  if (singleApi.value?.resetFields) {
    singleApi.value.resetFields();
  }
}

function resetTabs() {
  Object.values(tabApis.value).forEach((api) => {
    if (api?.resetFields) {
      api.resetFields();
    }
  });
}

async function submit() {
  if (hasTabs.value) {
    return submitTabs();
  }
  return submitSingle();
}

function reset() {
  if (hasTabs.value) {
    resetTabs();
    return;
  }
  resetSingle();
}

defineExpose({
  submit,
  reset,
  getFormData,
});
</script>

<style scoped>
.form-create-renderer {
  padding-top: 18px;
}

.fc-tab-desc {
  margin-bottom: 12px;
  color: var(--text-soft);
  font-size: 13px;
}

.form-create-renderer :deep(.el-form-item__content) {
  min-width: 0;
}

.form-create-renderer :deep(.fc-form-item .el-form-item__content) {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
}

.form-create-renderer :deep(.fc-form-item .el-form-item__content > .el-select),
.form-create-renderer :deep(.fc-form-item .el-form-item__content > .el-cascader),
.form-create-renderer :deep(.fc-form-item .el-form-item__content > .el-date-editor),
.form-create-renderer :deep(.fc-form-item .el-form-item__content > .el-time-picker) {
  width: 240px;
  max-width: 100%;
  align-self: flex-start;
}

.form-create-renderer :deep(.fc-form-item .el-select__wrapper),
.form-create-renderer :deep(.fc-form-item .el-select__wrapper.is-filterable),
.form-create-renderer :deep(.fc-form-item .el-cascader .el-input__wrapper),
.form-create-renderer :deep(.fc-form-item .el-date-editor .el-input__wrapper),
.form-create-renderer :deep(.fc-form-item .el-time-picker .el-input__wrapper),
.form-create-renderer :deep(.fc-form-item .el-select__selection),
.form-create-renderer :deep(.fc-form-item .el-cascader .el-input__inner),
.form-create-renderer :deep(.fc-form-item .el-date-editor .el-input__inner),
.form-create-renderer :deep(.fc-form-item .el-time-picker .el-input__inner) {
  cursor: pointer;
}

.form-create-renderer :deep(.el-form-item__description),
.form-create-renderer :deep(.fc-form-item .el-form-item__content > div[style*="fontSize"]),
.form-create-renderer :deep(.fc-form-item .el-form-item__content > div[style*="font-size"]),
.form-create-renderer :deep(.fc-form-item .el-form-item__content > .fc-suffix),
.form-create-renderer :deep(.fc-form-item .el-form-item__content > .fc-prefix) {
  width: 100%;
  margin-top: 6px;
  line-height: 1.6;
}
</style>
