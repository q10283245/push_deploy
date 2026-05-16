#!/usr/bin/env bash
set -euo pipefail

echo "===> wf deploy 初始化开始"

PROJECT_KEY=""
INIT_TOKEN=""
API_BASE=""
KEY_NAME=""
YES=0

while [[ $# -gt 0 ]]; do
  case "$1" in
    --project-key)
      PROJECT_KEY="${2:-}"
      shift 2
      ;;
    --init-token)
      INIT_TOKEN="${2:-}"
      shift 2
      ;;
    --api-base)
      API_BASE="${2:-}"
      shift 2
      ;;
    --key-name)
      KEY_NAME="${2:-}"
      shift 2
      ;;
    --yes|-y)
      YES=1
      shift
      ;;
    *)
      shift
      ;;
  esac
done

PROJECT_DIR="$(pwd)"
PACKAGE_JSON="${PROJECT_DIR}/package.json"
DEPLOY_PROJECT_FILE="${PROJECT_DIR}/.deploy_project"
DEPLOY_JS_FILE="${PROJECT_DIR}/deploy.cjs"
DEPLOY_INIT_JS_FILE="${PROJECT_DIR}/deploy-init.cjs"

DEFAULT_API_BASE="https://deploy.wfsever.cn"
if [[ -z "${API_BASE}" ]]; then
  API_BASE="${DEFAULT_API_BASE}"
fi
API_BASE="${API_BASE%/}"
SCRIPT_BASE="${API_BASE}/script"

if [[ ! -f "${PACKAGE_JSON}" ]]; then
  echo "❌ 当前目录不存在 package.json，请在项目根目录执行初始化"
  exit 1
fi
echo "✅ 检测到 package.json"

if ! command -v node >/dev/null 2>&1; then
  echo "❌ 未检测到 node，请先安装 Node.js 16+"
  exit 1
fi
NODE_VERSION="$(node -p 'process.versions.node')"
NODE_MAJOR="${NODE_VERSION%%.*}"
if [[ "${NODE_MAJOR}" -lt 16 ]]; then
  echo "❌ 当前 node 版本为 v${NODE_VERSION}，请先升级到 Node.js 16+"
  exit 1
fi
echo "✅ 检测到 node: v${NODE_VERSION}"

if ! node -e 'const pkg=require("./package.json"); process.exit(pkg.scripts&&pkg.scripts.build?0:1)' >/dev/null 2>&1; then
  echo "⚠️ package.json 里没有发现 build 脚本，初始化会要求你输入构建命令"
else
  echo "✅ 检测到 build 脚本"
fi

download_file() {
  local url="$1"
  local target="$2"
  if command -v curl >/dev/null 2>&1; then
    curl -fsSL "$url" -o "$target"
    return
  fi
  if command -v wget >/dev/null 2>&1; then
    wget -qO "$target" "$url"
    return
  fi
  echo "❌ 未检测到 curl 或 wget，无法下载初始化文件"
  exit 1
}

echo "===> 下载初始化文件"
download_file "${SCRIPT_BASE}/deploy.cjs" "${DEPLOY_JS_FILE}"
download_file "${SCRIPT_BASE}/deploy-init.cjs" "${DEPLOY_INIT_JS_FILE}"
chmod +x "${DEPLOY_JS_FILE}" "${DEPLOY_INIT_JS_FILE}" >/dev/null 2>&1 || true
echo "✅ 已写入 deploy.cjs / deploy-init.cjs"

CMD=(node "${DEPLOY_INIT_JS_FILE}" --api-base "${API_BASE}" --yes)
if [[ -n "${PROJECT_KEY}" ]]; then
  CMD+=(--project-key "${PROJECT_KEY}")
fi
if [[ -n "${INIT_TOKEN}" ]]; then
  CMD+=(--init-token "${INIT_TOKEN}")
fi
if [[ -n "${KEY_NAME}" ]]; then
  CMD+=(--key-name "${KEY_NAME}")
fi

echo "===> 执行 deploy-init.cjs"
if [[ -t 0 ]]; then
  "${CMD[@]}"
else
  "${CMD[@]}" </dev/null
fi
rm -f "${DEPLOY_INIT_JS_FILE}"

echo ""
echo "===== 初始化完成 ====="
echo "项目目录      : ${PROJECT_DIR}"
echo "配置文件      : ${DEPLOY_PROJECT_FILE}"
echo "deploy 脚本   : ${DEPLOY_JS_FILE}"
echo ""
echo "下一步："
echo "1. npm run deploy -- test"
echo "2. npm run deploy -- prod"
