<?php
// +----------------------------------------------------------------------
// | ThinkPHP [ WE CAN DO IT JUST THINK ]
// +----------------------------------------------------------------------
// | Copyright (c) 2006~2018 http://thinkphp.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: liu21st <liu21st@gmail.com>
// +----------------------------------------------------------------------
use think\facade\Route;

Route::get('/', function () {
    return 'hello,ThinkPHP8!';
});
Route::get('test', 'admin.Index/test');
Route::group('admin', function () {
    Route::any('getSiteConfig', 'admin.Index/getSiteConfig');
    Route::post('login', 'admin.system.Admin/Login')->name('后台登录');
    Route::get('system/config/base', 'admin.Utils/GetBaseConfig')->name("获取系统基础配置");
})->allowCrossDomain();

// 后端接口需token模块
Route::group('admin', function () {
    Route::group('config_item', function () {
        Route::get('index', 'admin.config.ConfigItem/index');
        Route::get('form/:id', 'admin.config.ConfigItem/form');
        Route::post('save', 'admin.config.ConfigItem/save');
        Route::delete('/:id', 'admin.config.ConfigItem/delete');
    })->name("系统配置快速表单");
    Route::group('config', function () {
        // ========= 整页系统配置（仿 crmeb） =========
        // 获取配置分组 Tabs
        Route::get('header', 'admin.config.Config/header');
        // 获取某个 tab 下的表单 schema
        Route::get('form', 'admin.config.Config/form')->name("获取配置表单");
        Route::get('form_info/:id', 'admin.config.Config/GetForm')->name("快速表单");
        // 保存配置值
        Route::post('save_item', 'admin.config.Config/saveItem');
        Route::post('save', 'admin.config.Config/save');
        Route::get('tree', 'admin.config.Config/GetTree');
        Route::delete('/:id', 'admin.config.Config/Delete');
    })->name("动态配置");
    // 首页路由
    Route::group('index', function () {
        Route::any('getInfo', 'admin.Index/getInfo');
    });
    Route::group('user', function () {
        Route::post('List', 'admin.user.User/List')->name("用户列表");
        Route::post('add', 'admin.user.User/Add')->name("新增/编辑用户");
    })->name("用户类");
    Route::group('system', function () {
        Route::group('admin', function () {
            Route::get('info', 'admin.system.Admin/info')->name('获取个人信息');
            Route::post('info', 'admin.system.Admin/UpInfo')->name('更新个人信息');
            Route::post('edit_pwd', 'admin.system.Admin/EditPassword')->name('修改密码');
        })->name('修改个人信息');
        Route::get('logout', 'admin.system.Admin/LoginOut');
        Route::group("config", function () {
            Route::post('base', 'admin.Utils/PushBaseConfig')->name("设置系统基础配置");
        })->name("配置类");
        Route::group('pact', function () {
            Route::get('list', 'admin.Utils/GetPactList')->name("获取协议列表");
            Route::post('add', 'admin.Utils/AddPactList')->name("新增/编辑协议列表");
        })->name("协议配置");
        Route::post('log', 'admin.system.SystemLog/List')->name('系统日志');
        Route::group('role', function () {
            Route::get('list', 'admin.system.Role/list');// 获取角色列表
            Route::get('getSelfAndNextRoleList', 'admin.system.Role/getSelfAndNextRoleList');// 获取角色列表
            Route::post('add_role', 'admin.system.Role/AddRole');// 新增/编辑角色
            Route::post('assign_role', 'admin.system.Role/AssignRole');// 分配权限
            Route::get('my_list/:role_id', 'admin.system.Role/MyRuleList');// 获取角色权限列表
            Route::get('form/:id', 'admin.system.Role/GetForm')->name('获取快速表单');
            Route::post('save', 'admin.system.Role/save')->name('新增/保存');
        })->name('角色类');
        Route::group('menu', function () {
            Route::get('all', 'admin.system.Menu/all')->name("完整菜单列表");
            Route::get('self', 'admin.system.Menu/GetSelfMenuList')->name("获取我的菜单列表");
            Route::post('add', 'admin.system.Menu/Add')->name("新增/编辑 菜单");
            Route::get('del/:id', 'admin.system.Menu/DelMenu')->name("删除菜单");
            Route::get('option', 'admin.system.Menu/OptionList')->name("获取菜单选项列表");
        })->name("菜单类");
        Route::group("user", function () {
            Route::post('list', 'admin.system.Admin/List')->name('获取后台用户列表');
            Route::get('info', 'admin.system.Admin/getUserInfo')->name('获取用户信息');
//            Route::post('add', 'admin.system.Admin/add')->name('新增用户');
//            Route::post('edit', 'admin.system.Admin/edit')->name('编辑用户');
            Route::post('edit_pwd', 'admin.system.Admin/EditPassword')->name('修改密码');
            route::get('form/:id', 'admin.system.Admin/GetFormBuild')->name('获取管理员编辑的快速表单');
            Route::post('save', 'admin.system.Admin/save')->name('编辑/新增管理员信息');
        })->name("后台用户");
        Route::group("city", function () {
            Route::get('list', 'admin.system.City/List');
        })->name("系统城市数据");
    })->name("系统类");
    Route::group('utils', function () {
        Route::post('upload_img', 'admin.Utils/UploadImg');//上传图片
    })->name("工具类");
    Route::group('DeployProject', function () {
        Route::get('/', 'admin.deploy.DeployProject/index')->name("获取列表");
        Route::get('read/:id', 'admin.deploy.DeployProject/read')->name("获取详情");
        Route::post('save', 'admin.deploy.DeployProject/save')->name("编辑保存");
        Route::get('del/:id', 'admin.deploy.DeployProject/del')->name("删除");
        Route::get('option', 'admin.deploy.DeployProject/options')->name("获取选项");
        Route::get('init_info/:id', 'admin.deploy.DeployProject/initInfo')->name("获取初始化命令");
        Route::get('form/[:id]', 'admin.deploy.DeployProject/GetForm')->name("获取选项");
    })->name('发布项目表');
    Route::group('DeployProjectEnv', function () {
        Route::get('/', 'admin.deploy.DeployProjectEnv/index')->name("获取列表");
        Route::get('read/:id', 'admin.deploy.DeployProjectEnv/read')->name("获取详情");
        Route::post('save', 'admin.deploy.DeployProjectEnv/save')->name("编辑保存");
        Route::get('del/:id', 'admin.deploy.DeployProjectEnv/del')->name("删除");
        Route::get('option', 'admin.deploy.DeployProjectEnv/options')->name("获取选项");
        Route::get('form/[:id]', 'admin.deploy.DeployProjectEnv/GetForm')->name("获取选项");
    })->name('项目环境配置表');
    Route::group('DeployProjectKey', function () {
        Route::get('/', 'admin.deploy.DeployProjectKey/index')->name("获取列表");
        Route::get('read/:id', 'admin.deploy.DeployProjectKey/read')->name("获取详情");
        Route::post('save', 'admin.deploy.DeployProjectKey/save')->name("编辑保存");
        Route::get('del/:id', 'admin.deploy.DeployProjectKey/del')->name("删除");
        Route::get('option', 'admin.deploy.DeployProjectKey/options')->name("获取选项");
        Route::get('form/[:id]', 'admin.deploy.DeployProjectKey/GetForm')->name("获取选项");
    })->name('项目上传密钥表');
    Route::group('DeployReleaseLog', function () {
        Route::get('/', 'admin.deploy.DeployReleaseLog/index')->name("获取列表");
        Route::get('read/:id', 'admin.deploy.DeployReleaseLog/read')->name("获取详情");
        Route::post('save', 'admin.deploy.DeployReleaseLog/save')->name("编辑保存");
        Route::post('deploy/:id', 'admin.deploy.DeployReleaseLog/deploy')->name("执行部署");
        Route::get('del/:id', 'admin.deploy.DeployReleaseLog/del')->name("删除");
        Route::get('option', 'admin.deploy.DeployReleaseLog/options')->name("获取选项");
        Route::get('form/[:id]', 'admin.deploy.DeployReleaseLog/GetForm')->name("获取选项");
    })->name('发布记录表');
    Route::group('DeployRollbackLog', function () {
        Route::get('/', 'admin.deploy.DeployRollbackLog/index')->name("获取列表");
        Route::get('read/:id', 'admin.deploy.DeployRollbackLog/read')->name("获取详情");
        Route::post('save', 'admin.deploy.DeployRollbackLog/save')->name("编辑保存");
        Route::get('del/:id', 'admin.deploy.DeployRollbackLog/del')->name("删除");
        Route::get('option', 'admin.deploy.DeployRollbackLog/options')->name("获取选项");
        Route::get('form/[:id]', 'admin.deploy.DeployRollbackLog/GetForm')->name("获取选项");
    })->name('回滚记录表');
})->allowCrossDomain()->middleware(\app\middleware\Auth::class);
