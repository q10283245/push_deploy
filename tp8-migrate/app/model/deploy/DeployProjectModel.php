<?php

namespace app\model\deploy;

use think\Model;
use think\model\concern\SoftDelete;
use app\model\BaseModel;

/**
 * DeployProject模型
 * 
 * @property int $id ID
 * @property string $project_id 项目唯一标识，如 xining_gjj_admin
 * @property string $project_name 项目名称
 * @property string $project_type 项目类型：frontend/php/static
 * @property int $status 状态：1启用 0禁用
 * @property string $remark 备注
 * @property int $create_time 创建时间
 * @property int $update_time 更新时间
 */
class DeployProjectModel extends BaseModel
{
    use SoftDelete;
    protected $defaultSoftDelete = 0;

    protected $name = 'deploy_project';
    protected $pk = 'id';
    protected $autoWriteTimestamp = true;
    protected $hidden = ['delete_time'];
}