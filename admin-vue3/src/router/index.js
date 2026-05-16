import { createRouter, createWebHashHistory } from "vue-router";
import NProgress from "nprogress";
import "nprogress/nprogress.css";
import { usePermissionStore } from "@/stores/permission";
import { useUserStore } from "@/stores/user";
import { constantRoutes } from "./routes";
import getPageTitle from "@/utils/page-title";

NProgress.configure({ showSpinner: false });

const router = createRouter({
  history: createWebHashHistory(),
  routes: constantRoutes,
  scrollBehavior: () => ({ top: 0 }),
});

const whiteList = ["/login"];
const injectedRouteNames = new Set();

export function resetDynamicRoutes() {
  injectedRouteNames.forEach((routeName) => {
    if (router.hasRoute(routeName)) {
      router.removeRoute(routeName);
    }
  });
  injectedRouteNames.clear();
}

function addDynamicRoutes(dynamicRoutes) {
  resetDynamicRoutes();

  dynamicRoutes.forEach((route) => {
    router.addRoute(route);
    if (route.name) {
      injectedRouteNames.add(route.name);
    }
  });

  router.addRoute({
    path: "/:pathMatch(.*)*",
    name: "CatchAllRoute",
    redirect: "/404",
    meta: {
      hidden: true,
    },
  });
  injectedRouteNames.add("CatchAllRoute");
}

export async function ensureDynamicRoutes() {
  const userStore = useUserStore();
  const permissionStore = usePermissionStore();

  if (userStore.menus.length > 0 && injectedRouteNames.size > 0) {
    return permissionStore.dynamicRoutes;
  }

  const info = await userStore.fetchUserInfo();
  const dynamicRoutes = permissionStore.generateRoutes(info.roles || []);
  addDynamicRoutes(dynamicRoutes);
  return dynamicRoutes;
}

function resolveFirstRoutePath(routes = []) {
  for (const route of routes) {
    if (route.meta?.hidden) {
      continue;
    }

    if (Array.isArray(route.children) && route.children.length > 0) {
      const childPath = resolveFirstRoutePath(
        route.children.map((child) => ({
          ...child,
          path: child.path?.startsWith("/")
            ? child.path
            : `${route.path.replace(/\/$/, "")}/${child.path}`.replace(/\/+/g, "/"),
        }))
      );
      if (childPath) {
        return childPath;
      }
    }

    if (route.path && route.path !== "/") {
      return route.path;
    }
  }

  return "/dashboard";
}

export function getDefaultEntryPath(routes) {
  if (router.hasRoute("Dashboard")) {
    return "/dashboard";
  }

  if (Array.isArray(routes) && routes.length > 0) {
    return resolveFirstRoutePath(routes);
  }

  const permissionStore = usePermissionStore();
  return resolveFirstRoutePath(permissionStore.routes);
}

router.beforeEach(async (to, from, next) => {
  NProgress.start();
  document.title = getPageTitle(to.meta?.title);

  const userStore = useUserStore();
  const permissionStore = usePermissionStore();

  if (userStore.token) {
    if (to.path === "/login") {
      next("/");
      NProgress.done();
      return;
    }

    if (userStore.menus.length > 0) {
      next();
      return;
    }

    try {
      await ensureDynamicRoutes();
      next({ ...to, replace: true });
    } catch (error) {
      userStore.resetToken();
      permissionStore.resetRoutes();
      resetDynamicRoutes();
      next(`/login?redirect=${encodeURIComponent(to.fullPath)}`);
      NProgress.done();
    }
  } else if (whiteList.includes(to.path)) {
    next();
  } else {
    next(`/login?redirect=${encodeURIComponent(to.fullPath)}`);
    NProgress.done();
  }
});

router.afterEach(() => {
  NProgress.done();
});

export default router;
