<?php

namespace app\common\constant;

class ApiRedisKey
{
    const IMG_CODE_ERROR = 10001;

    // 用户已加入群组
    const  GROUP_JOIN_INFO = "group:join:info:%d";

    //交友达人key
    const USER_LAT_LONG = "User_lat_long";
    //短信验证码key
    const PHONE_SMS_CODE = "sms:code:phone:%s";
    //今天第一次登录
    const DAY_NEW_LOGIN = "day:new:login:%d";
    //快速配置缓存配置项
    const SYSTEM_CONFIG_CACHE = "system:config:cache:%s:%s";

}