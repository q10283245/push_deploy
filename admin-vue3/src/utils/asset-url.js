function getAssetBase() {
  const explicitBase = normalizeBase(import.meta.env.VITE_ASSET_BASE || "");
  if (explicitBase) {
    return explicitBase;
  }

  const proxyTarget = normalizeBase(import.meta.env.VITE_PROXY_TARGET || "");
  if (import.meta.env.DEV && /^https?:\/\//i.test(proxyTarget)) {
    return stripApiPrefix(proxyTarget);
  }

  return window.location.origin;
}

function normalizeBase(base) {
  return String(base || "")
    .trim()
    .replace(/\/+$/, "");
}

function stripApiPrefix(base) {
  return normalizeBase(base).replace(/\/(?:admin|dev_api)$/i, "");
}

function normalizeAssetPath(path) {
  let value = String(path || "").trim();
  if (!value) return "";

  // 统一斜杠
  value = value.replace(/\\/g, "/");

  // 去掉域名，只保留 pathname（防止传进来奇怪格式）
  if (/^(https?:)?\/\//i.test(value)) {
    try {
      const urlObj = new URL(value, window.location.origin);
      value = urlObj.pathname;
    } catch (e) {
      return value;
    }
  }

  // 去掉前导 ./ 或 ../
  value = value.replace(/^(\.\/)+/, "");
  value = value.replace(/^(\.\.\/)+/, "");

  // 去掉前缀里的 admin / dev_api，避免变成 /admin/storage/xxx
  value = value.replace(/^\/?(admin|dev_api)\//i, "");

  // 强制变成根路径
  value = "/" + value.replace(/^\/+/, "");

  return value;
}

export function resolveAssetUrl(url) {
  if (!url) return "";

  const value = String(url).trim();

  // blob / data 直接返回
  if (/^(blob|data):/i.test(value)) {
    return value;
  }

  // 已经是完整链接
  if (/^https?:\/\//i.test(value)) {
    try {
      const urlObj = new URL(value);
      urlObj.pathname = normalizeAssetPath(urlObj.pathname);
      return urlObj.toString();
    } catch (e) {
      return value;
    }
  }

  // 协议相对地址 //xxx.com/xxx
  if (/^\/\//.test(value)) {
    return `${window.location.protocol}${value}`;
  }

  const assetBase = getAssetBase();
  const normalizedPath = normalizeAssetPath(value);

  return `${assetBase}${normalizedPath}`;
}
