<?php


namespace app\middleware;


use app\common\exception\ApiException;
use app\Request;
use thans\jwt\facade\JWTAuth;
use think\Exception;


/**
 * 前端鉴权中间件
 */
class ApiAuthMiddleware
{
    public function handle(Request $request, \Closure $next)
    {
        try {
            // 验证JWT令牌并获取payload
            $payload = JWTAuth::auth();
            
            // 验证平台
            $platform = $payload['platform'] ?? "";
            if ($platform != 'api') {
                throw new Exception('非法请求');
            }
            
            // 存储用户信息到request
            $request->withMiddleware(['uid' => $payload['uid']]);
            $request->withMiddleware(['info' => $payload]);
            
            // 记录日志（队列功能已移除，暂时注释）
            /*
            $log = [
                'admin_id' => 0,
                'domain' => $request->domain(),
                'link' => $request->pathinfo(),
                'params' => json_encode($request->param(), JSON_UNESCAPED_UNICODE),
                'type' => $request->method(),
                'agent' => $request->header('user-agent'),
                'ip' => $request->ip(),
                'token' => JWTAuth::token()->get(),
                'remark' => '',
                'user_id' => $payload['uid']
            ];
            */
            
        } catch (\Exception $exception) {
            return json()->data(['code' => 401, 'msg' => '请重新登陆', 'data' => []]);
        }
        return $next($request);
    }
}