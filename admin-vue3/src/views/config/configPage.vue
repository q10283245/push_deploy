<template>
  <div class="page-card module-panel">
    <div class="config-header">
      <div>
        <h1 class="page-title">{{ pageTitle }}</h1>
        <p class="page-desc">按后端 scene 和 group_key 动态拉配置 schema，不再依赖 Vue 2 的 form-create。</p>
      </div>
      <el-button @click="loadAll">刷新</el-button>
    </div>

    <div v-loading="loading">
      <el-tabs v-if="showFirstTabs" v-model="currentTab" @tab-click="handleFirstTabChange">
        <el-tab-pane
          v-for="item in headerList"
          :key="item.id"
          :name="String(item.value)"
          :label="item.label"
        />
      </el-tabs>

      <el-tabs v-if="childTabs.length" v-model="currentChildId" @tab-click="loadSchema">
        <el-tab-pane
          v-for="item in childTabs"
          :key="item.id"
          :name="String(item.id)"
          :label="item.label"
        />
      </el-tabs>

      <template v-if="schema && schema.rules?.length">
        <form-create-renderer
          ref="rendererRef"
          :schema="schema"
          :hide-default-actions="true"
          @submitted="handleSubmitted"
        />
        <div class="form-actions">
          <el-button type="primary" :loading="submitting" @click="handleSubmit">保存配置</el-button>
          <el-button type="warning" plain :disabled="submitting" @click="handleReset">重置</el-button>
        </div>
      </template>
      <el-empty v-else description="当前分组暂无可渲染配置" />
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from "vue";
import { useRoute } from "vue-router";
import FormCreateRenderer from "@/components/form-create-renderer.vue";
import { getConfigForm, getConfigHeader } from "@/api/config";

const route = useRoute();
const loading = ref(false);
const headerList = ref([]);
const currentTab = ref("");
const currentChildId = ref("");
const schema = ref(null);
const rendererRef = ref();
const submitting = ref(false);

const pageTitle = computed(() => schema.value?.title || route.meta?.title || "配置中心");
const showFirstTabs = computed(() => headerList.value.length > 1);
const childTabs = computed(() => {
  const current = headerList.value.find((item) => String(item.value) === currentTab.value);
  return current?.children || [];
});

function getScene() {
  return route.meta?.groupKey || route.query.path || "";
}

async function loadHeaders() {
  const response = await getConfigHeader({ scene: getScene() });
  headerList.value = response.data?.config_tab || [];

  if (!headerList.value.length) {
    currentTab.value = "";
    currentChildId.value = "";
    return;
  }

  const first = headerList.value[0];
  currentTab.value = String(first.value);
  currentChildId.value = first.children?.length ? String(first.children[0].id) : String(first.id);
}

async function loadSchema() {
  const tabId = currentChildId.value || currentTab.value;
  if (!tabId) {
    schema.value = null;
    return;
  }

  const response = await getConfigForm({
    tab_id: Number(tabId),
    scene: getScene(),
  });

  schema.value = response.data || null;
}

async function loadAll() {
  loading.value = true;
  try {
    await loadHeaders();
    await loadSchema();
  } finally {
    loading.value = false;
  }
}

function handleFirstTabChange() {
  const current = headerList.value.find((item) => String(item.value) === currentTab.value);
  currentChildId.value = current?.children?.length ? String(current.children[0].id) : String(current?.id || "");
  loadSchema();
}

function handleSubmitted() {
  loadSchema();
}

async function handleSubmit() {
  if (!rendererRef.value?.submit || submitting.value) {
    return;
  }
  submitting.value = true;
  try {
    await rendererRef.value.submit();
  } finally {
    submitting.value = false;
  }
}

function handleReset() {
  if (submitting.value) {
    return;
  }
  rendererRef.value?.reset?.();
}

watch(
  () => route.fullPath,
  () => {
    loadAll();
  },
  { immediate: true }
);
</script>

<style scoped>
.module-panel {
  padding: 24px;
}

.config-header {
  margin-bottom: 18px;
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
}

.form-actions {
  display: flex;
  gap: 12px;
  padding-top: 20px;
  margin-top: 8px;
  border-top: 1px solid var(--line);
}
</style>
