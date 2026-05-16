<?php

namespace app\model\utlis;

use app\model\BaseModel;
use think\model\concern\SoftDelete;

/**
 * 系统配置分组模型
 */
class ConfigGroupModel extends BaseModel
{
    use SoftDelete;

    protected $defaultSoftDelete = 0;

    protected $name = 'config_group';
    protected $pk = 'id';
    protected $autoWriteTimestamp = true;
    protected $hidden = ['delete_time'];
}