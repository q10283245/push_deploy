<?php

namespace app\service\deploy;

use app\common\exception\ApiException;
use app\model\deploy\DeployProjectKeyModel;
use app\model\deploy\DeployProjectModel;
use think\Request;
use think\facade\Cache;

class DeployProjectInitService
{
    public const INIT_TOKEN_TTL = 1800;
    public const INIT_TOKEN_CACHE_PREFIX = 'deploy:init_token:';

    public function buildInitInfo(DeployProjectModel $project, Request $request): array
    {
        $projectKey = trim((string)$project->project_key);
        if ($projectKey === '') {
            throw new ApiException('项目 Key 不存在');
        }

        $initToken = bin2hex(random_bytes(16));
        $cacheKey = $this->getCacheKey($initToken);
        $apiBase = $this->resolveApiBase($request);
        $scriptBase = $apiBase . '/script';
        $expireAt = time() + self::INIT_TOKEN_TTL;

        Cache::store('redis')->set($cacheKey, [
            'project_key' => $projectKey,
            'uid' => (int)($project->uid ?? 0),
            'expire_at' => $expireAt,
        ], self::INIT_TOKEN_TTL);

        return [
            'project_id' => (int)$project->id,
            'project_key' => $projectKey,
            'project_name' => (string)($project->project_name ?? ''),
            'init_token' => $initToken,
            'api_base' => $apiBase,
            'script_base' => $scriptBase,
            'expire_seconds' => self::INIT_TOKEN_TTL,
            'expire_at' => $expireAt,
            'unix_init_command' => sprintf(
                'curl -fsSL %s/init.sh | bash -s -- --project-key %s --init-token %s --api-base %s',
                $scriptBase,
                $projectKey,
                $initToken,
                $apiBase
            ),
            'windows_init_command' => sprintf(
                'powershell -ExecutionPolicy Bypass -Command "iwr %s/init.ps1 -OutFile init.ps1; powershell -ExecutionPolicy Bypass -File .\\init.ps1 -ProjectKey %s -InitToken %s -ApiBase %s"',
                $scriptBase,
                $projectKey,
                $initToken,
                $apiBase
            ),
        ];
    }

    public function registerProjectKeyByInitToken(array $payload, string $ip): array
    {
        $projectKey = trim((string)($payload['project_key'] ?? ''));
        $initToken = trim((string)($payload['init_token'] ?? ''));
        $keyName = trim((string)($payload['key_name'] ?? ''));
        $publicKey = trim((string)($payload['public_key'] ?? ''));

        if ($projectKey === '') {
            throw new ApiException('project_key 不能为空');
        }
        if ($initToken === '') {
            throw new ApiException('init_token 不能为空');
        }
        if ($publicKey === '') {
            throw new ApiException('public_key 不能为空');
        }

        $cacheKey = $this->getCacheKey($initToken);
        $cached = Cache::store('redis')->get($cacheKey);
        if (!$cached || !is_array($cached)) {
            throw new ApiException('init_token 不存在或已过期');
        }
        if (($cached['project_key'] ?? '') !== $projectKey) {
            throw new ApiException('init_token 与 project_key 不匹配');
        }

        $project = DeployProjectModel::where('project_key', $projectKey)
            ->where('status', 1)
            ->find();
        if (!$project) {
            throw new ApiException('项目不存在或已禁用');
        }

        $normalizedPublicKey = $this->normalizePublicKey($publicKey);
        $fingerprint = sha1($normalizedPublicKey);
        $keyName = $keyName !== '' ? $keyName : ('初始化密钥-' . substr($fingerprint, 0, 8));
        $remark = trim((string)($payload['remark'] ?? ''));
        $remark = $remark !== '' ? $remark : ('通过 init_token 自动初始化，IP: ' . $ip);

        $info = DeployProjectKeyModel::where('project_key', $projectKey)
            ->where('fingerprint', $fingerprint)
            ->find();

        if (!$info && $keyName !== '') {
            $info = DeployProjectKeyModel::where('project_key', $projectKey)
                ->where('key_name', $keyName)
                ->find();
        }

        if ($info) {
            $info->key_name = $keyName;
            $info->public_key = $normalizedPublicKey;
            $info->status = 1;
            $info->remark = $remark;
            $info->last_used_at = time();
            $info->uid = (int)($project->uid ?? 0);
            $info->save();
        } else {
            $info = DeployProjectKeyModel::create([
                'project_key' => $projectKey,
                'key_name' => $keyName,
                'public_key' => $normalizedPublicKey,
                'fingerprint' => $fingerprint,
                'status' => 1,
                'last_used_at' => time(),
                'remark' => $remark,
                'uid' => (int)($project->uid ?? 0),
            ]);
        }

        return [
            'project_key' => $projectKey,
            'key_id' => (int)$info->id,
            'key_name' => (string)$info->key_name,
            'fingerprint' => $fingerprint,
            'message' => '初始化密钥同步成功',
        ];
    }

    protected function getCacheKey(string $initToken): string
    {
        return self::INIT_TOKEN_CACHE_PREFIX . $initToken;
    }

    protected function resolveApiBase(Request $request): string
    {
        $scheme = (string)$request->scheme();
        $host = (string)$request->host();
        return rtrim($scheme . '://' . $host, '/');
    }

    protected function normalizePublicKey(string $publicKey): string
    {
        if (str_contains($publicKey, 'BEGIN PUBLIC KEY')) {
            return trim($publicKey);
        }

        $body = chunk_split(preg_replace('/\s+/', '', $publicKey), 64, "\n");
        return "-----BEGIN PUBLIC KEY-----\n" . trim($body) . "\n-----END PUBLIC KEY-----";
    }
}
