# BaseTableGrid 使用说明

`BaseTableGrid` 是基于 `Element Plus el-table` 封装的一层轻量 grid 组件。

目标：

- 用 `options` 集中管理表格配置
- 支持 `formatter / render / slot`
- 支持分页、工具栏、请求、常用表格 API
- 保持比 `vxe-table` 更轻的接入成本

组件文件：

- `src/components/base_table_grid.vue`

## 基础用法

```vue
<template>
  <base-table-grid
    ref="gridRef"
    v-model:options="gridOptions"
    @page-change="handlePageChange"
  >
    <template #actions="{ row }">
      <el-button link type="primary" @click="editRow(row)">编辑</el-button>
    </template>
  </base-table-grid>
</template>

<script setup>
import { ref } from "vue";
import BaseTableGrid from "@/components/base_table_grid.vue";

const gridRef = ref();

const gridOptions = ref({
  loading: false,
  autoLoad: false,
  queryOnChange: false,
  toolbar: {
    title: "示例列表",
    refresh: false,
    export: false,
  },
  table: {
    maxHeight: "100%",
    minHeight: "320px",
  },
  columns: [
    { prop: "id", label: "ID", width: 90 },
    { prop: "name", label: "名称", minWidth: 180 },
    { prop: "actions", label: "操作", width: 120, slot: "actions" },
  ],
  data: [],
  pagination: {
    total: 0,
  },
});

function handlePageChange({ page, pageSize }) {
  console.log(page, pageSize);
}

function editRow(row) {
  console.log(row);
}
</script>
```

## 完整使用示例

下面这个例子包含了你后面最常见的几种需求：

- 搜索表单
- 列表分页
- `formatter / render / slot`
- 双击行编辑
- 自动保存
- 常规弹窗编辑
- 接 TP 后端的 `page + limit`

```vue
<template>
  <div class="page-fill">
    <div class="page-card">
      <!-- 搜索区域 -->
      <el-form :model="searchForm" inline class="search-form">
        <el-form-item label="关键字">
          <el-input
            v-model="searchForm.keyword"
            placeholder="请输入关键字"
            clearable
          />
        </el-form-item>

        <el-form-item>
          <el-button type="primary" @click="handleSearch">搜索</el-button>
          <el-button @click="handleReset">重置</el-button>
          <el-button type="primary" @click="handleCreate">新增</el-button>
        </el-form-item>
      </el-form>

      <!-- 表格区域 -->
      <div class="table-area">
        <base-table-grid
          ref="gridRef"
          v-model:options="gridOptions"
          @page-change="handlePageChange"
        >
          <!-- 状态列：slot 写法 -->
          <template #status="{ row }">
            <el-tag :type="Number(row.status) === 1 ? 'success' : 'danger'">
              {{ Number(row.status) === 1 ? "启用" : "禁用" }}
            </el-tag>
          </template>

          <!-- 操作列：slot 写法 -->
          <template #actions="{ row, $index }">
            <el-button link type="primary" @click="gridRef?.openModalEdit(row, $index)">
              弹窗编辑
            </el-button>
            <el-button link type="danger" @click="handleDelete(row)">
              删除
            </el-button>
          </template>
        </base-table-grid>
      </div>
    </div>
  </div>
</template>

<script setup>
import { h, ref } from "vue";
import { ElMessage, ElMessageBox, ElTag } from "element-plus";
import BaseTableGrid from "@/components/base_table_grid.vue";
import request from "@/api/request";
import modalForm from "@/utils/modal-form";

// 表格 ref
const gridRef = ref();

// 搜索表单
const searchForm = ref({
  keyword: "",
});

// 角色选项，给 select 编辑器使用
const roleOptions = ref([]);

// 表格统一配置
const gridOptions = ref({
  // loading 状态，通常页面自己控制
  loading: false,

  // 关闭内部 request，当前示例由页面自己请求接口
  autoLoad: false,
  queryOnChange: false,

  // 工具栏配置
  toolbar: {
    title: "用户列表",
    refresh: false,
    export: false,
  },

  // 行编辑配置
  editing: {
    // 开启行编辑
    enabled: true,

    // 唯一键字段
    rowKey: "id",

    // 双击进入编辑
    trigger: "dblclick",

    // 编辑后自动保存
    autoSave: true,

    // 行编辑保存回调
    // 这里通常直接调保存接口
    onSave: async ({ row }) => {
      await request({
        url: "/system/user/save",
        method: "post",
        data: row,
      });
      ElMessage.success("保存成功");
      return row;
    },

    // 弹窗编辑配置
    modal: {
      enabled: true,

      // 常规场景直接走快速表单
      type: "form",

      // formUrl 支持函数写法
      formUrl: ({ row }) => `/system/user/form/${row.id}`,

      // 弹窗提交成功后刷新列表
      afterSubmit: async () => {
        await loadData();
      },
    },
  },

  // el-table 配置
  table: {
    // 建议用 maxHeight + minHeight，不要直接用 height: 100%
    maxHeight: "100%",
    minHeight: "320px",
    stripe: true,
  },

  // 列配置
  columns: [
    {
      prop: "id",
      label: "ID",
      width: 90,
    },
    {
      prop: "nickname",
      label: "昵称",
      minWidth: 180,
      // 开启 input 编辑器
      editor: "input",
      editorProps: {
        clearable: true,
        placeholder: "请输入昵称",
      },
    },
    {
      prop: "role_name",
      label: "角色",
      minWidth: 160,
      // formatter 写法
      formatter: (row) => row.role_name || "-",
    },
    {
      prop: "role_id",
      label: "角色选择",
      minWidth: 180,
      // select 编辑器
      editor: "select",
      editorOptions: roleOptions.value,
      editorProps: {
        clearable: true,
        placeholder: "请选择角色",
      },
    },
    {
      prop: "status",
      label: "状态",
      width: 120,
      // render 写法
      render: ({ row }) =>
        h(
          ElTag,
          { type: Number(row.status) === 1 ? "success" : "danger" },
          () => (Number(row.status) === 1 ? "启用" : "禁用")
        ),
      // switch 编辑器
      editor: "switch",
      editorProps: {
        activeValue: 1,
        inactiveValue: 0,
      },
    },
    {
      prop: "actions",
      label: "操作",
      width: 180,
      fixed: "right",
      slot: "actions",
    },
  ],

  // 表格数据
  data: [],

  // 分页配置
  // 这里只传你要覆盖的字段即可，其他字段会自动走默认值
  pagination: {
    page: 1,
    pageSize: 20,
    total: 0,
  },
});

// 请求列表
async function loadData() {
  gridOptions.value.loading = true;
  try {
    const response = await request({
      url: "/system/user/list",
      method: "get",
      params: {
        keyword: searchForm.value.keyword,
        page: gridOptions.value.pagination.page,
        limit: gridOptions.value.pagination.pageSize,
      },
    });

    const list = response.data?.list || response.list || [];
    const total = response.data?.total || response.total || 0;

    gridOptions.value = {
      ...gridOptions.value,
      data: list,
      // 这里把最新的 total 回写给分页器
      pagination: {
        ...gridOptions.value.pagination,
        total,
      },
      // 如果 select 选项依赖接口，也可以顺手一起更新 columns
      columns: gridOptions.value.columns.map((column) =>
        column.prop === "role_id"
          ? {
              ...column,
              editorOptions: roleOptions.value,
            }
          : column
      ),
    };
  } finally {
    gridOptions.value.loading = false;
  }
}

// 搜索
function handleSearch() {
  gridOptions.value.pagination = {
    ...gridOptions.value.pagination,
    page: 1,
  };
  loadData();
}

// 重置
function handleReset() {
  searchForm.value.keyword = "";
  gridOptions.value.pagination = {
    ...gridOptions.value.pagination,
    page: 1,
  };
  loadData();
}

// 翻页
function handlePageChange({ page, pageSize }) {
  gridOptions.value.pagination = {
    ...gridOptions.value.pagination,
    page,
    pageSize,
  };
  loadData();
}

// 新增
async function handleCreate() {
  await modalForm("/system/user/form/0");
  await loadData();
}

// 删除
async function handleDelete(row) {
  await ElMessageBox.confirm("确认删除这条数据吗？", "提示", {
    type: "warning",
  });

  await request({
    url: `/system/user/delete/${row.id}`,
    method: "delete",
  });

  ElMessage.success("删除成功");
  await loadData();
}

// 页面初始化
loadData();
</script>
```

### 这个完整示例里最值得注意的点

- `columns` 里三种写法都用了
  - `formatter`
  - `render`
  - `slot`

- 行编辑和弹窗编辑可以并存
  - 双击单元格：行编辑
  - 点“弹窗编辑”：快速表单

- `pagination` 只传了需要覆盖的字段
  - 其他默认值组件会自动补齐

- 列表请求仍然建议页面自己管
  - 搜索、分页、异常提示会更灵活

## options 结构

```js
const gridOptions = ref({
  loading: false,
  columns: [],
  data: [],
  queryParams: {},
  request: null,
  autoLoad: true,
  queryOnChange: false,
  editing: {
    enabled: false,
    rowKey: "id",
    trigger: "manual",
    autoSave: false,
    modal: {
      enabled: false,
      type: "form",
      formUrl: null,
      open: null,
      afterSubmit: null,
    },
  },
  table: {},
  toolbar: {
    title: "",
    refresh: true,
    export: false,
  },
  pagination: {
    enabled: true,
    page: 1,
    pageSize: 20,
    pageField: "page",
    pageSizeField: "limit",
    total: 0,
    pageSizes: [10, 20, 50, 100],
  },
});
```

### 顶层字段

- `loading`: 外部 loading 状态
- `columns`: 列配置数组
- `data`: 表格数据数组
- `queryParams`: 请求参数对象
- `request`: 内置请求函数
- `autoLoad`: 初始化时是否自动请求
- `queryOnChange`: `queryParams` 变化时是否自动请求
- `editing`: 行编辑配置
- `table`: 透传给 `el-table` 的配置
- `toolbar`: 工具栏配置
- `pagination`: 分页配置

## 列配置

支持三种主要内容渲染方式，优先级：

1. `render`
2. `slot`
3. `formatter`
4. 默认文本

### 1. formatter

适合简单文本格式化。

```js
{
  prop: "role_id",
  label: "角色",
  formatter: (row) => resolveRoleName(row.role_id),
}
```

### 2. render

适合需要直接返回 VNode 的内容。

```js
import { h } from "vue";
import { ElTag } from "element-plus";

{
  prop: "status",
  label: "状态",
  render: ({ row }) =>
    h(
      ElTag,
      { type: row.status ? "success" : "danger" },
      () => (row.status ? "正常" : "禁用")
    ),
}
```

### 3. slot

适合按钮组、头像、图片预览等复杂内容。

```js
{
  prop: "actions",
  label: "操作",
  slot: "actions",
}
```

```vue
<template #actions="{ row }">
  <el-button link type="primary">编辑</el-button>
</template>
```

### 常用列字段

- `prop`: 字段名
- `label`: 列标题
- `width`: 固定宽度
- `minWidth`: 最小宽度
- `fixed`: 固定列
- `align`: 内容对齐
- `headerAlign`: 表头对齐
- `showOverflowTooltip`: 是否显示省略提示
- `formatter`: 文本格式化函数
- `render`: 自定义渲染函数
- `slot`: 具名插槽名
- `type`: `selection / index / expand` 等类型列
- `editor`: 编辑器类型，例如 `input / select / switch / number`
- `editorProps`: 编辑器额外参数
- `editorOptions`: `select` 编辑器选项
- `editorSlot`: 自定义编辑态插槽名
- `editable`: 是否允许该列进入编辑，默认跟随 `editor/editorSlot`

## editing 配置

```js
editing: {
  enabled: true,
  rowKey: "id",
  trigger: "manual",
  autoSave: false,
  modal: {
    enabled: false,
    type: "form",
    formUrl: null,
    open: null,
    afterSubmit: null,
  },
  onSave: async ({ row }) => row,
}
```

说明：

- `enabled`
  - 是否开启行编辑能力

- `rowKey`
  - 用来识别当前编辑行的唯一字段
  - 建议使用主键，比如 `id`

- `trigger`
  - 进入编辑的触发方式
  - 支持：
    - `manual`：页面自己通过按钮或 ref 调 `startEditRow`
    - `dblclick`：双击可编辑单元格进入编辑

- `onSave`
  - 保存编辑时调用
  - 通常在这里发接口

- `autoSave`
  - 是否自动保存
  - `true` 时：
    - `input / textarea` 失焦自动保存
    - `select / switch / number / date / time` 变更即自动保存

- `beforeSave`
  - 保存前拦截
  - 返回 `false` 可阻止保存

- `modal`
  - 弹窗编辑配置
  - 常规页建议走 `modalForm`
  - 特殊页可改成自定义打开逻辑

### 弹窗编辑配置

```js
editing: {
  modal: {
    enabled: true,
    type: "form",
    formUrl: ({ row }) => `/system/role/form/${row.id}`,
    afterSubmit: async ({ row, result }) => {
      await loadData();
    },
  },
}
```

说明：

- `enabled`
  - 是否启用弹窗编辑配置

- `type`
  - 弹窗编辑类型
  - 支持：
    - `form`：直接走 `modalForm(url)`
    - `custom`：走你自己传的 `open`

- `formUrl`
  - 常规快速表单地址
  - 支持字符串，也支持函数

- `open`
  - 自定义弹窗打开方法
  - 适合复杂业务编辑

- `afterSubmit`
  - 弹窗提交成功后的回调
  - 常用于重新拉列表

### 常规弹窗编辑示例

```js
const gridOptions = ref({
  editing: {
    modal: {
      enabled: true,
      type: "form",
      formUrl: ({ row }) => `/system/role/form/${row.id}`,
      afterSubmit: async () => {
        await loadData();
      },
    },
  },
});
```

### 自定义弹窗编辑示例

```js
const gridOptions = ref({
  editing: {
    modal: {
      enabled: true,
      type: "custom",
      open: async ({ row }) => {
        customDialogVisible.value = true;
        currentRow.value = row;
      },
      afterSubmit: async () => {
        await loadData();
      },
    },
  },
});
```

### 行编辑示例

```js
const gridOptions = ref({
  editing: {
    enabled: true,
    rowKey: "id",
    trigger: "dblclick",
    autoSave: true,
    onSave: async ({ row }) => {
      await saveRole(row);
      return row;
    },
  },
  columns: [
    {
      prop: "role_name",
      label: "角色名称",
      editor: "input",
    },
    {
      prop: "pid",
      label: "上级角色",
      editor: "select",
      editorOptions: roleOptions,
    },
    {
      prop: "is_del",
      label: "状态",
      editor: "switch",
      editable: true,
    },
  ],
});
```

## table 配置

`options.table` 会直接透传给 `el-table`。

常用推荐：

```js
table: {
  maxHeight: "100%",
  minHeight: "320px",
  stripe: true,
}
```

说明：

- 不建议试点页直接写 `height: "100%"`
- 更稳的方式是 `maxHeight + minHeight`

## toolbar 配置

```js
toolbar: {
  title: "管理员列表",
  refresh: true,
  export: false,
}
```

还支持插槽：

- `toolbar-left`
- `toolbar-right`

## pagination 配置

### 支持部分传参

支持。`pagination` 是合并默认值的，不需要每次都把全部参数写全。

比如你只想改总数：

```js
pagination: {
  total: 200,
}
```

组件内部会自动合并成：

```js
{
  enabled: true,
  page: 1,
  pageSize: 20,
  pageField: "page",
  pageSizeField: "limit",
  total: 200,
  pageSizes: [10, 20, 50, 100],
}
```

也就是说：

- 传了的参数覆盖默认值
- 没传的参数继续使用默认值

### 默认结构

```js
pagination: {
  enabled: true,
  page: 1,
  pageSize: 20,
  pageField: "page",
  pageSizeField: "limit",
  total: 0,
  pageSizes: [10, 20, 50, 100],
}
```

### 每个参数的说明

- `enabled`
  - 是否启用分页
  - `false` 时底部分页器不显示

- `page`
  - 当前页码
  - 配合接口翻页时使用

- `pageSize`
  - 每页条数
  - 配合分页器的 `sizes` 切换

- `pageField`
  - 内置 `request` 模式下，请求里的页码字段名
  - 默认是 `page`

- `pageSizeField`
  - 内置 `request` 模式下，请求里的每页条数字段名
  - 默认是 `limit`
  - 这套 TP 后端建议保留默认值

- `total`
  - 总条数
  - 用来驱动分页器页数

- `pageSizes`
  - 分页器右下角可选的每页条数数组
  - 例如 `[10, 20, 50, 100]`

### 常见示例

只关闭分页：

```js
pagination: {
  enabled: false,
}
```

只改每页条数和总数：

```js
pagination: {
  pageSize: 50,
  total: 386,
}
```

后端字段不是 `page/limit` 时：

```js
pagination: {
  pageField: "pageNo",
  pageSizeField: "pageSize",
}
```

## 事件

- `update:options`
- `page-change`
- `export`
- `refresh`
- `loaded`
- `load-error`

### page-change

```js
function handlePageChange({ page, pageSize }) {
  // 外部自己请求列表
}
```

### loaded

```js
function handleLoaded({ list, total, raw }) {
  console.log(list, total, raw);
}
```

### load-error

```js
function handleLoadError(error) {
  console.error(error);
}
```

## 暴露的 ref API

通过 `ref` 可以拿到这些方法：

```vue
<base-table-grid ref="gridRef" v-model:options="gridOptions" />
```

```js
const gridRef = ref();
```

### API 作用总览

先看这个总览表，后面再看每个方法的示例。

#### 组件封装方法

| API | 作用 | 适合场景 |
| --- | --- | --- |
| `reload(extraParams?)` | 用当前分页和查询参数重新请求数据 | `request` 模式下主动重查 |
| `refresh()` | 回到第一页并重新请求 | 点击“刷新当前列表” |
| `getTableData()` | 获取当前表格数据 | 导出、调试、二次处理数据 |
| `getOptions()` | 获取当前完整配置 | 调试、查看实际生效配置 |
| `setData(data)` | 直接替换表格数据 | 页面自己请求后回写数据 |
| `appendRow(row)` | 追加一行数据 | 本地插入一行、乐观更新 |
| `removeRow(rowOrPredicate)` | 删除指定行数据 | 删除后本地同步列表 |
| `setLoading(loading)` | 手动控制表格 loading | 自己接管请求状态 |
| `setPage(page, pageSize?)` | 手动设置分页状态 | 外部改页码、改每页条数 |
| `setQueryParams(queryParams)` | 替换查询参数 | 搜索条件切换、重置查询 |
| `openModalEdit(row, index?)` | 打开弹窗编辑 | 常规快速表单或自定义弹窗 |

#### 底层 `el-table` 方法

| API | 作用 | 适合场景 |
| --- | --- | --- |
| `getTableRef()` | 获取底层 `el-table` 实例 | 需要直接调用原生方法 |
| `getSelectionRows()` | 获取当前勾选行 | 批量删除、批量审核 |
| `clearSelection()` | 清空勾选 | 操作完成后重置选中 |
| `toggleRowSelection()` | 切换某行勾选状态 | 默认选中指定行 |
| `toggleAllSelection()` | 切换全选状态 | 批量选择 |
| `toggleRowExpansion()` | 切换展开行 | 展开详情行 |
| `setCurrentRow()` | 设置当前高亮行 | 单选高亮、默认聚焦 |
| `clearSort()` | 清除排序 | 重置表格状态 |
| `sort(prop, order)` | 主动排序 | 默认按某列排序 |
| `clearFilter()` | 清除筛选 | 恢复默认筛选 |
| `doLayout()` | 重新计算表格布局 | 容器尺寸变化后重排 |
| `scrollTo()` | 滚动到指定位置 | 回顶部、跳到目标区域 |
| `setScrollTop()` | 设置纵向滚动位置 | 回到顶部 |
| `setScrollLeft()` | 设置横向滚动位置 | 回到左侧 |

### 组件封装方法

#### `reload(extraParams?)`

作用：

- 调用内置 `request` 重新请求数据
- 适合 `request` 模式

示例：

```js
await gridRef.value?.reload();
await gridRef.value?.reload({ keyword: "admin" });
```

#### `refresh()`

作用：

- 回到第一页再重新请求
- 等价于“点击工具栏刷新”

示例：

```js
await gridRef.value?.refresh();
```

#### `getTableData()`

作用：

- 获取当前表格数据数组

示例：

```js
const rows = gridRef.value?.getTableData();
```

#### `getOptions()`

作用：

- 获取当前合并后的完整 `options`
- 适合调试和查看实际生效配置

示例：

```js
const options = gridRef.value?.getOptions();
```

#### `setData(data)`

作用：

- 直接替换表格数据

示例：

```js
gridRef.value?.setData([{ id: 1, name: "管理员" }]);
```

#### `appendRow(row)`

作用：

- 追加一行到当前数据末尾

示例：

```js
gridRef.value?.appendRow({ id: 2, name: "测试账号" });
```

#### `removeRow(rowOrPredicate)`

作用：

- 删除指定行
- 支持传行对象
- 也支持传函数条件

示例：

```js
gridRef.value?.removeRow(currentRow);
gridRef.value?.removeRow((row) => row.id === 2);
```

#### `setLoading(loading)`

作用：

- 手动设置表格 loading

示例：

```js
gridRef.value?.setLoading(true);
```

#### `setPage(page, pageSize?)`

作用：

- 手动设置分页状态
- 不会自动请求，适合你自己控制请求流程

示例：

```js
gridRef.value?.setPage(2);
gridRef.value?.setPage(1, 50);
```

#### `setQueryParams(queryParams)`

作用：

- 替换查询参数对象

示例：

```js
gridRef.value?.setQueryParams({
  keyword: "admin",
  status: 1,
});
```

#### `openModalEdit(row, index?)`

作用：

- 打开弹窗编辑
- 常规场景走 `editing.modal.formUrl`
- 特殊场景走 `editing.modal.open`

示例：

```js
await gridRef.value?.openModalEdit(row, index);
```

### el-table 常用方法透出

#### `getTableRef()`

作用：

- 获取底层 `el-table` 实例

示例：

```js
const table = gridRef.value?.getTableRef();
```

#### `getSelectionRows()`

作用：

- 获取当前勾选行

示例：

```js
const selectedRows = gridRef.value?.getSelectionRows();
```

#### `clearSelection()`

作用：

- 清空勾选

示例：

```js
gridRef.value?.clearSelection();
```

#### `toggleRowSelection(row, selected?, ignoreSelectable?)`

作用：

- 切换某一行的勾选状态

示例：

```js
gridRef.value?.toggleRowSelection(row, true);
```

#### `toggleAllSelection()`

作用：

- 切换全选状态

示例：

```js
gridRef.value?.toggleAllSelection();
```

#### `toggleRowExpansion(row, expanded?)`

作用：

- 切换展开行

示例：

```js
gridRef.value?.toggleRowExpansion(row, true);
```

#### `setCurrentRow(row)`

作用：

- 设置当前高亮行

示例：

```js
gridRef.value?.setCurrentRow(row);
```

#### `clearSort()`

作用：

- 清除排序状态

示例：

```js
gridRef.value?.clearSort();
```

#### `sort(prop, order)`

作用：

- 主动触发表格排序

示例：

```js
gridRef.value?.sort("id", "descending");
```

#### `clearFilter(columnKeys?)`

作用：

- 清除筛选状态

示例：

```js
gridRef.value?.clearFilter();
gridRef.value?.clearFilter(["status"]);
```

#### `doLayout()`

作用：

- 表格重新布局
- 容器尺寸变化后很常用

示例：

```js
gridRef.value?.doLayout();
```

#### `scrollTo(options, yCoord?)`

作用：

- 滚动到指定位置

示例：

```js
gridRef.value?.scrollTo({ top: 0, left: 0 });
```

#### `setScrollTop(top)`

作用：

- 设置纵向滚动位置

示例：

```js
gridRef.value?.setScrollTop(0);
```

#### `setScrollLeft(left)`

作用：

- 设置横向滚动位置

示例：

```js
gridRef.value?.setScrollLeft(0);
```

## 常用场景速查

下面这些是后台页面里最常见的写法，后面可以直接抄。

### 1. 刷新当前列表

适合：

- 内置 `request` 模式
- 想保留当前分页和查询条件重新拉数据

```js
await gridRef.value?.reload();
```

### 2. 回到第一页并重新查询

适合：

- 点击“刷新”
- 切换了重要查询条件后重新查

```js
await gridRef.value?.refresh();
```

### 3. 获取当前表格数据

适合：

- 导出前拿当前页数据
- 做本地统计、调试

```js
const rows = gridRef.value?.getTableData();
```

### 4. 获取当前勾选行

适合：

- 批量删除
- 批量审核

```js
const selectedRows = gridRef.value?.getSelectionRows();
```

### 5. 清空当前勾选

适合：

- 批量操作成功后重置选中状态

```js
gridRef.value?.clearSelection();
```

### 6. 默认选中某一行

适合：

- 打开页面后默认勾选一条记录

```js
gridRef.value?.toggleRowSelection(row, true);
```

### 7. 替换整个列表数据

适合：

- 页面自己请求接口
- 请求完成后直接把数据塞给表格

```js
gridRef.value?.setData(list);
```

### 8. 追加一行数据

适合：

- 本地新增一行
- 乐观更新列表

```js
gridRef.value?.appendRow({
  id: 100,
  name: "新数据",
});
```

### 9. 删除一行数据

按对象删除：

```js
gridRef.value?.removeRow(row);
```

按条件删除：

```js
gridRef.value?.removeRow((item) => item.id === row.id);
```

### 10. 手动控制 loading

适合：

- 你自己完全接管请求流程

```js
gridRef.value?.setLoading(true);
try {
  await loadData();
} finally {
  gridRef.value?.setLoading(false);
}
```

### 11. 手动修改分页

适合：

- 搜索后回第一页
- 切换每页条数

```js
gridRef.value?.setPage(1);
gridRef.value?.setPage(1, 50);
```

### 12. 重置查询参数

适合：

- 点击“重置搜索”

```js
gridRef.value?.setQueryParams({
  keyword: "",
  status: "",
});
gridRef.value?.setPage(1);
```

### 13. 主动触发排序

适合：

- 进入页面后默认按某列排序

```js
gridRef.value?.sort("id", "descending");
```

### 14. 清空排序和筛选

适合：

- 重置表格状态

```js
gridRef.value?.clearSort();
gridRef.value?.clearFilter();
```

### 15. 重新计算表格布局

适合：

- 弹窗打开后
- tabs 切换后
- 容器宽高变化后

```js
gridRef.value?.doLayout();
```

### 16. 滚动到顶部

适合：

- 翻页后回顶部
- 点击“返回顶部”

```js
gridRef.value?.setScrollTop(0);
```

### 17. 拿到底层 `el-table` 实例

适合：

- 你需要直接调 `Element Plus` 原生方法

```js
const table = gridRef.value?.getTableRef();
table?.doLayout?.();
```

## 推荐用法

### 1. 页面自己请求数据

适合你现在大多数后台页。

- 页面管理 `searchForm`
- 页面自己调接口
- 把结果写回 `gridOptions.data / pagination.total`

### 2. 组件内部 request 模式

适合后面想进一步简化页面代码时使用。

```js
const gridOptions = ref({
  request: async (params) => {
    return await getList(params);
  },
  autoLoad: true,
  queryOnChange: false,
});
```

## CRUD 页面模板

下面这个模板比较接近你现在后台常见的“搜索 + 列表 + 分页 + 新增编辑”页面写法。

```vue
<template>
  <div class="page-fill">
    <div class="page-card">
      <div class="filter-bar">
        <el-form :inline="true" :model="searchForm">
          <el-form-item label="关键词">
            <el-input
              v-model="searchForm.keyword"
              placeholder="请输入关键词"
              clearable
            />
          </el-form-item>

          <el-form-item>
            <el-button type="primary" @click="handleSearch">查询</el-button>
            <el-button @click="handleReset">重置</el-button>
            <el-button type="primary" @click="handleCreate">新增</el-button>
          </el-form-item>
        </el-form>
      </div>

      <div class="table-area">
        <base-table-grid
          ref="gridRef"
          v-model:options="gridOptions"
          @page-change="handlePageChange"
        >
          <template #status="{ row }">
            <el-tag :type="row.status ? 'success' : 'danger'">
              {{ row.status ? "启用" : "禁用" }}
            </el-tag>
          </template>

          <template #actions="{ row }">
            <el-button link type="primary" @click="handleEdit(row)">编辑</el-button>
            <el-button link type="danger" @click="handleDelete(row)">删除</el-button>
          </template>
        </base-table-grid>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from "vue";
import BaseTableGrid from "@/components/base_table_grid.vue";
import request from "@/utils/request";
import modalForm from "@/utils/modal-form";

const gridRef = ref();

const searchForm = ref({
  keyword: "",
});

const gridOptions = ref({
  loading: false,
  data: [],
  columns: [
    { prop: "id", label: "ID", width: 90 },
    { prop: "name", label: "名称", minWidth: 180 },
    { prop: "status", label: "状态", width: 120, slot: "status" },
    { prop: "actions", label: "操作", width: 180, fixed: "right", slot: "actions" },
  ],
  table: {
    maxHeight: "100%",
    minHeight: "320px",
  },
  pagination: {
    total: 0,
  },
});

async function loadData() {
  gridOptions.value.loading = true;
  try {
    const { page, pageSize } = gridOptions.value.pagination;
    const response = await request({
      url: "/system/demo/list",
      method: "get",
      params: {
        keyword: searchForm.value.keyword,
        page,
        limit: pageSize,
      },
    });

    const list = response.list || response.data?.list || [];
    const total = response.total || response.data?.total || 0;

    gridOptions.value.data = list;
    gridOptions.value.pagination = {
      ...gridOptions.value.pagination,
      total,
    };
  } finally {
    gridOptions.value.loading = false;
  }
}

function handleSearch() {
  gridOptions.value.pagination = {
    ...gridOptions.value.pagination,
    page: 1,
  };
  loadData();
}

function handleReset() {
  searchForm.value.keyword = "";
  gridOptions.value.pagination = {
    ...gridOptions.value.pagination,
    page: 1,
  };
  loadData();
}

function handlePageChange({ page, pageSize }) {
  gridOptions.value.pagination = {
    ...gridOptions.value.pagination,
    page,
    pageSize,
  };
  loadData();
}

async function handleCreate() {
  await modalForm("/system/demo/create_form");
  loadData();
}

async function handleEdit(row) {
  await modalForm(`/system/demo/edit_form/${row.id}`);
  loadData();
}

async function handleDelete(row) {
  await request({
    url: `/system/demo/delete/${row.id}`,
    method: "delete",
  });
  loadData();
}

loadData();
</script>
```

### 这个模板适合什么场景

- 标准后台 CRUD 列表
- 页面自己控制搜索和请求
- 需要弹出快速表单做新增/编辑
- 需要接你现在 TP 后端这种 `page + limit` 分页接口

### 你后面通常只需要改这些地方

- 搜索表单字段
- `columns`
- 列表接口地址
- 新增/编辑/删除接口地址
- `slot / formatter / render` 的列定义

### 如果你想走组件内 request 模式

也可以把 `loadData` 收进去：

```js
const gridOptions = ref({
  columns: [...],
  queryParams: {
    keyword: "",
  },
  request: async (params) => {
    return await request({
      url: "/system/demo/list",
      method: "get",
      params,
    });
  },
  autoLoad: true,
  queryOnChange: false,
  pagination: {
    total: 0,
  },
});
```

这种写法页面更短，但搜索、联动、异常提示通常还是“页面自己控”更灵活。

## 当前试点页面

- `src/views/system/admin/index.vue`
- `src/views/system/role/index.vue`
- `src/views/system/log/index.vue`

## 已知边界

这不是 `vxe-table` 替代品，它更像一层轻量业务表格封装。

当前没有内建：

- 树表格
- 虚拟滚动
- 汇总
- 单元格编辑
- 列拖拽
- 高级筛选面板

如果后面要扩展，优先建议继续沿着 `Element Plus` 生态补业务能力，而不是再引重表格库。
