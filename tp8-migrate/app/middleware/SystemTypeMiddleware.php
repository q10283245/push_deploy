<?php


namespace app\middleware;


use app\Request;

class SystemTypeMiddleware
{
    public function handle(Request $request, \Closure $next)
    {
        try {
            $AppType = $request->header('systemapptype') ?? 0;
            $request->withMiddleware(['app_type' => $AppType]);
        } catch (\Exception $exception) {
            $request->withMiddleware(['app_type' => 0]);
        }
        return $next($request);
    }
}