<template>
  <div class="page-card module-panel page-fill">
    <div class="module-header">
      <div>
        <h1 class="page-title">发布记录</h1>
        <p class="page-desc">展示每次发布包上传后的结果、部署目录、备份文件和执行状态。</p>
      </div>
      <el-button @click="loadData">刷新</el-button>
    </div>

    <el-form :model="searchForm" inline class="search-form">
      <el-form-item label="关键字">
        <el-input
          v-model="searchForm.keyword"
          clearable
          placeholder="搜索项目、环境、文件名"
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
          <el-button
            link
            type="success"
            :loading="deployingIds.includes(row.id)"
            :disabled="deployingIds.includes(row.id)"
            @click="handleDeploy(row.id)"
          >
            {{ Number(row.status) === 1 ? "重新部署" : "部署" }}
          </el-button>
          <el-button link type="primary" @click="showDeployLog(row)">日志</el-button>
          <el-button link type="danger" @click="handleDelete(row.id)">删除</el-button>
        </template>
      </base-table-grid>
    </div>

    <el-dialog
      v-model="logDialog.visible"
      title="部署日志"
      width="760px"
      append-to-body
      destroy-on-close
    >
      <div class="deploy-log-meta">
        <span>项目：{{ logDialog.projectName || logDialog.projectKey }}</span>
        <span>环境：{{ logDialog.envKey }}</span>
      </div>
      <pre class="deploy-log-content">{{ logDialog.log || "暂无部署日志" }}</pre>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive } from "vue";
import { ElMessage, ElMessageBox } from "element-plus";
import BaseTableGrid from "@/components/base_table_grid.vue";
import {
  deleteDeployReleaseLog,
  deployReleaseLog,
  getDeployReleaseLogList,
} from "@/api/deploy/deployReleaseLog";

const createDefaultSearchForm = () => ({
  page: 1,
  limit: 20,
  keyword: "",
});

const searchForm = reactive(createDefaultSearchForm());
const logDialog = reactive({
  visible: false,
  projectName: "",
  projectKey: "",
  envKey: "",
  log: "",
});
const deployingIds = ref([]);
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
    { prop: "upload_file", label: "上传文件", minWidth: 220 },
    { prop: "upload_path", label: "上传路径", minWidth: 220 },
    { prop: "deploy_path", label: "部署路径", minWidth: 220 },
    { prop: "backup_file", label: "备份文件", minWidth: 220 },
    { prop: "status", label: "状态", width: 100, slot: "status" },
    { prop: "message", label: "结果消息", minWidth: 220 },
    { prop: "deploy_start_time", label: "部署开始", minWidth: 180 },
    { prop: "deploy_end_time", label: "部署结束", minWidth: 180 },
    { prop: "create_time", label: "创建时间", minWidth: 180 },
    { prop: "actions", label: "操作", width: 160, fixed: "right", slot: "actions" },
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
    const response = await getDeployReleaseLogList({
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
  await ElMessageBox.confirm("确认删除该发布记录吗？", "提示", {
    type: "warning",
  });
  await deleteDeployReleaseLog(id);
  ElMessage.success("删除成功");
  loadData();
}

async function handleDeploy(id) {
  await ElMessageBox.confirm("确认现在部署该发布包吗？", "提示", {
    type: "warning",
  });
  if (deployingIds.value.includes(id)) {
    return;
  }
  deployingIds.value = [...deployingIds.value, id];
  try {
    const response = await deployReleaseLog(id);
    ElMessage.success("部署完成");
    await loadData();
    if (response?.data?.release_log_id && Number(response.data.release_log_id) !== Number(id)) {
      ElMessage.info(`已生成新的发布流水 #${response.data.release_log_id}`);
    }
  } finally {
    deployingIds.value = deployingIds.value.filter((item) => item !== id);
  }
}

function showDeployLog(row) {
  logDialog.projectName = String(row.project_name || "");
  logDialog.projectKey = String(row.project_key || "");
  logDialog.envKey = String(row.env_key || "");
  logDialog.log = String(row.deploy_log || "");
  logDialog.visible = true;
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

.deploy-log-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-bottom: 12px;
  color: var(--el-text-color-secondary);
}

.deploy-log-content {
  max-height: 520px;
  overflow: auto;
  padding: 14px;
  border-radius: 10px;
  background: var(--el-fill-color-light);
  color: var(--el-text-color-primary);
  white-space: pre-wrap;
  word-break: break-word;
}
</style>
