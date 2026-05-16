<template>
  <el-config-provider :size="configSize" :locale="zhCn">
    <router-view />
  </el-config-provider>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import zhCn from "element-plus/es/locale/lang/zh-cn";
import "dayjs/locale/zh-cn";
import { useAppStore } from "@/stores/app";

const appStore = useAppStore();
const configSize = computed(() => (appStore.uiSize === "default" ? undefined : appStore.uiSize));
const systemPrefersDark = ref(false);
let mediaQuery;
let mediaListener;

const isDark = computed(() => {
  if (appStore.themeMode === "dark") {
    return true;
  }
  if (appStore.themeMode === "light") {
    return false;
  }
  return systemPrefersDark.value;
});

function applyTheme(dark) {
  document.documentElement.classList.toggle("dark", dark);
  document.documentElement.style.colorScheme = dark ? "dark" : "light";
  appStore.setResolvedTheme(dark ? "dark" : "light");
}

onMounted(() => {
  mediaQuery = window.matchMedia("(prefers-color-scheme: dark)");
  systemPrefersDark.value = mediaQuery.matches;
  mediaListener = () => {
    systemPrefersDark.value = mediaQuery.matches;
  };
  if (typeof mediaQuery.addEventListener === "function") {
    mediaQuery.addEventListener("change", mediaListener);
  } else if (typeof mediaQuery.addListener === "function") {
    mediaQuery.addListener(mediaListener);
  }
  applyTheme(isDark.value);
});

watch(isDark, (value) => {
  applyTheme(value);
}, { immediate: true });

onBeforeUnmount(() => {
  if (mediaQuery && mediaListener) {
    if (typeof mediaQuery.removeEventListener === "function") {
      mediaQuery.removeEventListener("change", mediaListener);
    } else if (typeof mediaQuery.removeListener === "function") {
      mediaQuery.removeListener(mediaListener);
    }
  }
});
</script>
