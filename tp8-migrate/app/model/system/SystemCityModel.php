<?php

namespace app\model\system;

use app\model\BaseModel;

/**
 * 城市数据Model
 */
class SystemCityModel extends BaseModel
{
    protected $name = "region";

    /**
     * 获取下级城市
     * @param $pid
     * @return array
     */
//    public static function RecursionList($pid)
//    {
//        static $list = [];
//        $arr = self::whereIn('pid', $pid)->column('id');
//        if (!$arr) {
//            //还需奥再次查询
//            sort($arr);
//            return $list;
//        }
//        $list = array_merge($arr, $list);
//        return self::RecursionList($arr);
//    }
}