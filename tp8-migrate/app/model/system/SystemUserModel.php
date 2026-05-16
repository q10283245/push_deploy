<?php


namespace app\model\system;


use app\model\BaseModel;
use think\model\concern\SoftDelete;

/**
 * 后台用户模型
 */
class SystemUserModel extends BaseModel
{
    use SoftDelete;

    protected $defaultSoftDelete = 0;

    protected $name = 'system_user';
    protected $autoWriteTimestamp = true;

    protected $hidden = ['password', 'update_time', 'delete_time'];


    public function searchUserAttr($query, $value, $data)
    {
        $query->where('username', 'like', "{$value}%");
    }

    public function role()
    {
        return $this->hasOne(SystemRoleModel::class, 'id', 'role_id')->bind(['role_name']);
    }

    public function setPasswordAttr($value)
    {
        if ($value == '') {
            return false;
        }
        return password_hash($value, PASSWORD_DEFAULT);
    }
}