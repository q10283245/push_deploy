<template>
  <div class="page-card profile-panel">
    <h1 class="page-title">个人资料</h1>
    <p class="page-desc">当前先展示登录态和基础资料，后续再接编辑接口。</p>

    <el-descriptions :column="1" border class="profile-box">
      <el-descriptions-item label="姓名">{{ userStore.name || "-" }}</el-descriptions-item>
      <el-descriptions-item label="简介">{{ userStore.introduction || "-" }}</el-descriptions-item>
      <el-descriptions-item label="菜单数量">{{ userStore.menus.length }}</el-descriptions-item>
    </el-descriptions>
  </div>
</template>

<script setup>
import { useUserStore } from "@/stores/user";

const userStore = useUserStore();
</script>

<style scoped>
.profile-panel {
  padding: 24px;
}

.profile-box {
  margin-top: 18px;
}
</style>
