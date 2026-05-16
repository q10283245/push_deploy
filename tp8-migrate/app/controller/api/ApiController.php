<?php

namespace app\controller\api;

use app\common\exception\ApiException;
use app\model\BaseModel;
use app\Request;
use think\exception\ValidateException;
use think\facade\Validate;
use yzh52521\EasyHttp\Http;

/**
 * 前端api控制器基类
 */
class ApiController
{
    /**
     * 当前登陆用户ID
     * @var
     */
    protected $request;
    protected $page;
    protected $limit;
    protected $service;
    protected BaseModel $model;

    public function __construct(Request $request)
    {
        $this->request = $request;
        $this->page = $request->param('page');
        $this->limit = $request->param('limit');
    }

    /**
     * 动态处理增删改查方法
     * 当子控制器没有实现对应方法时，会调用这里
     */
    public function __call($method, $args)
    {
        try {
            switch ($method) {
                case 'index':
                case 'list':
                    // 获取列表
                    $res = $this->searchPage(get_class($this->model), $this->directive);
                    break;
                case 'options':
                    // 获取选项
                    $res = $this->model->field($this->optionsConfig)->select()->toArray();
                    break;
                case 'read':
                    // 获取单条数据
                    $id = $this->request->param('id', 0, 'intval');
                    if (!$id) throw new ApiException("参数错误");
                    $res = $this->model->find($id);
                    if (!$res) throw new ApiException("查询失败");
                    break;
                case 'save':
                    // 保存或更新数据
                    $data = $this->request->post();
                    $id = $data['id'] ?? 0;
                    if ($id) {
                        // 编辑
                        $Info = $this->model->find($id);
                        if (!$Info) throw new ApiException("记录不存在");
                    } else {
                        // 新增
                        $Info = new $this->model;
                    }
                    if (method_exists($this, 'beforeSave')) {
                        $data = $this->beforeSave($data);
                    }
                    $res = $Info->save($data);
                    if (method_exists($this, 'afterSave')) {
                        $this->afterSave($Info);
                    }
                    if (!$res) throw new ApiException("操作失败");
                    break;
                case 'del':
                    // 删除数据
                    $id = $this->request->param('id', $args, 'intval');
                    if (!$id) throw new ApiException("参数错误");
                    $res = $this->model->destroy($id);
                    if (!$res) throw new ApiException("删除失败");
                    break;
                default:
                    throw new ApiException("非法请求");
            }
            return $this->success($res);
        } catch (Exception $e) {
            return $this->error($e); // 只返回错误信息
        }
    }

    /**
     * 通用分页搜索（加强版）
     * 支持 spec 快捷搜索、自定义 where、关联模型、join、多表、分组、排序等
     *
     * @param string $modelClass 模型类名
     * @param array $directive 查询指令参数
     * [
     *     'spec'   => ['nickname' => 'like', 'phone' => '='], // 快捷搜索字段（自动从 request 取值）
     *     'where'  => [['status', '=', 1]],                   // 自定义条件
     *     'join'   => [['tp_user u', 'u.id = m.uid', 'LEFT']], // 链表查询
     *     'alias'  => 'm',                                   // 主表别名
     *     'field'  => 'm.*,u.nickname,u.phone',              // 字段筛选
     *     'with'   => ['relation'],                          // 模型关联
     *     'hider'  => ['password'],                          // 隐藏字段
     *     'order'  => 'm.id desc',                           // 排序
     *     'group'  => 'm.uid',                               // 分组
     * ]
     * @return array ['total'=>x,'list'=>[]]
     */
    protected function searchPage(string $modelClass, array $directive = []): array
    {
        // ==== 初始化模型 ====
        $model = new $modelClass;

        // ==== 拆解指令参数 ====
        $spec = $directive['spec'] ?? [];
        $where = $directive['where'] ?? [];
        $join = $directive['join'] ?? [];
        $alias = $directive['alias'] ?? null;
        $field = $directive['field'] ?? '*';
        $with = $directive['with'] ?? [];
        $hidden = $directive['hider'] ?? [];
        $order = $directive['order'] ?? '';
        $group = $directive['group'] ?? '';

        // ==== 自动构造 where 条件 ====
        $params = request()->param();
        foreach ($spec as $key => $op) {
            if (isset($params[$key]) && $params[$key] !== '') {
                switch (strtolower($op)) {
                    case 'like':
                        $where[] = [$key, 'like', "%{$params[$key]}%"];
                        break;
                    case 'between':
                        $range = is_array($params[$key])
                            ? $params[$key]
                            : explode(',', $params[$key]);
                        if (count($range) === 2) {
                            $where[] = [$key, 'between', $range];
                        }
                        break;
                    default:
                        $where[] = [$key, $op, $params[$key]];
                        break;
                }
            }
        }

        // ==== 统一构造 expand 参数 ====
        $expand = [
            'field' => $field,
            'with' => $with,
            'hidden' => $hidden,
            'order' => $order,
            'group' => $group,
            'join' => $join,
            'alias' => $alias,
        ];

        // ==== 调用核心 getList ====
        return $model->getList($where, $expand);
    }

    /**
     * 基类仿搜索器
     * @param string $modelClass
     * @param array $customSearchMap
     * @param $customOrder
     * @return array
     */
    protected function searchPage_back(
        string $modelClass,
        array  $WhereSpec = [],
        array  $With = [],
        array  $field = [],
        array  $hider = [],
               $customOrder = false,
               $group = false
    ): array
    {
        $model = new  $modelClass;
        //查询条件处理
        $params = $this->request->param();
        $WhereKeyS = array_keys($WhereSpec);
        $where = [];
        foreach ($WhereKeyS as $key) {
            if (isset($params[$key])) {
                $where[] = [$key, $WhereSpec[$key], $params[$key]];
            }
        }
// 分页逻辑
        $page = $this->request->param('page') ?? 0;
        $limit = $this->request->param('limit') ?? 0;
        return $model->getList($where, $page, $limit, $field, $With, $hider, $customOrder, $group);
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
        if ($exception && !$exception instanceof ApiException && !$exception instanceof ValidateException && config('site.notice.status')) {
            $log = [
                'code' => $exception->getCode(),
                'error' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace0' => $exception->getTrace()[0] ?? '',
                'trace1' => $exception->getTrace()[1] ?? '',
            ];
            $data = [
                'msgtype' => 'text',
                'text' => [
                    'content' => '错误：' . $exception->getMessage() . ',  
                    文件：' . $exception->getFile() . ':' . $exception->getLine()
                ]
            ];
            //企业微信群机器人通知
            $url = 'https://qyapi.weixin.qq.com/cgi-bin/webhook/send?key=' . config('site.notice.enterpriseWechat');
            Http::post($url, $data);
            //pushDeer消息通知
            $PushDeerUrl = "https://api2.pushdeer.com/message/push";
            $PushDeerData = [
                'pushkey' => config('site.notice.pushDeer'),
                "type" => "text",
                "text" => config('site.title') . "错误通知",
                "desp" => $data['text']['content'],
            ];
            http::post($PushDeerUrl, $PushDeerData);
        }
        return json()->data($result);
    }

}
