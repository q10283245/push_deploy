<?php

namespace app;

use app\common\exception\ApiException;
use think\exception\ValidateException;
use think\facade\Validate;

/**
 * 前端api控制器基类
 */
class BaseController
{
    /**
     * 当前登陆用户ID
     * @var
     */
    protected $request;
    protected $service;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    /**
     * 验证数据
     * @param array $data
     * @param $validate
     * @param null $message
     * @param bool $batch
     * @return bool
     */
    final protected function validate(array $data, $validate, $message = null, bool $batch = false)
    {
        if (is_array($validate)) {
            $v = new Validate(); //验证器
            $v->rule($validate); //验证规则
        } else {
            if (strpos($validate, '.')) { // 支持场景
                // 支持场景
                list($validate, $scene) = explode('.', $validate);
            }
            $class = false !== strpos($validate, '\\') ? $validate : $this->app->parseClass('validate', $validate); //获取验证器类名
            $v = new $class(); //实例化验证器
            if (!empty($scene)) {
                $v->scene($scene); //验证场景
            }

            if (is_string($message) && empty($scene)) {
                $v->scene($message);
            }
        }

        if (is_array($message))
            $v->message($message);


        // 是否批量验证
        if ($batch) {
            $v->batch(true);
        }

        return $v->failException(true)->check($data);
    }

    /**
     * 成功返回
     * @param $data
     * @param string $message
     * @param int $code
     * @return \think\response\Json
     */
    protected function success($data = '', $code = 200, $message = 'success')
    {
        $result = [
            'code' => $code,
            'msg' => $message,
            'data' => $data
        ];
        return json()->data($result);
    }

    /**
     * 失败返回
     * @param array $data
     * @param \Exception|null $exception
     * @return \think\response\Json
     */
    protected function error(\Exception $exception, $data = [])
    {
        $result = [
            'code' => $exception->getCode(),
            'msg' => $exception->getMessage(),
            'data' => $data
        ];
        if ($exception && !$exception instanceof ApiException && !$exception instanceof ValidateException) {
            $log = [
                'code' => $exception->getCode(),
                'error' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace0' => $exception->getTrace()[0] ?? '',
                'trace1' => $exception->getTrace()[1] ?? '',
            ];
            //写入日志
            //Log::error(json_encode($log, JSON_UNESCAPED_UNICODE));
            $data = [
                'msgtype' => 'text',
                'text' => [
                    'content' => '错误：' . $exception->getMessage() . ',  
                    文件：' . $exception->getFile() . ':' . $exception->getLine()
                ]
            ];
//            $url = 'https://qyapi.weixin.qq.com/cgi-bin/webhook/send?key=ae45035c-1c79-42f4-9f8c-1813d33c1547';
//            Http::post($url, $data);
            $PushDeerUrl = "https://api2.pushdeer.com/message/push";
            $PushDeerData = [
                'pushkey' => "PDU10728Tpn0QoekOjegKlGxfSWUYDeS3MchoVVd7",
                "type" => "text",
                "text" => "友圈错误通知",
                "desp" => $data['text']['content'],
            ];
//            http::post($PushDeerUrl, $PushDeerData);

        }
        return json()->data($result);
    }

}
