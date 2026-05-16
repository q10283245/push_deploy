<?php

namespace app\controller\admin\system;

use app\controller\admin\BaseAdminController;
use app\model\system\SystemCityModel;
use app\Request;

/**
 * 系统城市控制器
 */
class CityController extends BaseAdminController
{

    public function __construct(Request $request)
    {
        $this->model = new SystemCityModel();
        parent::__construct($request);
        $this->model = new SystemCityModel();
    }

    /**
     * 获取省市区列表
     * @return \think\response\Json
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function List()
    {
        $list = $this->model->select()->toArray();
        return $this->success(list_to_tree($list, 'id', 'pid', 'children'));
    }

    /**
     * 根据城市code码获取名称
     * @param $code
     * @return \think\response\Json
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function GetNameByCode($code)
    {
        $res = $this->model->where('id', $code)->find();
        return $this->success($res);
    }

    /**
     * 根据code获取下级城市信息
     * @param $code
     * @return \think\response\Json
     */
    public function GetNextList($code)
    {
        $childCityCodeArr = GetCityNextList([$code]);
        $res = $this->model->getList([['pid', 'in', $childCityCodeArr]]);
        return $this->success($res);
    }

}