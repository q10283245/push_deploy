<?php


namespace app\controller\admin;

use app\model\utlis\ConfigItemModel;


use app\model\system\SystemUserModel;
use app\model\user\UserModel;
use think\facade\Db;

/**
 * 测试方法控制器
 */
class IndexController extends BaseAdminController
{
    public function __construct(\app\Request $request)
    {
        parent::__construct($request);
        $this->model = new SystemUserModel();
    }

    public function test()
    {
        $model = new ConfigItemModel();

        $data = [
            'group_id' => 1,
            'group_key' => 'basis_config',
            'config_key' => 'notice_pushDeer',
            'title' => 'PushDeer',
            'intro' => 'xxx',
            'form_type' => 'input',
            'enabled' => 0,
            'default_value' => '',
            'value' => '',
            'sort' => 0,
            'is_show' => 1,
            'status' => 1,
            'form_props' => [],
        ];
        $model->save($data);
    }


    //hello测试方法
    public function hello()
    {

    }
}