import { ref } from "vue";
import { defineStore } from "pinia";
import { constantRoutes } from "@/router/routes";
import { menuToRoutes } from "@/utils/menu-to-routes";

export const usePermissionStore = defineStore("permission", () => {
  const routes = ref([...constantRoutes]);
  const dynamicRoutes = ref([]);
  const buttonPermissions = ref([]);

  function setButtonPermissions(permissions = []) {
    buttonPermissions.value = Array.isArray(permissions) ? permissions : [];
  }

  function generateRoutes(menus = []) {
    dynamicRoutes.value = menuToRoutes(menus);
    routes.value = [...constantRoutes, ...dynamicRoutes.value];
    return dynamicRoutes.value;
  }

  function resetRoutes() {
    dynamicRoutes.value = [];
    routes.value = [...constantRoutes];
    buttonPermissions.value = [];
  }

  function hasButtonPermission(permissionName) {
    return buttonPermissions.value.includes(permissionName);
  }

  return {
    routes,
    dynamicRoutes,
    buttonPermissions,
    setButtonPermissions,
    generateRoutes,
    resetRoutes,
    hasButtonPermission,
  };
});
