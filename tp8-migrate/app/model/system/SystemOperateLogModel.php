<?php

namespace app\model\system;

use app\model\BaseModel;

/**
 * 系统操作日志模型
 *
 * @property int $id 主键ID
 * @property int $admin_id 后台用户ID
 * @property string $action 操作动作
 * @property string $table_name 业务表名
 * @property int|null $record_id 业务记录ID
 * @property int $type 类型
 * @property string|null $url 请求地址
 * @property string|null $method 请求方法
 * @property string|null $ip 请求IP
 * @property string|null $agent 请求UA
 * @property string|null $params 请求参数
 * @property string|null $platform 平台
 * @property string|null $old_data 旧数据
 * @property string|null $new_data 新数据
 * @property string|null $diff_data 差异数据
 * @property int $create_time 创建时间
 */
class SystemOperateLogModel extends BaseModel
{
    protected $name = 'system_operate_log';
    protected $pk = 'id';
    protected $autoWriteTimestamp = false;
}
