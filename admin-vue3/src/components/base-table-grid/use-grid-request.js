import { computed, onMounted, ref, watch } from "vue";

export function useGridRequest({
  mergedOptions,
  paginationState,
  tableData,
  updateOptions,
  emit,
}) {
  const requestLoading = ref(false);
  const innerLoading = computed(
    () => !!mergedOptions.value.loading || requestLoading.value
  );

  async function loadData(extraParams = {}) {
    const request = mergedOptions.value.request;
    if (!request) return;

    requestLoading.value = true;
    try {
      const pageField = mergedOptions.value.pagination?.pageField || "page";
      const pageSizeField =
        mergedOptions.value.pagination?.pageSizeField || "limit";
      const params = {
        ...(mergedOptions.value.queryParams || {}),
        ...extraParams,
      };
      params[pageField] = paginationState.page;
      params[pageSizeField] = paginationState.pageSize;

      const res = await request(params);
      const list = res?.list ?? res?.data?.list ?? [];
      const total = res?.total ?? res?.data?.total ?? 0;

      updateOptions({
        data: Array.isArray(list) ? list : [],
        pagination: {
          ...mergedOptions.value.pagination,
          page: paginationState.page,
          pageSize: paginationState.pageSize,
          total: Number(total || 0),
        },
      });

      emit("loaded", {
        list: Array.isArray(list) ? list : [],
        total: Number(total || 0),
        raw: res,
      });
    } catch (error) {
      emit("load-error", error);
      throw error;
    } finally {
      requestLoading.value = false;
    }
  }

  async function handleRefresh() {
    paginationState.page = 1;
    updateOptions({
      pagination: {
        ...mergedOptions.value.pagination,
        page: 1,
      },
    });
    emit("refresh");
    await loadData();
  }

  function handleExport() {
    emit("export", {
      pagination: { ...paginationState },
      queryParams: mergedOptions.value.queryParams || {},
      data: tableData.value,
      columns: mergedOptions.value.columns || [],
    });
  }

  async function handleCurrentChange(page) {
    paginationState.page = page;

    updateOptions({
      pagination: {
        ...mergedOptions.value.pagination,
        page,
        pageSize: paginationState.pageSize,
        total: paginationState.total,
      },
    });

    emit("page-change", {
      page,
      pageSize: paginationState.pageSize,
    });

    if (mergedOptions.value.request) {
      await loadData();
    }
  }

  async function handleSizeChange(pageSize) {
    paginationState.page = 1;
    paginationState.pageSize = pageSize;

    updateOptions({
      pagination: {
        ...mergedOptions.value.pagination,
        page: 1,
        pageSize,
        total: paginationState.total,
      },
    });

    emit("page-change", {
      page: 1,
      pageSize,
    });

    if (mergedOptions.value.request) {
      await loadData();
    }
  }

  onMounted(() => {
    if (mergedOptions.value.request && mergedOptions.value.autoLoad) {
      loadData();
    }
  });

  watch(
    () => mergedOptions.value.queryParams,
    () => {
      if (
        !mergedOptions.value.request ||
        !mergedOptions.value.autoLoad ||
        !mergedOptions.value.queryOnChange
      )
        return;

      paginationState.page = 1;
      updateOptions({
        pagination: {
          ...mergedOptions.value.pagination,
          page: 1,
        },
      });
      loadData();
    },
    { deep: true }
  );

  return {
    requestLoading,
    innerLoading,
    loadData,
    handleRefresh,
    handleExport,
    handleCurrentChange,
    handleSizeChange,
  };
}
