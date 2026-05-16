<template>
  <div class="page-card module-panel">
    <div class="module-header">
      <div>
        <h1 class="page-title">{{ pageTitle }}</h1>
        <p class="page-desc">直接使用后端返回的 form-create schema 渲染快速表单。</p>
      </div>
      <el-button @click="loadSchema">刷新</el-button>
    </div>

    <div v-loading="loading">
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
      <el-empty v-else description="当前表单暂无可渲染内容" />
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from "vue";
import { useRoute } from "vue-router";
import FormCreateRenderer from "@/components/form-create-renderer.vue";
import { getConfigGroupForm } from "@/api/config";

const route = useRoute();
const loading = ref(false);
const schema = ref(null);
const rendererRef = ref();
const submitting = ref(false);

const formId = computed(() => Number(route.params.id || route.query.id || 0));
const pageTitle = computed(() => schema.value?.title || route.meta?.title || "快速表单");

async function loadSchema() {
  loading.value = true;
  try {
    const response = await getConfigGroupForm(formId.value, route.query || {});
    schema.value = response.data || null;
  } finally {
    loading.value = false;
  }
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
    loadSchema();
  },
  { immediate: true }
);
</script>

<style scoped>
.module-panel {
  padding: 24px;
}

.module-header {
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
