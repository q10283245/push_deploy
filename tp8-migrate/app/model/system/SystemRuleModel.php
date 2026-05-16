<?php


namespace app\model\system;


use think\Model;
use think\model\concern\SoftDelete;

/**
 * 管理规则模型
 */
class SystemRuleModel extends Model
{

    protected $name = 'system_rule';
    protected bool $autoWriteTimestamp = true;


}