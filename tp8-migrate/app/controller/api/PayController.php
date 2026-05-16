<?php

namespace app\controller\api;

use app\model\order\OrderModel;
use app\service\order\OrderServices;
use app\service\utils\WechatServices;
use think\facade\Log;

class PayController extends ApiController
{


    /**
     * 微信退款回调
     * @return void
     * @throws \EasyWeChat\Kernel\Exceptions\Exception
     */
    public function OrderRefundNotice()
    {
        $WechatService = new WechatServices();
        $app = $WechatService->GetPayMent();
        Log::info("触发了微信的退款回调");
        $response = $app->handleRefundedNotify(function ($message, $reqInfo, $fail) {
            // 其中 $message['req_info'] 获取到的是加密信息
            // $reqInfo 为 message['req_info'] 解密后的信息
            Log::info("退款回调解密" . json_encode($message['req_info']));
            // 你的业务逻辑...
            return true; // 返回 true 告诉微信“我已处理完成”
            // 或返回错误原因 $fail('参数格式校验错误');
        });
        $response->send();
    }

    /**
     * 微信支付支付回调
     * @param $type
     * @return string
     * @throws \EasyWeChat\Kernel\Exceptions\Exception
     */
    public function WechatNotify()
    {
        // 从$GLOBALS['HTTP_RAW_POST_DATA']里和file_get_contents("php://input")里都获取一下数据
        $xmlString = isset($GLOBALS['HTTP_RAW_POST_DATA']) ? $GLOBALS['HTTP_RAW_POST_DATA'] : '';
        if (empty($xmlString)) $xmlString = file_get_contents("php://input");
        if (empty($xmlString)) return false;
        Log::info("支付结果信息" . json_encode($xmlString));
        $xml = simplexml_load_string($xmlString, 'SimpleXMLElement', LIBXML_NOCDATA);
        $message = json_decode(json_encode($xml), true);
        Log::info("支付结果信息" . json_encode($message));
//        //引入订单模型
//        $OrderModel = app()->make(OrderModel::class);
////        取出订单号
//        $orderId = $message['out_trade_no'];
//        //获取订单信息
//        $OrderInfo = (clone $OrderModel)->where('order_id', $orderId)->find();
//        if (!$OrderInfo || $OrderInfo->pay_time) { // 如果订单不存在 或者 订单已经支付过了
//            return 'SUCCESS'; // 告诉微信，我已经处理完了，订单没找到，别再通知我了
//        }
        if ($message['return_code'] === 'SUCCESS') { // return_code 表示通信状态，不代表支付状态
            // 用户是否支付成功
            if ($message['result_code'] === 'SUCCESS') {
                //支付成功 订单状态改变为支付成功 及其他逻辑
                return 'SUCCESS';
            } elseif ($message['result_code'] === 'FAIL') {
                //支付失败处理逻辑
                return 'SUCCESS'; // 告诉微信，我已经处理完了，订单没找到，别再通知我了
            }
        } else {
            return 'ERROR';
        }
        return 'SUCCESS';
    }

}