<template>
  <div class="page-card module-panel page-fill">
    <div class="module-header">
      <div>
        <h1 class="page-title">菜单列表</h1>
        <p class="page-desc">菜单管理已切到快速表单运行时，新增和编辑会直接走同一套 schema 弹窗。</p>
      </div>
      <div class="actions">
        <el-button @click="loadData">刷新</el-button>
        <el-button type="primary" @click="openMenuForm()">新增顶级菜单</el-button>
      </div>
    </div>

    <div class="table-area">
      <el-table
        v-loading="loading"
        :data="menuTree"
        row-key="id"
        border
        default-expand-all
        :tree-props="{ children: 'children' }"
        class="menu-table"
        height="100%"
      >
        <el-table-column type="index" label="#" width="60" />
        <el-table-column prop="title" label="菜单名称" min-width="220" />
        <el-table-column prop="name" label="路由名称" min-width="160" />
        <el-table-column prop="path" label="路由地址" min-width="180" />
        <el-table-column prop="component" label="组件路径" min-width="220" />
        <el-table-column prop="sort" label="排序" width="90" />
        <el-table-column label="类型" width="110">
          <template #default="{ row }">
            <el-tag :type="typeTagMap[row.type]?.type || 'info'">
              {{ typeTagMap[row.type]?.label || "未知" }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="状态" width="110">
          <template #default="{ row }">
            <el-tag :type="statusTagMap[row.status]?.type || 'info'">
              {{ statusTagMap[row.status]?.label || "未知" }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="操作" min-width="220" fixed="right">
          <template #default="{ row }">
            <el-button link type="primary" @click="openMenuForm(row)">编辑</el-button>
            <el-button link type="primary" @click="openMenuForm(null, row)">添加子菜单</el-button>
            <el-button link type="danger" @click="handleDelete(row)">删除</el-button>
          </template>
        </el-table-column>
      </el-table>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from "vue";
import { ElMessage, ElMessageBox } from "element-plus";
import modalForm from "@/utils/modal-form";
import { useUserStore } from "@/stores/user";
import { deleteMenu, getMenuOptions, getSelfMenus } from "@/api/system/menu";

const typeTagMap = {
  1: { label: "菜单", type: "primary" },
  2: { label: "按钮", type: "success" },
  3: { label: "接口", type: "info" },
};

const statusTagMap = {
  0: { label: "停用", type: "info" },
  1: { label: "正常", type: "success" },
  2: { label: "删除", type: "danger" },
};

const userStore = useUserStore();
const loading = ref(false);
const menuTree = ref([]);
const optionList = ref([]);

const parentOptions = computed(() => [{ label: "顶级菜单", value: 0 }, ...optionList.value]);

function createDefaultForm() {
  return {
    id: 0,
    pid: 0,
    title: "",
    name: "",
    path: "",
    component: "",
    icon: "",
    href: "",
    sort: 100,
    type: 1,
    status: 1,
    is_cache: 0,
    is_hide_bread: 0,
    is_hide_menu: 0,
    redirect: "",
    group_key: "",
    extra: null,
  };
}

function extractGroupKey(menu) {
  if (menu?.group_key) {
    return menu.group_key;
  }

  if (!menu?.extra) {
    return "";
  }

  if (typeof menu.extra === "string") {
    try {
      return JSON.parse(menu.extra).group_key || "";
    } catch {
      return "";
    }
  }

  if (typeof menu.extra === "object") {
    return menu.extra.group_key || "";
  }

  return "";
}

function buildPayload(formData = {}) {
  const payload = {
    ...createDefaultForm(),
    ...JSON.parse(JSON.stringify(formData || {})),
  };

  payload.type = Number(payload.type || 1);
  payload.pid = Number(payload.pid || 0);
  payload.status = Number(payload.status ?? 1);
  payload.sort = Number(payload.sort ?? 100);
  payload.is_cache = Number(payload.is_cache || 0);
  payload.is_hide_bread = Number(payload.is_hide_bread || 0);
  payload.is_hide_menu = Number(payload.is_hide_menu || 0);

  if (payload.type === 1 && payload.pid === 0 && !payload.component) {
    payload.component = "Layout";
  }

  if (payload.type === 2 || payload.type === 3) {
    payload.name = payload.name || payload.title;
    payload.path = "";
    payload.component = "";
    payload.redirect = "";
  }

  if (payload.group_key) {
    const extra = payload.extra && typeof payload.extra === "object" ? payload.extra : {};
    extra.group_key = payload.group_key;
    payload.extra = extra;
  } else {
    payload.extra = null;
  }

  return payload;
}

function buildMenuSchema(formData) {
  const menuRules = [
    {
      type: "input",
      field: "name",
      title: "路由名称",
      value: formData.name,
      props: {
        placeholder: "如 SystemMenu",
      },
      col: { span: 24 },
      validate: [{ required: true, message: "请输入路由名称", trigger: "blur" }],
    },
    {
      type: "input",
      field: "path",
      title: "路由地址",
      value: formData.path,
      props: {
        placeholder: "顶级菜单 /system，子菜单写 menu",
      },
      col: { span: 24 },
      validate: [{ required: true, message: "请输入路由地址", trigger: "blur" }],
    },
    {
      type: "input",
      field: "component",
      title: "组件路径",
      value: formData.component,
      props: {
        placeholder: "如 system/menu/index 或 Layout",
      },
      col: { span: 24 },
    },
    {
      type: "input",
      field: "redirect",
      title: "重定向",
      value: formData.redirect,
      props: {
        placeholder: "可留空",
      },
      col: { span: 24 },
    },
  ];

  return {
    title: formData.id ? "编辑菜单" : "新增菜单",
    action: "/system/menu/add",
    method: "post",
    transformSubmit: (values) => buildPayload(values),
    config: {
      formData,
      form: {
        labelWidth: "110px",
      },
      row: {
        gutter: 0,
      },
      modal: {
        width: "880px",
      },
    },
    rules: [
      {
        type: "hidden",
        field: "id",
        value: formData.id,
      },
      {
        type: "select",
        field: "pid",
        title: "上级菜单",
        value: formData.pid,
        options: parentOptions.value,
        props: {
          filterable: true,
          clearable: false,
        },
        col: { span: 24 },
      },
      {
        type: "select",
        field: "type",
        title: "类型",
        value: formData.type,
        options: [
          { label: "菜单", value: 1 },
          { label: "按钮", value: 2 },
          { label: "接口", value: 3 },
        ],
        props: {
          clearable: false,
        },
        control: [
          {
            value: 1,
            rule: menuRules,
          },
        ],
        col: { span: 24 },
        validate: [{ required: true, message: "请选择类型", trigger: "change" }],
      },
      {
        type: "input",
        field: "title",
        title: "菜单名称",
        value: formData.title,
        props: {
          placeholder: "请输入菜单名称",
        },
        col: { span: 24 },
        validate: [{ required: true, message: "请输入菜单名称", trigger: "blur" }],
      },
      {
        type: "select",
        field: "status",
        title: "状态",
        value: formData.status,
        options: [
          { label: "停用", value: 0 },
          { label: "正常", value: 1 },
          { label: "删除", value: 2 },
        ],
        props: {
          clearable: false,
        },
        col: { span: 24 },
        validate: [{ required: true, message: "请选择状态", trigger: "change" }],
      },
      {
        type: "input",
        field: "icon",
        title: "图标",
        value: formData.icon,
        props: {
          placeholder: "直接输入图标名",
        },
        col: { span: 24 },
      },
      {
        type: "inputNumber",
        field: "sort",
        title: "排序",
        value: formData.sort,
        props: {
          min: 0,
          controlsPosition: "right",
        },
        col: { span: 24 },
      },
      {
        type: "input",
        field: "group_key",
        title: "配置分组 key",
        value: formData.group_key,
        props: {
          placeholder: "如 system_base / pay_config",
        },
        col: { span: 24 },
      },
      {
        type: "input",
        field: "href",
        title: "外链地址",
        value: formData.href,
        props: {
          placeholder: "可留空",
        },
        col: { span: 24 },
      },
      {
        type: "template",
        col: { span: 24 },
        template: '<div style="margin: 8px 0 4px; font-weight: 600; color: var(--text);">显示与缓存</div>',
      },
      {
        type: "switch",
        field: "is_cache",
        title: "缓存页面",
        value: formData.is_cache,
        props: {
          activeValue: 1,
          inactiveValue: 0,
        },
        col: { span: 24 },
      },
      {
        type: "switch",
        field: "is_hide_bread",
        title: "隐藏面包屑",
        value: formData.is_hide_bread,
        props: {
          activeValue: 1,
          inactiveValue: 0,
        },
        col: { span: 24 },
      },
      {
        type: "switch",
        field: "is_hide_menu",
        title: "隐藏菜单",
        value: formData.is_hide_menu,
        props: {
          activeValue: 1,
          inactiveValue: 0,
        },
        col: { span: 24 },
      },
    ],
  };
}

async function loadData() {
  loading.value = true;
  try {
    const [menuResponse, optionResponse] = await Promise.all([getSelfMenus(), getMenuOptions()]);
    menuTree.value = Array.isArray(menuResponse.data) ? menuResponse.data : [];
    optionList.value = Array.isArray(optionResponse.data) ? optionResponse.data : [];
    userStore.menus = menuTree.value;
  } finally {
    loading.value = false;
  }
}

async function openMenuForm(row = null, parentRow = null) {
  const formData = {
    ...createDefaultForm(),
    ...(row ? JSON.parse(JSON.stringify(row)) : {}),
    pid: row?.pid ?? parentRow?.id ?? 0,
    group_key: row ? extractGroupKey(row) : "",
  };

  try {
    await modalForm(Promise.resolve(buildMenuSchema(formData)), {
      confirmText: "保存",
      cancelText: "取消",
    });
    await loadData();
  } catch (error) {
    if (error?.message !== "用户取消操作") {
      throw error;
    }
  }
}

async function handleDelete(row) {
  try {
    await ElMessageBox.confirm(`确认删除菜单「${row.title}」吗？`, "提示", {
      type: "warning",
      confirmButtonText: "确定",
      cancelButtonText: "取消",
    });
    await deleteMenu(row.id);
    ElMessage.success("删除成功");
    await loadData();
  } catch (error) {
    if (error !== "cancel" && error !== "close") {
      throw error;
    }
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

.actions {
  display: flex;
  gap: 12px;
}

.menu-table {
  border-radius: 18px;
  overflow: hidden;
}

@media (max-width: 900px) {
  .module-header {
    flex-direction: column;
  }

  .actions {
    width: 100%;
  }
}
</style>
