<?php

namespace app\service;

use thans\jwt\facade\JWTAuth;
use think\Model;

abstract class BaseService
{


    protected Model $model;

    public abstract function __construct();


    /**
     * 获取单条数据
     * @param $where //条件数组或主键id
     * @param $field //要返回的字段 默认所有
     * @return mixed
     */
    public function Get($where, $field = false, array $hidden = [])
    {
        if (is_array($where)) {
            $result = $this->model->where($where)->hidden($hidden)->field($field)->find();
        } else {
            $result = $this->model->field($field)->hidden($hidden)->find($where);
        }
        if (!$result) return false;
        if ($field) return $result[$field];
        return $result;
    }

    /**
     * 获取分页配置
     * @param bool $isPage
     * @param bool $isRelieve
     * @return int[]
     */
    public function getPageValue(bool $isPage = true, bool $isRelieve = true)
    {
        $page = $limit = 0;
        if ($isPage) {
            $page = app()->request->param('page' . '/d', 1);
            $limit = app()->request->param('limit' . '/d', 10);
        }
        $limitMax = Config::get('database.page.limitMax', 50);
        $defaultLimit = Config::get('database.page.defaultLimit', 20);
        if ($limit > $limitMax && $isRelieve) {
            $limit = $limitMax;
        }
        return [(int)$page, (int)$limit, (int)$defaultLimit];
    }

    /**
     * 创建token
     * @param int $uid 用户ID
     * @param array $info 额外信息
     * @param string $platform 平台
     * @return string
     */
    public function CreateToken($uid, array $info = [], $platform = 'api')
    {
        // 合并用户信息和额外信息
        $userInfo = array_merge(['uid' => $uid, 'platform' => $platform], $info);
        // 使用thans/tp-jwt-auth包生成token
        return JWTAuth::builder($userInfo);
    }


}