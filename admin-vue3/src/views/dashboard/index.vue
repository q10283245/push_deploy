<template>
  <div class="dashboard-grid">
    <section class="page-card panel hero">
      <p class="section-tag">系统概览</p>
      <h1 class="page-title">Vue 3 后台骨架已就绪</h1>
      <p class="page-desc">
        这套前端保留原有登录、权限、菜单树、按钮权限协议，先把基础链路跑通，再逐步迁移列表页和配置页。
      </p>
    </section>

    <section class="page-card panel stats">
      <article v-for="item in statCards" :key="item.label" class="stat-card">
        <span>{{ item.label }}</span>
        <strong>{{ item.value }}</strong>
        <small>{{ item.tip }}</small>
      </article>
    </section>
  </div>
</template>

<script setup>
const statCards = [
  { label: "技术栈", value: "Vue 3 + Vite", tip: "不再沿用 Vue CLI 4" },
  { label: "状态管理", value: "Pinia", tip: "替代 Vuex 3" },
  { label: "路由模型", value: "动态菜单", tip: "沿用后端菜单树生成路由" },
];
</script>

<style scoped>
.dashboard-grid {
  display: grid;
  gap: 18px;
}

.panel {
  padding: 24px;
}

.section-tag {
  margin: 0 0 10px;
  color: var(--brand);
  font-weight: 700;
}

.stats {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
}

.stat-card {
  border-radius: 18px;
  padding: 20px;
  background: linear-gradient(180deg, var(--panel), var(--panel-soft));
  border: 1px solid var(--line);
  display: grid;
  gap: 8px;
}

.stat-card span,
.stat-card small {
  color: var(--text-soft);
}

.stat-card strong {
  font-size: 24px;
}

@media (max-width: 900px) {
  .stats {
    grid-template-columns: 1fr;
  }
}
</style>
