<template>
  <div class="page-card module-panel page-fill">
    <div class="module-header">
      <div>
        <h1 class="page-title">项目环境</h1>
        <p class="page-desc">
          为每个项目维护测试、生产等环境配置，包含服务器连接、部署路径和备份策略。
        </p>
      </div>
      <el-button type="primary" @click="openForm()">新增环境</el-button>
    </div>

    <el-form :model="searchForm" inline class="search-form">
      <el-form-item label="关键字">
        <el-input
          v-model="searchForm.keyword"
          clearable
          placeholder="搜索项目、环境、主机"
        />
      </el-form-item>
      <el-form-item>
        <el-button type="primary" @click="handleSearch">搜索</el-button>
        <el-button @click="resetSearch">重置</el-button>
      </el-form-item>
    </el-form>

    <div class="table-area">
      <base-table-grid
        v-model:options="gridOptions"
        @page-change="handlePageChange"
      >
        <template #deployType="{ row }">
          <el-tag type="info">
            {{ deployTypeText(row.deploy_type) }}
          </el-tag>
        </template>

        <template #status="{ row }">
          <el-tag :type="Number(row.status) === 1 ? 'success' : 'danger'">
            {{ Number(row.status) === 1 ? "启用" : "禁用" }}
          </el-tag>
        </template>

        <template #autoRelease="{ row }">
          <el-tag :type="Number(row.auto_release) === 1 ? 'success' : 'info'">
            {{ Number(row.auto_release) === 1 ? "自动" : "手动" }}
          </el-tag>
        </template>

        <template #actions="{ row }">
          <el-button link type="primary" @click="openForm(row.id)"
            >编辑</el-button
          >
          <el-button link type="danger" @click="handleDelete(row.id)"
            >删除</el-button
          >
        </template>
      </base-table-grid>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive } from "vue";
import { ElMessage, ElMessageBox } from "element-plus";
import BaseTableGrid from "@/components/base_table_grid.vue";
import modalForm from "@/utils/modal-form";
import {
  deleteDeployProjectEnv,
  getDeployProjectEnvList,
} from "@/api/deploy/deployProjectEnv";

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
    maxHeight: 520,
    minHeight: 320,
  },
  columns: [
    { prop: "id", label: "ID", width: 90 },
    { prop: "project_name", label: "项目名称", minWidth: 160 },
    { prop: "project_key", label: "项目 Key", minWidth: 220 },
    { prop: "env_key", label: "环境标识", minWidth: 120 },
    { prop: "env_name", label: "环境名称", minWidth: 140 },
    { prop: "deploy_type", label: "部署方式", width: 120, slot: "deployType" },
    { prop: "server_host", label: "服务器", minWidth: 160 },
    { prop: "server_port", label: "端口", width: 90 },
    { prop: "server_user", label: "账号", minWidth: 120 },
    { prop: "deploy_path", label: "部署路径", minWidth: 220 },
    { prop: "backup_path", label: "备份路径", minWidth: 220 },
    { prop: "backup_keep_count", label: "备份数", width: 90 },
    { prop: "pre_deploy_command", label: "部署前命令", minWidth: 180 },
    { prop: "post_deploy_command", label: "部署后命令", minWidth: 180 },
    {
      prop: "auto_release",
      label: "发布方式",
      width: 100,
      slot: "autoRelease",
    },
    { prop: "status", label: "状态", width: 100, slot: "status" },
    { prop: "remark", label: "备注", minWidth: 160 },
    { prop: "update_time", label: "更新时间", minWidth: 180 },
    {
      prop: "actions",
      label: "操作",
      width: 140,
      fixed: "right",
      slot: "actions",
    },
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

function deployTypeText(value) {
  const map = {
    0: "SSH 密码",
    1: "SSH 证书",
    2: "FTP",
    3: "API",
  };
  return map[Number(value)] || String(value ?? "-");
}

async function loadData() {
  gridOptions.value.loading = true;
  try {
    const response = await getDeployProjectEnvList({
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
  modalForm(`/DeployProjectEnv/form/${id}`).then(() => {
    loadData();
  });
}

async function handleDelete(id) {
  await ElMessageBox.confirm("确认删除该环境配置吗？", "提示", {
    type: "warning",
  });
  await deleteDeployProjectEnv(id);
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
  min-width: 0;
  min-height: 420px;
  height: calc(100% - 92px);
}
</style>
