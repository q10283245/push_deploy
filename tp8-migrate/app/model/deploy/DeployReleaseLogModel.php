<?php

namespace app\model\deploy;

use think\Model;
use think\model\concern\SoftDelete;
use app\model\BaseModel;

/**
 * DeployReleaseLog模型
 * 
 * @property int $id ID
 * @property int $package_id 上传包ID
 * @property string $project_id 项目标识
 * @property string $env_key 环境标识
 * @property string $upload_file 上传包文件名
 * @property string $upload_path 上传包路径
 * @property string $deploy_path 部署目录
 * @property string $backup_file 本次发布生成的备份文件
 * @property int $status 状态：0处理中 1成功 2失败
 * @property string $message 结果消息
 * @property string $deploy_log 部署执行日志
 * @property int $deploy_start_time 部署开始时间
 * @property int $deploy_end_time 部署结束时间
 * @property int $create_time 创建时间
 * @property int $update_time 更新时间
 */
class DeployReleaseLogModel extends BaseModel
{
    use SoftDelete;
    protected $defaultSoftDelete = 0;

    protected $name = 'deploy_release_log';
    protected $pk = 'id';
    protected $autoWriteTimestamp = true;
    protected $hidden = ['delete_time'];
}
