<?php

namespace app\model\deploy;

use app\model\BaseModel;
use think\model\concern\SoftDelete;

/**
 * DeployPackage模型
 *
 * @property int $id ID
 * @property string $project_id 项目标识
 * @property string $env_key 环境标识
 * @property string $upload_file 上传包文件名
 * @property string $upload_path 上传包路径
 * @property string $file_hash 文件sha256
 * @property int $file_size 文件大小
 * @property int $key_id 上传密钥ID
 * @property int $status 状态：1有效 0禁用
 * @property string $message 结果消息
 * @property int $uid 用户ID
 * @property int $create_time 创建时间
 * @property int $update_time 更新时间
 */
class DeployPackageModel extends BaseModel
{
    use SoftDelete;
    protected $defaultSoftDelete = 0;

    protected $name = 'deploy_package';
    protected $pk = 'id';
    protected $autoWriteTimestamp = true;
    protected $hidden = ['delete_time'];
}
