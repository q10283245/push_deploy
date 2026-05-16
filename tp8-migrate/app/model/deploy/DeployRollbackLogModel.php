<?php

namespace app\model\deploy;

use think\Model;
use think\model\concern\SoftDelete;
use app\model\BaseModel;

/**
 * DeployRollbackLog模型
 * 
 * @property int $id ID
 * @property string $project_id 项目标识
 * @property string $env_key 环境标识
 * @property string $rollback_file 回滚使用的备份文件
 * @property string $deploy_path 部署目录
 * @property string $backup_before_rollback 回滚前当前版本备份
 * @property int $status 状态：0处理中 1成功 2失败
 * @property string $message 结果消息
 * @property int $create_time 创建时间
 * @property int $update_time 更新时间
 */
class DeployRollbackLogModel extends BaseModel
{
    use SoftDelete;
    protected $defaultSoftDelete = 0;

    protected $name = 'deploy_rollback_log';
    protected $pk = 'id';
    protected $autoWriteTimestamp = true;
    protected $hidden = ['delete_time'];
}