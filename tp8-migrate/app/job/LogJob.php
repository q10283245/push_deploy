<?php

namespace app\job;

use app\model\user\SystemLogModel;
use think\queue\Job;

/**
 * 登录后消息队列
 */
class LogJob
{
    public function fire(Job $job, $data)
    {
//        Log::error('日志队列:' . var_export($data, true));
        //执行消息
        SystemLogModel::create($data);

        //消息执行完成 删除任务
        $job->delete();
        return true;
    }


}