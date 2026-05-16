import { computed, reactive, watch } from "vue";

export const defaultOptions = {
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
    // 是否启用分页
    enabled: true,
    // 当前页码
    page: 1,
    // 每页条数
    pageSize: 20,
    // request 模式下，页码字段名
    pageField: "page",
    // request 模式下，每页条数字段名
    pageSizeField: "limit",
    // 总条数
    total: 0,
    // 分页器可选的每页条数
    pageSizes: [10, 20, 50, 100],
  },
};

export function useGridOptions(props, emit, attrs) {
  function isActionColumn(column = {}) {
    return Boolean(
      column.slot === "actions" ||
        /操作/.test(String(column.label || "")) ||
        /actions?/i.test(String(column.prop || ""))
    );
  }

  function resolveDefaultColumnWidth(column = {}) {
    if (column.width != null || column.minWidth != null) {
      return {
        width: column.width,
        minWidth: column.minWidth,
      };
    }

    if (column.type === "selection") {
      return { width: 55 };
    }

    if (column.type === "index") {
      return { width: 70 };
    }

    if (isActionColumn(column)) {
      return { minWidth: 180 };
    }

    if (column.editor === "switch") {
      return { minWidth: 120 };
    }

    if (column.editor === "select") {
      return { minWidth: 160 };
    }

    const title = String(column.label || column.prop || "");
    const computedWidth = Math.min(
      Math.max(title.length * 18 + 72, 120),
      240
    );

    return { minWidth: computedWidth };
  }

  /**
   * 做一层合并后的 options 视图
   * 注意：
   * 1. 这里只是读取方便，不直接修改 computed 结果
   * 2. pagination / toolbar / table 都支持“部分传参”
   * 3. 也就是你只传 pagination: { total: 200 } 时，其余字段仍然走默认值
   */
  const mergedOptions = computed(() => {
    const source = props.options || {};
    return {
      ...defaultOptions,
      ...source,
      toolbar: {
        ...defaultOptions.toolbar,
        ...(source.toolbar || {}),
      },
      pagination: {
        ...defaultOptions.pagination,
        ...(source.pagination || {}),
      },
      editing: {
        ...(defaultOptions.editing || {}),
        ...(source.editing || {}),
      },
      table: {
        ...defaultOptions.table,
        ...(source.table || {}),
      },
    };
  });

  const tableData = computed(() =>
    Array.isArray(mergedOptions.value.data) ? mergedOptions.value.data : []
  );

  const normalizedColumns = computed(() =>
    (mergedOptions.value.columns || []).map((item) => {
      const widthConfig = resolveDefaultColumnWidth(item);
      const actionConfig =
        isActionColumn(item) && item.fixed == null ? { fixed: "right" } : {};
      return {
        align: "center",
        ...widthConfig,
        ...actionConfig,
        ...item,
      };
    })
  );

  const toolbarOptions = computed(() => mergedOptions.value.toolbar || {});

  const mergedTableProps = computed(() => {
    const tableConfig = mergedOptions.value.table || {};
    return {
      stripe: true,
      maxHeight: tableConfig.height
        ? undefined
        : tableConfig.maxHeight ?? "100%",
      ...tableConfig,
    };
  });

  const tableStyle = computed(() => {
    const tableConfig = mergedOptions.value.table || {};
    return {
      "--crud-table-min-height": tableConfig.minHeight || "320px",
      "--crud-table-max-height": tableConfig.maxHeight || "100%",
    };
  });

  const showToolbar = computed(
    () =>
      !!toolbarOptions.value.title ||
      !!toolbarOptions.value.refresh ||
      !!toolbarOptions.value.export
  );

  const paginationState = reactive({
    page: 1,
    pageSize: 20,
    total: 0,
    pageSizes: [10, 20, 50, 100],
  });

  watch(
    () => mergedOptions.value.pagination,
    (val) => {
      paginationState.page = Number(val?.page || 1);
      paginationState.pageSize = Number(val?.pageSize || 20);
      paginationState.total = Number(val?.total || 0);
      paginationState.pageSizes = val?.pageSizes || [10, 20, 50, 100];
    },
    { immediate: true, deep: true }
  );

  const showPagination = computed(
    () => mergedOptions.value.pagination?.enabled !== false
  );

  const hasOptionsBinding = computed(
    () => typeof attrs["onUpdate:options"] === "function"
  );

  function updateOptions(patch = {}) {
    const current = props.options || {};
    const next = {
      ...current,
      ...patch,
      toolbar: {
        ...(current.toolbar || {}),
        ...(patch.toolbar || {}),
      },
      pagination: {
        ...(current.pagination || {}),
        ...(patch.pagination || {}),
      },
      editing: {
        ...(current.editing || {}),
        ...(patch.editing || {}),
      },
      table: {
        ...(current.table || {}),
        ...(patch.table || {}),
      },
    };
    if (hasOptionsBinding.value) {
      emit("update:options", next);
    }
  }

  return {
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
  };
}
