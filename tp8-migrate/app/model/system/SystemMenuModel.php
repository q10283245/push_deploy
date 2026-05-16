<?php


namespace app\model\system;


use think\Model;

/**
 * 系统菜单模型
 */
class SystemMenuModel extends Model
{
    protected $name = 'system_menu';
    protected $autoWriteTimestamp = true;


    function rule()
    {
        return $this->hasOne(SystemRuleModel::class, 'id', 'menu_id')->bind(['role_id']);
    }
}