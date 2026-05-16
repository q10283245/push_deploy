<?php

namespace app\common\interfaces;

interface SearchInterface
{
    // 设置模型
    function setModel();

    // 设置关联模型
    function setWithModel();

    // 设置搜索条件
    function setSearch();

    // 设置排序条件
    function setSort();
}