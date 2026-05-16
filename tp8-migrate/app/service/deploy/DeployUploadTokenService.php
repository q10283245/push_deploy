<?php

namespace app\service\deploy;

use app\common\exception\ApiException;
use app\model\deploy\DeployProjectEnvModel;
use app\model\deploy\DeployProjectKeyModel;
use app\model\deploy\DeployProjectModel;
use app\model\deploy\DeployPackageModel;
use app\model\deploy\DeployReleaseLogModel;
use app\model\deploy\DeployUploadNonceModel;
use app\model\deploy\DeployUploadTokenModel;
use app\model\system\FileModel;
use think\facade\Filesystem;
use think\facade\Db;
use think\file\UploadedFile;

class DeployUploadTokenService
{
    public const TOKEN_EXPIRE_SECONDS = 900;
    public const SIGN_EXPIRE_SECONDS = 300;

    public function applyUploadToken(array $payload, string $ip): array
    {
        $projectKey = trim((string)($payload['project_key'] ?? ''));
        $env = trim((string)($payload['env'] ?? ''));
        $timestamp = (int)($payload['timestamp'] ?? 0);
        $nonce = trim((string)($payload['nonce'] ?? ''));
        $fileName = trim((string)($payload['file_name'] ?? ''));
        $fileHash = strtolower(trim((string)($payload['file_hash'] ?? '')));
        $fileSize = (int)($payload['file_size'] ?? 0);
        $signature = trim((string)($payload['signature'] ?? ''));
        $keyId = (int)($payload['key_id'] ?? 0);

        $this->validatePayload($projectKey, $env, $timestamp, $nonce, $fileName, $fileHash, $fileSize, $signature);

        return Db::transaction(function () use (
            $projectKey,
            $env,
            $timestamp,
            $nonce,
            $fileName,
            $fileHash,
            $fileSize,
            $signature,
            $keyId,
            $ip
        ) {
            $project = DeployProjectModel::where('project_key', $projectKey)
                ->where('status', 1)
                ->find();
            if (!$project) {
                throw new ApiException('不存在的项目或项目已禁用');
            }

            $envInfo = DeployProjectEnvModel::where('project_id', $projectKey)
                ->where('env_key', $env)
                ->where('status', 1)
                ->find();
            if (!$envInfo) {
                throw new ApiException('环境不存在或未启用');
            }

            $keyQuery = DeployProjectKeyModel::where('project_key', $projectKey)
                ->where('status', 1);
            if ($keyId > 0) {
                $keyQuery->where('id', $keyId);
            }
            $keyList = $keyQuery->select();
            if ($keyList->isEmpty()) {
                throw new ApiException('未找到可用的项目公钥');
            }

            $now = time();
            if (abs($now - $timestamp) > self::SIGN_EXPIRE_SECONDS) {
                throw new ApiException('签名已过期，请重新申请');
            }

            $existsNonce = DeployUploadNonceModel::where('project_key', $projectKey)
                ->where('nonce', $nonce)
                ->where('expire_at', '>', $now)
                ->find();
            if ($existsNonce) {
                throw new ApiException('请求已失效，请勿重复提交');
            }

            $verifiedKey = null;
            $signPayload = self::buildSignaturePayload([
                'project_key' => $projectKey,
                'env' => $env,
                'timestamp' => $timestamp,
                'nonce' => $nonce,
                'file_name' => $fileName,
                'file_hash' => $fileHash,
                'file_size' => $fileSize,
            ]);

            foreach ($keyList as $item) {
                if ($this->verifySignature($signPayload, $signature, (string)$item->public_key)) {
                    $verifiedKey = $item;
                    break;
                }
            }

            if (!$verifiedKey) {
                throw new ApiException('签名验证失败');
            }

            $nonceExpireAt = $now + self::SIGN_EXPIRE_SECONDS;
            DeployUploadNonceModel::create([
                'project_key' => $projectKey,
                'nonce' => $nonce,
                'expire_at' => $nonceExpireAt,
                'create_time' => $now,
            ]);

            $token = bin2hex(random_bytes(32));
            $expireAt = $now + self::TOKEN_EXPIRE_SECONDS;

            $tokenInfo = DeployUploadTokenModel::create([
                'token' => $token,
                'project_key' => $projectKey,
                'env_key' => $env,
                'key_id' => (int)$verifiedKey->id,
                'file_name' => $fileName,
                'file_hash' => $fileHash,
                'file_size' => $fileSize,
                'expire_at' => $expireAt,
                'used' => 0,
                'status' => 0,
                'apply_ip' => $ip,
                'upload_ip' => '',
                'used_at' => 0,
            ]);

            $verifiedKey->last_used_at = $now;
            $verifiedKey->save();

            return [
                'upload_token' => $token,
                'expire_at' => $expireAt,
                'project_key' => $projectKey,
                'env' => $env,
                'token_id' => $tokenInfo->id,
                'key_id' => $verifiedKey->id,
                'auto_release' => (int)($envInfo->auto_release ?? 0),
            ];
        });
    }

    public function uploadPackage(string $uploadToken, UploadedFile $file, string $ip): array
    {
        if ($uploadToken === '') {
            throw new ApiException('upload_token 不能为空');
        }
        if (!$file) {
            throw new ApiException('请上传文件');
        }

        $result = Db::transaction(function () use ($uploadToken, $file, $ip) {
            /** @var DeployUploadTokenModel $tokenInfo */
            $tokenInfo = DeployUploadTokenModel::where('token', $uploadToken)->lock(true)->find();
            if (!$tokenInfo) {
                throw new ApiException('upload_token 不存在');
            }
            if ((int)$tokenInfo->used === 1) {
                throw new ApiException('upload_token 已使用');
            }
            if ((int)$tokenInfo->expire_at < time()) {
                $tokenInfo->status = 2;
                $tokenInfo->save();
                throw new ApiException('upload_token 已过期');
            }

            $realHash = hash_file('sha256', $file->getRealPath());
            if (strtolower((string)$tokenInfo->file_hash) !== strtolower($realHash)) {
                throw new ApiException('文件哈希校验失败');
            }
            if ((int)$tokenInfo->file_size !== (int)$file->getSize()) {
                throw new ApiException('文件大小校验失败');
            }

            $saveName = Filesystem::disk('public')->putFile('deploy/packages', $file);
            $relativePath = 'storage/' . $saveName;
            FileModel::SaveFile($file, $relativePath, 0, 0);

            $envInfo = DeployProjectEnvModel::where('project_id', $tokenInfo->project_key)
                ->where('env_key', $tokenInfo->env_key)
                ->find();
            $projectInfo = DeployProjectModel::where('project_key', $tokenInfo->project_key)->find();

            $message = ((int)($envInfo->auto_release ?? 0) === 1)
                ? '上传成功，等待自动发布执行'
                : '上传成功，等待手动发布';

            $package = DeployPackageModel::create([
                'project_id' => $tokenInfo->project_key,
                'env_key' => $tokenInfo->env_key,
                'upload_file' => $file->getOriginalName(),
                'upload_path' => $relativePath,
                'file_hash' => $realHash,
                'file_size' => (int)$file->getSize(),
                'key_id' => (int)$tokenInfo->key_id,
                'status' => 1,
                'message' => '上传成功',
                'uid' => (int)($projectInfo->uid ?? 0),
            ]);

            $releaseLog = DeployReleaseLogModel::create([
                'package_id' => (int)$package->id,
                'project_id' => $tokenInfo->project_key,
                'env_key' => $tokenInfo->env_key,
                'upload_file' => $file->getOriginalName(),
                'upload_path' => $relativePath,
                'deploy_path' => $envInfo->deploy_path ?? '',
                'backup_file' => '',
                'status' => 0,
                'message' => $message,
            ]);

            $tokenInfo->used = 1;
            $tokenInfo->status = 1;
            $tokenInfo->upload_ip = $ip;
            $tokenInfo->used_at = time();
            $tokenInfo->save();

            return [
                'package_id' => $package->id,
                'release_log_id' => $releaseLog->id,
                'upload_path' => $relativePath,
                'project_key' => $tokenInfo->project_key,
                'env' => $tokenInfo->env_key,
                'auto_release' => (int)($envInfo->auto_release ?? 0),
                'message' => $message,
            ];
        });

        if ((int)($result['auto_release'] ?? 0) === 1 && (int)($result['release_log_id'] ?? 0) > 0) {
            try {
                $deployResult = app()->make(DeployReleaseService::class)->deploy((int)$result['release_log_id'], 0, 1);
                $result['deploy_result'] = $deployResult;
                $result['message'] = '上传成功，自动发布完成';
            } catch (\Throwable $e) {
                $result['deploy_error'] = $e->getMessage();
                $result['message'] = '上传成功，自动发布失败：' . $e->getMessage();
            }
        }

        return $result;
    }

    protected function validatePayload(
        string $projectKey,
        string $env,
        int $timestamp,
        string $nonce,
        string $fileName,
        string $fileHash,
        int $fileSize,
        string $signature
    ): void {
        if ($projectKey === '') {
            throw new ApiException('project_key 不能为空');
        }
        if ($env === '') {
            throw new ApiException('env 不能为空');
        }
        if ($timestamp <= 0) {
            throw new ApiException('timestamp 不合法');
        }
        if ($nonce === '' || strlen($nonce) < 8) {
            throw new ApiException('nonce 不合法');
        }
        if ($fileName === '') {
            throw new ApiException('file_name 不能为空');
        }
        if (!preg_match('/^[a-f0-9]{64}$/', $fileHash)) {
            throw new ApiException('file_hash 必须为 sha256 十六进制字符串');
        }
        if ($fileSize <= 0) {
            throw new ApiException('file_size 不合法');
        }
        if ($signature === '') {
            throw new ApiException('signature 不能为空');
        }
    }

    public static function buildSignaturePayload(array $payload): string
    {
        $lines = [
            'project_key=' . (string)$payload['project_key'],
            'env=' . (string)$payload['env'],
            'timestamp=' . (string)$payload['timestamp'],
            'nonce=' . (string)$payload['nonce'],
            'file_name=' . (string)$payload['file_name'],
            'file_hash=' . (string)$payload['file_hash'],
            'file_size=' . (string)$payload['file_size'],
        ];

        return implode("\n", $lines);
    }

    protected function verifySignature(string $payload, string $signature, string $publicKey): bool
    {
        $normalizedKey = $this->normalizePublicKey($publicKey);
        $resource = openssl_pkey_get_public($normalizedKey);
        if (!$resource) {
            return false;
        }

        $decodedSignature = base64_decode($signature, true);
        if ($decodedSignature === false) {
            return false;
        }

        return openssl_verify($payload, $decodedSignature, $resource, OPENSSL_ALGO_SHA256) === 1;
    }

    protected function normalizePublicKey(string $publicKey): string
    {
        $publicKey = trim($publicKey);
        if (str_contains($publicKey, 'BEGIN PUBLIC KEY')) {
            return $publicKey;
        }

        $body = chunk_split(preg_replace('/\s+/', '', $publicKey), 64, "\n");
        return "-----BEGIN PUBLIC KEY-----\n" . trim($body) . "\n-----END PUBLIC KEY-----";
    }
}
