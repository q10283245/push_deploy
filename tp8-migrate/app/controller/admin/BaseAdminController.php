<?php

namespace app\controller\admin;

use app\common\exception\ApiException;
use app\model\BaseModel;
use app\model\system\SystemOperateLogModel;
use app\Request;
use Exception;
use think\exception\ValidateException;
use think\facade\Db;
use think\facade\Validate;

/**
 * 后台控制器基类
 */
class BaseAdminController
{
    /**
     * 当前登陆用户ID
     * @var
     */
    protected $request;
    //options选项配置
    protected $optionsConfig = [
        'name' => 'label',
        'id' => 'value',
    ];
    //自定义查询条件
    protected $directive = [];

    protected $service;
    protected BaseModel $model;
    //是否是编辑
    protected bool $isEdit = false;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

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
                    Db::startTrans();

                    // ==================== 【新增】初始化数据 ====================
                    $data = $this->request->post();
                    $id = intval($data['id'] ?? 0);
                    $this->isEdit = $id > 0;
                    // ========================================================

                    if ($this->isEdit) {
                        // 编辑
                        $Info = $this->model->lock(true)->find($id);
                        if (!$Info) throw new ApiException("记录不存在");

                        // ==================== 【新增】保存编辑前旧数据 ====================
                        $oldData = $Info->toArray();
                        // ===========================================================
                    } else {
                        // 新增
                        // ==================== 【修改】原来是 new $this->model，改为 newInstance 更稳 ====================
                        $Info = $this->model->newInstance();
                        // =====================================================================================
                        $oldData = [];
                    }

                    if (method_exists($this, 'beforeSave')) {
                        $data = $this->beforeSave($data, $Info);
                    }

                    $res = $Info->save($data);
                    if (!$res) throw new ApiException("操作失败");

                    if (method_exists($this, 'afterSave')) {
                        $this->afterSave($Info);
                    }

                    // ==================== 【新增】获取保存后最新数据 ====================
                    // fresh() 有些项目里可能拿不到最新模型，这里做个兜底
                    $newData = $this->model->find($Info->id)->toArray();
                    // ===============================================================

                    // ==================== 【新增】生成差异数据 ====================
                    $diffData = $this->makeDiff($oldData, $newData);
                    // ===========================================================

                    // ==================== 【新增】自动写审计日志 ====================
                    $this->writeOperateLog(
                        $this->isEdit ? 'update' : 'create',
                        $Info->getTable(),
                        (int)$Info->id,
                        $oldData,
                        $newData,
                        $diffData
                    );
                    // ===========================================================

                    Db::commit();
                    break;

                case 'del':
                    Db::startTrans();

                    $id = $this->request->param('id', 0, 'intval');
                    if (!$id) throw new ApiException("参数错误");

                    // ==================== 【新增】删除前先查出原数据，用于日志审计 ====================
                    $Info = $this->model->find($id);
                    if (!$Info) throw new ApiException("记录不存在");
                    $oldData = $Info->toArray();
                    // ========================================================================

                    // ==================== 【修改】删除改为基于模型实例，方便拿表名和主键 ====================
                    $res = $Info->delete();
                    // =========================================================================
                    if (!$res) throw new ApiException("删除失败");

                    // ==================== 【新增】删除日志 ====================
                    $this->writeOperateLog(
                        'delete',
                        $Info->getTable(),
                        (int)$id,
                        $oldData,
                        [],
                        []
                    );
                    // ======================================================

                    Db::commit();
                    break;

                default:
                    throw new ApiException("非法请求");
            }

            $responsePayload = $res;
            if (property_exists($this, 'saveResponsePayload') && $this->saveResponsePayload !== null) {
                $responsePayload = $this->saveResponsePayload;
            }

            return $this->success($responsePayload);
        } catch (Exception $e) {
            Db::rollback();
            return $this->error($e);
        }
    }

    /**
     * 必填字段校验
     * @param array $data //数据源
     * @param array $rules // 规则 数组形式 key=>中文名
     * @return void
     * @throws ApiException
     */
    protected function requireFields(array $data, array $rules): void
    {
        foreach ($rules as $field => $label) {
            if (!isset($data[$field]) || $data[$field] === '' || $data[$field] === null) {
                throw new ApiException($label . '不可为空');
            }
        }
    }

    /**
     * 变更数据对比
     * @param array $old
     * @param array $new
     * @return array
     */
    protected function makeDiff(array $old, array $new): array
    {
        $diff = [];

        foreach ($new as $key => $value) {
            $oldValue = $old[$key] ?? null;

            if ($oldValue != $value) {
                $diff[$key] = [
                    'old' => $oldValue,
                    'new' => $value
                ];
            }
        }

        return $diff;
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
        $hidden = $directive['hidden'] ?? [];
        $order = $directive['order'] ?? '';
        $group = $directive['group'] ?? '';

        // ==== 自动构造 where 条件 ====
        $params = $this->request->param();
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
//            $url = 'https://qyapi.weixin.qq.com/cgi-bin/webhook/send?key=' . config('site.notice.enterpriseWechat');
//            Http::post($url, $data);
            //pushDeer消息通知
            $PushDeerUrl = "https://api2.pushdeer.com/message/push";
            $PushDeerData = [
                'pushkey' => config('site.notice.pushDeer'),
                "type" => "text",
                "text" => config('site.title') . "错误通知",
                "desp" => $data['text']['content'],
            ];
//            http::post($PushDeerUrl, $PushDeerData);

        }
        return json()->data($result);
    }

    /**
     * 获取当前后台用户ID（JWT 中间件写入）
     */
    protected function getAdminId(): int
    {
        return (int)($this->request->middleware('uid') ?: 0);
    }

    /**
     * 写操作日志（带请求上下文）
     */
    protected function writeOperateLog(string $action, string $table, ?int $recordId, array $old = [], array $new = [], array $diff = []): void
    {
        $payload = (array)($this->request->middleware('info') ?: []);
        $params = $this->sanitizeOperateParams((array)$this->request->param());

        $log = [
            'admin_id' => $this->getAdminId(),
            'action' => $action,
            'table_name' => $table,
            'record_id' => $recordId,
            'type' => 1,

            // 请求上下文
            'url' => (string)$this->request->domain() . '/' . ltrim((string)$this->request->pathinfo(), '/'),
            'method' => (string)$this->request->method(),
            'ip' => (string)$this->request->ip(),
            'agent' => (string)$this->request->header('user-agent'),
            'params' => json_encode($params, JSON_UNESCAPED_UNICODE),

            // JWT信息（可选）
            'platform' => (string)($payload['platform'] ?? ''),
            'create_time' => time(),

            // 数据快照
            'old_data' => $old ? json_encode($old, JSON_UNESCAPED_UNICODE) : null,
            'new_data' => $new ? json_encode($new, JSON_UNESCAPED_UNICODE) : null,
            'diff_data' => $diff ? json_encode($diff, JSON_UNESCAPED_UNICODE) : null,
        ];
        SystemOperateLogModel::create($log);
    }

    /**
     * 审计参数脱敏
     * @param array $params
     * @return array
     */
    protected function sanitizeOperateParams(array $params): array
    {
        $sensitiveKeys = [
            'password',
            'pwd',
            'pass',
            'token',
            'authorization',
            'auth',
            'secret',
            'sign',
            'signkey',
            'id_card_no',
            'idcard',
            'bank_account',
            'bank_no',
            'card_no',
            'card_number',
            'voucher_no',
            'voucher_img',
            'img',
            'images',
            'pay_no',
        ];

        $result = [];
        foreach ($params as $key => $value) {
            $normalizedKey = strtolower((string)$key);
            $shouldMask = false;

            foreach ($sensitiveKeys as $sensitiveKey) {
                if (strpos($normalizedKey, $sensitiveKey) !== false) {
                    $shouldMask = true;
                    break;
                }
            }

            if ($shouldMask) {
                $result[$key] = $this->maskOperateValue($value);
                continue;
            }

            if (is_array($value)) {
                $result[$key] = $this->sanitizeOperateParams($value);
                continue;
            }

            $result[$key] = $value;
        }

        return $result;
    }

    /**
     * 审计字段脱敏展示
     * @param mixed $value
     * @return mixed
     */
    protected function maskOperateValue($value)
    {
        if (is_array($value)) {
            return '[MASKED_ARRAY]';
        }

        if ($value === null || $value === '') {
            return '[MASKED]';
        }

        return '[MASKED]';
    }
}
