import { usePermissionStore } from "@/stores/permission";

export function registerAuthDirective(app) {
  app.directive("auth", {
    mounted(el, binding) {
      const permissionStore = usePermissionStore();
      const permissionName = binding.value;

      if (!permissionName) {
        return;
      }

      if (!permissionStore.hasButtonPermission(permissionName)) {
        el.parentNode?.removeChild(el);
      }
    },
  });
}
