<template>
  <div class="wang-editor-wrap">
    <Toolbar
      class="wang-toolbar"
      :editor="editorRef"
      :default-config="toolbarConfig"
      :mode="mode"
    />
    <Editor
      class="wang-editor"
      :style="{ height: `${height}px` }"
      :default-config="editorConfig"
      :model-value="modelValue"
      :mode="mode"
      @on-created="handleCreated"
      @on-change="handleChange"
    />
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, shallowRef } from "vue";
import { Editor, Toolbar } from "@wangeditor/editor-for-vue";
import { getToken } from "@/utils/auth";
import "@wangeditor/editor/dist/css/style.css";

const props = defineProps({
  modelValue: {
    type: String,
    default: "",
  },
  height: {
    type: Number,
    default: 400,
  },
  placeholder: {
    type: String,
    default: "请输入内容",
  },
  disabled: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(["update:modelValue"]);

const editorRef = shallowRef();
const mode = "default";

const toolbarConfig = {
  excludeKeys: ["group-video", "insertTable", "todo"],
};

const editorConfig = computed(() => ({
  placeholder: props.placeholder,
  readOnly: props.disabled,
  MENU_CONF: {
    uploadImage: {
      server: `${import.meta.env.VITE_BASE_API || "/dev_api"}/utils/upload_img`,
      fieldName: "file",
      headers: {
        Authorization: `bearer ${getToken()}`,
      },
      maxFileSize: 30 * 1024 * 1024,
      allowedFileTypes: ["image/*"],
      customInsert(res, insertFn) {
        const url = res?.data?.src || res?.data?.url || res?.data || "";
        if (url) {
          insertFn(url);
        }
      },
    },
  },
}));

function handleCreated(editor) {
  editorRef.value = editor;
}

function handleChange(editor) {
  emit("update:modelValue", editor.getHtml());
}

onBeforeUnmount(() => {
  const editor = editorRef.value;
  if (editor) {
    editor.destroy();
  }
});
</script>

<style scoped>
.wang-editor-wrap {
  width: 100%;
  border: 1px solid var(--line);
  border-radius: 12px;
  overflow: hidden;
  background: var(--panel);
}

.wang-toolbar {
  border-bottom: 1px solid var(--line);
}

.wang-editor {
  overflow-y: hidden;
}

html.dark .wang-editor-wrap :deep(.w-e-toolbar),
html.dark .wang-editor-wrap :deep(.w-e-text-container),
html.dark .wang-editor-wrap :deep(.w-e-bar),
html.dark .wang-editor-wrap :deep(.w-e-menu-tooltip-v5) {
  background-color: var(--panel) !important;
  color: var(--text) !important;
  border-color: var(--line) !important;
}

html.dark .wang-editor-wrap :deep(.w-e-toolbar) {
  border-bottom-color: var(--line) !important;
}

html.dark .wang-editor-wrap :deep(.w-e-bar-item),
html.dark .wang-editor-wrap :deep(.w-e-bar-divider) {
  color: var(--text) !important;
  border-color: var(--line) !important;
}

html.dark .wang-editor-wrap :deep(.w-e-bar-item:hover),
html.dark .wang-editor-wrap :deep(.w-e-bar-item-active) {
  background-color: var(--brand-soft) !important;
}

html.dark .wang-editor-wrap :deep(.w-e-text-placeholder) {
  color: var(--text-soft) !important;
}

html.dark .wang-editor-wrap :deep(.w-e-scroll),
html.dark .wang-editor-wrap :deep(.w-e-text-container [data-slate-editor]) {
  background-color: var(--panel) !important;
  color: var(--text) !important;
}

html.dark .wang-editor-wrap :deep(.w-e-panel-content),
html.dark .wang-editor-wrap :deep(.w-e-drop-panel),
html.dark .wang-editor-wrap :deep(.w-e-modal),
html.dark .wang-editor-wrap :deep(.w-e-select-list) {
  background-color: var(--panel-soft) !important;
  border-color: var(--line) !important;
  color: var(--text) !important;
}

html.dark .wang-editor-wrap :deep(input),
html.dark .wang-editor-wrap :deep(textarea),
html.dark .wang-editor-wrap :deep(select) {
  background-color: var(--panel-soft) !important;
  border-color: var(--line) !important;
  color: var(--text) !important;
}
</style>
