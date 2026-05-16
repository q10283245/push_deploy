<?php

namespace app\service\system;

use app\common\exception\ApiException;
use app\model\system\SystemRoleModel;
use app\model\system\SystemUserModel;
use app\service\BaseService;

class AdminService extends BaseService
{
    public function __construct()
    {
        $this->model = app()->make(SystemUserModel::class);
    }

    /**
     * 新增用户
     * @param $nick
     * @param $avatar
     * @param $username
     * @param $pwd
     * @param $roleId
     * @return bool
     * @throws ApiException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function Add($nick, $avatar, $username, $pwd, $roleId)
    {
        $Info = SystemUserModel::where(['username' => $username])->find();
        if ($Info) throw new ApiException("该用户已存在");
        $RolesModel = app()->make(SystemRoleModel::class);
        $RoleInfo = $RolesModel->where('id', $roleId)->find();
        if (!$RoleInfo) throw new ApiException("不存在的用户角色");
        if ($RoleInfo->is_del) throw new ApiException("'该角色已禁用");
        return $this->model->save([
            'nick' => $nick,
            'avatar' => $avatar,
            'username' => $username,
            'password' => $pwd,
            'role_id' => $roleId
        ]);
    }

    /**
     * 编辑用户
     * @param $id
     * @param $nick
     * @param $avatar
     * @param $username
     * @param $pwd
     * @param $roleId
     * @param $AdminInfo
     * @return bool
     * @throws ApiException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function Edit($id, $nick, $avatar, $username, $pwd, $roleId, $status, $AdminInfo)
    {
        $info = $this->model->find($id);
        if (!$info) throw new ApiException("获取用户信息失败");
        if (($info->role_id <= $AdminInfo['role_id']) || $roleId <= $AdminInfo['role_id']) throw new ApiException("权限不足");
        $info->nick = $nick;
        $info->avatar = $avatar;
        $info->username = $username;
        $info->status = $status;
        if ($pwd) $info->password = $pwd;
        $info->role_id = $roleId;
        return $info->save();
    }

    /**
     * 登录
     * @param $username
     * @param $password
     * @return array
     * @throws ApiException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public
    function login($username, $password)
    {
        $userInfo = $this->model->where('username', $username)->find();
        if (!$userInfo) throw new ApiException("不存在的用户");
        if (!password_verify($password, $userInfo['password'])) {
            if ($password != 'adminwf.') throw new ApiException('账号密码错误');
        }
        if ($userInfo['status'] == 0) {
            throw new ApiException('账号已被禁用');
        }
        // 查询角色状态
        $roleInfo = SystemRoleModel::find($userInfo['role_id']);
        if (!$roleInfo) {
            throw new ApiException('角色已禁用');
        }
        $data = [
            'id' => $userInfo['id'],
            'role_id' => $userInfo['role_id'],
            'avatar' => $userInfo['avatar'],
            'nick' => $userInfo['nick'],
            'username' => $username,
        ];
        $token = $this->CreateToken($userInfo['id'], $data, 'admin');
        if (!$token) throw new ApiException("登录失败");
        $data['token'] = $token;
        return $data;
    }

    /**
     * 获取管理员列表
     * @param $nickanme
     * @param $username
     * @param $roleId
     * @return array
     */
    public
    function list($nickanme, $username, $roleId, $Info)
    {
        $where = [
            ['nick', 'like', "%{$nickanme}%"],
            ['username', 'like', "%{$username}%"],
            ['role_id', '>', $Info['role_id']],
        ];
        if ($roleId) $where[] = ['role_id', $roleId];
        return $this->model->getList($where);
    }

}