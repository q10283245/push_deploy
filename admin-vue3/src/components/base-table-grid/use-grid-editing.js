import { computed, ref } from "vue";
import modalForm from "@/utils/modal-form.js";

function cloneRow(row = {}) {
  return JSON.parse(JSON.stringify(row || {}));
}

export function useGridEditing({
  mergedOptions,
  tableData,
  updateOptions,
  hasOptionsBinding,
  emit,
}) {
  const editingRowKey = ref(null);
  const editingRowData = ref({});

  const editingOptions = computed(() => ({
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
    ...((mergedOptions.value && mergedOptions.value.editing) || {}),
    modal: {
      enabled: false,
      type: "form",
      formUrl: null,
      open: null,
      afterSubmit: null,
      ...(((mergedOptions.value && mergedOptions.value.editing) || {}).modal || {}),
    },
  }));

  function getRowKey(row, index = 0) {
    const keyField = editingOptions.value.rowKey || "id";
    return row?.[keyField] ?? index;
  }

  function isColumnEditable(column) {
    return Boolean(
      editingOptions.value.enabled &&
        column &&
        column.type !== "selection" &&
        column.type !== "index" &&
        column.type !== "expand" &&
        column.editable !== false &&
        (column.editor || column.editorSlot)
    );
  }

  function isRowEditing(row, index = 0) {
    return editingRowKey.value === getRowKey(row, index);
  }

  function getEditValue(prop) {
    return editingRowData.value?.[prop];
  }

  function setEditValue(prop, value) {
    editingRowData.value = {
      ...editingRowData.value,
      [prop]: value,
    };
  }

  function startEditRow(row, index = 0) {
    if (!editingOptions.value.enabled) return;
    editingRowKey.value = getRowKey(row, index);
    editingRowData.value = cloneRow(row);
    emit("edit-start", {
      row: cloneRow(row),
      index,
      rowKey: editingRowKey.value,
    });
  }

  function cancelEditRow(row, index = 0) {
    const canceledRow = row ? cloneRow(row) : cloneRow(editingRowData.value);
    const canceledKey =
      editingRowKey.value ?? (row ? getRowKey(row, index) : null);
    editingRowKey.value = null;
    editingRowData.value = {};
    emit("edit-cancel", {
      row: canceledRow,
      index,
      rowKey: canceledKey,
    });
  }

  async function saveEditRow(row, index = 0) {
    if (!editingOptions.value.enabled || !isRowEditing(row, index)) {
      return row;
    }

    let nextRow = cloneRow(editingRowData.value);
    const currentKey = getRowKey(row, index);

    if (typeof editingOptions.value.beforeSave === "function") {
      const beforeResult = await editingOptions.value.beforeSave({
        row: nextRow,
        rawRow: cloneRow(row),
        index,
        rowKey: currentKey,
      });
      if (beforeResult === false) {
        return false;
      }
      if (beforeResult && typeof beforeResult === "object") {
        nextRow = beforeResult;
      }
    }

    if (typeof editingOptions.value.onSave === "function") {
      const saveResult = await editingOptions.value.onSave({
        row: nextRow,
        rawRow: cloneRow(row),
        index,
        rowKey: currentKey,
      });
      if (saveResult === false) {
        return false;
      }
      if (saveResult && typeof saveResult === "object") {
        nextRow = saveResult;
      }
    }

    const nextData = tableData.value.map((item, itemIndex) =>
      getRowKey(item, itemIndex) === currentKey ? nextRow : item
    );

    if (hasOptionsBinding.value) {
      updateOptions({
        data: nextData,
      });
    } else if (row && typeof row === "object") {
      Object.keys(row).forEach((key) => {
        if (!(key in nextRow)) {
          delete row[key];
        }
      });
      Object.assign(row, nextRow);
    }

    editingRowKey.value = null;
    editingRowData.value = {};

    emit("edit-save", {
      row: cloneRow(nextRow),
      rawRow: cloneRow(row),
      index,
      rowKey: currentKey,
    });

    return nextRow;
  }

  function resolveModalUrl(row, index = 0) {
    const formUrl = editingOptions.value.modal?.formUrl;
    if (typeof formUrl === "function") {
      return formUrl({
        row: cloneRow(row),
        index,
        rowKey: getRowKey(row, index),
      });
    }
    return formUrl;
  }

  async function openModalEdit(row, index = 0, extra = {}) {
    const modalOptions = editingOptions.value.modal || {};
    const payload = {
      row: cloneRow(row),
      index,
      rowKey: getRowKey(row, index),
      extra,
    };

    emit("edit-modal-open", payload);

    if (modalOptions.type === "custom" && typeof modalOptions.open === "function") {
      const result = await modalOptions.open(payload);
      if (typeof modalOptions.afterSubmit === "function") {
        await modalOptions.afterSubmit({
          ...payload,
          result,
        });
      }
      emit("edit-modal-success", {
        ...payload,
        result,
      });
      return result;
    }

    const url = resolveModalUrl(row, index);
    if (!url) return false;

    const result = await modalForm(url);
    if (typeof modalOptions.afterSubmit === "function") {
      await modalOptions.afterSubmit({
        ...payload,
        result,
      });
    }
    emit("edit-modal-success", {
      ...payload,
      result,
    });
    return result;
  }

  return {
    editingOptions,
    editingRowKey,
    editingRowData,
    getRowKey,
    isColumnEditable,
    isRowEditing,
    getEditValue,
    setEditValue,
    startEditRow,
    cancelEditRow,
    saveEditRow,
    openModalEdit,
  };
}
