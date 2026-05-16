<?php

namespace app\model\deploy;

use app\model\BaseModel;
use think\model\concern\SoftDelete;

/**
 * 上传令牌模型
 */
class DeployUploadTokenModel extends BaseModel
{
    use SoftDelete;

    protected $defaultSoftDelete = 0;
    protected $name = 'deploy_upload_token';
    protected $pk = 'id';
    protected $autoWriteTimestamp = true;
    protected $hidden = ['delete_time'];
}
