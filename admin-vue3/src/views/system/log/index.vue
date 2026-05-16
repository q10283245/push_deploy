<template>
  <div class="page-card module-panel page-fill">
    <div class="module-header">
      <div>
        <h1 class="page-title">系统日志</h1>
        <p class="page-desc">
          先兼容当前后端返回。如果后端恢复日志列表接口，这一页会直接展示分页数据。
        </p>
      </div>
      <el-button @click="loadData">刷新</el-button>
    </div>

    <el-form :model="searchForm" inline class="search-form">
      <el-form-item label="日志类型">
        <el-select v-model="searchForm.type" clearable class="filter-width">
          <el-option label="全部" :value="-1" />
          <el-option label="后台" :value="0" />
          <el-option label="前端" :value="1" />
        </el-select>
      </el-form-item>
      <el-form-item label="请求类型">
        <el-select v-model="searchForm.methods" clearable class="filter-width">
          <el-option label="全部" value="" />
          <el-option label="POST" value="POST" />
          <el-option label="GET" value="GET" />
          <el-option label="PUT" value="PUT" />
          <el-option label="DELETE" value="DELETE" />
        </el-select>
      </el-form-item>
      <el-form-item label="时段">
        <el-date-picker
          v-model="searchForm.timeArr"
          type="daterange"
          value-format="x"
          range-separator="至"
          start-placeholder="开始日期"
          end-placeholder="结束日期"
        />
      </el-form-item>
      <el-form-item label="管理ID">
        <el-input
          v-model="searchForm.adminId"
          clearable
          placeholder="后台管理员 ID"
        />
      </el-form-item>
      <el-form-item label="用户ID">
        <el-input
          v-model="searchForm.Uid"
          clearable
          placeholder="前端用户 ID"
        />
      </el-form-item>
      <el-form-item>
        <el-button type="primary" @click="handleSearch">搜索</el-button>
        <el-button @click="resetSearch">重置</el-button>
      </el-form-item>
    </el-form>

    <el-alert
      v-if="schemaFallback"
      type="warning"
      show-icon
      :closable="false"
      class="fallback-alert"
      title="当前后端 /system/log 仍在返回调试表单 schema，不是日志列表数据。"
      description="前端已兼容这个情况，但要看到真实日志列表，需要后端恢复 SystemLogController::List 里的列表返回逻辑。"
    />

    <dynamic-schema-form v-if="schemaFallback" :schema="schemaFallback" />

    <div v-else class="table-area">
      <base-table-grid
        v-model:options="gridOptions"
        @page-change="handlePageChange"
      />
    </div>
  </div>
</template>

<script setup>
import { reactive, ref } from "vue";
import BaseTableGrid from "@/components/base_table_grid.vue";
import DynamicSchemaForm from "@/components/dynamic-schema-form.vue";
import { getSystemLogs } from "@/api/system/admin";

const schemaFallback = ref(null);
const loading = ref(false);
const rows = ref([]);
const total = ref(0);

const createDefaultSearchForm = () => ({
  page: 1,
  limit: 20,
  type: -1,
  methods: "",
  adminId: "",
  Uid: "",
  timeArr: [],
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
    { prop: "admin_id", label: "管理ID", width: 100 },
    { prop: "user_id", label: "用户ID", width: 100 },
    {
      prop: "link",
      label: "地址",
      minWidth: 240,
      align: "left",
      headerAlign: "center",
      showOverflowTooltip: true,
    },
    {
      prop: "params",
      label: "参数",
      minWidth: 260,
      align: "left",
      headerAlign: "center",
      showOverflowTooltip: true,
    },
    { prop: "type", label: "请求类型", width: 110 },
    { prop: "ip", label: "IP", width: 140 },
    {
      prop: "remark",
      label: "备注",
      minWidth: 220,
      align: "left",
      headerAlign: "center",
      showOverflowTooltip: true,
    },
    { prop: "create_time", label: "时间", minWidth: 180 },
  ],
  data: rows.value,
  pagination: {
    enabled: true,
    page: searchForm.page,
    pageSize: searchForm.limit,
    pageField: "page",
    pageSizeField: "limit",
    total: total.value,
    pageSizes: [10, 20, 50, 100],
  },
});

function syncGridOptions() {
  gridOptions.value = {
    ...gridOptions.value,
    loading: loading.value,
    data: rows.value,
    pagination: {
      ...gridOptions.value.pagination,
      page: searchForm.page,
      pageSize: searchForm.limit,
      total: total.value,
    },
  };
}

function isSchemaResponse(data) {
  return Boolean(
    data && (Array.isArray(data.rules) || Array.isArray(data.tabs))
  );
}

async function loadData() {
  loading.value = true;
  try {
    const response = await getSystemLogs({ ...searchForm });
    const payload = response.data;

    if (isSchemaResponse(payload)) {
      schemaFallback.value = payload;
      rows.value = [];
      total.value = 0;
      syncGridOptions();
      return;
    }

    schemaFallback.value = null;
    rows.value = Array.isArray(payload?.list)
      ? payload.list
      : Array.isArray(payload?.data)
      ? payload.data
      : Array.isArray(payload)
      ? payload
      : [];
    total.value = Number(payload?.total || rows.value.length || 0);
    syncGridOptions();
  } finally {
    loading.value = false;
    syncGridOptions();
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

.search-form {
  margin-bottom: 18px;
}

.filter-width {
  width: 140px;
}

.fallback-alert {
  margin-bottom: 18px;
}
</style>
