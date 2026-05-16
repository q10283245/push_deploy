<template>
  <div class="tabs-view">
    <el-scrollbar class="tabs-scroll">
      <div class="tabs-track">
        <router-link
          v-for="tab in tabsStore.visitedViews"
          :key="tab.fullPath"
          :to="tab.fullPath"
          class="tab-chip"
          :class="{ active: isActive(tab) }"
        >
          <span class="tab-title">{{ tab.title }}</span>
          <el-icon
            v-if="!tab.meta?.affix"
            class="tab-close"
            @click.prevent.stop="closeTab(tab)"
          >
            <Close />
          </el-icon>
        </router-link>
      </div>
    </el-scrollbar>

    <el-dropdown class="tabs-actions" trigger="click" @command="handleCommand">
      <el-button text class="tabs-action-btn" title="页签操作">
        <el-icon><MoreFilled /></el-icon>
      </el-button>
      <template #dropdown>
        <el-dropdown-menu>
          <el-dropdown-item command="refresh">刷新当前</el-dropdown-item>
          <el-dropdown-item command="others">关闭其他</el-dropdown-item>
          <el-dropdown-item command="all">关闭全部</el-dropdown-item>
        </el-dropdown-menu>
      </template>
    </el-dropdown>
  </div>
</template>

<script setup>
import { Close, MoreFilled } from "@element-plus/icons-vue";
import { useRoute, useRouter } from "vue-router";
import { useTabsStore } from "@/stores/tabs";

const route = useRoute();
const router = useRouter();
const tabsStore = useTabsStore();

function isActive(tab) {
  return tab.fullPath === route.fullPath;
}

function closeTab(tab) {
  const isCurrent = isActive(tab);
  tabsStore.removeView(tab);

  if (!isCurrent) {
    return;
  }

  const fallback = tabsStore.visitedViews[tabsStore.visitedViews.length - 1];
  if (fallback?.fullPath) {
    router.push(fallback.fullPath);
    return;
  }

  router.push("/dashboard");
}

function handleCommand(command) {
  if (command === "refresh") {
    tabsStore.refreshView(route);
    return;
  }

  if (command === "others") {
    tabsStore.removeOtherViews(route);
    return;
  }

  if (command === "all") {
    tabsStore.removeAllViews();
    router.push("/dashboard");
  }
}
</script>

<style scoped>
.tabs-view {
  display: flex;
  align-items: center;
  gap: 10px;
  background: var(--panel);
  border: 1px solid var(--line);
  border-radius: 20px;
  padding: 8px 10px;
}

.tabs-scroll {
  flex: 1;
  min-width: 0;
}

.tabs-track {
  display: flex;
  align-items: center;
  gap: 8px;
  min-height: 38px;
}

.tab-chip {
  min-width: 0;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  height: 34px;
  padding: 0 12px;
  border-radius: 12px;
  color: var(--text-soft);
  border: 1px solid var(--line);
  background: var(--panel-soft);
  text-decoration: none;
  transition: all 0.18s ease;
}

.tab-chip:hover {
  border-color: color-mix(in srgb, var(--brand) 32%, var(--line));
  color: var(--text);
}

.tab-chip.active {
  color: var(--brand);
  border-color: color-mix(in srgb, var(--brand) 38%, var(--line));
  background: var(--brand-soft);
}

.tab-title {
  max-width: 180px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.tab-close {
  border-radius: 50%;
  padding: 2px;
}

.tab-close:hover {
  background: rgba(0, 0, 0, 0.08);
}

html.dark .tab-close:hover {
  background: rgba(255, 255, 255, 0.12);
}

.tabs-action-btn {
  width: 34px;
  height: 34px;
  border: 1px solid var(--line);
  border-radius: 12px;
  background: var(--panel-soft);
}
</style>
