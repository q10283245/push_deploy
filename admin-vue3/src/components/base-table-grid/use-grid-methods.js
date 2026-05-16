export function useGridMethods({
  tableRef,
  tableData,
  mergedOptions,
  paginationState,
  updateOptions,
  loadData,
  handleRefresh,
}) {
  function getTableRef() {
    return tableRef.value;
  }

  function getSelectionRows() {
    return tableRef.value?.getSelectionRows?.() || [];
  }

  function clearSelection() {
    tableRef.value?.clearSelection?.();
  }

  function toggleRowSelection(row, selected, ignoreSelectable = true) {
    tableRef.value?.toggleRowSelection?.(row, selected, ignoreSelectable);
  }

  function toggleAllSelection() {
    tableRef.value?.toggleAllSelection?.();
  }

  function toggleRowExpansion(row, expanded) {
    tableRef.value?.toggleRowExpansion?.(row, expanded);
  }

  function setCurrentRow(row) {
    tableRef.value?.setCurrentRow?.(row);
  }

  function clearSort() {
    tableRef.value?.clearSort?.();
  }

  function sort(prop, order) {
    tableRef.value?.sort?.(prop, order);
  }

  function clearFilter(columnKeys) {
    tableRef.value?.clearFilter?.(columnKeys);
  }

  function doLayout() {
    tableRef.value?.doLayout?.();
  }

  function scrollTo(options, yCoord) {
    tableRef.value?.scrollTo?.(options, yCoord);
  }

  function setScrollTop(top) {
    tableRef.value?.setScrollTop?.(top);
  }

  function setScrollLeft(left) {
    tableRef.value?.setScrollLeft?.(left);
  }

  function setData(data = []) {
    updateOptions({
      data: Array.isArray(data) ? data : [],
    });
  }

  function appendRow(row) {
    const nextData = [...tableData.value, row];
    updateOptions({
      data: nextData,
    });
    return nextData;
  }

  function removeRow(rowOrPredicate) {
    let nextData = tableData.value;
    if (typeof rowOrPredicate === "function") {
      nextData = tableData.value.filter(
        (item, index) => !rowOrPredicate(item, index)
      );
    } else {
      nextData = tableData.value.filter((item) => item !== rowOrPredicate);
    }
    updateOptions({
      data: nextData,
    });
    return nextData;
  }

  function setLoading(loading) {
    updateOptions({
      loading: Boolean(loading),
    });
  }

  function setPage(page, pageSize = paginationState.pageSize) {
    paginationState.page = Number(page || 1);
    paginationState.pageSize = Number(
      pageSize || paginationState.pageSize || 20
    );
    updateOptions({
      pagination: {
        ...mergedOptions.value.pagination,
        page: paginationState.page,
        pageSize: paginationState.pageSize,
        total: paginationState.total,
      },
    });
  }

  function setQueryParams(queryParams = {}) {
    updateOptions({
      queryParams: {
        ...(queryParams || {}),
      },
    });
  }

  return {
    reload: loadData,
    refresh: handleRefresh,
    getTableData: () => tableData.value,
    getOptions: () => mergedOptions.value,
    getTableRef,
    getSelectionRows,
    clearSelection,
    toggleRowSelection,
    toggleAllSelection,
    toggleRowExpansion,
    setCurrentRow,
    clearSort,
    sort,
    clearFilter,
    doLayout,
    scrollTo,
    setScrollTop,
    setScrollLeft,
    setData,
    appendRow,
    removeRow,
    setLoading,
    setPage,
    setQueryParams,
  };
}
