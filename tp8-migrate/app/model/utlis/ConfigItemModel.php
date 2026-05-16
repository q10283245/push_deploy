<?php

namespace app\model\utlis;

use app\model\BaseModel;
use think\model\concern\SoftDelete;

/**
 * 系统配置分组详情模型
 */
class ConfigItemModel extends BaseModel
{
    use SoftDelete;

    protected $defaultSoftDelete = 0;

    protected $name = 'config_item';
    protected $pk = 'id';
    protected $autoWriteTimestamp = true;
    protected $hidden = ['delete_time'];
    protected $type = [
        'form_props' => 'json',
    ];

}