<template>
  <div class="page-card module-panel page-fill">
    <div class="module-header">
      <div>
        <h1 class="page-title">协议管理</h1>
        <p class="page-desc">这里用 Vue 3 版富文本编辑器验证真实业务场景。</p>
      </div>
      <el-button type="primary" @click="openCreateDialog">新增协议</el-button>
    </div>

    <div class="table-area">
      <el-table :data="rows" v-loading="loading" border height="100%">
        <el-table-column prop="id" label="ID" width="90" />
        <el-table-column prop="title" label="标题" min-width="240" />
        <el-table-column prop="type" label="类型" width="120">
          <template #default="{ row }">
            {{ Number(row.type) === 0 ? "富文本" : "文本" }}
          </template>
        </el-table-column>
        <el-table-column label="操作" width="120" fixed="right">
          <template #default="{ row }">
            <el-button link type="primary" @click="openEditDialog(row)"
              >编辑</el-button
            >
          </template>
        </el-table-column>
      </el-table>
    </div>

    <div class="pager-wrap">
      <el-pagination
        v-model:current-page="searchForm.page"
        v-model:page-size="searchForm.limit"
        :total="total"
        :page-sizes="[10, 20, 50]"
        layout="total, sizes, prev, pager, next"
        @current-change="loadData"
        @size-change="handleSizeChange"
      />
    </div>

    <el-dialog
      v-model="dialogVisible"
      :title="form.id ? '编辑协议' : '新增协议'"
      width="960px"
      fullscreen
      class="agreement-dialog"
      destroy-on-close
    >
      <div class="agreement-dialog-body">
        <el-form ref="formRef" :model="form" :rules="rules" label-width="90px">
          <el-form-item label="标题" prop="title">
            <el-input v-model="form.title" placeholder="请输入协议标题" />
          </el-form-item>
          <el-form-item label="类型">
            <el-radio-group v-model="form.type">
              <el-radio :label="0">富文本</el-radio>
              <el-radio :label="1">文本</el-radio>
            </el-radio-group>
          </el-form-item>
          <el-form-item label="内容" prop="content">
            <wang-editor
              v-if="Number(form.type) === 0"
              v-model="form.content"
              :height="460"
            />
            <el-input
              v-else
              v-model="form.content"
              type="textarea"
              :rows="18"
              placeholder="请输入协议内容"
            />
          </el-form-item>
        </el-form>
      </div>

      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="submitting" @click="handleSubmit"
          >保存</el-button
        >
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { defineAsyncComponent, reactive, ref } from "vue";
import { ElMessage } from "element-plus";
import { getPactList, savePact } from "@/api/system/admin";

const WangEditor = defineAsyncComponent(() =>
  import("@/components/wang-editor.vue")
);

const loading = ref(false);
const submitting = ref(false);
const dialogVisible = ref(false);
const formRef = ref();
const rows = ref([]);
const total = ref(0);

const searchForm = reactive({
  page: 1,
  limit: 20,
});

const createDefaultForm = () => ({
  id: 0,
  title: "",
  type: 0,
  content: "",
  status: 1,
});

const form = reactive(createDefaultForm());

const rules = {
  title: [{ required: true, message: "请输入标题", trigger: "blur" }],
  content: [{ required: true, message: "请输入内容", trigger: "blur" }],
};

async function loadData() {
  loading.value = true;
  try {
    const response = await getPactList(searchForm);
    rows.value = Array.isArray(response.data?.list)
      ? response.data.list
      : Array.isArray(response.data)
      ? response.data
      : [];
    total.value = Number(response.data?.total || rows.value.length || 0);
  } finally {
    loading.value = false;
  }
}

function resetForm(payload = {}) {
  Object.assign(form, createDefaultForm(), payload);
}

function openCreateDialog() {
  resetForm();
  dialogVisible.value = true;
}

function openEditDialog(row) {
  resetForm(JSON.parse(JSON.stringify(row)));
  dialogVisible.value = true;
}

function handleSizeChange() {
  searchForm.page = 1;
  loadData();
}

async function handleSubmit() {
  const valid = await formRef.value?.validate().catch(() => false);
  if (!valid) {
    return;
  }

  submitting.value = true;
  try {
    const response = await savePact({ ...form });
    ElMessage.success(response.msg || "保存成功");
    dialogVisible.value = false;
    await loadData();
  } finally {
    submitting.value = false;
  }
}

loadData();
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

.pager-wrap {
  margin-top: 18px;
  display: flex;
  justify-content: flex-end;
}

:deep(.agreement-dialog .el-dialog__body) {
  padding: 0 24px;
}

:deep(.agreement-dialog .el-dialog__footer) {
  padding: 16px 24px 24px;
}

.agreement-dialog-body {
  height: calc(100vh - 180px);
  overflow: auto;
  padding: 8px 0 24px;
}
</style>
