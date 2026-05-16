param(
  [string]$ProjectKey = "",
  [string]$InitToken = "",
  [string]$ApiBase = "https://deploy.wfsever.cn",
  [string]$KeyName = "",
  [switch]$Yes
)

$ErrorActionPreference = "Stop"

Write-Host "===> wf deploy init start"

$ProjectDir = (Get-Location).Path
$PackageJson = Join-Path $ProjectDir "package.json"
$DeployProjectFile = Join-Path $ProjectDir ".deploy_project"
$DeployJsFile = Join-Path $ProjectDir "deploy.cjs"
$DeployInitJsFile = Join-Path $ProjectDir "deploy-init.cjs"

if (-not (Test-Path $PackageJson)) {
  Write-Host "ERROR: package.json was not found. Please run this script in the project root." -ForegroundColor Red
  exit 1
}
Write-Host "OK: package.json detected"

if (-not (Get-Command node -ErrorAction SilentlyContinue)) {
  Write-Host "ERROR: node was not found. Please install Node.js 16+ first." -ForegroundColor Red
  exit 1
}
$NodeVersion = node -p "process.versions.node"
$NodeMajor = [int]($NodeVersion.Split(".")[0])
if ($NodeMajor -lt 16) {
  Write-Host "ERROR: current node version is v$NodeVersion. Please upgrade to Node.js 16+." -ForegroundColor Red
  exit 1
}
Write-Host "OK: node detected: v$NodeVersion"

$HasBuild = node -e "const pkg=require('./package.json'); process.exit(pkg.scripts&&pkg.scripts.build?0:1)" 2>$null
if ($LASTEXITCODE -ne 0) {
  Write-Host "WARN: no build script found in package.json. Initialization may ask for a build command." -ForegroundColor Yellow
} else {
  Write-Host "OK: build script detected"
}

$ScriptBase = $ApiBase.TrimEnd("/") + "/script"

function Download-File {
  param(
    [string]$Url,
    [string]$Target
  )
  Invoke-WebRequest -Uri $Url -OutFile $Target
}

Write-Host "===> downloading init files"
Download-File -Url "$ScriptBase/deploy.cjs" -Target $DeployJsFile
Download-File -Url "$ScriptBase/deploy-init.cjs" -Target $DeployInitJsFile
Write-Host "OK: deploy.cjs / deploy-init.cjs written"

$Arguments = @($DeployInitJsFile, "--api-base", $ApiBase.TrimEnd("/"))
if ($Yes) {
  $Arguments += @("--yes")
}
if ($ProjectKey) {
  $Arguments += @("--project-key", $ProjectKey)
}
if ($InitToken) {
  $Arguments += @("--init-token", $InitToken)
}
if ($KeyName) {
  $Arguments += @("--key-name", $KeyName)
}

Write-Host "===> running deploy-init.cjs"
& node $Arguments
Remove-Item -Path $DeployInitJsFile -Force -ErrorAction SilentlyContinue

Write-Host ""
Write-Host "===== initialization completed ====="
Write-Host "project dir    : $ProjectDir"
Write-Host "config file    : $DeployProjectFile"
Write-Host "deploy script  : $DeployJsFile"
Write-Host ""
Write-Host "next steps:"
Write-Host "1. npm run deploy -- test"
Write-Host "2. npm run deploy -- prod"
