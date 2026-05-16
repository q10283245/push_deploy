<?php

namespace app\service\utils;

use app\common\exception\ApiException;
use app\model\order\OrderListModel;
use app\model\order\OrderModel;
use app\model\user\UserModel;
use app\service\user\UserService;
use EasyWeChat\Factory;
use think\Exception;
use think\facade\Log;

class WechatServices
{
    protected $EasyPay;//微信支付
    protected $EasyMini; //小程序
    protected $EasyOfficial;//公众号
    protected $SiteUrl = "";//系统默认链接

    /**
     * 微信初始化
     * @param $type //小程序标识id
     */
    public function __construct()
    {
        $site_url = $_SERVER['REQUEST_SCHEME'] . '://' . $_SERVER['HTTP_HOST'];
        $this->SiteUrl = $site_url;
        $config = [
            'app_id' => '',
            'secret' => '',
            // 下面为可选项
            // 指定 API 调用返回结果的类型：array(default)/collection/object/raw/自定义类名
            'response_type' => 'array',
            'log' => [
                'level' => 'debug',
                'file' => __DIR__ . '/wechat.log',
            ],
//            'sandbox' => true, // 设置为 false 或注释则关闭沙箱模式
            'mch_id' => '商户号',
            'key' => 'V2秘钥key',
            'cert_path' => '',
            'key_path' => '',
            'notify_url' => $site_url . 'api/pay/notice',     // 你也可以在下单时单独设置来想覆盖它
        ];
        $this->AppConfig = $config;
        //微信支付实例
        $this->EasyPay = Factory::payment($config);
        //小程序实例
        $this->EasyMini = Factory::miniProgram($config);
        //公众号实例
        $this->EasyOfficial = Factory::officialAccount($config);
    }

    /**
     * 获取openid
     * 默认是使用了公众平台返回的有 unionid
     * 如果项目中没有用到公众平台 则需要删掉关于unionid的部分
     * @param $code //登录code
     * @param $type //获取类型 0小程序 1公众号
     * @param $value //获取字段 分为 openid 或 unionid
     * @return string
     * @throws \EasyWeChat\Kernel\Exceptions\HttpException
     */
    public function GetOpenId($code, $invite = false, $value = false)
    {
        $result = $this->EasyMini->auth->session($code);
        if (!$result || !isset($result['unionid']) || !$result['unionid']) throw new ApiException('获取授权信息失败');
        if ($value) return $result[$value];
        $UserModel = app()->make(UserModel::class);
        $UserInfo = (clone $UserModel)->where(['unionid' => $result['unionid']])->find();
        $UserService = app()->make(UserService::class);
        if (!$UserInfo) {
            //用户信息不存在需要新增
            $UserInfo = new UserModel();
            $UserInfo['openid'] = $result['openid'];
            $UserInfo->unionid = $result['unionid'];
            $UserInfo->nickname = "友圈" . substr($result['unionid'], 2, 8);
            $UserInfo->avatar = config("site.logo");
            $UserInfo->pid = $invite ?: 0;
        } else {
            if (time() - $UserInfo->cancel_time < 86400) throw new ApiException("您正处于注销期内");
            $UserInfo->last_login_time = time();
        }
        $UserInfo->save();
        $token = $UserService->CreateToken($UserInfo->id);
        if (!$token) throw new ApiException('登录失败');
        return $token;
    }

    /**
     * 发起订单支付
     * @param $GoodsDesc //商品描述
     * @param $outTradeNo //系统订单号
     * @param $Money //支付金额 单位元
     * @param $OpenId //用户的openid
     * @return array|mixed[]|string
     * @throws Exception
     * @throws \EasyWeChat\Kernel\Exceptions\InvalidArgumentException
     * @throws \EasyWeChat\Kernel\Exceptions\InvalidConfigException
     */
    public function OrderPay($GoodsDesc, $outTradeNo, $Money, $OpenId = '', $Uid = '', $tradeType = 'JSAPI')
    {
        if (!$OpenId && !$Uid) throw new ApiException("获取用户OpenId失败");
        if ($Uid) {
            $UserModel = app()->make(UserModel::class);
            $OpenId = $UserModel->where('id', $Uid)->value('openid');
        }
        $Money = $Money * 100;
        if (!$Money) throw new ApiException('支付金额必须大于0');
        //检查订单是否在微信支付中已存在
        $StatusInfo = $this->GetOrderStatus($outTradeNo);
        if ($StatusInfo) {
            if (isset($StatusInfo['result_code']) && $StatusInfo['result_code'] == 'SUCCESS') {
                //如果已存在 更换订单号
                $OrderInfo = OrderListModel::where('order_sn', $outTradeNo)->find();
                if ($OrderInfo) {
                    $outTradeNo = UtlisServices::generateOrderNo($Uid);
                    $OrderInfo['order_sn'] = $outTradeNo;
                    $OrderInfo->save();
                }
            }
        }
        $result = $this->EasyPay->order->unify([
            'body' => $GoodsDesc,
            'out_trade_no' => $outTradeNo,
            'total_fee' => $Money,
            'trade_type' => $tradeType,
            'openid' => $OpenId
        ]);
        if (isset($result['prepay_id']) && $result['prepay_id']) {
            $res = $this->EasyPay->jssdk->sdkConfig($result['prepay_id']);
            return $res;
        } else {
            throw new Exception($result['err_code_des']);
        }
    }

    /**
     * 获取小程序邀请码
     * @param $uid
     * @return string
     * @throws ApiException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function GetMiniCode($uid)
    {
        if (!$uid) return '';
        $UserInfo = app()->make(UserModel::class)->find($uid);
        if ($UserInfo->merchant_id) return '';
        $response = $this->EasyMini->app_code->get("pages/home/home?invite={$uid}", ['env_version' => 'release']);
        try {
            if ($response instanceof \EasyWeChat\Kernel\Http\StreamResponse) {
                $filename = $response->saveAs(public_path() . '/path/img/', $uid . '.png');
            }
            return $this->SiteUrl . '/path/img/' . $filename;
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }

    /**
     * 微信订单退款
     * @param $OrderId //订单号
     * @param $Remarks //退款备注
     * @param $Money //退款金额
     * @param $RefundOrderId //退款订单号
     * @throws Exception
     * @throws \EasyWeChat\Kernel\Exceptions\InvalidConfigException
     */
    public function WechatOrderRefund($OrderId, $Money = 0, $Remarks = '', $RefundOrderId = '')
    {
        if ($RefundOrderId == '') $RefundOrderId = "t{$OrderId}";
        $res = $this->EasyPay->refund->byOutTradeNumber($OrderId, $RefundOrderId, $Money * 100, $Money * 100, [
            'refund_desc' => $Remarks,
            'notify_url' => $this->SiteUrl . "api/pay/orderRefund"
        ]);
        if ($res['result_code'] == 'FAIL') {
            if (isset($res['err_code_des']) && $res['err_code_des']) {
                throw new Exception($res['err_code_des']);
            } else {
                $time = time();
                Log::error("退款失败，ID{$time}" . json_encode($res));
                throw new Exception("退款失败,请查看日志Id{$time}");
            }
        }
        if ($res['result_code'] == 'SUCCESS' && isset($res['refund_id'])) {
            //退款成功 标记订单退款状态
            return true;
        };
        return false;
    }

    /**
     * 获取手机号
     * 需要开通手机号快速验证组件能力 拿到获取手机号的code来置换手机号
     * @param $code
     * @return array|\EasyWeChat\Kernel\Support\Collection|object|\Psr\Http\Message\ResponseInterface|string
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function GetUserPhone($code)
    {
        try {
            return $this->EasyMini->phone_number->getUserPhoneNumber($code);
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }

    /**
     * 获取物流列表
     * @return array|\EasyWeChat\Kernel\Support\Collection|object|\Psr\Http\Message\ResponseInterface|string
     * @throws \EasyWeChat\Kernel\Exceptions\InvalidConfigException
     */
    public function getAllDelivery()
    {
        return $this->EasyMini->express->listProviders();
    }

    /**
     * 生成运单号
     * 参数定义可参考微信官方文档
     * https://developers.weixin.qq.com/miniprogram/dev/OpenApiDoc/express/express-by-business/addOrder.html
     * @param $order_id //订单ID
     * @param $openid //用户openid
     * @param $delivery_id //快递公司ID，参见getAllDelivery
     * @param $biz_id //快递客户编码或者现付编码
     * 下方 发件人信息、收件人信息、包裹信息、商品信息参数定义参考官方文档 太多了懒得写
     * @param $sender //发件人信息
     * @param $receiver //收件人信息
     * @param $cargo //包裹信息，将传递给快递公司
     * @param $shop //商品信息，会展示到物流服务通知和电子面单中
     *
     * @param $service //服务信息 参考官方文档
     * @param $custom_remark //快递备注信息
     * @param $insured //保价信息 默认不保价 ['use_insured'=>‘是否保价，0 表示不保价，1 表示保价’,'insured_value'=>‘保价金额，单位是分，比如: 10000 表示 100 元’]
     * @param $expect_time //上门取件时间 Unix 时间戳 默认为false 不预约
     * @param $take_mode //分单策略，【0：线下网点签约，1：总部签约结算】，不传默认线下网点签约。目前支持圆通。
     * @param $add_source //订单来源，默认为0 小程序订单，2为App或H5订单，填2则不发送物流服务通知
     * @param $wx_appid //App或H5的appid，add_source=2时必填，需和开通了物流助手的小程序绑定同一open帐号
     * @param $tagid
     * @return array|\EasyWeChat\Kernel\Support\Collection|object|\Psr\Http\Message\ResponseInterface|string
     */
    public function createWaybill($order_id, $openid, $delivery_id, $biz_id, $sender, $receiver, $cargo, $shop, $service, $custom_remark = '', $insured = ['use_insured' => 0, 'insured_value' => 0], $expect_time = false, $take_mode = false, $add_source = 0, $wx_appid = '', $tagid = '')
    {
        try {
            $data = [
                'order_id' => $order_id,
                'openid' => $openid,
                'delivery_id' => $delivery_id,
                'biz_id' => $biz_id,
                'sender' => $sender,
                'receiver' => $receiver,
                'cargo' => $cargo,
                'shop' => $shop,
                'service' => $service,
                'custom_remark' => $custom_remark,
                'insured' => $insured,
                'expect_time' => $expect_time,
                'take_mode' => $take_mode,
                'add_source' => $add_source,
                'wx_appid' => $wx_appid,
                'tagid' => $tagid
            ];
            //调用成功时会返回waybill_id字段 需要跟订单保持同步后续需要
            return $this->EasyMini->express->createWaybill($data);
        } catch (\Exception $e) {
            throw new ApiException($e->getMessage());
        }
    }

    /**
     * 取消运单
     * @param $openid //用户openid
     * @param $delivery_id //快递公司ID，参见getAllDelivery
     * @param $waybill_id //运单id 创建运单时返回的
     * @param $order_id //订单号
     * @return array|\EasyWeChat\Kernel\Support\Collection|object|\Psr\Http\Message\ResponseInterface|string
     * @throws ApiException
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function deleteWaybill($openid, $delivery_id, $waybill_id, $order_id)
    {
        try {
            $data = [
                'openid' => $openid,
                'delivery_id' => $delivery_id,
                'waybill_id' => $waybill_id,
                'order_id' => $order_id
            ];
            return $this->EasyMini->express->deleteWaybill($data);
        } catch (\Exception $e) {
            throw new ApiException($e->getMessage());
        }
    }

    /**
     * 获取运单数据
     * @param $order_id //订单号
     * @param $openid //用户openid
     * @param $delivery_id //快递公司编码 参见getAllDelivery
     * @param $waybill_id //运单id
     * @return array|\EasyWeChat\Kernel\Support\Collection|object|\Psr\Http\Message\ResponseInterface|string
     * @throws ApiException
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function getWaybill($order_id, $openid, $delivery_id, $waybill_id = '')
    {
        try {
            $data = [
                'order_id' => $order_id,
                'openid' => $openid,
                'delivery_id' => $delivery_id,
                'waybill_id' => $waybill_id
            ];
            return $this->EasyMini->express->getWaybill($data);
        } catch (\Exception $e) {
            throw new ApiException($e->getMessage());
        }
    }

    /**
     * 查询运单轨迹
     * @param $openid
     * @param $delivery_id //快递公司ID，参见getAllDelivery
     * @param $waybill_id //运单ID
     * @return array|\EasyWeChat\Kernel\Support\Collection|object|\Psr\Http\Message\ResponseInterface|string
     * @throws ApiException
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function getWaybillTrack($openid, $delivery_id, $waybill_id)
    {
        try {
            $data = [
                'openid' => $openid,
                'delivery_id' => $delivery_id,
                'waybill_id' => $waybill_id
            ];
            return $this->EasyMini->express->getWaybillTrack($data);
        } catch (\Exception $e) {
            throw new ApiException($e->getMessage());
        }
    }

    /**
     * 获取电子面单余额。
     * 仅在使用加盟类快递公司时，才可以调用。
     * @param $deliveryId
     * @param $bizId
     * @return array|\EasyWeChat\Kernel\Support\Collection|object|\Psr\Http\Message\ResponseInterface|string
     * @throws ApiException
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function getBalance($deliveryId, $bizId)
    {
        try {
            return $this->EasyMini->express->getBalance($deliveryId, $bizId);
        } catch (\Exception $e) {
            throw new ApiException($e->getMessage());
        }
    }

    /**
     * 发货信息录入
     * 不理解的参数可以参考官方文档
     * https://developers.weixin.qq.com/miniprogram/dev/platform-capabilities/business-capabilities/order-shipping/order-shipping.html#%E4%B8%80%E3%80%81%E5%8F%91%E8%B4%A7%E4%BF%A1%E6%81%AF%E5%BD%95%E5%85%A5%E6%8E%A5%E5%8F%A3
     * @param $orderSn
     * @param $openId
     * @param $item_desc
     * @param $tracking_no
     * @param $express_company
     * @param $contact
     * @param $logistics_type
     * @param $delivery_mode
     * @param $is_all_delivered
     * @return array|\EasyWeChat\Kernel\Support\Collection|object|\Psr\Http\Message\ResponseInterface|string
     * @throws ApiException
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function uploadShippingInfo($orderSn, $openId, $item_desc, $tracking_no, $express_company, $contact = ['consignor_contact' => '', 'receiver_contact' => ''], $logistics_type = 1, $delivery_mode = 'UNIFIED_DELIVERY', $is_all_delivered = true)
    {
        try {
            $data = [
                'order_key' => [
                    'order_number_type' => 1,
                    'out_trade_no' => $orderSn,
                ],
                'shipping_list' => [[
                    'tracking_no' => $tracking_no,
                    'express_company' => $express_company,
                    'item_desc' => $item_desc,
                    'contact' => $contact,
                ]],
                'payer' => [
                    'openid' => $openId
                ],
                'logistics_type' => $logistics_type,
                'delivery_mode' => $delivery_mode,
                'is_all_delivered' => $is_all_delivered,
            ];
            return $this->EasyMini->shipping->uploadShippingInfo($data);
        } catch
        (\Exception $e) {
            throw new ApiException($e->getMessage());
        }
    }

    /**
     * 查询订单列表
     * @param $openid //支付者openid。
     * @param $order_state //订单状态枚举：(1) 待发货；(2) 已发货；(3) 确认收货；(4) 交易完成；(5) 已退款；(6) 资金待结算。
     * @param $begin_time //起始时间，时间戳形式，不填则视为从0开始。
     * @param $end_time //结束时间（含），时间戳形式，不填则视为32位无符号整型的最大值。
     * @param $last_index //翻页时使用，获取第一页时不用传入，如果查询结果中 has_more 字段为 true，则传入该次查询结果中返回的 last_index 字段可获取下一页。
     * @param $page_size //翻页时使用，返回列表的长度，默认为100。
     * @return array|\EasyWeChat\Kernel\Support\Collection|object|\Psr\Http\Message\ResponseInterface|string
     * @throws ApiException
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function ShippingOrderList($openid = '', $order_state = 0, $begin_time = 0, $end_time = 0, $last_index = '', $page_size = 100)
    {
        try {
            $data = [
                'openid' => $openid,
                'order_state' => $order_state,
                'begin_time' => $begin_time,
                'end_time' => $end_time,
                'last_index' => $last_index,
                'page_size' => $page_size,
            ];
            return $this->EasyMini->shipping->getOrderList($data);
        } catch (\Exception $e) {
            throw new ApiException($e->getMessage());
        }
    }

    /**
     * 消息跳转路径设置接口
     * 如你已经在小程序内接入平台提供的确认收货组件，可以通过该接口设置发货消息及确认收货消息的跳转动作，用户点击发货消息时会直接进入你的小程序订单列表页面或详情页面进行确认收货，进一步优化用户体验。
     * @param $path
     * @return array|\EasyWeChat\Kernel\Support\Collection|object|\Psr\Http\Message\ResponseInterface|string
     * @throws ApiException
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function ShippingSetMsgJumpPath($path)
    {
        try {
            return $this->EasyMini->shipping->setMsgJumpPath($path);
        } catch (\Exception $e) {
            throw new ApiException($e->getMessage());
        }
    }

    /**
     * 查询小程序是否已开通发货信息管理服务
     * @return array|\EasyWeChat\Kernel\Support\Collection|object|\Psr\Http\Message\ResponseInterface|string
     * @throws ApiException
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function GetIsTradeManaged()
    {
        try {
            return $this->EasyMini->shipping->isTradeManaged();
        } catch (\Exception $e) {
            throw new ApiException($e->getMessage());
        }
    }

    /**
     * 查询小程序是否已完成交易结算管理确认
     * @return array|\EasyWeChat\Kernel\Support\Collection|object|\Psr\Http\Message\ResponseInterface|string
     * @throws ApiException
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function GetIsTradeCompleted()
    {
        try {
            return $this->EasyMini->shipping->isTradeCompleted();
        } catch (\Exception $e) {
            throw new ApiException($e->getMessage());
        }
    }

    /**
     * 确认收货提醒
     * @param $orderSn
     * @param $received_time
     * @return array|\EasyWeChat\Kernel\Support\Collection|object|\Psr\Http\Message\ResponseInterface|string
     * @throws ApiException
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function ShippingNotifyConfirmReceive($orderSn, $received_time)
    {
        try {
            $data = [
                'transaction_id' => $orderSn,
                'received_time' => $received_time,
            ];
            return $this->EasyMini->shipping->notifyConfirmReceive($data);
        } catch (\Exception $e) {
            throw new ApiException($e->getMessage());
        }
    }

    /**
     * 查询订单发货状态
     * @param $orderSn
     * @return array|\EasyWeChat\Kernel\Support\Collection|object|\Psr\Http\Message\ResponseInterface|string
     * @throws ApiException
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function ShippingGetOrder($orderSn)
    {
        try {
            return $this->EasyMini->shipping->getOrder(['transaction_id' => $orderSn]);
        } catch (\Exception $e) {
            throw new ApiException($e->getMessage());
        }
    }

    /**
     * 获取微信支付实例
     * @return \EasyWeChat\Payment\Application
     */
    public function GetPayMent()
    {
        return $this->EasyPay;
    }

    /**
     * 检查订单付款状态
     * @param $OrderId
     * @return array|\EasyWeChat\Kernel\Support\Collection|object|\Psr\Http\Message\ResponseInterface|string
     * @throws \EasyWeChat\Kernel\Exceptions\InvalidArgumentException
     * @throws \EasyWeChat\Kernel\Exceptions\InvalidConfigException
     */
    public function GetOrderStatus($OrderId)
    {
        $res = $this->EasyPay->order->queryByOutTradeNumber($OrderId);
        return $res;
    }


}