<template>
  <div class="media-upload">
    <div v-if="isFileMode && normalizedFiles.length" class="file-list">
      <div
        v-for="(item, index) in normalizedFiles"
        :key="`${item.url || item.name}-${index}`"
        class="file-item"
      >
        <a class="file-link" @click.prevent="openFile(item.url)">
          <el-icon class="file-link-icon"><Document /></el-icon>
          <span class="file-link-name">{{ item.name || basename(item.url) }}</span>
        </a>
        <el-icon class="file-close" @click.stop="removeAt(index)"><Close /></el-icon>
      </div>
    </div>

    <div v-else-if="normalizedFiles.length" class="card-list">
      <div
        v-for="(item, index) in normalizedFiles"
        :key="`${item.url || item.name}-${index}`"
        class="card-item"
        :style="cardStyle"
      >
        <el-image
          v-if="isImage(item.url)"
          class="card-image"
          :src="resolveAssetUrl(item.url)"
          :preview-src-list="previewImages"
          :initial-index="getImageIndex(index)"
          fit="cover"
          preview-teleported
        />

        <div
          v-else-if="isVideo(item.url)"
          class="video-thumb"
          @click="previewVideo(resolveAssetUrl(item.url))"
        >
          <video :src="resolveAssetUrl(item.url)" muted playsinline preload="metadata" />
          <div class="video-play">▶</div>
        </div>

        <div v-else class="fallback-card" @click="openFile(item.url)">
          <el-icon class="fallback-icon"><Document /></el-icon>
          <span class="fallback-name">{{ item.name || basename(item.url) }}</span>
        </div>

        <el-icon class="card-close" @click.stop="removeAt(index)"><Close /></el-icon>
      </div>
    </div>

    <el-upload
      v-if="normalizedFiles.length < uploadLimit"
      :show-file-list="false"
      :http-request="handleUpload"
      :before-upload="beforeUpload"
      :multiple="uploadLimit > 1"
      :accept="uploadAccept"
      class="upload-trigger"
    >
      <el-button type="primary">
        上传{{ isImageMode ? "图片" : isVideoMode ? "视频" : "文件" }}
      </el-button>
      <p class="upload-tip">
        最多 {{ uploadLimit }} 个文件
        <template v-if="maxSize">，单个不超过 {{ maxSize }} MB</template>
      </p>
    </el-upload>

    <el-dialog
      v-model="videoDialog"
      title="视频预览"
      width="60%"
      append-to-body
      destroy-on-close
      class="video-preview-dialog"
    >
      <video
        v-if="currentVideoUrl"
        :src="currentVideoUrl"
        controls
        autoplay
        class="video-preview-player"
      />
    </el-dialog>
  </div>
</template>

<script setup>
import axios from "axios";
import { computed, getCurrentInstance, ref } from "vue";
import { Close, Document } from "@element-plus/icons-vue";
import { ElMessage } from "element-plus";
import { resolveAssetUrl } from "@/utils/asset-url";
import { getToken } from "@/utils/auth";

const props = defineProps({
  modelValue: {
    type: [String, Array],
    default: "",
  },
  value: {
    type: [String, Array],
    default: "",
  },
  initialFiles: {
    type: [String, Array],
    default: "",
  },
  fileType: {
    type: String,
    default: "image",
  },
  uploadLimit: {
    type: Number,
    default: 1,
  },
  maxSize: {
    type: Number,
    default: 0,
  },
  fileExtensions: {
    type: Array,
    default: () => [],
  },
  div_height: {
    type: String,
    default: "120px",
  },
  div_width: {
    type: String,
    default: "120px",
  },
});

const emit = defineEmits(["update:modelValue", "change", "input", "update:files"]);

const videoDialog = ref(false);
const currentVideoUrl = ref("");
const instance = getCurrentInstance();

function hasProp(name) {
  return Object.prototype.hasOwnProperty.call(instance?.vnode?.props || {}, name);
}

const sourceValue = computed(() => {
  if (hasProp("modelValue")) {
    return props.modelValue;
  }
  if (hasProp("value")) {
    return props.value;
  }
  return props.initialFiles;
});

const isImageMode = computed(() => props.fileType === "image");
const isVideoMode = computed(() => props.fileType === "video");
const isFileMode = computed(() => props.fileType === "file");
const cardStyle = computed(() => ({
  width: props.div_width,
  height: props.div_height,
}));

const uploadAccept = computed(() => {
  if (isImageMode.value) return "image/*";
  if (isVideoMode.value) return "video/*";
  if (isFileMode.value && props.fileExtensions.length) {
    return props.fileExtensions
      .map((item) => String(item || "").replace(/^\./, "").trim().toLowerCase())
      .filter(Boolean)
      .map((item) => `.${item}`)
      .join(",");
  }
  return "";
});

const normalizedFiles = computed(() => normalizeFiles(sourceValue.value));
const previewImages = computed(() =>
  normalizedFiles.value
    .filter((item) => isImage(item.url))
    .map((item) => resolveAssetUrl(item.url))
);

function normalizeFiles(value) {
  const list = Array.isArray(value) ? value : value ? [value] : [];

  return list
    .map((item) => {
      if (!item) return null;
      if (typeof item === "string") {
        return {
          url: item,
          name: basename(item),
        };
      }

      if (typeof item === "object") {
        const url = item.url || item.src || item.path || "";
        if (!url) return null;
        return {
          url,
          name: item.name || basename(url),
        };
      }

      return null;
    })
    .filter(Boolean);
}

function basename(url = "") {
  return String(url).split("/").pop() || String(url);
}

function isImage(url = "") {
  return /\.(jpg|jpeg|png|gif|bmp|webp|svg)$/i.test(url);
}

function isVideo(url = "") {
  return /\.(mp4|avi|mov|mkv|wmv|flv|webm|m4v)$/i.test(url);
}

function syncValue(nextList) {
  const payload = props.uploadLimit === 1 ? nextList[0]?.url || "" : nextList.map((item) => item.url);
  emit("update:modelValue", payload);
  emit("input", payload);
  emit("update:files", payload);
  emit("change", payload);
}

function removeAt(index) {
  const nextList = [...normalizedFiles.value];
  nextList.splice(index, 1);
  syncValue(nextList);
}

function openFile(url) {
  if (!url) return;
  window.open(resolveAssetUrl(url), "_blank", "noopener,noreferrer");
}

function previewVideo(url) {
  currentVideoUrl.value = url;
  videoDialog.value = true;
}

function getImageIndex(index) {
  const targetUrl = normalizedFiles.value[index]?.url;
  return normalizedFiles.value.filter((item) => isImage(item.url)).findIndex((item) => item.url === targetUrl);
}

function beforeUpload(file) {
  if (isImageMode.value && !file.type.startsWith("image/")) {
    ElMessage.error("只能上传图片文件");
    return false;
  }

  if (isVideoMode.value && !file.type.startsWith("video/")) {
    ElMessage.error("只能上传视频文件");
    return false;
  }

  if (isFileMode.value && props.fileExtensions.length) {
    const ext = String(file.name || "").split(".").pop()?.toLowerCase() || "";
    const allowList = props.fileExtensions
      .map((item) => String(item || "").replace(/^\./, "").trim().toLowerCase())
      .filter(Boolean);
    if (allowList.length && !allowList.includes(ext)) {
      ElMessage.error(`仅支持上传以下类型文件：${allowList.join("、")}`);
      return false;
    }
  }

  if (props.maxSize > 0) {
    const sizeMB = file.size / 1024 / 1024;
    if (sizeMB > props.maxSize) {
      ElMessage.error(`单个文件不能超过 ${props.maxSize} MB，当前约 ${sizeMB.toFixed(2)} MB`);
      return false;
    }
  }

  if (normalizedFiles.value.length >= props.uploadLimit) {
    ElMessage.error(`最多上传 ${props.uploadLimit} 个文件`);
    return false;
  }

  return true;
}

async function handleUpload({ file }) {
  const formData = new FormData();
  formData.append("file", file);

  try {
    const response = await axios.post(
      `${import.meta.env.VITE_BASE_API || "/dev_api"}/utils/upload_img`,
      formData,
      {
        headers: {
          Authorization: `bearer ${getToken()}`,
          "Content-Type": "multipart/form-data",
        },
      }
    );

    const payload = response.data;
    if (payload.code !== 200) {
      throw new Error(payload.msg || "上传失败");
    }

    const raw = payload.data?.src || payload.data?.url || payload.data || "";
    const nextList = [
      ...normalizedFiles.value,
      {
        url: raw,
        name: file.name,
      },
    ].slice(0, props.uploadLimit);

    syncValue(nextList);
    ElMessage.success("上传成功");
  } catch (error) {
    ElMessage.error(error.message || "上传失败");
  }
}
</script>

<style scoped>
.media-upload {
  width: 100%;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.file-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.file-item {
  position: relative;
  display: flex;
  align-items: center;
  gap: 10px;
  min-height: 40px;
  padding: 8px 34px 8px 12px;
  border: 1px solid var(--line);
  border-radius: 10px;
  background: var(--panel-soft);
}

.file-link {
  min-width: 0;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  color: var(--text);
  text-decoration: none;
  cursor: pointer;
}

.file-link-icon {
  color: var(--brand);
}

.file-link-name {
  max-width: 100%;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.file-close {
  position: absolute;
  right: 10px;
  top: 50%;
  transform: translateY(-50%);
  cursor: pointer;
  color: var(--text-soft);
}

.file-close:hover {
  color: #f56c6c;
}

.card-list {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
}

.card-item {
  position: relative;
  overflow: hidden;
  border-radius: 12px;
  border: 1px solid var(--line);
  background: var(--panel-soft);
}

.card-image,
.video-thumb,
.fallback-card {
  width: 100%;
  height: 100%;
}

.card-image :deep(img) {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.video-thumb {
  position: relative;
  cursor: pointer;
}

.video-thumb video {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.video-play {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  width: 38px;
  height: 38px;
  display: grid;
  place-items: center;
  color: #fff;
  border-radius: 50%;
  background: rgba(0, 0, 0, 0.48);
}

.fallback-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 8px;
  cursor: pointer;
  padding: 10px;
}

.fallback-icon {
  font-size: 24px;
  color: var(--brand);
}

.fallback-name {
  width: 100%;
  text-align: center;
  font-size: 12px;
  color: var(--text-soft);
  word-break: break-all;
}

.card-close {
  position: absolute;
  top: 6px;
  right: 6px;
  width: 22px;
  height: 22px;
  display: grid;
  place-items: center;
  border-radius: 50%;
  cursor: pointer;
  color: #f56c6c;
  background: rgba(255, 255, 255, 0.92);
}

.upload-trigger {
  width: fit-content;
}

.upload-tip {
  margin: 8px 0 0;
  color: var(--text-soft);
  font-size: 12px;
}

.video-preview-player {
  width: 100%;
  max-height: 70vh;
}

html.dark .file-item,
html.dark .card-item {
  background: color-mix(in srgb, var(--panel-soft) 82%, #0b1220);
}

html.dark .card-close {
  background: rgba(15, 23, 42, 0.88);
}

html.dark .media-upload :deep(.el-button--primary) {
  background: var(--brand);
  border-color: var(--brand);
  color: #06202a;
}

html.dark .media-upload :deep(.el-button--primary:hover),
html.dark .media-upload :deep(.el-button--primary:focus-visible) {
  filter: brightness(1.05);
}
</style>
