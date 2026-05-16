<?php

use think\facade\Route;


Route::group('api', function () {
    Route::group('pay', function () {
        Route::any('notice', 'api.pay/WechatNotify');
        Route::any('orderRefund', 'api.pay/OrderRefundNotice');
    })->name('支付回调');
    Route::group(function () {

        Route::post('wx_login', 'api.user.User/WechatLogin')->name("微信登录");
        Route::post('login', 'api.user.User/Login')->name("账号密码登录");
        Route::post('register', 'api.user.User/register')->name("用户注册");
        Route::get('city', 'api.Tools/GetCityList')->name("城市列表");
        Route::get('test', 'api.Index/Index')->name("测试方法");
        Route::post('deploy/register-project-key', 'api.deploy.Init/registerProjectKey')->name("初始化同步项目密钥");
        Route::post('deploy/apply-upload-token', 'api.deploy.Upload/applyUploadToken')->name("申请上传令牌");
        Route::post('deploy/upload-package', 'api.deploy.Upload/uploadPackage')->name("上传部署包");

    })->name('公共类接口');

    Route::group(function () {
        Route::group('user', function () {
            Route::post('upload', 'api.Tools/UploadImg')->name("上传图片");
            Route::get('info', 'api.user.User/Info')->name("用户信息");
        })->name('用户类');
    })->middleware([\app\middleware\ApiAuthMiddleware::class])->name("鉴权类接口");
})->allowCrossDomain();
