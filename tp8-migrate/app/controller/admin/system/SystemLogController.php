<?php

namespace app\controller\admin\system;

use app\controller\admin\BaseAdminController;
use app\Request;
use app\service\system\SystemLogService;

/**
 * 系统日志控制器
 */
class SystemLogController extends BaseAdminController
{
    public function __construct(Request $request)
    {
        parent::__construct($request);
        $this->service = app()->make(SystemLogService::class);
    }

    public function List()
    {
        [$type, $methods, $adminId, $Uid, $timeArr] = $this->request->postMore([
            ['type', -1],
            ['methods', -1],
            'adminId', 'Uid', ['timeArr', []]
        ], true);
        try {
            $res = $this->service->list($type, $methods, $adminId, $Uid, $timeArr);
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }

    }

}
