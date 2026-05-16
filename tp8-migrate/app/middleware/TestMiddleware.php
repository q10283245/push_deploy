<?php

namespace app\middleware;

use app\Request;
use think\facade\Log;
use think\Response;

class TestMiddleware
{
    public function handle(Request $request, \Closure $next)
    {
        // 记录请求参数
        $params = $request->param();
        Log::info("请求参数: ". json_encode($params));

        // 将请求传递给下一个中间件或处理逻辑
        return $next($request);
    }

    public function end(Response $response)
    {
        // 获取响应内容
        $responseContent = $response->getContent();
        Log::info("请求的返回结果: ". json_encode($responseContent));

        // 返回响应
        return $response;
    }
}