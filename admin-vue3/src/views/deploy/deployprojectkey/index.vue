<template>
  <div class="page-card module-panel page-fill">
    <div class="module-header">
      <div>
        <h1 class="page-title">项目密钥</h1>
        <p class="page-desc">为每个项目维护多把上传公钥，用于申请一次性 upload token。</p>
      </div>
      <el-button type="primary" @click="openForm()">新增密钥</el-button>
    </div>

    <el-form :model="searchForm" inline class="search-form">
      <el-form-item label="关键字">
        <el-input v-model="searchForm.keyword" clearable placeholder="项目、密钥名称、指纹" />
      </el-form-item>
      <el-form-item>
        <el-button type="primary" @click="handleSearch">搜索</el-button>
        <el-button @click="resetSearch">重置</el-button>
      </el-form-item>
    </el-form>

    <div class="table-area">
      <base-table-grid v-model:options="gridOptions" @page-change="handlePageChange">
        <template #status="{ row }">
          <el-tag :type="Number(row.status) === 1 ? 'success' : 'danger'">
            {{ Number(row.status) === 1 ? "启用" : "禁用" }}
          </el-tag>
        </template>

        <template #actions="{ row }">
          <el-button link type="primary" @click="openForm(row.id)">编辑</el-button>
          <el-button link type="danger" @click="handleDelete(row.id)">删除</el-button>
        </template>
      </base-table-grid>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref } from "vue";
import { ElMessage, ElMessageBox } from "element-plus";
import BaseTableGrid from "@/components/base_table_grid.vue";
import modalForm from "@/utils/modal-form";
import { deleteDeployProjectKey, getDeployProjectKeyList } from "@/api/deploy/deployProjectKey";

const createDefaultSearchForm = () => ({
  page: 1,
  limit: 20,
  keyword: "",
});

const searchForm = reactive(createDefaultSearchForm());
const gridOptions = ref({
  loading: false,
  autoLoad: false,
  queryOnChange: false,
  toolbar: {
    refresh: false,
    export: false,
  },
  table: {
    maxHeight: "100%",
    minHeight: "320px",
  },
  columns: [
    { prop: "id", label: "ID", width: 90 },
    { prop: "project_name", label: "项目名称", minWidth: 160 },
    { prop: "project_key", label: "项目 Key", minWidth: 220 },
    { prop: "key_name", label: "密钥名称", minWidth: 160 },
    { prop: "fingerprint", label: "指纹", minWidth: 260 },
    { prop: "last_used_at", label: "最近使用", minWidth: 160 },
    { prop: "status", label: "状态", width: 100, slot: "status" },
    { prop: "remark", label: "备注", minWidth: 180 },
    { prop: "actions", label: "操作", width: 140, fixed: "right", slot: "actions" },
  ],
  data: [],
  pagination: {
    enabled: true,
    page: 1,
    pageSize: 20,
    total: 0,
    pageSizes: [10, 20, 50, 100],
  },
});

async function loadData() {
  gridOptions.value.loading = true;
  try {
    const response = await getDeployProjectKeyList({
      page: searchForm.page,
      limit: searchForm.limit,
      keyword: searchForm.keyword,
    });
    const list = Array.isArray(response.data?.list) ? response.data.list : [];
    const total = Number(response.data?.total || 0);

    gridOptions.value = {
      ...gridOptions.value,
      loading: false,
      data: list,
      pagination: {
        ...gridOptions.value.pagination,
        page: searchForm.page,
        pageSize: searchForm.limit,
        total,
      },
    };
  } finally {
    gridOptions.value.loading = false;
  }
}

function handleSearch() {
  searchForm.page = 1;
  loadData();
}

function resetSearch() {
  Object.assign(searchForm, createDefaultSearchForm());
  loadData();
}

function handlePageChange({ page, pageSize }) {
  searchForm.page = page;
  searchForm.limit = pageSize;
  loadData();
}

function openForm(id = 0) {
  modalForm(`/DeployProjectKey/form/${id}`).then(() => {
    loadData();
  });
}

async function handleDelete(id) {
  await ElMessageBox.confirm("确认删除该项目密钥吗？", "提示", {
    type: "warning",
  });
  await deleteDeployProjectKey(id);
  ElMessage.success("删除成功");
  loadData();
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
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.table-area {
  height: calc(100% - 92px);
  min-height: 420px;
}
</style>
