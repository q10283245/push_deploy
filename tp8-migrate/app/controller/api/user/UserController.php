<?php

namespace app\controller\api\user;

use app\common\exception\ApiException;
use app\controller\api\ApiController;
use app\model\user\UserModel;
use app\Request;
use app\service\user\UserService;
use app\service\utils\WechatServices;

class UserController extends ApiController
{
    public function __construct(Request $request)
    {
        parent::__construct($request);
        $this->service = app()->make(UserService::class);
    }

    /**
     * 微信授权登录
     * @return \think\response\Json
     */
    public function WechatLogin()
    {
        [$code, $invite] = $this->request->postMore([
            ['code', ''],
            ['invite', 0],
        ], true);
        try {
            if (!$code) throw new ApiException("code错误");
            $res = app()->make(WechatServices::class)->GetOpenId($code, $invite);
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }

    }

    /**
     * 用户账号密码登录
     * @return \think\response\Json
     */
    public function Login()
    {
        [$username, $password] = $this->request->postMore([
            ['username', ''],
            ['password', ''],
        ], true);
        try {
            $res = $this->service->login($username, $password);
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }

    /**
     * 获取用户信息
     * @return \think\response\Json
     */
    public function Info()
    {
        try {
            $res = $this->service->Get($this->request->uid);
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }
    /**
     * 用户注册
     * @return \think\response\Json
     */
    public function register()
    {
        [$username, $password] = $this->request->postMore([
            'username', 'password'
        ], true);
        try {
            if (!$username || !$password) throw new ApiException("手机号或密码不可为空");
            $Info = UserModel::where(['phone|username' => $username])->find();
            if ($Info) throw new ApiException("该手机号已被使用");
            $Info = new UserModel();
            $Info->phone = $username;
            $Info->username = $username;
            $Info->password = $password;
            $Info->save();
            return $this->success();
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }
}