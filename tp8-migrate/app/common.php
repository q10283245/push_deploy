<?php
// 应用公共文件
use app\model\system\SystemCityModel;
use app\model\system\SystemRoleModel;

/**
 * 获取下级城市
 * @param $code
 * @return array
 */
function GetCityNextList($code)
{
    static $nextList = [];
    $arr = SystemCityModel::whereIn('pid', $code)->column('id');
    if (!$arr) {
        sort($arr);
        return $arr;
    }
    $nextList = array_merge($arr, $nextList);
    return GetCityNextList($arr);
}


/**
 * 获取下级角色ID（含所有子孙）
 * @param int|array $roleIds 单个角色ID或多个角色ID
 * @return array 子孙角色ID（升序、去重）
 */
function get_child_role_id($roleIds): array
{
    // 统一输入为数组
    if (!is_array($roleIds)) {
        $roleIds = [$roleIds];
    }

    // 过滤非法值 + 转 int + 去重
    $queue = array_values(array_unique(array_filter(array_map('intval', $roleIds), fn($x) => $x > 0)));
    if (empty($queue)) return [];

    $result = [];
    $visited = []; // 防环

    while (!empty($queue)) {
        // 防环：去掉已处理过的 pid
        $queue = array_values(array_filter($queue, function ($id) use (&$visited) {
            if (isset($visited[$id])) return false;
            $visited[$id] = true;
            return true;
        }));

        if (empty($queue)) break;

        // 查这一批 pid 的直接子角色
        $children = SystemRoleModel::whereIn('pid', $queue)->column('id');
        $children = array_values(array_unique(array_filter(array_map('intval', (array)$children), fn($x) => $x > 0)));

        if (empty($children)) break;

        // 合并到结果（去重）
        $result = array_values(array_unique(array_merge($result, $children)));

        // 下一轮继续找孙子
        $queue = $children;
    }

    sort($result);
    return $result;
}

// 格式化菜单
function format_menu($list)
{
    $menuList = [];
    $buttonList = [];
    $methodList = [];
    foreach ($list as $item) {
        $item = json_decode(json_encode($item), true);
        if ($item['type'] == 1) {
            // 获取菜单权限
            array_push($menuList, $item);
        } else if ($item['type'] == 2) {
            // 获取按钮权限
            array_push($buttonList, $item['name']);
            array_push($menuList, $item);
        } else if ($item['type'] == 3) {
            // 获取访问权限
            array_push($methodList, $item['component']);
        }
    }
    $formatMenuList = [];
    foreach ($menuList as $item) {
        $data = ['path' => $item['path'], 'name' => $item['name'], 'id' => $item['id'], 'pid' => $item['pid'], 'component' => $item['component'], 'meta' => ['title' => $item['title'], 'hideInBread' => $item['is_hide_bread'] == 1, 'icon' => $item['icon'], 'href' => $item['href'], "hideInMenu" => $item['is_hide_menu'] == 1, "notCache" => $item['is_cache'] == 1,]];
        array_push($formatMenuList, $data);
    }
    $tree = list_to_tree($formatMenuList, 'id', 'pid', 'children');
    return ["tree" => $tree, 'button' => $buttonList];
}

/**
 * 转树结构
 * @param $list
 * @param string $pk
 * @param string $pid
 * @param string $child
 * @param int $root
 * @return array
 */
function list_to_tree($list, $pk = 'id', $pid = 'pid', $child = '_child', $root = 0)
{
    // 创建Tree
    $tree = array();
    if (is_array($list)) {
        // 创建基于主键的数组引用
        $refer = array();
        foreach ($list as $key => $value) {
            $id = $value[$pk];
            $refer[$id] =& $list[$key];
        }
        foreach ($list as $key => $data) {
            // 判断是否存在parent
            $parentId = $data[$pid];
            if ($root == $parentId) {
                $tree[] =& $list[$key];
            } else {
                if (isset($refer[$parentId])) {
                    $parent =& $refer[$parentId];
                    $parent[$child][] =& $list[$key];
                } else {
                    $tree[] =& $list[$key];
                }
            }
        }
    }
    return $tree;
}

/**
 * @notes 截取某字符字符串
 * @param $str
 * @param string $symbol
 * @return string
 * @author 段誉
 * @date 2021/12/28 18:24
 */
function substr_symbol_behind($str, $symbol = '.'): string
{
    $result = strripos($str, $symbol);
    if ($result === false) {
        return $str;
    }
    return substr($str, $result + 1);
}

function curl_post($url, $param, $post_file = false)
{
    $curl = curl_init();
    if (stripos($url, "https://") !== false) {
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($curl, CURLOPT_SSLVERSION, 1);
    }
    if (is_string($param) || $post_file) {
        $post_param = $param;
    } else {
        $param_array = [];
        foreach ($param as $key => $val) {
            $param_array[] = $key . "=" . urlencode($val);
        }
        $post_param = join("&", $param_array);
    }
    curl_setopt($curl, CURLOPT_URL, $url);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($curl, CURLOPT_POST, true);
    curl_setopt($curl, CURLOPT_POSTFIELDS, $post_param);
    $content = curl_exec($curl);
    $status = curl_getinfo($curl);
    curl_close($curl);
    if (intval($status["http_code"]) == 200) {
        return $content;
    } else {
        return false;
    }
}