#!/usr/bin/env node

const crypto = require("node:crypto");
const fs = require("node:fs");
const http = require("node:http");
const https = require("node:https");
const os = require("node:os");
const path = require("node:path");
const process = require("node:process");
const readline = require("node:readline");

const DEFAULT_API_BASE = "https://deploy.wfsever.cn";
const DEFAULT_PRIVATE_KEY_FILE = path.join(os.homedir(), ".wf-deploy", "deploy_private.pem");
const DEFAULT_CONFIG = {
  API_BASE: DEFAULT_API_BASE,
  PROJECT_KEY: "",
  PRIVATE_KEY_FILE: DEFAULT_PRIVATE_KEY_FILE,
  KEY_ID: "",
  PACKAGE_FILE: ".deploy/release.tar.gz",
  PACKAGE_SOURCE_DIR: "dist",
  BUILD_COMMAND_TEST: "",
  BUILD_COMMAND_PROD: "",
  BUILD_COMMAND: "",
  ALLOWED_ENVS: "test,prod",
  DEFAULT_ENV: "test",
  REQUEST_TIMEOUT: "30000",
  SKIP_BUILD: "false",
};

async function main() {
  const cwd = process.cwd();
  const args = parseArgs(process.argv.slice(2));
  const configPath = path.resolve(cwd, ".deploy_project");
  const existingConfig = readEnvFileIfExists(configPath);
  const packageJsonPath = path.resolve(cwd, "package.json");
  const packageJson = readPackageJson(packageJsonPath);
  const rl = readline.createInterface({
    input: process.stdin,
    output: process.stdout,
  });

  try {
    const projectKey =
      trimOrEmpty(args.projectKey || existingConfig.PROJECT_KEY) ||
      (args.yes ? "" : await askRequiredValue(rl, "项目 Key", ""));
    const initToken =
      trimOrEmpty(args.initToken) ||
      (args.yes ? "" : await askOptionalValue(rl, "初始化 Token（可留空，后续手动上传公钥）", ""));
    const apiBase = normalizeApiBase(
      trimOrEmpty(args.apiBase || existingConfig.API_BASE) ||
        (args.yes ? DEFAULT_API_BASE : await askRequiredValue(rl, "平台地址", DEFAULT_API_BASE))
    );

    if (!projectKey) {
      fail("项目 Key 不能为空，请传入 --project-key");
    }

    const privateKeyFileValue = trimOrEmpty(
      args.privateKeyFile || existingConfig.PRIVATE_KEY_FILE || DEFAULT_CONFIG.PRIVATE_KEY_FILE
    );
    const publicKeyFileValue = privateKeyFileValue.replace(/\.pem$/i, "_public.pem");
    const privateKeyPath = resolveFilePath(cwd, privateKeyFileValue);
    const publicKeyPath = resolveFilePath(cwd, publicKeyFileValue);

    if (!fs.existsSync(privateKeyPath) || !fs.existsSync(publicKeyPath)) {
      const confirm = await askYesNo(
        rl,
        `未检测到密钥，是否现在自动生成？(${privateKeyPath})`,
        true,
        args.yes
      );
      if (!confirm) {
        fail("已取消初始化");
      }
      generateKeyPair(privateKeyPath, publicKeyPath);
      logStep("生成密钥", `${privateKeyPath} / ${publicKeyPath}`);
    } else {
      logStep("复用密钥", privateKeyPath);
    }

    const keyName = trimOrEmpty(
      args.keyName || `${os.hostname()}-${path.basename(cwd) || "deploy-client"}`
    );
    const publicKey = fs.readFileSync(publicKeyPath, "utf8");

    const nextConfig = {
      ...DEFAULT_CONFIG,
      ...existingConfig,
      API_BASE: apiBase,
      PROJECT_KEY: projectKey,
      PRIVATE_KEY_FILE: privateKeyPath,
    };

    await applyBuildConfig({
      targetConfig: nextConfig,
      existingConfig,
      packageJson,
      cwd,
      rl,
      args,
    });

    if (initToken) {
      logStep("同步公钥", `${apiBase}/api/deploy/register-project-key`);
      const response = await postJson(`${apiBase}/api/deploy/register-project-key`, {
        project_key: projectKey,
        init_token: initToken,
        key_name: keyName,
        public_key: publicKey,
        remark: `初始化脚本自动同步: ${os.hostname()}`,
      });
      ensureSuccess(response, "初始化同步公钥失败");
      nextConfig.KEY_ID = String(response.data?.key_id || "");
      logStep("平台已绑定密钥", `key_id=${nextConfig.KEY_ID}`);
    } else {
      nextConfig.KEY_ID = existingConfig.KEY_ID || "";
      logStep("跳过同步", "未提供 init_token，请手动把公钥上传到平台");
    }

    writeEnvFile(configPath, nextConfig);
    ensureDeployScript(packageJsonPath);

    process.stdout.write("\n初始化完成。\n");
    process.stdout.write(`配置文件: ${configPath}\n`);
    process.stdout.write(`私钥文件: ${privateKeyPath}\n`);
    process.stdout.write(`公钥文件: ${publicKeyPath}\n`);
    process.stdout.write(`发布命令已检查: ${packageJsonPath}\n`);
    if (!initToken) {
      process.stdout.write("\n请把以下公钥添加到平台项目密钥中：\n");
      process.stdout.write(`${publicKey}\n`);
    }
    process.stdout.write("\n下一步可以执行：\n");
    process.stdout.write("npm run deploy -- test\n");
    process.stdout.write("npm run deploy -- prod\n");
  } finally {
    rl.close();
  }
}

function parseArgs(argv) {
  const result = {
    projectKey: "",
    initToken: "",
    apiBase: "",
    keyName: "",
    privateKeyFile: "",
    buildCommand: "",
    outputDir: "",
    yes: false,
  };

  for (let i = 0; i < argv.length; i += 1) {
    const current = argv[i];
    if (current === "--project-key") {
      result.projectKey = argv[i + 1] || "";
      i += 1;
      continue;
    }
    if (current.startsWith("--project-key=")) {
      result.projectKey = current.slice("--project-key=".length);
      continue;
    }
    if (current === "--init-token") {
      result.initToken = argv[i + 1] || "";
      i += 1;
      continue;
    }
    if (current.startsWith("--init-token=")) {
      result.initToken = current.slice("--init-token=".length);
      continue;
    }
    if (current === "--api-base") {
      result.apiBase = argv[i + 1] || "";
      i += 1;
      continue;
    }
    if (current.startsWith("--api-base=")) {
      result.apiBase = current.slice("--api-base=".length);
      continue;
    }
    if (current === "--key-name") {
      result.keyName = argv[i + 1] || "";
      i += 1;
      continue;
    }
    if (current.startsWith("--key-name=")) {
      result.keyName = current.slice("--key-name=".length);
      continue;
    }
    if (current === "--private-key") {
      result.privateKeyFile = argv[i + 1] || "";
      i += 1;
      continue;
    }
    if (current.startsWith("--private-key=")) {
      result.privateKeyFile = current.slice("--private-key=".length);
      continue;
    }
    if (current === "--build-command") {
      result.buildCommand = argv[i + 1] || "";
      i += 1;
      continue;
    }
    if (current.startsWith("--build-command=")) {
      result.buildCommand = current.slice("--build-command=".length);
      continue;
    }
    if (current === "--output-dir") {
      result.outputDir = argv[i + 1] || "";
      i += 1;
      continue;
    }
    if (current.startsWith("--output-dir=")) {
      result.outputDir = current.slice("--output-dir=".length);
      continue;
    }
    if (current === "--yes") {
      result.yes = true;
    }
  }

  return result;
}

function readEnvFileIfExists(filePath) {
  if (!fs.existsSync(filePath)) {
    return {};
  }

  const content = fs.readFileSync(filePath, "utf8");
  const config = {};

  for (const rawLine of content.split(/\r?\n/)) {
    const line = rawLine.trim();
    if (!line || line.startsWith("#")) continue;
    const idx = line.indexOf("=");
    if (idx === -1) continue;
    config[line.slice(0, idx).trim()] = line.slice(idx + 1).trim();
  }

  return config;
}

function readPackageJson(filePath) {
  if (!fs.existsSync(filePath)) {
    return null;
  }

  try {
    return JSON.parse(fs.readFileSync(filePath, "utf8"));
  } catch {
    return null;
  }
}

function resolveFilePath(cwd, filePath) {
  const trimmed = trimOrEmpty(filePath);
  if (!trimmed) {
    return "";
  }
  if (trimmed === "~") {
    return os.homedir();
  }
  if (trimmed.startsWith("~/") || trimmed.startsWith("~\\")) {
    return path.join(os.homedir(), trimmed.slice(2));
  }
  return path.isAbsolute(trimmed) ? trimmed : path.resolve(cwd, trimmed);
}

async function askRequiredValue(rl, label, defaultValue = "") {
  const value = await question(rl, `${label}${defaultValue ? ` [${defaultValue}]` : ""}: `);
  const finalValue = trimOrEmpty(value || defaultValue);
  if (!finalValue) {
    fail(`${label} 不能为空`);
  }
  return finalValue;
}

async function askOptionalValue(rl, label, defaultValue = "") {
  const value = await question(rl, `${label}${defaultValue ? ` [${defaultValue}]` : ""}: `);
  return trimOrEmpty(value || defaultValue);
}

async function askYesNo(rl, label, defaultValue = true, skipPrompt = false) {
  if (skipPrompt) {
    return true;
  }

  const hint = defaultValue ? "Y/n" : "y/N";
  const value = trimOrEmpty(await question(rl, `${label} ${hint}: `)).toLowerCase();
  if (!value) {
    return defaultValue;
  }
  return ["y", "yes"].includes(value);
}

function question(rl, prompt) {
  return new Promise((resolve) => {
    rl.question(prompt, resolve);
  });
}

function generateKeyPair(privateKeyPath, publicKeyPath) {
  const { privateKey, publicKey } = crypto.generateKeyPairSync("rsa", {
    modulusLength: 2048,
    publicKeyEncoding: {
      type: "spki",
      format: "pem",
    },
    privateKeyEncoding: {
      type: "pkcs8",
      format: "pem",
    },
  });

  fs.mkdirSync(path.dirname(privateKeyPath), { recursive: true });
  fs.mkdirSync(path.dirname(publicKeyPath), { recursive: true });
  fs.writeFileSync(privateKeyPath, privateKey, "utf8");
  fs.writeFileSync(publicKeyPath, publicKey, "utf8");
}

async function applyBuildConfig({ targetConfig, existingConfig, packageJson, cwd, rl, args }) {
  const detected = detectBuildPlan({ packageJson, cwd });
  const fallbackBuildCommand =
    trimOrEmpty(existingConfig.BUILD_COMMAND) ||
    trimOrEmpty(existingConfig.BUILD_COMMAND_TEST) ||
    trimOrEmpty(existingConfig.BUILD_COMMAND_PROD) ||
    trimOrEmpty(detected.command);
  const fallbackOutputDir =
    trimOrEmpty(existingConfig.PACKAGE_SOURCE_DIR) || trimOrEmpty(detected.outputDir) || "dist";
  const defaultBuildCommand = trimOrEmpty(args.buildCommand || fallbackBuildCommand);
  const defaultOutputDir = trimOrEmpty(args.outputDir || fallbackOutputDir);

  const buildCommand = args.yes
    ? defaultBuildCommand
    : await askRequiredValue(rl, "构建命令（留给 deploy 执行）", defaultBuildCommand);
  const outputDir = args.yes
    ? defaultOutputDir
    : await askRequiredValue(rl, "构建产物目录", defaultOutputDir);

  if (!buildCommand) {
    fail("构建命令不能为空，请用 --build-command 指定或在 package.json 添加 build 脚本");
  }
  if (!outputDir) {
    fail("构建产物目录不能为空，请用 --output-dir 指定");
  }

  targetConfig.BUILD_COMMAND = buildCommand;
  targetConfig.PACKAGE_SOURCE_DIR = outputDir;

  if (detected.source === "script") {
    logStep("识别构建命令", `${detected.scriptName} -> ${buildCommand}`);
  } else {
    logStep("构建命令", `未自动识别，已使用输入值: ${buildCommand}`);
  }
  logStep("构建目录", outputDir);
}

function detectBuildPlan({ packageJson, cwd }) {
  if (!packageJson || typeof packageJson !== "object") {
    return {
      command: "",
      outputDir: autoDetectOutputDir(cwd),
      scriptName: "",
      source: "unknown",
    };
  }

  const scripts = packageJson.scripts || {};
  const packageManager = detectPackageManager(cwd, packageJson);
  const candidates = ["build:prod", "build-prod", "build"];
  const scriptName = candidates.find((name) => typeof scripts[name] === "string");

  return {
    command: scriptName ? `${packageManager} run ${scriptName}` : "",
    outputDir: autoDetectOutputDir(cwd),
    scriptName: scriptName || "",
    source: scriptName ? "script" : "prompt",
  };
}

function detectPackageManager(cwd, packageJson) {
  const packageManager = trimOrEmpty(packageJson?.packageManager || "");
  if (packageManager.startsWith("pnpm@")) return "pnpm";
  if (packageManager.startsWith("yarn@")) return "yarn";
  if (packageManager.startsWith("npm@")) return "npm";
  if (fs.existsSync(path.resolve(cwd, "pnpm-lock.yaml"))) return "pnpm";
  if (fs.existsSync(path.resolve(cwd, "yarn.lock"))) return "yarn";
  return "npm";
}

function autoDetectOutputDir(cwd) {
  for (const dir of ["dist", "build"]) {
    const fullPath = path.resolve(cwd, dir);
    if (fs.existsSync(fullPath) && fs.statSync(fullPath).isDirectory()) {
      return dir;
    }
  }

  return "";
}

async function postJson(url, payload) {
  const body = Buffer.from(JSON.stringify(payload), "utf8");
  return requestJson(url, {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
      "Content-Length": String(body.length),
    },
    body,
    timeout: Number(DEFAULT_CONFIG.REQUEST_TIMEOUT),
  });
}

function requestJson(urlString, { method, headers, body, timeout }) {
  return new Promise((resolve, reject) => {
    const parsedUrl = new URL(urlString);
    const transport = parsedUrl.protocol === "https:" ? https : http;
    const request = transport.request(
      parsedUrl,
      {
        method,
        headers,
      },
      (response) => {
        const chunks = [];
        response.on("data", (chunk) => chunks.push(chunk));
        response.on("end", () => {
          const text = Buffer.concat(chunks).toString("utf8");
          try {
            resolve(text ? JSON.parse(text) : {});
          } catch {
            reject(new Error(`接口返回非 JSON 内容，HTTP ${response.statusCode}: ${text.slice(0, 200)}`));
          }
        });
      }
    );

    request.setTimeout(timeout, () => {
      request.destroy(new Error(`请求超时: ${timeout}ms`));
    });
    request.on("error", reject);

    if (body) {
      request.write(body);
    }
    request.end();
  });
}

function ensureSuccess(response, fallbackMessage) {
  if (!response || Number(response.code) !== 200) {
    fail(response?.msg || fallbackMessage);
  }
}

function writeEnvFile(filePath, config) {
  const lines = [
    `API_BASE=${config.API_BASE || DEFAULT_CONFIG.API_BASE}`,
    `PROJECT_KEY=${config.PROJECT_KEY || ""}`,
    `PRIVATE_KEY_FILE=${config.PRIVATE_KEY_FILE || DEFAULT_CONFIG.PRIVATE_KEY_FILE}`,
    `KEY_ID=${config.KEY_ID || ""}`,
    `PACKAGE_FILE=${config.PACKAGE_FILE || DEFAULT_CONFIG.PACKAGE_FILE}`,
    `PACKAGE_SOURCE_DIR=${config.PACKAGE_SOURCE_DIR || DEFAULT_CONFIG.PACKAGE_SOURCE_DIR}`,
    `BUILD_COMMAND_TEST=${config.BUILD_COMMAND_TEST || ""}`,
    `BUILD_COMMAND_PROD=${config.BUILD_COMMAND_PROD || ""}`,
    `BUILD_COMMAND=${config.BUILD_COMMAND || ""}`,
    `ALLOWED_ENVS=${config.ALLOWED_ENVS || DEFAULT_CONFIG.ALLOWED_ENVS}`,
    `DEFAULT_ENV=${config.DEFAULT_ENV || DEFAULT_CONFIG.DEFAULT_ENV}`,
    `REQUEST_TIMEOUT=${config.REQUEST_TIMEOUT || DEFAULT_CONFIG.REQUEST_TIMEOUT}`,
    `SKIP_BUILD=${config.SKIP_BUILD || DEFAULT_CONFIG.SKIP_BUILD}`,
  ];

  fs.writeFileSync(filePath, `${lines.join("\n")}\n`, "utf8");
}

function ensureDeployScript(packageJsonPath) {
  if (!fs.existsSync(packageJsonPath)) {
    logStep("跳过 package.json", "当前目录不存在 package.json，请手动添加 deploy 脚本");
    return;
  }

  const packageJson = JSON.parse(fs.readFileSync(packageJsonPath, "utf8"));
  packageJson.scripts = packageJson.scripts || {};

  if (trimOrEmpty(packageJson.scripts.deploy)) {
    logStep("检测 deploy 命令", "package.json 已存在 deploy 脚本");
    return;
  }

  packageJson.scripts.deploy = "node deploy.js";
  fs.writeFileSync(packageJsonPath, `${JSON.stringify(packageJson, null, 2)}\n`, "utf8");
  logStep("写入 deploy 命令", '已自动插入 "deploy": "node deploy.js"');
}

function normalizeApiBase(value) {
  return trimOrEmpty(value).replace(/\/+$/, "").replace(/\/admin$/i, "");
}

function trimOrEmpty(value) {
  return String(value || "").trim();
}

function logStep(title, detail) {
  process.stderr.write(`[deploy:init] ${title}: ${detail}\n`);
}

function fail(message) {
  process.stderr.write(`[deploy:init] ${message}\n`);
  process.exit(1);
}

main().catch((error) => {
  fail(error?.message || "初始化失败");
});
