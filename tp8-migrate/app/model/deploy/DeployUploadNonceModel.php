<?php

namespace app\model\deploy;

use app\model\BaseModel;

/**
 * 上传申请 nonce 模型
 */
class DeployUploadNonceModel extends BaseModel
{
    protected $name = 'deploy_upload_nonce';
    protected $pk = 'id';
    protected $autoWriteTimestamp = false;
}
