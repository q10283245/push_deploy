<template>
  <div class="page-card module-panel page-fill">
    <div class="module-header">
      <div>
        <h1 class="page-title">回滚记录</h1>
        <p class="page-desc">保留每次回滚使用的备份文件、回滚前快照和执行结果，方便核查恢复过程。</p>
      </div>
      <el-button @click="loadData">刷新</el-button>
    </div>

    <el-form :model="searchForm" inline class="search-form">
      <el-form-item label="关键字">
        <el-input
          v-model="searchForm.keyword"
          clearable
          placeholder="搜索项目、环境、回滚文件"
        />
      </el-form-item>
      <el-form-item>
        <el-button type="primary" @click="handleSearch">搜索</el-button>
        <el-button @click="resetSearch">重置</el-button>
      </el-form-item>
    </el-form>

    <div class="table-area">
      <base-table-grid v-model:options="gridOptions" @page-change="handlePageChange">
        <template #status="{ row }">
          <el-tag :type="statusType(row.status)">
            {{ statusText(row.status) }}
          </el-tag>
        </template>

        <template #actions="{ row }">
          <el-button link type="danger" @click="handleDelete(row.id)">删除</el-button>
        </template>
      </base-table-grid>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive } from "vue";
import { ElMessage, ElMessageBox } from "element-plus";
import BaseTableGrid from "@/components/base_table_grid.vue";
import {
  deleteDeployRollbackLog,
  getDeployRollbackLogList,
} from "@/api/deploy/deployRollbackLog";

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
    { prop: "env_key", label: "环境", width: 120 },
    { prop: "rollback_file", label: "回滚文件", minWidth: 220 },
    { prop: "deploy_path", label: "部署路径", minWidth: 220 },
    { prop: "backup_before_rollback", label: "回滚前备份", minWidth: 220 },
    { prop: "status", label: "状态", width: 100, slot: "status" },
    { prop: "message", label: "结果消息", minWidth: 220 },
    { prop: "create_time", label: "创建时间", minWidth: 180 },
    { prop: "actions", label: "操作", width: 100, fixed: "right", slot: "actions" },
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

function statusText(status) {
  const map = {
    0: "处理中",
    1: "成功",
    2: "失败",
  };
  return map[Number(status)] || "未知";
}

function statusType(status) {
  const map = {
    0: "warning",
    1: "success",
    2: "danger",
  };
  return map[Number(status)] || "info";
}

async function loadData() {
  gridOptions.value.loading = true;
  try {
    const response = await getDeployRollbackLogList({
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

async function handleDelete(id) {
  await ElMessageBox.confirm("确认删除该回滚记录吗？", "提示", {
    type: "warning",
  });
  await deleteDeployRollbackLog(id);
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
