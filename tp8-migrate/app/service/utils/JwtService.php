<?php

namespace app\service\utils;

use app\common\exception\ApiException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JwtService
{
    protected static $key = 'wfsever_dev_framework';

    /**
     * 参数为用户认证的信息，请自行添加
     * @param array $data
     * @return string
     */
    public static function createToken(array $data)
    {
        $payload = [
            'iat' => time(), // 签发时间
            'exp' => time() + 7200, // 过期时间，2小时
        ];

        // 合并数据
        $payload = array_merge($payload, $data);

        // 生成JWT令牌
        return JWT::encode($payload, self::$key, 'HS256');
    }

    /**
     * token验证
     * @param $token
     * @return mixed
     * @throws ApiException
     */
    public static function checkToken($token)
    {
        try {
            $result = JWT::decode($token, new Key(self::$key, 'HS256'));
            return json_decode(json_encode($result), true);
        } catch (\Exception $exception) {
            throw new ApiException('请重新登录', -1);
        }
    }
}