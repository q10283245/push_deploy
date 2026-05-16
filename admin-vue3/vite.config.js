import { defineConfig, loadEnv } from "vite";
import vue from "@vitejs/plugin-vue";
import path from "node:path";
import AutoImport from "unplugin-auto-import/vite";
import Components from "unplugin-vue-components/vite";
import { ElementPlusResolver } from "unplugin-vue-components/resolvers";

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), "");

  return {
    base: env.VITE_PUBLIC_PATH || "./",
    plugins: [
      vue(),
      AutoImport({
        resolvers: [ElementPlusResolver()],
      }),
      Components({
        resolvers: [ElementPlusResolver()],
      }),
    ],
    resolve: {
      alias: {
        "@": path.resolve(__dirname, "src"),
      },
    },
    build: {
      rollupOptions: {
        output: {
          manualChunks(id) {
            if (id.includes("@wangeditor")) {
              return "wang-editor";
            }

            if (id.includes("node_modules")) {
              return "vendor";
            }
          },
        },
      },
    },
    server: {
      port: 9530,
      host: "0.0.0.0",
      open: true, // 自动打开浏览器
      proxy: {
        "/dev_api": {
          target: env.VITE_PROXY_TARGET || "https://deploy.wfsever.cn/admin",
          changeOrigin: true,
          secure: false,
          rewrite: (requestPath) => requestPath.replace(/^\/dev_api/, "/"),
        },
      },
    },
  };
});
