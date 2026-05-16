<?php


namespace app\common\search;

trait ListsSortTrait
{

    protected $sort;

    /**
     * 创建排序条件
     * @param $sortFields
     * @param $order
     * @param $sort
     */
    private function createSort($sortFields, $order, $sort)
    {
        if (!$sortFields) {
            $this->sort = [$order => $sort];
        } else {
            $this->sort = $sortFields;
        }
    }
}