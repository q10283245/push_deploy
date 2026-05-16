<template>
  <div class="page-card not-found">
    <p class="code">404</p>
    <h1 class="page-title">页面不存在</h1>
    <p class="page-desc">当前路由未命中，或者后端菜单配置的组件路径还没有迁移到 Vue 3。</p>
    <el-button type="primary" @click="$router.push('/')">返回首页</el-button>
  </div>
</template>

<style scoped>
.not-found {
  min-height: 420px;
  display: grid;
  place-content: center;
  justify-items: center;
  gap: 10px;
}

.code {
  margin: 0;
  font-size: 88px;
  font-weight: 800;
  color: var(--brand);
}
</style>
