<?php

namespace app\service\deploy;

use app\common\exception\ApiException;
use app\model\deploy\DeployPackageModel;
use app\model\deploy\DeployProjectEnvModel;
use app\model\deploy\DeployProjectModel;
use app\model\deploy\DeployReleaseLogModel;
use phpseclib3\Crypt\PublicKeyLoader;
use phpseclib3\Net\SFTP;
use phpseclib3\Net\SSH2;
use think\facade\Db;

class DeployReleaseService
{
    protected array $logs = [];

    public function deploy(int $releaseLogId, int $uid = 0, int $roleId = 0): array
    {
        $this->logs = [];

        /** @var DeployReleaseLogModel $release */
        $release = DeployReleaseLogModel::FindTips($releaseLogId, '发布记录不存在', true);
        $release = $this->prepareReleaseForDeploy($release);
        $project = DeployProjectModel::where('project_key', $release->project_id)->find();
        if (!$project) {
            throw new ApiException('项目不存在');
        }
        if ($roleId !== 1 && (int)$project->uid !== $uid) {
            throw new ApiException('权限不足，无法部署该项目');
        }

        /** @var DeployProjectEnvModel $env */
        $env = DeployProjectEnvModel::where('project_id', $release->project_id)
            ->where('env_key', $release->env_key)
            ->where('status', 1)
            ->find();
        if (!$env) {
            throw new ApiException('环境不存在或未启用');
        }
        if (!in_array((int)$env->deploy_type, [0, 1], true)) {
            throw new ApiException('当前仅支持 SSH 密码和 SSH 证书部署');
        }

        $packagePath = $this->resolveLocalPackagePath((string)$release->upload_path);
        $deployPath = $this->normalizeRemotePath((string)$env->deploy_path);
        $backupPath = $this->resolveBackupPath($deployPath, (string)$env->backup_path);
        $this->assertSafeDeployPath($deployPath);

        $release->status = 0;
        $release->message = '部署执行中';
        $release->deploy_path = $deployPath;
        $release->deploy_start_time = time();
        $release->deploy_end_time = 0;
        $release->deploy_log = '';
        $release->save();

        try {
            $this->appendLog('开始部署', "release_log_id={$releaseLogId}, env={$release->env_key}");
            [$ssh, $sftp] = $this->connect($env);

            $remoteTmpDir = '/tmp/wf_deploy';
            $remotePackage = $remoteTmpDir . '/' . $releaseLogId . '_' . time() . '_' . basename($packagePath);
            $this->exec($ssh, 'mkdir -p ' . $this->sh($remoteTmpDir));
            $this->appendLog('上传发布包', $remotePackage);
            if (!$sftp->put($remotePackage, $packagePath, SFTP::SOURCE_LOCAL_FILE)) {
                throw new ApiException('上传发布包到目标服务器失败');
            }

            $this->exec($ssh, 'mkdir -p ' . $this->sh($deployPath) . ' ' . $this->sh($backupPath));

            $backupFile = '';
            $hasOldFiles = trim($this->exec($ssh, '[ -d ' . $this->sh($deployPath) . ' ] && find ' . $this->sh($deployPath) . ' -mindepth 1 -maxdepth 1 | head -n 1 || true', false)) !== '';
            if ($hasOldFiles) {
                $backupFile = rtrim($backupPath, '/') . '/backup_' . date('Ymd_His') . '_' . $releaseLogId . '.tar.gz';
                $this->appendLog('备份旧版本', $backupFile);
                $this->exec($ssh, 'tar -czf ' . $this->sh($backupFile) . ' -C ' . $this->sh($deployPath) . ' .');
            } else {
                $this->appendLog('备份旧版本', '目标目录为空，跳过备份');
            }

            $preCommand = trim((string)($env->pre_deploy_command ?? ''));
            if ($preCommand !== '') {
                $this->appendLog('执行部署前命令', $preCommand);
                $this->exec($ssh, 'cd ' . $this->sh($deployPath) . ' && ' . $preCommand);
            }

            $this->appendLog('清空目标目录', $deployPath);
            $this->exec($ssh, 'find ' . $this->sh($deployPath) . ' -mindepth 1 -maxdepth 1 -exec rm -rf -- {} +');

            $this->appendLog('解压发布包', $deployPath);
            $this->exec($ssh, 'tar -xzf ' . $this->sh($remotePackage) . ' -C ' . $this->sh($deployPath));
            $this->exec($ssh, 'find ' . $this->sh($deployPath) . ' -name ' . $this->sh('._*') . ' -delete', false);

            $postCommand = trim((string)($env->post_deploy_command ?? ''));
            if ($postCommand !== '') {
                $this->appendLog('执行部署后命令', $postCommand);
                $this->exec($ssh, 'cd ' . $this->sh($deployPath) . ' && ' . $postCommand);
            }

            $this->exec($ssh, 'rm -f ' . $this->sh($remotePackage), false);
            $this->cleanupBackups($ssh, $backupPath, (int)$env->backup_keep_count);

            $release->status = 1;
            $release->message = '部署成功';
            $release->backup_file = $backupFile;
            $release->deploy_end_time = time();
            $release->deploy_log = $this->formatLogs();
            $release->save();

            return [
                'release_log_id' => (int)$release->id,
                'status' => 1,
                'message' => '部署成功',
                'deploy_path' => $deployPath,
                'backup_file' => $backupFile,
            ];
        } catch (\Throwable $e) {
            $this->appendLog('部署失败', $e->getMessage());
            $release->status = 2;
            $release->message = mb_substr($e->getMessage(), 0, 1000);
            $release->deploy_end_time = time();
            $release->deploy_log = $this->formatLogs();
            $release->save();
            throw $e instanceof ApiException ? $e : new ApiException($e->getMessage());
        }
    }

    protected function prepareReleaseForDeploy(DeployReleaseLogModel $release): DeployReleaseLogModel
    {
        if ((int)$release->status === 0 && (int)($release->deploy_start_time ?? 0) === 0) {
            return $release;
        }

        $package = null;
        if ((int)($release->package_id ?? 0) > 0) {
            $package = DeployPackageModel::where('id', (int)$release->package_id)
                ->where('status', 1)
                ->find();
        }

        if (!$package) {
            $package = DeployPackageModel::create([
                'project_id' => $release->project_id,
                'env_key' => $release->env_key,
                'upload_file' => $release->upload_file,
                'upload_path' => $release->upload_path,
                'file_hash' => '',
                'file_size' => 0,
                'key_id' => 0,
                'status' => 1,
                'message' => '由历史发布记录自动补齐',
                'uid' => 0,
            ]);
            $release->package_id = (int)$package->id;
            $release->save();
        }

        return DeployReleaseLogModel::create([
            'package_id' => (int)$package->id,
            'project_id' => $package->project_id,
            'env_key' => $package->env_key,
            'upload_file' => $package->upload_file,
            'upload_path' => $package->upload_path,
            'deploy_path' => $release->deploy_path,
            'backup_file' => '',
            'status' => 0,
            'message' => '重新部署执行中',
            'deploy_log' => '',
            'deploy_start_time' => 0,
            'deploy_end_time' => 0,
        ]);
    }

    protected function connect(DeployProjectEnvModel $env): array
    {
        $host = trim((string)$env->server_host);
        $port = (int)($env->server_port ?: 22);
        $user = trim((string)$env->server_user);
        $secret = (string)$env->server_password;

        if ($host === '' || $user === '' || $secret === '') {
            throw new ApiException('服务器连接配置不完整');
        }

        $this->appendLog('连接服务器', "{$user}@{$host}:{$port}");
        $ssh = new SSH2($host, $port, 15);
        $sftp = new SFTP($host, $port, 15);
        $credential = (int)$env->deploy_type === 1 ? PublicKeyLoader::load($secret) : $secret;

        if (!$ssh->login($user, $credential)) {
            throw new ApiException('SSH 登录失败，请检查账号/密码/证书');
        }
        if (!$sftp->login($user, $credential)) {
            throw new ApiException('SFTP 登录失败，请检查账号/密码/证书');
        }

        return [$ssh, $sftp];
    }

    protected function resolveLocalPackagePath(string $uploadPath): string
    {
        $uploadPath = ltrim($uploadPath, '/');
        $path = app()->getRootPath() . 'public/' . $uploadPath;
        if (!is_file($path)) {
            throw new ApiException('发布包不存在：' . $uploadPath);
        }
        return $path;
    }

    protected function resolveBackupPath(string $deployPath, string $backupPath): string
    {
        $backupPath = trim($backupPath);
        if ($backupPath === '') {
            return dirname($deployPath) . '/backup';
        }
        if (str_starts_with($backupPath, '/')) {
            return $this->normalizeRemotePath($backupPath);
        }
        return $this->normalizeRemotePath($deployPath . '/' . $backupPath);
    }

    protected function normalizeRemotePath(string $path): string
    {
        $path = trim(str_replace('\\', '/', $path));
        $path = preg_replace('#/+#', '/', $path);
        if ($path === '' || !str_starts_with($path, '/')) {
            throw new ApiException('远端路径必须是绝对路径');
        }

        $segments = [];
        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                array_pop($segments);
                continue;
            }
            $segments[] = $segment;
        }

        return '/' . implode('/', $segments);
    }

    protected function assertSafeDeployPath(string $path): void
    {
        $deny = ['/', '/www', '/www/wwwroot', '/home', '/root', '/tmp', '/var', '/usr', '/etc'];
        if (in_array($path, $deny, true) || substr_count($path, '/') < 3) {
            throw new ApiException('部署路径过于危险，请配置到具体项目目录');
        }
    }

    protected function cleanupBackups(SSH2 $ssh, string $backupPath, int $keepCount): void
    {
        if ($keepCount <= 0) {
            return;
        }

        $command = 'find ' . $this->sh($backupPath) . ' -maxdepth 1 -type f -name ' . $this->sh('backup_*.tar.gz')
            . ' -printf "%T@ %p\n" | sort -rn | tail -n +' . ((int)$keepCount + 1)
            . ' | cut -d " " -f 2- | xargs -r rm -f --';
        $this->appendLog('清理旧备份', "保留最近 {$keepCount} 个");
        $this->exec($ssh, $command, false);
    }

    protected function exec(SSH2 $ssh, string $command, bool $mustSuccess = true): string
    {
        $output = (string)$ssh->exec($command);
        $exitStatus = $ssh->getExitStatus();
        $this->appendLog('$ ' . $command, trim($output));
        if ($mustSuccess && $exitStatus !== 0) {
            throw new ApiException('远程命令执行失败：' . $command . ($output !== '' ? "\n" . $output : ''));
        }
        return $output;
    }

    protected function sh(string $value): string
    {
        return "'" . str_replace("'", "'\"'\"'", $value) . "'";
    }

    protected function appendLog(string $title, string $detail = ''): void
    {
        $this->logs[] = [
            'time' => date('Y-m-d H:i:s'),
            'title' => $title,
            'detail' => $detail,
        ];
    }

    protected function formatLogs(): string
    {
        return implode("\n", array_map(function (array $item) {
            $line = "[{$item['time']}] {$item['title']}";
            if ($item['detail'] !== '') {
                $line .= "\n{$item['detail']}";
            }
            return $line;
        }, $this->logs));
    }
}
