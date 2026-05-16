import { markRaw } from "vue";
import Layout from "@/layout/index.vue";

const viewModules = import.meta.glob("../views/**/*.vue");

function withRouteName(loader, routeName) {
  return async () => {
    const mod = await loader();
    const component = mod.default || mod;
    if (!component) {
      return component;
    }
    return {
      ...component,
      name: routeName,
    };
  };
}

function normalizeComponentPath(componentPath) {
  let normalized = (componentPath || "").trim();
  normalized = normalized.replace(/^@\/views\//, "");
  normalized = normalized.replace(/^(\.\/|\/)/, "");
  normalized = normalized.replace(/\.vue$/, "");
  return normalized;
}

function resolveComponent(componentPath, menuTitle, routeName) {
  if (!componentPath || typeof componentPath !== "string") {
    return null;
  }

  if (componentPath.trim().toLowerCase() === "layout") {
    return markRaw(Layout);
  }

  const normalized = normalizeComponentPath(componentPath);
  const key = `../views/${normalized}.vue`;

  if (viewModules[key]) {
    return withRouteName(viewModules[key], routeName);
  }

  return withRouteName(viewModules["../views/error-page/404.vue"], routeName || "NotFoundPage");
}

function createRouteFromMenu(menu, parentPid = 0) {
  if (menu.type === 2 || menu.type === 3) {
    return null;
  }

  if (String(menu.status) === "0" || String(menu.status) === "2") {
    return null;
  }

  const route = {
    path: menu.path || "/",
    name: menu.name ? `${menu.name}_${menu.id}` : `menu_${menu.id}`,
    meta: {
      title: menu.title || "未命名菜单",
      icon: menu.icon || "",
      hidden: Number(menu.is_hide_menu) === 1,
      breadcrumb: Number(menu.is_hide_bread) === 1 ? false : true,
      keepAlive: Number(menu.is_cache) === 1,
      noCache: Number(menu.is_cache) !== 1,
      href: menu.href || "",
      groupKey: menu.group_key || null,
      menuId: menu.id,
      rawRouteName: menu.name || "",
    },
  };

  if (menu.redirect) {
    route.redirect = menu.redirect;
  }

  const component = resolveComponent(menu.component, menu.title, route.name);
  if (component) {
    route.component = component;
  } else if (String(menu.pid ?? parentPid) === "0") {
    route.component = markRaw(Layout);
    route.alwaysShow = true;
  } else {
    route.component = viewModules["../views/error-page/404.vue"];
  }

  if (Array.isArray(menu.children) && menu.children.length > 0) {
    route.children = menu.children
      .map((child) => createRouteFromMenu(child, menu.id))
      .filter(Boolean);

    if (route.children.length > 0) {
      route.alwaysShow = true;
    }
  }

  return route;
}

export function menuToRoutes(menuList = []) {
  return menuList.map((menu) => createRouteFromMenu(menu)).filter(Boolean);
}
