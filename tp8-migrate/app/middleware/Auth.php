<?php


namespace app\middleware;


use app\common\exception\ApiException;
use app\Request;
use thans\jwt\facade\JWTAuth;
use think\Exception;


class Auth
{
    public function handle(Request $request, \Closure $next)
    {
        try {
            // 验证JWT令牌并获取payload
            $payload = JWTAuth::auth();

            // 验证平台
            $platform = $payload['platform'] ?? "";
            if ($platform != 'admin') {
                throw new Exception('非法请求');
            }

            // 存储用户信息到request
            $request->withMiddleware(['uid' => $payload['uid']]);
            $request->withMiddleware(['info' => $payload]);

            // 记录日志（队列功能已移除，暂时注释）
            /*
            $log = [
                'admin_id' => $payload['uid'],
                'domain' => $request->domain(),
                'link' => $request->pathinfo(),
                'params' => json_encode($request->param(), JSON_UNESCAPED_UNICODE),
                'type' => $request->method(),
                'agent' => $request->header('user-agent'),
                'ip' => $request->ip(),
                'token' => JWTAuth::token()->get(),
                'remark' => '',
                'user_id' => 0
            ];
            */
        } catch (\Exception $exception) {
            return json()->data(['code' => $exception->getCode(), 'msg' => $exception->getMessage(), 'data' => []]);
        }
        return $next($request);
    }
}