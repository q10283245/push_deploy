import { computed, ref } from "vue";
import { defineStore } from "pinia";
import { getBaseConfig } from "@/api/system/admin";

const TAB_CONFIG_KEYS = [
  "tabs_view",
  "tabs_enabled",
  "layout_tabs",
  "show_tabs",
  "enable_tabs_view",
];
const DEFAULT_SYSTEM_TITLE = "管理后台";
const DEFAULT_SYSTEM_SUBTITLE = "欢迎登录管理后台";

function toBoolean(value, fallback = true) {
  if (value === undefined || value === null || value === "") {
    return fallback;
  }

  if (typeof value === "boolean") {
    return value;
  }

  if (typeof value === "number") {
    return value === 1;
  }

  const normalized = String(value).trim().toLowerCase();
  if (["1", "true", "yes", "on"].includes(normalized)) {
    return true;
  }
  if (["0", "false", "no", "off"].includes(normalized)) {
    return false;
  }
  return fallback;
}

export const useAppStore = defineStore("app", () => {
  const sidebarOpened = ref(true);
  const uiSize = ref(localStorage.getItem("ui-size") || "default");
  const themeMode = ref(localStorage.getItem("theme-mode") || "system");
  const resolvedTheme = ref("light");
  const tabsEnabled = ref(localStorage.getItem("tabs-enabled") !== "0");
  const systemTitle = ref(
    localStorage.getItem("title") || DEFAULT_SYSTEM_TITLE
  );
  const systemSubtitle = ref(
    localStorage.getItem("system-subtitle") || DEFAULT_SYSTEM_SUBTITLE
  );
  const systemLogo = ref(localStorage.getItem("logo") || "");
  const baseConfigLoaded = ref(false);
  const themeTransitionOrigin = ref(null);
  let baseConfigPromise = null;
  const sidebarLabel = computed(() =>
    sidebarOpened.value ? "收起菜单" : "展开菜单"
  );

  function toggleSidebar() {
    sidebarOpened.value = !sidebarOpened.value;
  }

  function setUiSize(size) {
    uiSize.value = size || "default";
    localStorage.setItem("ui-size", uiSize.value);
  }

  function setThemeMode(mode, origin = null) {
    themeMode.value = mode || "system";
    themeTransitionOrigin.value = origin;
    localStorage.setItem("theme-mode", themeMode.value);
  }

  function setTabsEnabled(enabled, persist = true) {
    tabsEnabled.value = Boolean(enabled);
    if (persist) {
      localStorage.setItem("tabs-enabled", tabsEnabled.value ? "1" : "0");
    }
  }

  function getSystemSubtitle(config = {}) {
    return (
      config.subtitle ||
      config.sub_title ||
      config.system_name ||
      config.site_name ||
      config.description ||
      ""
    );
  }

  function setBaseConfig(config = {}) {
    const nextTitle = config.title || DEFAULT_SYSTEM_TITLE;
    const nextLogo = config.logo || "";
    const nextSubtitle = getSystemSubtitle(config) || DEFAULT_SYSTEM_SUBTITLE;

    systemTitle.value = nextTitle;
    systemLogo.value = nextLogo;
    systemSubtitle.value = nextSubtitle;

    localStorage.setItem("title", nextTitle);
    localStorage.setItem("logo", nextLogo);
    localStorage.setItem("system-subtitle", nextSubtitle);

    applyBaseConfig(config);
  }

  function applyBaseConfig(config = {}) {
    const matchedKey = TAB_CONFIG_KEYS.find((key) =>
      Object.prototype.hasOwnProperty.call(config, key)
    );
    if (!matchedKey) {
      setTabsEnabled(true, false);
      return;
    }
    setTabsEnabled(toBoolean(config[matchedKey], true), false);
  }

  function setResolvedTheme(theme) {
    resolvedTheme.value = theme === "dark" ? "dark" : "light";
  }

  function consumeThemeTransitionOrigin() {
    const origin = themeTransitionOrigin.value;
    themeTransitionOrigin.value = null;
    return origin;
  }

  async function fetchBaseConfig(force = false) {
    if (!force && baseConfigLoaded.value) {
      return {
        title: systemTitle.value,
        subtitle: systemSubtitle.value,
        logo: systemLogo.value,
      };
    }

    if (!force && baseConfigPromise) {
      return baseConfigPromise;
    }

    baseConfigPromise = getBaseConfig()
      .then((response) => {
        const config = response?.data || {};
        setBaseConfig(config);
        baseConfigLoaded.value = true;
        return config;
      })
      .finally(() => {
        baseConfigPromise = null;
      });

    return baseConfigPromise;
  }

  return {
    sidebarOpened,
    sidebarLabel,
    uiSize,
    themeMode,
    resolvedTheme,
    tabsEnabled,
    systemTitle,
    systemSubtitle,
    systemLogo,
    baseConfigLoaded,
    themeTransitionOrigin,
    toggleSidebar,
    setUiSize,
    setThemeMode,
    setTabsEnabled,
    setBaseConfig,
    applyBaseConfig,
    setResolvedTheme,
    consumeThemeTransitionOrigin,
    fetchBaseConfig,
  };
});
