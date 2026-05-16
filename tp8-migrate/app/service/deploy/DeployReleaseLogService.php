<?php

namespace app\service\deploy;

use app\model\deploy\DeployReleaseLogModel;
use app\service\BaseService;

/**
 * DeployReleaseLog服务类
 */
class DeployReleaseLogService extends BaseService
{
    public function __construct()
    {
        $this->model = app()->make(DeployReleaseLogModel::class);
    }

}