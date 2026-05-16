<?php

namespace app\model\system;

use app\model\BaseModel;
use app\Request;
use think\facade\Log;

/**
 * 系统日志Model
 */
class SystemLogModel extends BaseModel
{
    protected $name = "system_log";


    /**
     * 新增系统日志
     * @param $adminId
     * @param Request $request
     * @param $token
     * @param $remark
     * @param $userId
     * @return SystemLogModel|bool|\think\Model|\think\model\contract\Modelable
     */
    public static function AddLog($adminId, Request $request, $token, $remark = '', $userId = 0)
    {
        Log::info("收到的request" . json_encode($request));
        return self::create([
            'admin_id' => $adminId,
            'user_id' => $userId,
            'domain' => $request->domain(),
            'link' => $request->pathinfo(),
            'params' => json_encode($request->param(), JSON_UNESCAPED_UNICODE),
            'type' => $request->method(),
            'ip' => $request->ip(),
            'agent' => $request->header('user-agent'),
            'token' => $token,
            'remark' => $remark,
        ]);

    }

}