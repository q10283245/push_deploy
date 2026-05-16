<?php

namespace app\model;

use app\common\exception\ApiException;
use think\facade\Db;
use think\Model;

class BaseModel extends Model
{
    /**
     * 根据主键执行更新
     * @param array $data 更新内容
     * @param string $key 主键值
     * @return Model|null
     */
    public function UpdateByKey(array $data, string $key)
    {
        $Model = $this->getModel();
        $PK = $this->getPk();
        return $Model::update($data, [$PK => $key]);
    }


    /**
     * 递归查询父子级列表（无数据污染，支持层级控制，兼容单个/多个ID输入）
     * @param array|int|string $value 当前要查询的父级ID（单个：数字/字符串；多个：数组）
     * @param string $key 要查询的字段（主键字段，如id）
     * @param string $parentKey 父级关联字段（如parent_id）
     * @param int $maxLevel 最大递归层级（0表示不限制层级，默认20层避免无限递归）
     * @param int $currentLevel 当前递归层级（内部传递，外部调用无需传入）
     * @param array $currentList 当前已查询到的列表（内部传递，外部调用无需传入）
     * @return array  最终合并的父子级ID列表
     */
    public static function RecursionList(
        $value,
        $key = 'id',
        $parentKey = 'pid',
        $maxLevel = 20,
        $currentLevel = 0,
        $currentList = []
    )
    {
        // 新增：兼容单个ID输入，统一转换为数组格式（核心优化点）
        // 处理逻辑：非数组类型（数字/字符串）转换为包含该值的一维数组
        if (!is_array($value)) {
            // 额外：过滤空字符串、null等无效单个值
            if (empty($value) && $value !== 0 && $value !== '0') {
                return $currentList;
            }
            $value = [$value]; // 单个ID转为数组，后续逻辑无需修改
        }

        // 1. 前置校验：避免无效查询（此时$value已确保是数组）
        if (empty($value)) {
            return $currentList;
        }
        if ($maxLevel > 0 && $currentLevel >= $maxLevel) {
            return $currentList;
        }

        // 2. 获取模型并查询当前父级对应的子级数据
        $Model = self::getModel();
        // 查询符合条件的子级主键集合，去重并返回数组
        $arr = $Model::whereIn($parentKey, $value)->distinct()->column($key);

        // 3. 数据处理：过滤空值，排序（按需保留）
        $arr = array_filter($arr); // 过滤可能的null或空字符串
        sort($arr); // 排序，保持结果有序（与你原始代码的sort对应）

        // 4. 合并当前查询结果到总列表（新查询的子级合并到前面，保持原始逻辑）
        $currentList = array_merge($arr, $currentList);

        // 5. 递归终止条件：无子级数据，直接返回当前列表
        if (empty($arr)) {
            return $currentList;
        }

        // 6. 递归调用：传递完整参数，更新当前层级（+1）
        return self::RecursionList(
            $arr,
            $key,
            $parentKey,
            $maxLevel,
            $currentLevel + 1, // 当前层级自增，传递给下一层递归
            $currentList       // 传递已合并的列表，避免静态变量污染
        );
    }


    /**
     * 更新或新增数据
     * 根据条件如果存在使用data更新如果不存在合并数据和条件新增
     * @param $where //条件
     * @param $data //数据
     * @param bool $lock //行锁
     * @return array|false|mixed|Model|self|null
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public static function updateOrCreate($where, $data = [], bool $lock = false)
    {
        $Model = new static();
        $Info = (clone $Model)->where($where)->lock($lock)->find();

        if ($Info && $Info->exists) {
            // 已存在
            $Info->save($data);
            $Info->was_created = false;
        } else {
            // 不存在
            $Info = new static();
            $Info->save(array_merge($where, $data));
            $Info->was_created = true;
        }

        return $Info;
    }


    /**
     * 自动新增货更新数据
     * 根据提供的唯一标识查询数据是否存在如果存在更新不存在则新增
     * 更新方式为根据主键索引更新 默认为id
     * @param $data
     * @param $key //唯一标识
     * @param $index //主键索引 默认为id
     * AutoCU
     * @return bool|Model|null
     * @author wanfeng
     */
    public function AutoCU($data, $key, $index = 'id')
    {
        Db::StartTrans();
        try {
            $Model = $this->getModel();
            $where = [];
            if (is_array($key)) {
                foreach ($key as $v) {
                    $where[$v] = $data[$v];
                }
            } else {
                $where = [$key => $data[$key]];
            }
            $res = $this->get($where, $index);
            if ($res) {
                $result = $this->UpdateByKey($data, $res[$index]);
            } else {
                $result = $Model->save($data);
            }
            Db::commit();
            return $result;
        } catch (\Exception $e) {
            Db::rollback();
            return false;
        }
    }

    /**
     * 新增一条数据
     * @param array $data
     * @return Model|null
     */
    public static function Add(array $data)
    {
        $Model = self::getModel();
        $res = $Model->save($data);
        if ($res) return $Model;
        throw new ApiException("保存失败");
    }

    /**
     * 删除数据
     * @param $where
     * @return bool
     */
    public static function DelData($where)
    {
        $Model = self::getModel();
        $NewWhere = $where;
        if (!is_array($where)) $NewWhere = [$Model->getPk(), $where];
        $Model::destroy(function ($query) use ($NewWhere) {
            $query->where($NewWhere);
        });
        var_dump($Model::getLastSql());
    }

    /**
     * 查询一条数据如果不存在则抛出异常
     * @param $where //条件数组或主键id
     * @param $msg //抛出的异常信息
     * @param $lock //是否行锁
     * @return array|mixed|Model
     * @throws ApiException
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public static function FindTips($where, $msg, $lock = false)
    {
        $Model = self::getModel();
        if (is_array($where)) {
            $Model = $Model->where($where);
        } else {
            $Model = $Model->where($Model->getPk(), $where);
        }
        $Info = $Model->lock($lock)->find();
        if (!$Info) throw new ApiException($msg);
        return $Info;
    }

    /**
     * 模型计算更新指定值
     * @param $where //条件数组或主键索引
     * @param $field //字段名
     * @param $amount //要计算的数字
     * @param $type //计算类型 分为 + - * / 默认为+
     * //type的计算逻辑都是拿数据表里面的字段值 运算符 $amount值
     * @param $scale //精度  默认2位小数
     * @return Model|null
     */
    public function Calc($where, $field, $amount, $type = '+', $scale = 2)
    {
        $Model = $this->getModel();
        $pk = $this->getPk();
        if (is_array($where)) {
            $Model = $Model->where($where);
        } else {
            $Model = $Model->where($pk, $where);
        }
        $value = $Model->value($field, 0);
        switch ($type) {
            case '+':
                $NewAmount = bcadd($value, $amount, $scale);
                break;
            case '-':
                $NewAmount = bcsub($value, $amount, $scale);
                break;
            case '*':
                $NewAmount = bcmul($value, $amount, $scale);
                break;
            case '/':
                $NewAmount = bcdiv($value, $amount, $scale);
                break;
        }
        return (clone $Model)->update([$field => $NewAmount]);
    }

    /**
     * 通用查询列表（Clean版）
     * 支持：单表 / 联表 / 自动分页 / 分组 / 统一输出
     *
     * @param array $where 查询条件
     * @param array $expand 附加配置：
     * [
     *     'page'   => 1,                         // 页码（可选，自动从 request 获取）
     *     'limit'  => 20,                        // 每页条数（可选，自动从 request 获取）
     *     'field'  => 't.*,u.nickname',          // 查询字段
     *     'with'   => [],                        // 关联模型
     *     'hidden' => [],                        // 隐藏字段
     *     'order'  => 't.id desc',               // 排序
     *     'group'  => '',                        // 分组字段
     *     'join'   => [['tp_user u','u.id=t.uid','LEFT']], // 链表
     *     'alias'  => 't',                       // 主表别名
     * ]
     * @return array ['total'=>x,'list'=>[]]
     *
     */
    public function getList(array $where = [], array $expand = []): array
    {
        // ====== 自动获取分页参数 ======
        $page = isset($expand['page']) ? (int)$expand['page'] : (int)request()->param('page', 0);
        $limit = isset($expand['limit']) ? (int)$expand['limit'] : (int)request()->param('limit', 0);

        // ====== 提取其他参数 ======
        $field = $expand['field'] ?? '*';
        $with = $expand['with'] ?? [];
        $hidden = $expand['hidden'] ?? [];
        $order = $expand['order'] ?? '';
        $group = $expand['group'] ?? '';
        $join = $expand['join'] ?? [];
        $alias = $expand['alias'] ?? null;

        // ====== 初始化模型 ======
        $model = $this->getModel();
        $pk = $model->getPk();
        if (empty($order)) $order = "{$pk} desc";

        $query = $model;

        // ====== 设置别名 ======
        if ($alias || $join) {
            $query = $query->alias($alias ?: 't');
        }

        // ====== 处理联表 ======
        foreach ($join as $j) {
            if (is_array($j) && count($j) >= 2) {
                [$table, $on, $type] = array_pad(array_values($j), 3, 'LEFT');
                $query->join($table, $on, strtoupper($type));
            } elseif (is_string($j)) {
                $query->join($j);
            }
        }

        // ====== where 条件 ======
        $query = $this->buildWhereConditions($where);

        // ====== 字段 / 排序 / 分组 / 关联 ======
        $query->field($field)
            ->with($with)
            ->hidden($hidden)
            ->orderRaw($order);

        if (!empty($group)) {
            $query->group($group);
        }

        // ====== 是否分页（自然逻辑） ======
        $isGroup = !empty($group);
        $paginate = ($page > 0 && $limit > 0);

        // ====== 执行查询 ======
        if ($paginate) {
            $res = $query->paginate([
                'list_rows' => max(1, $limit),
                'page' => max(1, $page),
                'simple' => $isGroup, // group 模式禁用 count
            ])->toArray();

            return [
                'total' => $res['total'] ?? 0,
                'list' => $res['data'] ?? [],
            ];
        } else {
            $list = $query->select()->toArray();
            return [
                'total' => count($list),
                'list' => $list,
            ];
        }
    }

    /**
     * 查询数据列表
     * @param array $where //查询条件 二维数组[key,field,value] field省略的情况下默认为 =
     * @param number $page //页码 默认0 不分页
     * @param number $limit //条数
     * @param string $field //筛选字段
     * @param array $with //关联模型
     * @return array [total,list]
     */
    public function getList_back(array $where = [], $page = 0, $limit = 0, $expand = [])
    {
        $field = $expand['field'] ?? '*';
        $with = $expand['with'] ?? [];
        $hidden = $expand['hidden'] ?? [];
        $order = $expand['order'] ?? '';
        $group = $expand['group'] ?? '';

        $key = (clone $this->getModel())->getPk();
        if (empty($order)) $order = "{$key} desc";
        $queryBuilder = $this->buildWhereConditions($where);

        if ($page > 0 && $limit > 0) {
            $list = $queryBuilder->field($field)->hidden($hidden)->orderRaw($order)->with($with)->paginate(['list_rows' => $limit, 'page' => $page])->toArray();
        } else {
            $list = $queryBuilder->field($field)->hidden($hidden)->orderRaw($order)->with($with)->group($group)->select()->toArray();
        }
        return $list;
    }

    /**
     * 查询条件重构
     */
    public function buildWhereConditions($conditions)
    {
        return $this->getModel()->where(function ($query) use ($conditions) {
            if (count($conditions) <= 0) return $query;
            foreach ($conditions as $condition) {
                if (count($condition) == 3) {
                    [$field, $operator, $value] = $condition;
                } else {
                    $operator = '=';
                    [$field, $value] = $condition;
                }
                if ($value !== '' && $value !== null) {
                    switch ($operator) {
                        case 'like':
                            $query->where($field, 'like', $value);
                            break;
                        case 'between':
                            $query->whereBetween($field, $value);
                            break;
                        case 'in':
                            $query->whereIn($field, $value);
                            break;
                        case '=':
                            $query->where($field, '=', $value);
                            break;
                        case 'notnull':
                            $query->whereNotNull($field);
                            break;
                        case 'null':
                            $query->whereNull($field);
                            break;
                        case 'noIn':
                            $query->wherenotIn($field, $value);
                            break;
                        // 不存在上面特殊声明的查询类型
                        // 默认使用传递的参数
                        default:
                            $query->where($field, $operator, $value);
                            break;
                    }
                }
            }
        });
    }

}