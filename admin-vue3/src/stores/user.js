import { computed, ref } from "vue";
import { defineStore } from "pinia";
import { login, logout, getInfo } from "@/api/index";
import { getBaseConfig } from "@/api/system/admin";
import { useAppStore } from "@/stores/app";
import { getToken, removeToken, setToken } from "@/utils/auth";
import { usePermissionStore } from "@/stores/permission";

export const useUserStore = defineStore("user", () => {
  const token = ref(getToken());
  const name = ref("");
  const avatar = ref("");
  const introduction = ref("");
  const menus = ref([]);
  const userInfo = ref({});

  const isLoggedIn = computed(() => Boolean(token.value));

  async function loginAction(form) {
    const response = await login({
      username: form.username?.trim?.() || "",
      password: form.password || "",
    });

    const nextToken = response?.data?.token || "";
    token.value = nextToken;
    setToken(nextToken);
    return response;
  }

  async function fetchUserInfo() {
    const appStore = useAppStore();
    const permissionStore = usePermissionStore();
    const response = await getInfo();
    const data = response.data || {};

    if (!Array.isArray(data.roles) || data.roles.length === 0) {
      throw new Error("用户菜单为空，无法生成动态路由");
    }

    name.value = data.name || data.nick || data.username || "";
    avatar.value = data.avatar || "";
    introduction.value = data.introduction || data.nick || "";
    menus.value = data.roles;
    userInfo.value = data;
    permissionStore.setButtonPermissions(data.btn_permissions || []);

    try {
      const configResponse = await getBaseConfig();
      const configData = configResponse.data || {};
      localStorage.setItem("title", configData.title || "");
      localStorage.setItem("logo", configData.logo || "");
      const systemSubtitle =
        configData.subtitle ||
        configData.sub_title ||
        configData.system_name ||
        configData.site_name ||
        configData.description ||
        "";
      localStorage.setItem("system-subtitle", systemSubtitle);
      appStore.applyBaseConfig(configData);
    } catch (_error) {}

    return data;
  }

  async function logoutAction() {
    try {
      await logout();
    } finally {
      resetToken();
    }
  }

  function resetToken() {
    token.value = "";
    name.value = "";
    avatar.value = "";
    introduction.value = "";
    menus.value = [];
    userInfo.value = {};
    removeToken();
  }

  return {
    token,
    name,
    avatar,
    introduction,
    menus,
    userInfo,
    isLoggedIn,
    loginAction,
    fetchUserInfo,
    logoutAction,
    resetToken,
  };
});
