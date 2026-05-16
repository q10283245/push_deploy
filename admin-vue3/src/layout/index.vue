<template>
  <div class="page-shell admin-shell">
    <aside class="sidebar" :class="{ collapsed: !appStore.sidebarOpened }">
      <div class="sidebar-brand">
        <div class="brand-mark">
          <img v-if="systemLogo" :src="systemLogo" :alt="systemTitle" class="brand-logo" />
          <span v-else>{{ systemMark }}</span>
        </div>
        <div v-if="appStore.sidebarOpened" class="brand-text">
          <strong>{{ systemTitle }}</strong>
          <span>{{ systemSubtitle }}</span>
        </div>
      </div>

      <el-scrollbar class="sidebar-scroll">
        <el-menu
          :default-active="activePath"
          :collapse="!appStore.sidebarOpened"
          :collapse-transition="false"
          unique-opened
          router
          class="sidebar-menu"
        >
          <menu-item
            v-for="route in sidebarRoutes"
            :key="route.name || route.path"
            :route="route"
          />
        </el-menu>
      </el-scrollbar>
    </aside>

    <div class="main-shell">
      <header class="topbar">
        <div class="topbar-left">
          <el-button text :title="appStore.sidebarLabel" @click="appStore.toggleSidebar()">
            <el-icon>
              <Fold v-if="appStore.sidebarOpened" />
              <Expand v-else />
            </el-icon>
          </el-button>
        </div>

        <div class="topbar-right">
          <el-button text class="theme-toggle" :title="themeLabel" @click="toggleTheme">
            <el-icon class="theme-icon">
              <Sunny v-if="appStore.resolvedTheme === 'light'" />
              <Moon v-else />
            </el-icon>
          </el-button>
          <el-popover placement="bottom" trigger="hover" width="188" popper-class="size-popover">
            <template #reference>
              <el-button text class="theme-toggle" title="组件尺寸">
                <el-icon class="theme-icon"><Operation /></el-icon>
              </el-button>
            </template>
            <div class="size-actions">
              <el-button
                :type="appStore.uiSize === 'default' ? 'primary' : 'default'"
                text
                bg
                @click="appStore.setUiSize('default')"
              >
                默认
              </el-button>
              <el-button
                :type="appStore.uiSize === 'large' ? 'primary' : 'default'"
                text
                bg
                @click="appStore.setUiSize('large')"
              >
                大
              </el-button>
              <el-button
                :type="appStore.uiSize === 'small' ? 'primary' : 'default'"
                text
                bg
                @click="appStore.setUiSize('small')"
              >
                小
              </el-button>
            </div>
          </el-popover>
          <span class="welcome">{{ userStore.name || "未登录用户" }}</span>
          <el-dropdown @command="handleCommand">
            <span class="user-trigger">
              <el-avatar :size="32" :src="userAvatar">
                {{ (userStore.name || "A").slice(0, 1) }}
              </el-avatar>
            </span>
            <template #dropdown>
              <el-dropdown-menu>
                <el-dropdown-item command="/profile/index">个人资料</el-dropdown-item>
                <el-dropdown-item command="logout" divided>退出登录</el-dropdown-item>
              </el-dropdown-menu>
            </template>
          </el-dropdown>
        </div>
      </header>

      <main class="content">
        <tabs-view v-if="appStore.tabsEnabled" />
        <router-view v-slot="{ Component, route: currentRoute }">
          <keep-alive :include="tabsStore.cachedViewNames">
            <component
              :is="Component"
              v-if="shouldKeepAlive(currentRoute)"
              :key="`${currentRoute.name || currentRoute.path}:${tabsStore.getRefreshKey(currentRoute)}`"
            />
          </keep-alive>
          <component
            :is="Component"
            v-if="!shouldKeepAlive(currentRoute)"
            :key="`${currentRoute.fullPath}:${tabsStore.getRefreshKey(currentRoute)}`"
          />
        </router-view>
      </main>
    </div>
  </div>
</template>

<script setup>
import { computed, watch } from "vue";
import { Expand, Fold, Moon, Operation, Sunny } from "@element-plus/icons-vue";
import { useRoute, useRouter } from "vue-router";
import MenuItem from "./menu-item.vue";
import TabsView from "@/components/tabs-view.vue";
import { useAppStore } from "@/stores/app";
import { usePermissionStore } from "@/stores/permission";
import { useTabsStore } from "@/stores/tabs";
import { useUserStore } from "@/stores/user";
import { resolveAssetUrl } from "@/utils/asset-url";

const route = useRoute();
const router = useRouter();
const appStore = useAppStore();
const permissionStore = usePermissionStore();
const tabsStore = useTabsStore();
const userStore = useUserStore();
const activePath = computed(() => route.path);
const systemTitle = computed(() => appStore.systemTitle);
const systemLogo = computed(() => resolveAssetUrl(appStore.systemLogo || ""));
const userAvatar = computed(() => resolveAssetUrl(userStore.avatar || ""));
const systemSubtitle = computed(() => appStore.systemSubtitle || "管理后台");
const systemMark = computed(() => {
  const title = systemTitle.value || "A";
  return String(title).trim().slice(0, 1).toUpperCase();
});
const themeLabel = computed(() => (appStore.resolvedTheme === "dark" ? "切换到浅色模式" : "切换到深色模式"));
const dashboardRoute = {
  path: "/dashboard",
  name: "DashboardShortcut",
  meta: {
    title: "主页",
  },
};

const sidebarRoutes = computed(() => {
  const visibleRoutes = permissionStore.routes.filter(
    (item) => !item.meta?.hidden && item.path !== "/login" && item.path !== "/404" && item.path !== "/"
  );
  return [dashboardRoute, ...visibleRoutes.filter((item) => item.path !== "/dashboard")];
});

async function handleCommand(command) {
  if (command === "logout") {
    await userStore.logoutAction();
    permissionStore.resetRoutes();
    tabsStore.resetTabs();
    router.replace("/login");
    return;
  }

  router.push(command);
}

function toggleTheme(event) {
  appStore.setThemeMode(appStore.resolvedTheme === "dark" ? "light" : "dark", {
    x: event?.clientX,
    y: event?.clientY,
  });
}

function shouldKeepAlive(currentRoute) {
  return Boolean(currentRoute?.name && (currentRoute.meta?.keepAlive || currentRoute.meta?.affix));
}

watch(
  () => route.fullPath,
  () => {
    if (route.name && route.meta?.title) {
      tabsStore.addView(route);
    }
  },
  { immediate: true }
);
</script>

<style scoped>
.admin-shell {
  padding: 18px;
  gap: 18px;
}

.sidebar {
  width: 250px;
  display: flex;
  flex-direction: column;
  transition: width 0.2s ease;
}

.sidebar.collapsed {
  width: 80px;
}

.sidebar-brand,
.topbar,
.content {
  background: var(--panel);
  border: 1px solid var(--line);
  box-shadow: 0 12px 40px rgba(16, 42, 67, 0.08);
  backdrop-filter: blur(10px);
}

.sidebar-brand {
  min-height: 88px;
  border-radius: 24px;
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 18px;
}

.brand-mark {
  width: 44px;
  height: 44px;
  border-radius: 14px;
  display: grid;
  place-items: center;
  overflow: hidden;
  font-weight: 800;
  color: #fff;
  background: linear-gradient(135deg, #005f73, #0a9396);
}

.brand-logo {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.brand-text {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.brand-text strong {
  font-size: 16px;
}

.brand-text span,
.welcome {
  color: var(--text-soft);
}

.sidebar-scroll {
  margin-top: 16px;
  flex: 1;
  min-height: 0;
}

.sidebar-menu {
  border: 0;
  background: var(--panel);
  border-radius: 24px;
  padding: 14px 0;
}

.sidebar-menu :deep(.el-menu),
.sidebar-menu :deep(.el-sub-menu__title),
.sidebar-menu :deep(.el-menu-item) {
  background: transparent;
  color: var(--text-soft);
}

.sidebar-menu :deep(.el-sub-menu__title:hover),
.sidebar-menu :deep(.el-menu-item:hover) {
  background: var(--brand-soft);
  color: var(--text);
}

.sidebar-menu :deep(.el-menu-item.is-active) {
  background: var(--brand-soft);
  color: var(--brand);
}

.main-shell {
  min-width: 0;
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.topbar {
  min-height: 72px;
  border-radius: 24px;
  padding: 0 20px;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.topbar-right {
  display: flex;
  align-items: center;
  gap: 12px;
}

.theme-toggle {
  width: 40px;
  height: 40px;
  border: 1px solid var(--line);
  border-radius: 999px;
  background: var(--panel);
}

.theme-icon {
  font-size: 18px;
  color: var(--text);
}

.size-actions {
  display: flex;
  gap: 8px;
}

.size-actions .el-button {
  flex: 1;
  margin: 0;
}

:deep(.size-popover) {
  padding: 8px;
  background: var(--panel);
  border-color: var(--line);
  border-radius: 14px;
  box-shadow: var(--shadow);
  backdrop-filter: blur(12px);
}

:deep(.size-popover .el-popper__arrow::before) {
  background: var(--panel);
  border-color: var(--line);
}

.user-trigger {
  cursor: pointer;
  display: inline-flex;
}

.content {
  flex: 1;
  min-height: 0;
  border-radius: 28px;
  padding: 24px;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.content > * {
  min-height: 0;
}

.content > :last-child {
  flex: 1;
}

@media (max-width: 960px) {
  .admin-shell {
    flex-direction: column;
  }

  .sidebar,
  .sidebar.collapsed {
    width: 100%;
  }

  .content {
    min-height: auto;
  }
}
</style>
