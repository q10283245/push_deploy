<template>
  <div class="page-card module-panel">
    <div class="module-header">
      <div>
        <h1 class="page-title">基础配置</h1>
        <p class="page-desc">这个页面保留旧版入口，先直接对接 `/system/config/base`。</p>
      </div>
      <el-button @click="loadData">刷新</el-button>
    </div>

    <el-form ref="formRef" :model="form" label-width="120px" class="base-form">
      <el-form-item label="网站 Logo">
        <media-upload v-model="form.logo" />
      </el-form-item>
      <el-form-item label="网站名称">
        <el-input v-model="form.title" placeholder="请输入网站名称" />
      </el-form-item>
      <el-form-item label="默认头像">
        <media-upload v-model="form.default_avatar" />
      </el-form-item>
      <el-form-item label="轮播图">
        <media-upload v-model="form.brand" />
      </el-form-item>
      <el-form-item label="异常通报">
        <el-switch v-model="form.notice_status" :active-value="1" :inactive-value="0" />
      </el-form-item>
      <el-form-item v-if="form.notice_status" label="PushDeer">
        <el-input v-model="form.notice_PushDeer" placeholder="请输入 PushDeer 密钥" />
      </el-form-item>
      <el-form-item v-if="form.notice_status" label="企业微信机器人">
        <el-input v-model="form.notice_Wechat" placeholder="请输入机器人 webhook 或密钥" />
      </el-form-item>
      <el-form-item>
        <el-button type="primary" :loading="submitting" @click="handleSubmit">保存配置</el-button>
      </el-form-item>
    </el-form>
  </div>
</template>

<script setup>
import { reactive, ref } from "vue";
import { ElMessage } from "element-plus";
import MediaUpload from "@/components/media-upload.vue";
import { getBaseConfig, saveBaseConfig } from "@/api/system/admin";

const formRef = ref();
const submitting = ref(false);
const form = reactive({
  logo: "",
  title: "",
  default_avatar: "",
  brand: "",
  notice_status: 0,
  notice_PushDeer: "",
  notice_Wechat: "",
});

async function loadData() {
  const response = await getBaseConfig();
  Object.assign(form, {
    ...form,
    ...(response.data || {}),
  });
}

async function handleSubmit() {
  submitting.value = true;
  try {
    const response = await saveBaseConfig({ ...form });
    ElMessage.success(response.msg || "保存成功");
    await loadData();
  } finally {
    submitting.value = false;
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

.base-form {
  max-width: 760px;
}
</style>
