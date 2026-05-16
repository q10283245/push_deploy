<?php

namespace app\service\deploy;

use app\model\deploy\DeployProjectModel;
use app\service\BaseService;

/**
 * DeployProject服务类
 */
class DeployProjectService extends BaseService
{
    public function __construct()
    {
        $this->model = app()->make(DeployProjectModel::class);
    }

}