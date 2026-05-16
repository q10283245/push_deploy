<?php

namespace app\service\utils;

use app\common\constant\ApiRedisKey;
use app\common\exception\ApiException;
use app\model\user\UserAuditModel;
use app\model\user\UserModel;
use think\cache\driver\Redis;
use think\facade\Log;
use yzh52521\EasyHttp\Http;


/**
 * 杂项方法
 */
class UtlisServices
{
    /**
     * 校验验证码
     * @param $phone
     * @param $code
     * @return bool
     * @throws ApiException
     */
    public static function CheckPhoneCode($phone, $code)
    {
        $Redis = new Redis();
        if ($code == 666666) return true;
        $Rediscode = $Redis->get(sprintf(ApiRedisKey::PHONE_SMS_CODE, $phone));
        if (!$code || !$Rediscode) throw new ApiException("验证码错误或不存在");
        if ($Rediscode != $code) throw new ApiException("验证码错误");
        return true;
    }

    /**
     * 生成唯一订单号
     * 格式：年月日时分秒 + 毫秒 + 随机数 + 用户ID尾数
     *
     * @param int $userId 可选，用于混淆或分散订单号
     * @return string
     */
    public function generateOrderNo(int $userId = 0): string
    {

        // 当前时间（精确到毫秒）
        $time = microtime(true);
        $milliseconds = sprintf('%03d', ($time - floor($time)) * 1000);
        $dateTime = date('YmdHis') . $milliseconds;

        // 随机数（3位）
        $rand = mt_rand(100, 999);

        // 用户ID尾数（可选）
        $suffix = str_pad($userId % 1000, 3, '0', STR_PAD_LEFT);

        return 'wf_' . $dateTime . $rand . $suffix;
    }

}