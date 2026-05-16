<?php

namespace app\controller\admin\user;

use app\controller\admin\BaseAdminController;
use app\Request;
use app\service\user\UserService;

/**
 * 用户控制器
 */
class UserController extends BaseAdminController
{
    public function __construct(Request $request)
    {
        parent::__construct($request);
        $this->service = app()->make(UserService::class);
    }

    /**
     * 用户列表
     * @return \think\response\Json
     */
    public function List()
    {
        [$uid, $nick, $phone] = $this->request->postMore([
            ['uid', 0],
            ['nick', ''],
            ['phone', ''],
        ], true);
        try {
            $res = $this->service->List($uid, $nick, $phone);
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }

    /**
     * 新增/编辑用户
     * @return \think\response\Json
     */
    public function Add()
    {
        $data = $this->request->postMore([
            'id',
            ['username', ''],
            ['password', ''],
            ['phone', ''],
            ['money', 0],
            ['nickname', ''],
            ['avatar', config('site.default_avatar')],
            ['pid', 0],
            ['real_name', ''],
            ['card_id', ''],
            ['sex', 0],
            ['age', 18]
        ]);
        try {
            $res = $this->service->Add($data);
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }

    }

}