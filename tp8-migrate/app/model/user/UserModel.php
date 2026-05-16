<?php

namespace app\model\user;

use app\model\BaseModel;
use think\model\concern\SoftDelete;

/**
 * 用户Model
 */
class UserModel extends BaseModel
{

    protected $name = "user";
    use SoftDelete;

    protected $hidden = ['password'];
    protected $defaultSoftDelete = 0;

    protected $autoWriteTimestamp = true;

    public function searchNameAttr($query, $value, $data)
    {
        $query->where('username', 'like', $value . '%');
    }

    public function searchCreateTimeAttr($query, $value, $data)
    {
        $query->whereBetweenTime('create_time', $value[0], $value[1]);
    }

}