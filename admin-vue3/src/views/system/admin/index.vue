<template>
  <div class="page-card module-panel page-fill">
    <div class="module-header">
      <div>
        <h1 class="page-title">管理员列表</h1>
        <p class="page-desc">
          先把查询、添加、编辑这条基础链路迁过来，上传头像后面再补更完整的上传组件。
        </p>
      </div>
      <el-button type="primary" @click="openEditDialog(0)"
        >新增管理员</el-button
      >
    </div>

    <el-form :model="searchForm" inline class="search-form">
      <el-form-item label="关键字">
        <el-input
          v-model="searchForm.keyword"
          placeholder="按关键字搜索"
          clearable
        />
      </el-form-item>
      <el-form-item label="角色">
        <el-select
          v-model="searchForm.role_id"
          placeholder="全部角色"
          clearable
          class="role-select"
        >
          <el-option
            v-for="item in roleOptions"
            :key="item.id"
            :label="item.role_name"
            :value="item.id"
          />
        </el-select>
      </el-form-item>
      <el-form-item>
        <el-button type="primary" @click="handleSearch">搜索</el-button>
        <el-button @click="resetSearch">重置</el-button>
      </el-form-item>
    </el-form>

    <div class="table-area">
      <base-table-grid
        ref="gridRef"
        :options="gridOptions"
        :query-params="searchForm"
      >
        <template #avatar="{ row }">
          <el-avatar v-if="row.avatar" :src="resolveAssetUrl(row.avatar)" :size="40" />
          <span v-else>-</span>
        </template>

        <template #actions="{ row }">
          <el-button link type="primary" @click="openEditDialog(row.id)"
            >编辑</el-button
          >
        </template>
      </base-table-grid>
    </div>
  </div>
</template>

<script setup>
import { h, onMounted, reactive, ref } from "vue";
import { ElTag } from "element-plus";
import BaseTableGrid from "@/components/base_table_grid.vue";
import { getAdminList } from "@/api/system/admin";
import { getRoleList } from "@/api/system/role";
import modalForm from "@/utils/modal-form.js";
import { resolveAssetUrl } from "@/utils/asset-url";

const gridRef = ref();
const roleOptions = ref([]);

const createDefaultSearchForm = () => ({
  keyword: "",
  role_id: "",
});

const searchForm = reactive(createDefaultSearchForm());
const gridOptions = ref({
  request: getAdminList,
  table: {
    maxHeight: "100%",
    minHeight: "320px",
  },
  columns: [
    { prop: "id", label: "ID", width: 90 },
    { prop: "nick", label: "昵称", minWidth: 160 },
    { prop: "username", label: "账号", minWidth: 160 },
    { prop: "avatar", label: "头像", width: 100, slot: "avatar" },
    {
      prop: "role_id",
      label: "角色",
      minWidth: 160,
      formatter: (row) => resolveRoleName(row.role_id),
    },
    {
      prop: "status",
      label: "状态",
      width: 120,
      render: ({ row }) =>
        h(ElTag, { type: row.status ? "success" : "danger" }, () =>
          row.status ? "正常" : "禁用"
        ),
    },
    { prop: "create_time", label: "创建时间", minWidth: 180 },
    {
      prop: "actions",
      label: "操作",
      width: 120,
      fixed: "right",
      slot: "actions",
    },
  ],
  data: [],
  pagination: false,
  // enabled: true,
  // page: 1,
  // pageSize: 20,
  // total: 0,
  // pageSizes: [10, 20, 50, 100],
  // },
});

async function loadRoles() {
  const response = await getRoleList();
  roleOptions.value = Array.isArray(response.data?.list)
    ? response.data.list
    : Array.isArray(response.data)
    ? response.data
    : [];
}

function resolveRoleName(roleId) {
  return (
    roleOptions.value.find((item) => Number(item.id) === Number(roleId))
      ?.role_name || "-"
  );
}

function handleSearch() {
  gridRef.value?.search?.();
}

function resetSearch() {
  Object.assign(searchForm, createDefaultSearchForm());
  gridRef.value?.search?.();
}

function openEditDialog(id = 0) {
  modalForm(`/system/user/form/${id}`).then(() => {
    gridRef.value?.reload?.();
  });
}

onMounted(async () => {
  await loadRoles();
  await gridRef.value?.search?.();
});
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

.search-form {
  margin-bottom: 18px;
}

.role-select {
  width: 180px;
}
</style>
