<?php

namespace app\service\system;

use app\model\system\SystemLogModel;
use app\service\BaseService;

class SystemLogService extends BaseService
{
    public function __construct()
    {
        $this->model = new SystemLogModel();
    }

    /**
     * 获取日志记录
     * @param $type
     * @return array
     */
    public function list($type, $methods, $adminId, $Uid, $timeArr)
    {
        $where = [];
        if ($type == 0) $where[] = ['admin_id', '>', 0];
        if ($type == 1) $where[] = ['user_id', '>', 0];
        if ($methods) $where[] = ['type', $methods];
        if ($adminId) $where[] = ['admin_id', $adminId];
        if ($Uid) $where[] = ['user_id', $Uid];

        if (count($timeArr) == 2) {
            $timeArr[0] = intval($timeArr[0] / 1000);
            $timeArr[1] = intval($timeArr[1] / 1000);
            if ($timeArr[0] == $timeArr[1]) {
                $timeArr[1] = $timeArr[1] + 86399;
            }
            $where[] = ['create_time', 'between', $timeArr];
        }
        return $this->model->getList($where);
    }

}