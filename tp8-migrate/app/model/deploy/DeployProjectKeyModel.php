<?php

namespace app\model\deploy;

use app\model\BaseModel;
use think\model\concern\SoftDelete;

/**
 * 项目公钥模型
 */
class DeployProjectKeyModel extends BaseModel
{
    use SoftDelete;

    protected $defaultSoftDelete = 0;
    protected $name = 'deploy_project_key';
    protected $pk = 'id';
    protected $autoWriteTimestamp = true;
    protected $hidden = ['delete_time'];
}
