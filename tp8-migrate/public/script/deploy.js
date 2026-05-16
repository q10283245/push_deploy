#!/usr/bin/env node

const crypto = require("node:crypto");
const fs = require("node:fs");
const http = require("node:http");
const https = require("node:https");
const os = require("node:os");
const path = require("node:path");
const process = require("node:process");
const { spawn } = require("node:child_process");

const DEFAULT_TIMEOUT = 30000;
const DEFAULT_PACKAGE_FILE = ".deploy/release.tar.gz";
const DEFAULT_PACKAGE_SOURCE_DIRS = ["dist", "build"];

async function main() {
  const args = parseArgs(process.argv.slice(2));
  const cwd = process.cwd();
  const configPath = path.resolve(cwd, ".deploy_project");
  const config = parseEnvFile(configPath);
  const packageJson = readPackageJson(cwd);

  const env = args.env || config.DEFAULT_ENV || "";
  if (!env) {
    fail("请传入发布环境，例如: npm run deploy -- test");
  }

  const allowedEnvs = splitCsv(config.ALLOWED_ENVS);
  if (allowedEnvs.length > 0 && !allowedEnvs.includes(env)) {
    fail(`环境 ${env} 不在允许列表中: ${allowedEnvs.join(", ")}`);
  }

  const projectKey = trimOrEmpty(config.PROJECT_KEY);
  if (!projectKey) {
    fail(".deploy_project 缺少 PROJECT_KEY，请先执行平台提供的初始化脚本");
  }

  const apiBase = normalizeApiBase(args.apiBase || config.API_BASE || "");
  if (!apiBase) {
    fail(".deploy_project 缺少 API_BASE");
  }

  const privateKeyFile = resolveFilePath(
    cwd,
    trimOrEmpty(args.privateKeyFile || config.PRIVATE_KEY_FILE)
  );
  if (!fs.existsSync(privateKeyFile)) {
    fail(`私钥文件不存在: ${privateKeyFile}`);
  }

  const keyId = trimOrEmpty(args.keyId || config.KEY_ID || "");
  const timeout = Number(args.timeout || config.REQUEST_TIMEOUT || DEFAULT_TIMEOUT);
  const skipBuild = Boolean(args.skipBuild) || toBoolean(config.SKIP_BUILD, false);

  let packageFile = path.resolve(
    cwd,
    trimOrEmpty(args.file || config.PACKAGE_FILE || DEFAULT_PACKAGE_FILE)
  );
  const outputDir = resolveOutputDir({ cwd, args, config });

  if (!skipBuild) {
    const buildCommand = resolveBuildCommand({ env, args, config, packageJson, cwd });
    if (!buildCommand) {
      fail("无法自动识别构建命令，请在 .deploy_project 中配置 BUILD_COMMAND");
    }
    if (outputDir) {
      cleanBuildOutputDir(cwd, outputDir);
    }
    logStep("执行构建", buildCommand);
    await runShellCommand(buildCommand, cwd);
  } else {
    logStep("跳过构建", "使用现有产物");
  }

  const packagingPlan = resolvePackagingPlan({
    cwd,
    args,
    config,
    packageFile,
    outputDir,
  });

  if (packagingPlan.type === "archive") {
    ensurePathExists(packagingPlan.sourcePath, `待打包目录不存在: ${packagingPlan.sourcePath}`);
    ensureParentDir(packagingPlan.targetFile);
    logStep("打包产物", `${packagingPlan.sourcePath} -> ${packagingPlan.targetFile}`);
    await createTarGz(packagingPlan.sourcePath, packagingPlan.targetFile, cwd);
    packageFile = packagingPlan.targetFile;
  } else {
    packageFile = packagingPlan.targetFile;
    ensurePathExists(packageFile, `发布包不存在: ${packageFile}`);
    logStep("使用现成发布包", packageFile);
  }

  const privateKey = fs.readFileSync(privateKeyFile, "utf8");
  const fileBuffer = fs.readFileSync(packageFile);
  const fileName = path.basename(packageFile);
  const fileHash = crypto.createHash("sha256").update(fileBuffer).digest("hex");
  const fileSize = fileBuffer.length;
  const timestamp = Math.floor(Date.now() / 1000);
  const nonce = crypto.randomBytes(16).toString("hex");

  const signPayload = buildSignaturePayload({
    projectKey,
    env,
    timestamp,
    nonce,
    fileName,
    fileHash,
    fileSize,
  });
  const signature = signPayloadWithPrivateKey(signPayload, privateKey);

  const tokenPayload = {
    project_key: projectKey,
    env,
    timestamp,
    nonce,
    file_name: fileName,
    file_hash: fileHash,
    file_size: fileSize,
    signature,
  };

  if (keyId) {
    tokenPayload.key_id = Number(keyId);
  }

  logStep("申请上传令牌", `${apiBase}/api/deploy/apply-upload-token`);
  const tokenResponse = await postJson(
    `${apiBase}/api/deploy/apply-upload-token`,
    tokenPayload,
    timeout
  );
  ensureSuccess(tokenResponse, "申请上传令牌失败");

  const uploadToken = tokenResponse.data?.upload_token;
  if (!uploadToken) {
    fail("平台未返回 upload_token");
  }

  logStep("上传部署包", `${apiBase}/api/deploy/upload-package`);
  const uploadResponse = await postMultipartFile(
    `${apiBase}/api/deploy/upload-package`,
    {
      uploadToken,
      fileBuffer,
      fileName,
    },
    timeout
  );
  ensureSuccess(uploadResponse, "上传部署包失败");

  process.stdout.write(
    `${JSON.stringify(
      {
        project_key: projectKey,
        env,
        file_name: fileName,
        file_hash: fileHash,
        file_size: fileSize,
        upload_token: uploadToken,
        release_log_id: uploadResponse.data?.release_log_id || 0,
        auto_release: uploadResponse.data?.auto_release || 0,
        message: uploadResponse.data?.message || uploadResponse.msg || "上传成功",
      },
      null,
      2
    )}\n`
  );
}

function parseArgs(argv) {
  const result = {
    env: "",
    file: "",
    apiBase: "",
    keyId: "",
    privateKeyFile: "",
    timeout: "",
    buildCommand: "",
    outputDir: "",
    skipBuild: false,
  };

  for (let i = 0; i < argv.length; i += 1) {
    const current = argv[i];

    if (!current.startsWith("--") && !result.env) {
      result.env = current.trim();
      continue;
    }

    if (current === "--file") {
      result.file = argv[i + 1] || "";
      i += 1;
      continue;
    }
    if (current.startsWith("--file=")) {
      result.file = current.slice("--file=".length);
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
    if (current === "--key-id") {
      result.keyId = argv[i + 1] || "";
      i += 1;
      continue;
    }
    if (current.startsWith("--key-id=")) {
      result.keyId = current.slice("--key-id=".length);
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
    if (current === "--timeout") {
      result.timeout = argv[i + 1] || "";
      i += 1;
      continue;
    }
    if (current.startsWith("--timeout=")) {
      result.timeout = current.slice("--timeout=".length);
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
    if (current === "--skip-build") {
      result.skipBuild = true;
    }
  }

  return result;
}

function parseEnvFile(filePath) {
  if (!fs.existsSync(filePath)) {
    fail(`缺少配置文件: ${filePath}，请先执行平台提供的初始化脚本`);
  }

  const content = fs.readFileSync(filePath, "utf8");
  const config = {};

  for (const rawLine of content.split(/\r?\n/)) {
    const line = rawLine.trim();
    if (!line || line.startsWith("#")) continue;

    const idx = line.indexOf("=");
    if (idx === -1) continue;

    const key = line.slice(0, idx).trim();
    let value = line.slice(idx + 1).trim();
    if (
      (value.startsWith('"') && value.endsWith('"')) ||
      (value.startsWith("'") && value.endsWith("'"))
    ) {
      value = value.slice(1, -1);
    }
    config[key] = value;
  }

  return config;
}

function readPackageJson(cwd) {
  const packagePath = path.resolve(cwd, "package.json");
  if (!fs.existsSync(packagePath)) {
    return null;
  }

  try {
    return JSON.parse(fs.readFileSync(packagePath, "utf8"));
  } catch {
    return null;
  }
}

function resolveBuildCommand({ env, args, config, packageJson, cwd }) {
  const envUpper = env.toUpperCase();
  const envLower = env.toLowerCase();

  const explicit = [
    args.buildCommand,
    config[`BUILD_COMMAND_${envUpper}`],
    config[`BUILD_COMMAND_${envLower}`],
    config.BUILD_COMMAND,
  ].find((item) => trimOrEmpty(item));

  if (explicit) {
    return explicit;
  }

  if (!packageJson || typeof packageJson !== "object") {
    return "";
  }

  const scripts = packageJson.scripts || {};
  const packageManager = detectPackageManager(cwd, packageJson);
  const candidates = [`build:${envLower}`, `build-${envLower}`, "build"];
  const scriptName = candidates.find((name) => typeof scripts[name] === "string");
  if (!scriptName) {
    return "";
  }

  return `${packageManager} run ${scriptName}`;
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

function resolvePackagingPlan({ cwd, packageFile, outputDir }) {
  if (outputDir) {
    return {
      type: "archive",
      sourcePath: path.resolve(cwd, outputDir),
      targetFile: packageFile,
    };
  }

  return {
    type: "file",
    targetFile: packageFile,
  };
}

function resolveOutputDir({ cwd, args, config }) {
  return trimOrEmpty(
    args.outputDir ||
      config.PACKAGE_SOURCE_DIR ||
      config.BUILD_OUTPUT_DIR ||
      autoDetectOutputDir(cwd)
  );
}

function autoDetectOutputDir(cwd) {
  for (const dir of DEFAULT_PACKAGE_SOURCE_DIRS) {
    const fullPath = path.resolve(cwd, dir);
    if (fs.existsSync(fullPath) && fs.statSync(fullPath).isDirectory()) {
      return dir;
    }
  }

  return "";
}

function splitCsv(value) {
  return trimOrEmpty(value)
    .split(",")
    .map((item) => item.trim())
    .filter(Boolean);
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

function buildSignaturePayload({ projectKey, env, timestamp, nonce, fileName, fileHash, fileSize }) {
  return [
    `project_key=${projectKey}`,
    `env=${env}`,
    `timestamp=${timestamp}`,
    `nonce=${nonce}`,
    `file_name=${fileName}`,
    `file_hash=${fileHash}`,
    `file_size=${fileSize}`,
  ].join("\n");
}

function signPayloadWithPrivateKey(payload, privateKey) {
  const signer = crypto.createSign("RSA-SHA256");
  signer.update(payload);
  signer.end();
  return signer.sign(privateKey, "base64");
}

async function createTarGz(sourcePath, targetFile, cwd) {
  await runCommand("tar", ["-czf", targetFile, "-C", sourcePath, "."], cwd, {
    COPYFILE_DISABLE: "1",
  });
}

function cleanBuildOutputDir(cwd, outputDir) {
  const outputPath = path.resolve(cwd, outputDir);
  assertSafeProjectChildPath(cwd, outputPath, "构建产物目录");
  fs.rmSync(outputPath, { recursive: true, force: true });
  logStep("清理旧构建产物", path.relative(cwd, outputPath));
}

function assertSafeProjectChildPath(cwd, targetPath, label) {
  const relative = path.relative(cwd, targetPath);
  if (
    !relative ||
    relative === "." ||
    relative.startsWith("..") ||
    path.isAbsolute(relative)
  ) {
    fail(`${label} 不安全，不能指向项目根目录或项目外目录: ${targetPath}`);
  }
}

async function runShellCommand(command, cwd) {
  const shell = process.platform === "win32" ? "cmd.exe" : "/bin/zsh";
  const args = process.platform === "win32" ? ["/d", "/s", "/c", command] : ["-lc", command];
  await runCommand(shell, args, cwd);
}

async function runCommand(command, args, cwd, env = {}) {
  await new Promise((resolve, reject) => {
    const child = spawn(command, args, {
      cwd,
      env: {
        ...process.env,
        ...env,
      },
      stdio: "inherit",
    });

    child.on("error", reject);
    child.on("close", (code) => {
      if (code === 0) {
        resolve();
        return;
      }
      reject(new Error(`命令执行失败: ${command} ${args.join(" ")}`));
    });
  });
}

async function postJson(url, payload, timeout) {
  const body = Buffer.from(JSON.stringify(payload), "utf8");
  return requestJson(url, {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
      "Content-Length": String(body.length),
    },
    body,
    timeout,
  });
}

async function postMultipartFile(url, { uploadToken, fileBuffer, fileName }, timeout) {
  const boundary = `----wfdeploy${crypto.randomBytes(12).toString("hex")}`;
  const tokenPart = Buffer.from(
    [
      `--${boundary}`,
      'Content-Disposition: form-data; name="upload_token"',
      "",
      uploadToken,
      "",
    ].join("\r\n"),
    "utf8"
  );
  const fileHeader = Buffer.from(
    [
      `--${boundary}`,
      `Content-Disposition: form-data; name="file"; filename="${escapeMultipartValue(fileName)}"`,
      "Content-Type: application/octet-stream",
      "",
      "",
    ].join("\r\n"),
    "utf8"
  );
  const fileFooter = Buffer.from(`\r\n--${boundary}--\r\n`, "utf8");
  const contentLength = tokenPart.length + fileHeader.length + fileBuffer.length + fileFooter.length;

  return requestJson(url, {
    method: "POST",
    headers: {
      "Content-Type": `multipart/form-data; boundary=${boundary}`,
      "Content-Length": String(contentLength),
    },
    body: [tokenPart, fileHeader, fileBuffer, fileFooter],
    timeout,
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

    if (Array.isArray(body)) {
      for (const chunk of body) {
        request.write(chunk);
      }
    } else if (body) {
      request.write(body);
    }
    request.end();
  });
}

function escapeMultipartValue(value) {
  return String(value).replace(/\\/g, "\\\\").replace(/"/g, '\\"').replace(/\r|\n/g, "_");
}

function ensureSuccess(response, fallbackMessage) {
  if (!response || Number(response.code) !== 200) {
    fail(response?.msg || fallbackMessage);
  }
}

function normalizeApiBase(value) {
  const raw = trimOrEmpty(value);
  if (!raw) return "";
  return raw.replace(/\/+$/, "").replace(/\/admin$/i, "");
}

function ensureParentDir(filePath) {
  fs.mkdirSync(path.dirname(filePath), { recursive: true });
}

function ensurePathExists(targetPath, message) {
  if (!fs.existsSync(targetPath)) {
    fail(message);
  }
}

function toBoolean(value, fallback = false) {
  const normalized = trimOrEmpty(value).toLowerCase();
  if (!normalized) return fallback;
  if (["1", "true", "yes", "on"].includes(normalized)) return true;
  if (["0", "false", "no", "off"].includes(normalized)) return false;
  return fallback;
}

function trimOrEmpty(value) {
  return String(value || "").trim();
}

function logStep(title, detail) {
  process.stderr.write(`[deploy] ${title}: ${detail}\n`);
}

function fail(message) {
  process.stderr.write(`[deploy] ${message}\n`);
  process.exit(1);
}

main().catch((error) => {
  fail(error?.message || "发布失败");
});
