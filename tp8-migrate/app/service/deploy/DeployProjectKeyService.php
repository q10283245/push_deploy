<?php

namespace app\service\deploy;

use app\model\deploy\DeployProjectKeyModel;
use app\service\BaseService;

class DeployProjectKeyService extends BaseService
{
    public function __construct()
    {
        $this->model = app()->make(DeployProjectKeyModel::class);
    }
}
