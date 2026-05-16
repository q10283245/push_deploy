import Layout from "@/layout/index.vue";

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

export const constantRoutes = [
  {
    path: "/login",
    name: "Login",
    component: withRouteName(() => import("@/views/login/index.vue"), "Login"),
    meta: {
      title: "登录",
      hidden: true,
    },
  },
  {
    path: "/404",
    name: "NotFoundPage",
    component: () => import("@/views/error-page/404.vue"),
    meta: {
      title: "页面不存在",
      hidden: true,
    },
  },
  {
    path: "/",
    component: Layout,
    redirect: "/dashboard",
    meta: {
      hidden: true,
    },
    children: [
      {
        path: "dashboard",
        name: "Dashboard",
        component: withRouteName(() => import("@/views/dashboard/index.vue"), "Dashboard"),
        meta: {
          title: "主页",
          affix: true,
          keepAlive: true,
        },
      },
    ],
  },
  {
    path: "/profile",
    component: Layout,
    meta: {
      hidden: true,
    },
    children: [
      {
        path: "index",
        name: "Profile",
        component: withRouteName(() => import("@/views/profile/index.vue"), "Profile"),
        meta: {
          title: "个人资料",
        },
      },
    ],
  },
];
