<template>
  <div class="base-crud-grid">
    <!--
      顶部工具栏
      说明：
      1. 标题、刷新、导出都统一从 options.toolbar 中读取
      2. 左右两侧都保留插槽，方便你后续塞“新增按钮 / 批量操作 / 额外筛选项”
      3. 这里只做轻量封装，不急着做打印、列显隐、全屏这些重能力
    -->
    <div v-if="showToolbar" class="crud-toolbar">
      <div class="crud-toolbar__left">
        <div v-if="toolbarOptions.title" class="crud-toolbar__title">
          {{ toolbarOptions.title }}
        </div>
        <slot name="toolbar-left" />
      </div>

      <div class="crud-toolbar__right">
        <slot name="toolbar-right" />

        <el-button
          v-if="toolbarOptions.refresh"
          size="small"
          :loading="innerLoading"
          @click="handleRefresh"
        >
          刷新
        </el-button>

        <el-button
          v-if="toolbarOptions.export"
          size="small"
          @click="handleExport"
        >
          导出
        </el-button>
      </div>
    </div>

    <!--
      表格主体
      渲染优先级：render > slot > formatter > 默认文本
      这样能最大程度模拟你在 vxe-grid 里列配置写法的体验
    -->
    <el-table
      ref="tableRef"
      v-loading="innerLoading"
      :data="tableData"
      border
      class="crud-table"
      :style="tableStyle"
      v-bind="mergedTableProps"
      @cell-dblclick="handleCellDblclick"
    >
      <el-table-column
        v-for="col in normalizedColumns"
        :key="col.prop || col.type || col.label"
        :type="col.type"
        :prop="col.prop"
        :label="col.label"
        :width="col.width"
        :min-width="col.minWidth"
        :fixed="col.fixed"
        :align="col.align || 'center'"
        :header-align="col.headerAlign || col.align || 'center'"
        :show-overflow-tooltip="col.showOverflowTooltip ?? false"
      >
        <template #default="scope">
          <!--
            方式1：render
            最接近你现在 vxe 的用法
            例如：
            render: ({ row }) => h('span', { class: 'status' }, row.status_text)
          -->
          <slot
            v-if="
              isRowEditing(scope.row, scope.$index) &&
              isColumnEditable(col) &&
              col.editorSlot
            "
            :name="col.editorSlot"
            v-bind="{
              ...scope,
              column: col,
              modelValue: getEditValue(col.prop),
              updateModelValue: (value) => setEditValue(col.prop, value),
              commitEdit: () => handleEditorCommit(scope.row, scope.$index),
            }"
          />

          <BaseTableGridCellEditor
            v-else-if="isRowEditing(scope.row, scope.$index) && isColumnEditable(col)"
            :column="col"
            :model-value="getEditValue(col.prop)"
            @update:model-value="setEditValue(col.prop, $event)"
            @commit="handleEditorCommit(scope.row, scope.$index)"
          />

          <RenderVNode
            v-else-if="col.render"
            :renderer="col.render"
            :scope="scope"
          />

          <!--
            方式2：slot
            适合更复杂的内容，比如按钮组、图片预览、下拉菜单
          -->
          <div
            v-else-if="col.slot"
            :class="[
              'crud-cell-slot',
              col.slot === 'actions' || /操作/.test(String(col.label || ''))
                ? 'crud-cell-slot--actions'
                : '',
            ]"
          >
            <slot
              :name="col.slot"
              v-bind="scope"
            />
          </div>

          <!--
            方式3：formatter
            适合文本格式化，例如时间、金额、状态文案
          -->
          <span v-else-if="col.formatter">
            <span class="crud-cell-text">
              {{ col.formatter(scope.row, col, scope.row[col.prop], scope.$index) }}
            </span>
          </span>

          <!-- 默认展示 -->
          <span v-else class="crud-cell-text">
            {{ scope.row[col.prop] }}
          </span>
        </template>
      </el-table-column>

      <template #empty>
        <slot name="empty">
          <el-empty description="暂无数据" />
        </slot>
      </template>
    </el-table>

    <!-- 分页 -->
    <div v-if="showPagination" class="crud-pagination">
      <el-pagination
        background
        layout="total, sizes, prev, pager, next, jumper"
        :current-page="paginationState.page"
        :page-size="paginationState.pageSize"
        :page-sizes="paginationState.pageSizes || [10, 20, 50, 100]"
        :total="paginationState.total"
        @current-change="handleCurrentChange"
        @size-change="handleSizeChange"
      />
    </div>
  </div>
</template>

<script setup>
/**
 * BaseCrudGrid（options 风格版）
 * ------------------------------------------------------------------
 * 目标：
 * 1. 尽量靠近你原来使用 vxe-grid 时的“一个 options 管很多东西”的习惯
 * 2. 页面层尽量只传一个 options，而不是 columns / pagination / toolbar 一堆散变量
 * 3. 底层仍然是 Element Plus，方便后续按你的想法继续扩展
 */
import { ref, useAttrs } from "vue";
import BaseTableGridCellEditor from "@/components/base-table-grid/cell-editor.vue";
import RenderVNode from "@/components/base-table-grid/render-vnode";
import { useGridEditing } from "@/components/base-table-grid/use-grid-editing";
import { useGridMethods } from "@/components/base-table-grid/use-grid-methods";
import { useGridOptions } from "@/components/base-table-grid/use-grid-options";
import { useGridRequest } from "@/components/base-table-grid/use-grid-request";

const props = defineProps({
  options: {
    type: Object,
    default: () => ({}),
  },
});
const attrs = useAttrs();
const tableRef = ref();

const emit = defineEmits([
  "update:options",
  "page-change",
  "export",
  "refresh",
  "loaded",
  "load-error",
  "edit-trigger",
  "edit-start",
  "edit-cancel",
  "edit-save",
  "edit-modal-open",
  "edit-modal-success",
]);

const {
  mergedOptions,
  tableData,
  normalizedColumns,
  toolbarOptions,
  mergedTableProps,
  tableStyle,
  showToolbar,
  paginationState,
  showPagination,
  hasOptionsBinding,
  updateOptions,
} = useGridOptions(props, emit, attrs);

const {
  innerLoading,
  loadData,
  handleRefresh,
  handleExport,
  handleCurrentChange,
  handleSizeChange,
} = useGridRequest({
  mergedOptions,
  paginationState,
  tableData,
  updateOptions,
  emit,
});

const {
  editingOptions,
  getRowKey,
  isColumnEditable,
  isRowEditing,
  getEditValue,
  setEditValue,
  startEditRow,
  cancelEditRow,
  saveEditRow,
  openModalEdit,
} = useGridEditing({
  mergedOptions,
  tableData,
  updateOptions,
  hasOptionsBinding,
  emit,
});

function resolveMatchedColumn(columnContext) {
  if (!columnContext) return null;
  return (
    normalizedColumns.value.find((item) => {
      if (item.prop && columnContext.property) {
        return item.prop === columnContext.property;
      }
      if (item.type && columnContext.type) {
        return item.type === columnContext.type;
      }
      return item.label && columnContext.label
        ? item.label === columnContext.label
        : false;
    }) || null
  );
}

function handleCellDblclick(row, column, cell, event) {
  if (editingOptions.value.trigger !== "dblclick") return;
  const matchedColumn = resolveMatchedColumn(column);
  if (!matchedColumn || !isColumnEditable(matchedColumn)) return;
  const rowIndex = tableData.value.findIndex(
    (item, index) => getRowKey(item, index) === getRowKey(row, index)
  );
  startEditRow(row, rowIndex >= 0 ? rowIndex : 0);
  emit("edit-trigger", {
    trigger: "dblclick",
    row,
    column: matchedColumn,
    cell,
    event,
  });
}

function handleEditorCommit(row, index) {
  if (!editingOptions.value.autoSave) return;
  saveEditRow(row, index);
}

defineExpose(
  {
    ...useGridMethods({
      tableRef,
      tableData,
      mergedOptions,
      paginationState,
      updateOptions,
      loadData,
      handleRefresh,
    }),
    startEditRow,
    cancelEditRow,
    saveEditRow,
    openModalEdit,
    isRowEditing,
    getEditValue,
    setEditValue,
  }
);
</script>

<style scoped>
.base-crud-grid {
  width: 100%;
  min-width: 0;
}

.crud-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 12px;
}

.crud-toolbar__left,
.crud-toolbar__right {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.crud-toolbar__left {
  min-width: 0;
}

.crud-toolbar__right {
  justify-content: flex-end;
}

.crud-toolbar__title {
  font-size: 16px;
  font-weight: 600;
  color: var(--text);
}

.crud-pagination {
  display: flex;
  justify-content: flex-end;
  margin-top: 16px;
}

.crud-table {
  width: 100%;
  min-height: var(--crud-table-min-height);
  max-height: var(--crud-table-max-height);
}

.crud-cell-slot {
  width: 100%;
  min-width: 0;
  overflow: hidden;
}

.crud-cell-slot--actions {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  flex-wrap: wrap;
}

.crud-cell-text {
  display: block;
  width: 100%;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
</style>
