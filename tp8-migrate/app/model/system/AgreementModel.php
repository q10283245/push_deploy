<?php

namespace app\model\system;

use app\model\BaseModel;
use think\model\concern\SoftDelete;

/**
 * 协议Model
 */
class AgreementModel extends BaseModel
{
    protected $name = "agreement";
    use SoftDelete;

    protected $defaultSoftDelete = 0;

    protected $autoWriteTimestamp = true;

}