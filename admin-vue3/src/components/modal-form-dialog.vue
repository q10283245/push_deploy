<template>
  <el-dialog
    v-model="visible"
    :title="title"
    :width="width"
    :top="top"
    :fullscreen="fullscreen"
    :append-to-body="true"
    :close-on-click-modal="false"
    :close-on-press-escape="true"
    :destroy-on-close="true"
    :class="customClass"
    :before-close="handleBeforeClose"
    @closed="emit('close')"
  >
    <div class="fc-modal-form-body">
      <form-create-renderer
        ref="rendererRef"
        :schema="schema"
        :hide-default-actions="true"
        @submitted="handleSubmitted"
      />
    </div>

    <template #footer>
      <span class="dialog-footer">
        <el-button :disabled="submitting" @click="visible = false">{{ cancelText }}</el-button>
        <el-button type="primary" :loading="submitting" @click="handleConfirm">{{ confirmText }}</el-button>
      </span>
    </template>
  </el-dialog>

  <el-dialog
    v-model="confirmVisible"
    title="确认取消"
    width="420px"
    append-to-body
    :close-on-click-modal="false"
    :close-on-press-escape="true"
    class="cancel-confirm-dialog"
  >
    <p class="confirm-text">当前表单已修改，未保存的内容将丢失。确认取消吗？</p>
    <template #footer>
      <span class="dialog-footer">
        <el-button @click="confirmVisible = false">继续编辑</el-button>
        <el-button type="primary" @click="confirmCancel">确认取消</el-button>
      </span>
    </template>
  </el-dialog>
</template>

<script setup>
import { nextTick, onMounted, ref } from "vue";
import FormCreateRenderer from "@/components/form-create-renderer.vue";

const props = defineProps({
  schema: {
    type: Object,
    required: true,
  },
  title: {
    type: String,
    default: "表单",
  },
  width: {
    type: String,
    default: "660px",
  },
  top: {
    type: String,
    default: "10vh",
  },
  fullscreen: {
    type: Boolean,
    default: false,
  },
  customClass: {
    type: String,
    default: "fc-modal-form",
  },
  confirmText: {
    type: String,
    default: "确定",
  },
  cancelText: {
    type: String,
    default: "取消",
  },
});

const emit = defineEmits(["close", "submitted"]);

const visible = ref(true);
const confirmVisible = ref(false);
const submitting = ref(false);
const rendererRef = ref();
const initialSnapshot = ref("");
const allowCloseOnce = ref(false);
let pendingDone = null;

function stableSnapshot(value) {
  return JSON.stringify(value || {});
}

function syncInitialSnapshot() {
  nextTick(() => {
    initialSnapshot.value = stableSnapshot(rendererRef.value?.getFormData?.());
  });
}

function isDirty() {
  return stableSnapshot(rendererRef.value?.getFormData?.()) !== initialSnapshot.value;
}

async function handleBeforeClose(done) {
  if (allowCloseOnce.value) {
    allowCloseOnce.value = false;
    done();
    return;
  }

  if (submitting.value) {
    return;
  }

  if (!isDirty()) {
    done();
    return;
  }

  pendingDone = done;
  confirmVisible.value = true;
}

async function handleConfirm() {
  if (!rendererRef.value?.submit) {
    return;
  }

  submitting.value = true;
  try {
    await rendererRef.value.submit();
  } finally {
    submitting.value = false;
  }
}

function handleSubmitted(payload, response) {
  allowCloseOnce.value = true;
  visible.value = false;
  emit("submitted", payload, response);
}

function confirmCancel() {
  confirmVisible.value = false;
  allowCloseOnce.value = true;
  const done = pendingDone;
  pendingDone = null;
  if (done) {
    done();
    return;
  }
  visible.value = false;
}

onMounted(() => {
  syncInitialSnapshot();
});
</script>

<style scoped>
.fc-modal-form-body {
  max-height: calc(100vh - 220px);
  overflow-y: auto;
  overflow-x: hidden;
  padding-bottom: 8px;
}

.confirm-text {
  margin: 0;
  line-height: 1.7;
  color: var(--text-soft);
}
</style>
