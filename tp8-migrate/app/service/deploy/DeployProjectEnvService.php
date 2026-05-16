<?php

namespace app\service\deploy;

use app\model\deploy\DeployProjectEnvModel;
use app\service\BaseService;

/**
 * DeployProjectEnv服务类
 */
class DeployProjectEnvService extends BaseService
{
    public function __construct()
    {
        $this->model = app()->make(DeployProjectEnvModel::class);
    }

}