**Deploy Client**
现在推荐把发布脚本直接放在业务项目目录内，和 `src` 同级使用。

当前示例在 [admin-vue3/deploy.js](/Users/wfsever/Desktop/代码/发布平台/admin-vue3/deploy.js) 与 [admin-vue3/deploy-init.js](/Users/wfsever/Desktop/代码/发布平台/admin-vue3/deploy-init.js)。

**准备**
1. 在业务项目根目录放入 `deploy.js` 与 `deploy-init.js`
2. 在业务项目 `package.json` 中增加：

```json
{
  "scripts": {
    "deploy": "node deploy.js"
  }
}
```
3. 首次初始化时执行：

```bash
node deploy-init.js --project-key <project_key> --init-token <init_token> --api-base https://deploy.wfsever.cn
```

如果没有带参数，脚本也会提示用户输入。

**用法**
```bash
npm run deploy -- test
npm run deploy -- prod
```

也支持临时覆盖：

```bash
npm run deploy -- prod --file dist/app.tar.gz
npm run deploy -- prod --key-id 3
npm run deploy -- test --api-base https://deploy.wfsever.cn
npm run deploy -- prod --build-command "pnpm run build"
npm run deploy -- prod --output-dir build
npm run deploy -- prod --skip-build
```

**脚本行为**
初始化脚本会：
1. 读取或创建 `.deploy_project`
2. 如果本地没有密钥，提示后自动生成 RSA 密钥对
3. 如果带有 `init_token`，自动把公钥同步到平台并写入 `KEY_ID`
4. 自动检查 `package.json` 是否存在 `deploy` 命令，不存在则写入 `node deploy.js`
5. 输出下一步发布命令

发布脚本会：
1. 读取 `.deploy_project`
2. 优先识别并执行构建命令：
   - `BUILD_COMMAND_<ENV>`
   - `BUILD_COMMAND`
   - 自动从 `package.json` 识别 `build:<env>` / `build-<env>` / `build`
3. 自动识别打包目录：
   - `PACKAGE_SOURCE_DIR`
   - `BUILD_OUTPUT_DIR`
   - 默认尝试 `dist`、`build`
4. 将构建目录打成 `PACKAGE_FILE`
5. 读取私钥文件
6. 计算发布包 `sha256`
7. 生成 `timestamp` 和 `nonce`
8. 对以下内容做 `RSA-SHA256` 签名：

```txt
project_key=...
env=...
timestamp=...
nonce=...
file_name=...
file_hash=...
file_size=...
```

9. 请求平台：
   - `POST /api/deploy/apply-upload-token`
   - `POST /api/deploy/upload-package`

**平台返回**
成功时脚本会输出 JSON，包含：
- `project_key`
- `env`
- `file_name`
- `file_hash`
- `upload_token`
- `release_log_id`
- `auto_release`
- `message`

**说明**
- 脚本默认会先构建，再把输出目录打成压缩包后上传
- 如果你的项目有特殊构建方式，优先在 `.deploy_project` 里写 `BUILD_COMMAND_TEST`、`BUILD_COMMAND_PROD` 这类环境命令
- 如果你已经有现成包，可以用 `--skip-build` + `--file`
- `API_BASE` 如果写成 `https://deploy.wfsever.cn/admin`，脚本会自动去掉 `/admin`
