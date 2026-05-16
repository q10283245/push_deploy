<?php

namespace app\model\deploy;

use think\Model;
use think\model\concern\SoftDelete;
use app\model\BaseModel;

/**
 * DeployProjectEnv模型
 * 
 * @property int $id ID
 * @property string $project_id 项目标识
 * @property string $env_key 环境标识，如 test/prod
 * @property string $env_name 环境名称
 * @property string $deploy_type 部署类型：local/ssh
 * @property string $server_host 目标服务器地址或SSH别名
 * @property int $server_port SSH端口
 * @property string $server_user SSH用户
 * @property string $deploy_path 部署目录
 * @property string $backup_path 备份目录
 * @property int $backup_keep_count 备份保留数量
 * @property string $pre_deploy_command 部署前命令
 * @property string $post_deploy_command 部署后命令
 * @property int $status 状态：1启用 0禁用
 * @property string $remark 备注
 * @property int $create_time 创建时间
 * @property int $update_time 更新时间
 */
class DeployProjectEnvModel extends BaseModel
{
    use SoftDelete;
    protected $defaultSoftDelete = 0;

    protected $name = 'deploy_project_env';
    protected $pk = 'id';
    protected $autoWriteTimestamp = true;
    protected $hidden = ['delete_time'];
}
