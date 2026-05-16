<?php

namespace app\service\user;

use app\common\exception\ApiException;
use app\model\user\UserModel;
use app\service\BaseService;

/**
 * 用户Service
 */
class UserService extends BaseService
{
    public function __construct()
    {
        $this->model = app()->make(UserModel::class);
    }

    /**
     * 账号密码登录
     * @param $username
     * @param $password
     * @return string
     * @throws ApiException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function login($username, $password)
    {
        $Info = (clone $this->model)->where(['username' => $username, 'cancel_time' => 0])->find();
        if (!$Info) throw new ApiException("不存在的用户");
        if ($Info->password != md5($password)) throw new ApiException("账号或密码错误");
        $token = $this->CreateToken($Info['id'], $Info->toArray());
        if (!$token) throw new ApiException("登录失败");
        return $token;
    }


    /**
     * 新增/编辑用户
     * @param array $data
     * @return bool
     * @throws ApiException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function Add(array $data)
    {
        if ($data['id']) {
            $Info = (clone $this->model)->find($data['id']);
            if (!$Info) throw new ApiException("获取用户信息失败");
        } else {
            if (!$data['username'] || !$data['nickname']) throw new ApiException("账号或昵称不可为空");
            if (!$data['phone']) throw new ApiException("手机号不可为空");
            $Info = (clone $this->model)->where(['username' => $data['username']])->find();
            if ($Info) throw new ApiException("该账号已存在");
            $Info = new UserModel();
        }
        if ($data['password']) $data['password'] = md5($data['password']);
        return $Info->save($data);
    }

    /**
     * 用户列表
     * @param $uid
     * @param $nick
     * @param $phone
     * @return array
     */
    public function List($uid, $nick, $phone)
    {
        $where = [];
        if ($uid) $where[] = ['uid', $uid];
        if ($nick) $where[] = ['nick', 'like', "%$nick%"];
        if ($phone) $where[] = ['phone', 'like', "%$phone%"];
        return $this->model->getList($where);
    }

}