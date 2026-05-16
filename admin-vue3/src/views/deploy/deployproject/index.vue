<template>
  <div class="page-card module-panel page-fill">
    <div class="module-header">
      <div>
        <h1 class="page-title">发布项目</h1>
        <p class="page-desc">维护项目标识、项目类型和启用状态，后续发布会依赖这里的项目主数据。</p>
      </div>
      <el-button type="primary" @click="openForm()">新增项目</el-button>
    </div>

    <el-form :model="searchForm" inline class="search-form">
      <el-form-item label="关键字">
        <el-input
          v-model="searchForm.keyword"
          clearable
          placeholder="搜索项目名称或项目标识"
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
          <el-tag :type="Number(row.status) === 1 ? 'success' : 'danger'">
            {{ Number(row.status) === 1 ? "启用" : "禁用" }}
          </el-tag>
        </template>

        <template #actions="{ row }">
          <el-button link type="success" @click="showInitCommand(row.id)">初始化命令</el-button>
          <el-button link type="primary" @click="openForm(row.id)">编辑</el-button>
          <el-button link type="danger" @click="handleDelete(row.id)">删除</el-button>
        </template>
      </base-table-grid>
    </div>

    <el-dialog
      v-model="initDialog.visible"
      title="初始化命令"
      width="760px"
      append-to-body
      destroy-on-close
    >
      <div class="init-dialog-body">
        <p class="init-dialog-desc">项目已准备好初始化命令，建议直接发给项目开发者执行。</p>
        <div class="init-meta-list">
          <div><strong>项目 Key：</strong>{{ initDialog.projectKey }}</div>
          <div><strong>Token 有效期：</strong>{{ initDialog.expireSeconds }} 秒</div>
        </div>

        <div class="init-command-block">
          <div class="init-command-header">
            <span>macOS / Linux</span>
            <el-button size="small" type="primary" @click="handleCopyInitCommand('unix')">
              复制命令
            </el-button>
          </div>
          <el-input
            :model-value="initDialog.unixCommand"
            type="textarea"
            :rows="3"
            resize="none"
            readonly
          />
        </div>

        <div class="init-command-block">
          <div class="init-command-header">
            <span>Windows PowerShell</span>
            <el-button size="small" type="primary" @click="handleCopyInitCommand('windows')">
              复制命令
            </el-button>
          </div>
          <el-input
            :model-value="initDialog.windowsCommand"
            type="textarea"
            :rows="4"
            resize="none"
            readonly
          />
        </div>

        <p class="init-dialog-tip">
          初始化脚本会自动检查并补齐 `deploy` 命令，识别不到构建命令时也会当场让用户输入。
        </p>
      </div>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive } from "vue";
import { ElMessage, ElMessageBox } from "element-plus";
import BaseTableGrid from "@/components/base_table_grid.vue";
import modalForm from "@/utils/modal-form";
import {
  deleteDeployProject,
  getDeployProjectInitInfo,
  getDeployProjectList,
} from "@/api/deploy/deployProject";

const createDefaultSearchForm = () => ({
  page: 1,
  limit: 20,
  keyword: "",
});

const searchForm = reactive(createDefaultSearchForm());
const initDialog = reactive({
  visible: false,
  projectKey: "",
  expireSeconds: 0,
  unixCommand: "",
  windowsCommand: "",
});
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
    { prop: "project_key", label: "项目 Key", minWidth: 240 },
    { prop: "project_name", label: "项目名称", minWidth: 180 },
    { prop: "project_type", label: "项目类型", minWidth: 120 },
    { prop: "status", label: "状态", width: 100, slot: "status" },
    { prop: "remark", label: "备注", minWidth: 180 },
    { prop: "create_time", label: "创建时间", minWidth: 180 },
    { prop: "update_time", label: "更新时间", minWidth: 180 },
    { prop: "actions", label: "操作", width: 220, fixed: "right", slot: "actions" },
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
    const response = await getDeployProjectList({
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
  modalForm(`/DeployProject/form/${id}`).then((response) => {
    loadData();
    if (!id && response?.data?.project_key && response?.data?.init_token) {
      openInitDialog(response.data);
    }
  });
}

async function handleDelete(id) {
  await ElMessageBox.confirm("确认删除该项目吗？", "提示", {
    type: "warning",
  });
  await deleteDeployProject(id);
  ElMessage.success("删除成功");
  loadData();
}

async function copyText(text) {
  if (navigator?.clipboard?.writeText) {
    await navigator.clipboard.writeText(text);
    return;
  }

  const input = document.createElement("textarea");
  input.value = text;
  input.style.position = "fixed";
  input.style.opacity = "0";
  document.body.appendChild(input);
  input.select();
  document.execCommand("copy");
  document.body.removeChild(input);
}

function openInitDialog(payload) {
  initDialog.projectKey = String(payload.project_key || "");
  initDialog.expireSeconds = Number(payload.expire_seconds || 0);
  initDialog.unixCommand = String(payload.unix_init_command || "");
  initDialog.windowsCommand = String(payload.windows_init_command || "");
  initDialog.visible = true;
}

async function handleCopyInitCommand(type = "unix") {
  const command = type === "windows" ? initDialog.windowsCommand : initDialog.unixCommand;
  if (!command) {
    return;
  }

  try {
    await copyText(command);
    ElMessage.success("命令已复制");
  } catch (error) {
    ElMessage.warning("复制失败，请手动复制");
  }
}

async function showInitCommand(id) {
  const response = await getDeployProjectInitInfo(id);
  if (response?.data) {
    openInitDialog(response.data);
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
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.table-area {
  height: calc(100% - 92px);
  min-height: 420px;
}

.init-dialog-body {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.init-dialog-desc {
  margin: 0;
  color: var(--text-soft);
  line-height: 1.7;
}

.init-meta-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 12px 14px;
  border-radius: 12px;
  background: var(--panel-soft);
  border: 1px solid var(--line);
}

.init-command-block {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.init-command-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.init-dialog-tip {
  margin: 0;
  color: var(--text-soft);
  font-size: 13px;
  line-height: 1.7;
}

.init-command-block :deep(.el-textarea__inner) {
  font-family: SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
  line-height: 1.6;
}
</style>
