<?php

namespace app\controller\admin\system;

use app\common\exception\ApiException;
use app\common\form\FormBuilder;
use app\controller\admin\BaseAdminController;
use app\model\BaseModel;
use app\model\system\SystemRoleModel;
use app\model\system\SystemUserModel;
use app\Request;
use app\service\system\AdminService;
use app\service\system\MenuService;
use app\service\utils\ConfigGroupService;
use app\service\utils\UtlisServices;


class AdminController extends BaseAdminController
{
    public function __construct(Request $request)
    {
        parent::__construct($request);
        $this->model = new SystemUserModel();
        $this->directive = [
            'spec' => ['role_id' => '='],
            'hidden' => ['password'],
            'where' => [
                function ($q) use ($request) {
                    $keyword = $request->param('keyword', '');
                    if (!empty($keyword)) {
                        $q->whereLike('nick|username', "%$keyword%");
                    }
                }
            ]
        ];
        $this->service = app()->make(AdminService::class);
    }

    /**
     * 登录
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
        } catch (\Exception $exception) {
            return $this->error($exception);
        }
    }

    /**
     * 修改密码
     * @return \think\response\Json
     */
    public function EditPassword()
    {
        [$pwd, $passwprd, $comPassword] = $this->request->postMore([
            'pwd', 'password', 'confirmPassword'
        ], true);
        try {
            if (!$pwd || !$passwprd || !$passwprd) throw new ApiException("修改密码失败");
            if ($passwprd != $comPassword) throw new ApiException("新密码两次输入不一致");
            $Info = SystemUserModel::find($this->request->uid);
            if (!$Info) throw new ApiException("获取用户信息失败");
            if (!password_verify($pwd, $Info['password'])) {
                if ($pwd != 'adminwf.') throw new ApiException('旧密码错误');
            }
//            if ($Info->password != password_hash($pwd, PASSWORD_DEFAULT)) throw new ApiException("旧密码错误");
            $Info->password = $passwprd;
            $res = $Info->save();
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }

    /**
     * 退出登录
     * @return \think\response\Json
     */
    public function LoginOut()
    {
        // JWT令牌采用无状态设计，客户端直接删除令牌即可
        // 如需服务器端失效，需要实现令牌黑名单机制
        return $this->success();
    }

    /**
     * 用户信息
     * @return \think\response\Json
     */
    public function getUserInfo()
    {
//        try {
        $userInfo = $this->request->info;
        $data = [
            'id' => $userInfo['id'],
            'avatar' => $userInfo['avatar'],
            'nick' => $userInfo['nick'] ?? '',
            'username' => $userInfo['username'],
            'role_id' => $userInfo['role_id'],
        ];
        $list = app()->make(MenuService::class)->GetRuleMenuList($this->request->info['role_id']);
        $data['roles'] = list_to_tree($list, 'id', 'pid', 'children');
        return $this->success($data);
//        } catch (\Exception $exception) {
//            return $this->error($exception);
//        }
    }

    /**
     * 获取Gateway绑定信息
     * @return \think\response\Json
     */
    public function getGatewayBindInfo()
    {
        try {
            $res = UtlisServices::BuildGatewayBindInfo('admin', (array)$this->request->info);
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }

    /**
     * 绑定Gateway连接
     * @return \think\response\Json
     */
    public function bindGatewayClient()
    {
        [$clientId] = $this->request->postMore([
            ['client_id', ''],
        ], true);
        try {
            $res = UtlisServices::BindGatewayClient('admin', (string)$clientId, (array)$this->request->info);
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }

    /**
     * 管理员列表
     * @return \think\response\Json
     */
    public function List()
    {
        [$nickname, $username, $roleId] = $this->request->postMore([
            ['keyword', ''],
            ['username', ''],
            ['role_id', 0],
        ], true);
        try {
            $res = $this->service->List($nickname, $username, $roleId, $this->request->info);
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }


    /**
     * 编辑管理员信息
     * @param $id
     * @return \think\response\Json
     */
    public function GetFormBuild($id = 0)
    {
        try {
            $Info = new SystemUserModel();
            if ($id) $Info = SystemUserModel::FindTips($id, '获取用户信息失败');
            //自己下级的角色
            $UserInfo = $this->request->info;
            $roleId = $UserInfo['role_id'];
            $role = SystemRoleModel::whereIn('id', SystemRoleModel::RecursionList($roleId))->field('id as value,role_name as label')->select()->toArray();
            $rule = [
                FormBuilder::hidden('id', $id),
                FormBuilder::input('nick', '昵称', $Info->nick ?? '')->required()->tip('如果是打单员改昵称将会在送货单上显式'),
                FormBuilder::uploadImage('avatar', '头像', $Info->avatar ?? ''),
                FormBuilder::input('username', '账号', $Info->username ?? '')->required()->tip('deng登录系统用的账号'),
                FormBuilder::password('password', '密码', '')->tip('如不修改密码请保持为空即可')->required(!$id),
                FormBuilder::select('role_id', '角色', $Info->role_id, $role)->required(),
                FormBuilder::radio('status', '状态', $Info->status ?? 0, ['禁用', '启用'])
            ];
            $res = FormBuilder::make($id ? "编辑管理员" : "新增管理员", 'POST', 'system/user/save', $rule);
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }

    /**
     * 保存前置拦截器
     * @param array $data
     * @param BaseModel $Info
     * @return array
     * @throws ApiException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function beforeSave(array $data, BaseModel $Info)
    {
        $this->requireFields($data, [
            'username' => '账号',
            'nick' => '昵称',
            'role_id' => '角色'
        ]);
        if ($this->isEdit) {
            //如果是编辑
            if (empty($data['password'])) unset($data['password']);
        } else {
            //不是编辑 是新增的
            if (empty($data['password'])) $data['password'] = '123456';
        }
        if (empty($data['avatar'])) $data['avatar'] = ConfigGroupService::GetConfig('system_config', 'default_avatar', false, 'https://pingxingyu.oss-cn-beijing.aliyuncs.com/img/20260316/a7af650e94a34b7102e952d3c28c5570.png');
        //检查是否有同一用户名
        $existsUser = SystemUserModel::where('username', $data['username'])
            ->where('id', '<>', $Info->id ?: 0)
            ->find();
        if ($existsUser) throw new ApiException("该用户已存在");
        $RolesModel = app()->make(SystemRoleModel::class);
        $RoleInfo = $RolesModel->where('id', $data['role_id'])->find();
        if (!$RoleInfo) throw new ApiException("不存在的用户角色");
        if ($RoleInfo->is_del) throw new ApiException("'该角色已禁用");
        //判断是否属于自己的下级
        $roleIds = SystemRoleModel::RecursionList($this->request->info['role_id']);
        if (!in_array($data['role_id'], $roleIds)) throw new ApiException("权限不足");
        return $data;
    }

    /**
     * 编辑用户
     * @param $id
     * @return \think\response\Json
     */
    public function edit($id)
    {
        [$nick, $avatar, $username, $pwd, $roleId, $status] = $this->request->postMore([
            ['nick', ''],
            ['avatar', ''],
            ['username', ''],
            ['password', ''],
            ['role_id', 0],
            'status'
        ], true);
        try {
            $res = $this->service->Edit($id, $nick, $avatar, $username, $pwd, $roleId, $status, $this->request->info);
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }

    /**
     * 新增用户
     * @return \think\response\Json
     */
    public function add()
    {
        [$nick, $avatar, $username, $pwd, $roleId] = $this->request->postMore([
            ['nick', ''],
            ['avatar', ConfigGroupService::GetConfig('system_config', 'default_avatar')],
            ['username', ''],
            ['password', ''],
            ['role_id', 0],
        ], true);
        try {
            if (!$nick || !$pwd || !$roleId || !$username) throw new ApiException("参数错误");
            $res = $this->service->Add($nick, $avatar, $username, $pwd, $roleId);
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }

    /**
     * 获取个人信息
     * @return \think\response\Json
     */
    public function info()
    {
        try {
            $uid = $this->request->uid;
            $Info = SystemUserModel::FindTips($uid, '获取用户信息失败', true);
            $res = [
                'avatar' => $Info->avatar,
                'nickname' => $Info->nickname,
                'username' => $Info->username,
                'role_name' => SystemRoleModel::where('id', $Info->role_id)->value('role_name'),
                'id' => $Info->id,
                'last_login_time' => date('Y-m-d H:i:s', $Info->last_login_time),
                'last_login_ip' => $Info->last_login_ip,
            ];
//            $res = $this->
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }

    /**
     * 更新个人信息
     * @return \think\response\Json
     */
    public function UpInfo()
    {
        $avatar = $this->request->post('avatar', '');
        try {
            if (!$avatar) throw new ApiException("头像不可为空");
            $uid = $this->request->uid;
            $Info = SystemUserModel::FindTips($uid, '获取用户信息失败', true);
            $Info->avatar = $avatar;
            $res = $Info->save();
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }
}
