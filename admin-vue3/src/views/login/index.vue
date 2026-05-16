<template>
  <div class="login-page">
    <div class="login-actions">
      <el-button
        text
        class="login-icon-btn"
        :title="themeLabel"
        @click="toggleTheme"
      >
        <el-icon>
          <Sunny v-if="appStore.resolvedTheme === 'light'" />
          <Moon v-else />
        </el-icon>
      </el-button>
    </div>
    <div class="login-panel page-card">
      <div class="login-intro">
        <div class="login-brand">
          <div class="login-brand-mark">
            <img
              v-if="systemLogo"
              :src="systemLogo"
              :alt="systemTitle"
              class="login-brand-logo"
            />
            <span v-else>{{ systemMark }}</span>
          </div>
          <div class="login-brand-text">
            <span class="eyebrow">ADMIN PANEL</span>
            <h1>{{ systemTitle }}</h1>
            <p>{{ systemSubtitle }}</p>
          </div>
        </div>
        <!-- <div class="feature-list">
          <span>Vue 3 + Vite</span>
          <span>动态菜单权限</span>
          <span>TP6 / TP8 共用接口</span>
        </div> -->
      </div>

      <div class="login-form-shell">
        <el-form
          ref="formRef"
          :model="form"
          :rules="rules"
          size="large"
          @keyup.enter="handleSubmit"
        >
          <el-form-item prop="username">
            <el-input
              v-model="form.username"
              placeholder="请输入账号"
              class="login_box"
            >
              <template #prefix>
                <el-icon><User /></el-icon>
              </template>
            </el-input>
          </el-form-item>
          <el-form-item prop="password">
            <el-input
              v-model="form.password"
              type="password"
              show-password
              placeholder="请输入密码"
              class="login_box"
            >
              <template #prefix>
                <el-icon><Lock /></el-icon>
              </template>
            </el-input>
          </el-form-item>
          <el-form-item>
            <el-button
              type="primary"
              :loading="loading"
              class="submit-btn"
              @click="handleSubmit"
            >
              {{ submitLabel }}
            </el-button>
          </el-form-item>
          <p v-if="statusText" class="status-text">{{ statusText }}</p>
        </el-form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from "vue";
import { Lock, Moon, Sunny, User } from "@element-plus/icons-vue";
import { ElMessage } from "element-plus";
import { useRoute, useRouter } from "vue-router";
import { useAppStore } from "@/stores/app";
import { useUserStore } from "@/stores/user";
import { ensureDynamicRoutes, getDefaultEntryPath } from "@/router";
import { resolveAssetUrl } from "@/utils/asset-url";

const route = useRoute();
const router = useRouter();
const appStore = useAppStore();
const userStore = useUserStore();
const formRef = ref();
const loading = ref(false);
const statusText = ref("");
const form = reactive({
  username: "",
  password: "",
});

const rules = {
  username: [{ required: true, message: "请输入账号", trigger: "blur" }],
  password: [{ required: true, message: "请输入密码", trigger: "blur" }],
};

const submitLabel = computed(() =>
  loading.value ? "进入系统中..." : "登录系统"
);
const themeLabel = computed(() =>
  appStore.resolvedTheme === "dark" ? "切换到浅色模式" : "切换到深色模式"
);
const systemTitle = computed(() => appStore.systemTitle);
const systemSubtitle = computed(() => appStore.systemSubtitle);
const systemMark = computed(() =>
  String(systemTitle.value || "A")
    .trim()
    .slice(0, 1)
    .toUpperCase()
);
const systemLogo = computed(() => resolveAssetUrl(appStore.systemLogo || ""));

async function navigateAfterLogin() {
  statusText.value = "正在加载菜单与权限...";
  const dynamicRoutes = await ensureDynamicRoutes();

  const preferredPath =
    typeof route.query.redirect === "string" &&
    route.query.redirect &&
    route.query.redirect !== "/login"
      ? route.query.redirect
      : getDefaultEntryPath(dynamicRoutes);

  const resolved = router.resolve(preferredPath);
  const redirect =
    resolved.matched.length > 0
      ? preferredPath
      : getDefaultEntryPath(dynamicRoutes);

  statusText.value = "正在跳转...";
  await router.replace(redirect);
}

async function handleSubmit() {
  if (!formRef.value || loading.value) {
    return;
  }

  const valid = await formRef.value.validate().catch(() => false);
  if (!valid) {
    return;
  }

  loading.value = true;
  try {
    statusText.value = "正在验证账号...";
    await userStore.loginAction(form);
    await navigateAfterLogin();
  } catch (error) {
    statusText.value = "";
    ElMessage.error(error.message || "登录失败");
  } finally {
    loading.value = false;
  }
}

function toggleTheme(event) {
  appStore.setThemeMode(appStore.resolvedTheme === "dark" ? "light" : "dark", {
    x: event?.clientX,
    y: event?.clientY,
  });
}

onMounted(async () => {
  try {
    await appStore.fetchBaseConfig();
  } catch (_error) {}

  if (!userStore.token) {
    return;
  }

  loading.value = true;
  try {
    await navigateAfterLogin();
  } catch (_error) {
    statusText.value = "";
  } finally {
    loading.value = false;
  }
});
</script>

<style scoped>
.login-page {
  min-height: 100vh;
  display: grid;
  place-items: center;
  padding: 24px;
  background: radial-gradient(
      circle at 20% 20%,
      rgba(148, 210, 189, 0.25),
      transparent 30%
    ),
    radial-gradient(circle at 80% 0%, rgba(10, 147, 150, 0.22), transparent 28%),
    linear-gradient(135deg, #f1f5f9, #e2ecf7 55%, #edf6f9);
}

.login-actions {
  position: fixed;
  top: 18px;
  right: 20px;
  z-index: 10;
}

.login-icon-btn {
  width: 42px;
  height: 42px;
  border-radius: 999px;
  border: 1px solid rgba(16, 42, 67, 0.08);
  background: rgba(255, 255, 255, 0.62);
  backdrop-filter: blur(12px);
}

.login-panel {
  width: min(920px, 100%);
  padding: 36px;
  display: grid;
  grid-template-columns: 1.15fr 0.85fr;
  gap: 28px;
  align-items: center;
  background: linear-gradient(
      180deg,
      rgba(255, 255, 255, 0.58),
      rgba(255, 255, 255, 0.34)
    ),
    var(--panel);
}

.login-intro {
  padding: 12px 8px 12px 4px;
}

.login-brand {
  display: flex;
  align-items: center;
  gap: 18px;
  margin-bottom: 10px;
}

.login-brand-mark {
  width: 72px;
  height: 72px;
  border-radius: 24px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
  background: var(--brand-soft);
  color: var(--brand);
  font-size: 28px;
  font-weight: 800;
  overflow: hidden;
}

.login-brand-logo {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.login-brand-text {
  min-width: 0;
}

.login-form-shell {
  min-height: 420px;
  display: flex;
  align-items: center;
  padding: 28px;
  border-radius: 24px;
  background: linear-gradient(
    180deg,
    rgba(255, 255, 255, 0.42),
    rgba(255, 255, 255, 0.68)
  );
  border: 1px solid rgba(16, 42, 67, 0.06);
  backdrop-filter: blur(14px);
}

.login-form-shell :deep(.el-form) {
  width: 100%;
}

.login-form-shell :deep(.el-form-item) {
  margin-bottom: 22px;
}

.login-form-shell :deep(.el-input__wrapper) {
  min-height: 52px;
  border-radius: 16px;
  background: rgba(237, 244, 255, 0.78);
  box-shadow: inset 0 0 0 1px rgba(16, 42, 67, 0.05);
  padding-left: 18px;
  gap: 10px;
}

.login-form-shell :deep(.login_box .el-input__wrapper) {
  padding-left: 18px;
}

.login-form-shell :deep(.login_box .el-input__prefix) {
  margin-right: 2px;
}

.login-form-shell :deep(.login_box .el-input__inner) {
  padding-left: 6px;
}

.login-form-shell :deep(.el-input__prefix-inner) {
  color: var(--text-soft);
}

.login-form-shell :deep(.el-input__clear),
.login-form-shell :deep(.el-input__password) {
  color: var(--text-soft);
}

.eyebrow {
  display: inline-flex;
  padding: 6px 10px;
  border-radius: 999px;
  background: var(--brand-soft);
  color: var(--brand);
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.08em;
}

.login-intro h1 {
  margin: 10px 0 12px;
  font-size: 42px;
  line-height: 1.1;
}

.login-intro p {
  margin: 0;
  max-width: 420px;
  color: var(--text-soft);
  line-height: 1.7;
}

.feature-list {
  margin-top: 22px;
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.feature-list span {
  padding: 8px 12px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.75);
  border: 1px solid rgba(16, 42, 67, 0.08);
  color: var(--text-soft);
  font-size: 12px;
}

.submit-btn {
  width: 100%;
}

.status-text {
  margin: 4px 0 0;
  color: var(--text-soft);
  font-size: 12px;
  text-align: center;
}

html.dark .login-page {
  background: radial-gradient(
      circle at 18% 18%,
      rgba(45, 212, 191, 0.12),
      transparent 26%
    ),
    radial-gradient(circle at 82% 2%, rgba(56, 189, 248, 0.12), transparent 22%),
    linear-gradient(145deg, #08101d, #0b1220 58%, #020617);
}

html.dark .login-panel {
  background: linear-gradient(
      180deg,
      rgba(15, 23, 42, 0.78),
      rgba(15, 23, 42, 0.56)
    ),
    var(--panel);
  border-color: rgba(148, 163, 184, 0.18);
  box-shadow: 0 24px 60px rgba(2, 6, 23, 0.55);
}

html.dark .login-icon-btn {
  border-color: rgba(148, 163, 184, 0.16);
  background: rgba(15, 23, 42, 0.58);
  color: var(--text);
}

html.dark .feature-list span {
  background: rgba(15, 23, 42, 0.72);
  border-color: rgba(148, 163, 184, 0.16);
  color: var(--text-soft);
}

html.dark .login-brand-mark {
  background: color-mix(in srgb, var(--brand) 18%, rgba(15, 23, 42, 0.82));
}

html.dark .login-form-shell {
  background: linear-gradient(
    180deg,
    rgba(17, 24, 39, 0.66),
    rgba(15, 23, 42, 0.82)
  );
  border-color: rgba(148, 163, 184, 0.14);
}

html.dark .login-form-shell :deep(.el-input__wrapper) {
  background: rgba(15, 23, 42, 0.88);
  box-shadow: inset 0 0 0 1px rgba(148, 163, 184, 0.14);
}

html.dark .login-form-shell :deep(.el-input__wrapper.is-focus) {
  box-shadow: inset 0 0 0 1px var(--brand), 0 0 0 3px rgba(45, 212, 191, 0.08);
}

html.dark .login-form-shell :deep(.el-input__clear),
html.dark .login-form-shell :deep(.el-input__password),
html.dark .login-form-shell :deep(.el-input__prefix-inner) {
  color: var(--text-soft);
}

@media (max-width: 900px) {
  .login-panel {
    grid-template-columns: 1fr;
    padding: 24px;
  }

  .login-intro h1 {
    font-size: 32px;
  }
}
</style>
