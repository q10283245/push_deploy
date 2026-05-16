<?php

namespace app\service\deploy;

use app\model\deploy\DeployRollbackLogModel;
use app\service\BaseService;

/**
 * DeployRollbackLog服务类
 */
class DeployRollbackLogService extends BaseService
{
    public function __construct()
    {
        $this->model = app()->make(DeployRollbackLogModel::class);
    }

}