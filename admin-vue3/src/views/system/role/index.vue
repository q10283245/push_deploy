<template>
  <div class="page-card module-panel page-fill">
    <div class="module-header">
      <div>
        <h1 class="page-title">角色列表</h1>
        <p class="page-desc">
          这一版先把角色维护和菜单授权做通，按钮级规则后面再继续补。
        </p>
      </div>
      <el-button type="primary" @click="openRoleForm(0)">新增角色</el-button>
    </div>

    <el-form :model="searchForm" inline class="search-form">
      <el-form-item label="关键字">
        <el-input
          v-model="searchForm.keyword"
          placeholder="按角色名过滤"
          clearable
        />
      </el-form-item>
      <el-form-item>
        <el-button type="primary" @click="handleSearch">搜索</el-button>
        <el-button @click="resetSearch">重置</el-button>
      </el-form-item>
    </el-form>

    <div class="table-area">
      <base-table-grid ref="gridRef" v-model:options="gridOptions">
        <template #actions="{ row, $index }">
          <template v-if="gridRef?.isRowEditing(row, $index)">
            <el-button
              link
              type="primary"
              :disabled="savingInline"
              @click="saveInlineEdit(row, $index)"
            >
              保存
            </el-button>
            <el-button
              link
              :disabled="savingInline"
              @click="cancelInlineEdit(row, $index)"
            >
              取消
            </el-button>
          </template>
          <template v-else>
            <el-button link type="primary" @click="openAssignDialog(row)"
              >分配权限</el-button
            >
            <el-button link type="primary" @click="openRoleForm(row.id)"
              >弹窗编辑</el-button
            >
          </template>
        </template>
      </base-table-grid>
    </div>

    <el-dialog
      v-model="assignDialogVisible"
      :title="`分配权限${currentRoleName ? ` - ${currentRoleName}` : ''}`"
      width="720px"
      destroy-on-close
    >
      <el-tree
        ref="treeRef"
        v-loading="loadingMenus"
        :data="menuTree"
        node-key="id"
        show-checkbox
        default-expand-all
        check-on-click-node
        :props="{ children: 'children', label: 'title' }"
        class="permission-tree"
      />

      <template #footer>
        <el-button @click="assignDialogVisible = false">取消</el-button>
        <el-button
          type="primary"
          :loading="submittingAssign"
          @click="submitAssign"
        >
          保存
        </el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { h, nextTick, onMounted, reactive, ref } from "vue";
import { ElMessage, ElTag } from "element-plus";
import BaseTableGrid from "@/components/base_table_grid.vue";
import modalForm from "@/utils/modal-form.js";
import { getSelfMenus } from "@/api/system/menu";
import {
  assignRoleMenus,
  getRoleList,
  getRoleMenuIds,
  getSelfAndNextRoleList,
  saveRole,
} from "@/api/system/role";

const loading = ref(false);
const loadingMenus = ref(false);
const submittingAssign = ref(false);
const savingInline = ref(false);
const rows = ref([]);
const roleOptions = ref([]);
const menuTree = ref([]);
const treeRef = ref();
const gridRef = ref();
const assignDialogVisible = ref(false);
const currentRoleId = ref(0);
const currentRoleName = ref("");

const searchForm = reactive({
  keyword: "",
});

function getFilteredRows() {
  const keyword = String(searchForm.keyword || "")
    .trim()
    .toLowerCase();
  if (!keyword) {
    return rows.value;
  }
  return rows.value.filter((item) =>
    String(item.role_name || "")
      .toLowerCase()
      .includes(keyword)
  );
}

function getRoleEditorOptions(currentRowId = 0) {
  return roleOptions.value
    .filter((item) => Number(item.id) !== Number(currentRowId))
    .map((item) => ({
      label: item.role_name || item.label || String(item.id),
      value: Number(item.id),
    }));
}

function getGridColumns() {
  return [
    { prop: "id", label: "ID", width: 90 },
    {
      prop: "role_name",
      label: "角色名称",
      minWidth: 220,
      align: "left",
      headerAlign: "center",
      editor: "input",
      editorProps: {
        clearable: true,
        placeholder: "请输入角色名称",
      },
    },
    {
      prop: "pid",
      label: "上级角色",
      minWidth: 180,
      formatter: (row) => resolveParentRoleName(row.pid),
      // editor: "select",
      // editorProps: {
      //   clearable: true,
      //   placeholder: "请选择上级角色",
      // },
      editorOptions: [],
    },
    {
      prop: "is_del",
      label: "状态",
      width: 140,
      render: ({ row }) =>
        h(
          ElTag,
          { type: Number(row.is_del) === 0 ? "success" : "danger" },
          () => (Number(row.is_del) === 0 ? "正常" : "禁用")
        ),
      editor: "switch",
      editorProps: {
        activeValue: 0,
        inactiveValue: 1,
        activeText: "启用",
        inactiveText: "禁用",
      },
    },
    {
      prop: "actions",
      label: "操作",
      width: 220,
      fixed: "right",
      slot: "actions",
    },
  ];
}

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
  editing: {
    enabled: true,
    rowKey: "id",
    trigger: "dblclick",
    autoSave: true,
    onSave: handleInlineSave,
  },
  columns: getGridColumns(),
  data: getFilteredRows(),
  pagination: {
    enabled: false,
  },
});

function syncGridOptions() {
  const columns = getGridColumns().map((column) => {
    if (column.prop === "pid") {
      return {
        ...column,
        editorOptions: getRoleEditorOptions(),
      };
    }
    return column;
  });
  gridOptions.value = {
    ...gridOptions.value,
    loading: loading.value,
    columns,
    data: getFilteredRows(),
  };
}

async function loadData() {
  loading.value = true;
  try {
    const response = await getRoleList();
    rows.value = Array.isArray(response.data?.list)
      ? response.data.list
      : Array.isArray(response.data)
      ? response.data
      : [];
    syncGridOptions();
  } finally {
    loading.value = false;
    syncGridOptions();
  }
}

async function loadRoleOptions() {
  const response = await getSelfAndNextRoleList();
  roleOptions.value = Array.isArray(response.data) ? response.data : [];
  syncGridOptions();
}

async function loadMenuTree() {
  loadingMenus.value = true;
  try {
    const response = await getSelfMenus();
    menuTree.value = normalizeMenuTree(
      Array.isArray(response.data) ? response.data : []
    );
  } finally {
    loadingMenus.value = false;
  }
}

function normalizeMenuTree(nodes) {
  return nodes.map((node) => ({
    ...node,
    id: Number(node.id),
    children: Array.isArray(node.children)
      ? normalizeMenuTree(node.children)
      : [],
  }));
}

function resolveParentRoleName(pid) {
  if (!pid) {
    return "-";
  }
  return (
    roleOptions.value.find((item) => Number(item.id) === Number(pid))
      ?.role_name || String(pid)
  );
}

function getLeafIdSet() {
  const result = new Set();
  const walk = (nodes) => {
    (nodes || []).forEach((node) => {
      if (Array.isArray(node.children) && node.children.length > 0) {
        walk(node.children);
      } else {
        result.add(Number(node.id));
      }
    });
  };
  walk(menuTree.value);
  return result;
}

function resetSearch() {
  searchForm.keyword = "";
  syncGridOptions();
}

function handleSearch() {
  syncGridOptions();
}

function openRoleForm(id = 0) {
  modalForm(`/system/role/form/${id}`).then(() => {
    loadData();
    loadRoleOptions();
  });
}

function startInlineEdit(row, index) {
  const columns = getGridColumns().map((column) => {
    if (column.prop === "pid") {
      return {
        ...column,
        editorOptions: getRoleEditorOptions(row.id),
      };
    }
    return column;
  });
  gridOptions.value = {
    ...gridOptions.value,
    columns,
  };
  gridRef.value?.startEditRow(row, index);
}

function cancelInlineEdit(row, index) {
  gridRef.value?.cancelEditRow(row, index);
  syncGridOptions();
}

async function saveInlineEdit(row, index) {
  if (savingInline.value) return;
  savingInline.value = true;
  try {
    const result = await gridRef.value?.saveEditRow(row, index);
    if (result !== false) {
      ElMessage.success("角色保存成功");
      await Promise.all([loadRoleOptions(), loadData()]);
    }
  } finally {
    savingInline.value = false;
    syncGridOptions();
  }
}

async function handleInlineSave({ row }) {
  await saveRole({
    id: Number(row.id),
    pid: Number(row.pid || 0),
    role_name: row.role_name || "",
    is_del: Number(row.is_del || 0),
  });
  return row;
}

async function openAssignDialog(row) {
  currentRoleId.value = Number(row.id);
  currentRoleName.value = row.role_name || "";
  assignDialogVisible.value = true;

  if (!menuTree.value.length) {
    await loadMenuTree();
  }

  await nextTick();
  treeRef.value?.setCheckedKeys([]);

  const response = await getRoleMenuIds(currentRoleId.value);
  const leafSet = getLeafIdSet();
  const checkedLeafKeys = (
    Array.isArray(response.data) ? response.data : []
  ).filter((id) => leafSet.has(Number(id)));

  await nextTick();
  treeRef.value?.setCheckedKeys(checkedLeafKeys);
}

async function submitAssign() {
  const checkedKeys = (treeRef.value?.getCheckedKeys(true) || []).map((item) =>
    Number(item)
  );

  submittingAssign.value = true;
  try {
    await assignRoleMenus({
      role_id: currentRoleId.value,
      ovalue: [],
      nvalue: checkedKeys,
    });
    ElMessage.success("权限分配成功");
    assignDialogVisible.value = false;
  } finally {
    submittingAssign.value = false;
  }
}

onMounted(async () => {
  await Promise.all([loadRoleOptions(), loadData(), loadMenuTree()]);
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

.permission-tree {
  max-height: 520px;
  overflow: auto;
  padding: 12px;
  border: 1px solid var(--line);
  border-radius: 16px;
  background: var(--panel);
}
</style>
