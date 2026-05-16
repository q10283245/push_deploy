import { computed, ref } from "vue";
import { defineStore } from "pinia";

function normalizeView(route) {
  return {
    fullPath: route.fullPath,
    path: route.path,
    name: route.name,
    query: route.query || {},
    params: route.params || {},
    meta: { ...(route.meta || {}) },
    title: route.meta?.title || route.name || "未命名页面",
  };
}

function isCacheEnabled(route) {
  return Boolean(route?.name && (route.meta?.keepAlive || route.meta?.affix) && route.meta?.noCache !== true);
}

export const useTabsStore = defineStore("tabs", () => {
  const visitedViews = ref([]);
  const cachedViews = ref([]);
  const refreshKeys = ref({});

  const cachedViewNames = computed(() => cachedViews.value);

  function addVisitedView(route) {
    if (!route?.name) {
      return;
    }

    const exists = visitedViews.value.find((item) => item.fullPath === route.fullPath);
    if (exists) {
      Object.assign(exists, normalizeView(route));
      return;
    }

    visitedViews.value.push(normalizeView(route));
  }

  function addCachedView(route) {
    if (!isCacheEnabled(route)) {
      return;
    }

    const routeName = String(route.name);
    if (!cachedViews.value.includes(routeName)) {
      cachedViews.value.push(routeName);
    }
  }

  function addView(route) {
    addVisitedView(route);
    addCachedView(route);
  }

  function removeCachedView(route) {
    if (!route?.name) {
      return;
    }
    cachedViews.value = cachedViews.value.filter((name) => name !== String(route.name));
  }

  function removeView(route) {
    visitedViews.value = visitedViews.value.filter((item) => item.fullPath !== route.fullPath);
    if (!route.meta?.affix) {
      removeCachedView(route);
    }
  }

  function removeOtherViews(route) {
    visitedViews.value = visitedViews.value.filter(
      (item) => item.meta?.affix || item.fullPath === route.fullPath
    );
    cachedViews.value = cachedViews.value.filter(
      (name) => name === String(route.name) || visitedViews.value.some((item) => item.name === name && item.meta?.affix)
    );
  }

  function removeAllViews() {
    visitedViews.value = visitedViews.value.filter((item) => item.meta?.affix);
    cachedViews.value = cachedViews.value.filter((name) =>
      visitedViews.value.some((item) => item.name === name && item.meta?.affix)
    );
  }

  function getRefreshKey(route) {
    return refreshKeys.value[route?.fullPath] || 0;
  }

  function refreshView(route) {
    if (!route?.fullPath) {
      return;
    }

    removeCachedView(route);
    refreshKeys.value = {
      ...refreshKeys.value,
      [route.fullPath]: (refreshKeys.value[route.fullPath] || 0) + 1,
    };

    if (isCacheEnabled(route)) {
      setTimeout(() => {
        addCachedView(route);
      }, 0);
    }
  }

  function resetTabs() {
    visitedViews.value = [];
    cachedViews.value = [];
    refreshKeys.value = {};
  }

  return {
    visitedViews,
    cachedViews,
    cachedViewNames,
    addView,
    removeView,
    removeOtherViews,
    removeAllViews,
    removeCachedView,
    getRefreshKey,
    refreshView,
    resetTabs,
  };
});
