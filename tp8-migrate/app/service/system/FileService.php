<?php

namespace app\service\system;

use app\model\system\FileModel;
use app\service\BaseService;

/**
 * 系统文件Service
 */
class FileService extends BaseService
{
    public function __construct()
    {
        $this->model = app()->make(FileModel::class);
    }

}