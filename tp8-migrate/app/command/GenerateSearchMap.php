<?php

namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\App;
use think\facade\Db;

class GenerateSearchMap extends Command
{
    /**
     * 默认生成规则
     */
    const FIELD_AUTO_MAP_RULES = [
        '%like%' => ['name', 'time', 'title', 'nickname', 'username'],
        'between' => ['date', 'create_time', 'cancel_time', 'update_time'],
//        '=' => ['status', 'type', 'uid', 'id'],
    ];

    protected function configure()
    {
        $this->setName('generate:searchmap')
            ->addArgument('model', null, '模型名称（例如 User 或 admin/User）')
            ->setDescription('根据数据库字段自动生成模型 DEFAULT_SEARCH_MAP 配置');
    }

    protected function execute(Input $input, Output $output)
    {
        $modelArg = $input->getArgument('model');
        $modelName = str_replace('/', '\\', $modelArg);
        $fullClass = 'app\\model\\' . $modelName;

        // 检查类是否存在
        if (!class_exists($fullClass)) {
            $output->error("模型类 {$fullClass} 不存在。");
            return;
        }

        $model = new $fullClass;
        $table = $model->getTable();

        try {
            $columns = Db::name($table)->getTableFields($table);
        } catch (\Throwable $e) {
            $output->error("无法获取数据表字段：{$e->getMessage()}");
            return;
        }

        $searchMap = [
//            '=' => [],
//            '%like%' => [],
//            'between' => []
        ];
        $Keys = array_keys(self::FIELD_AUTO_MAP_RULES);
        foreach ($columns as $field => $info) {
            $lower = strtolower($info);
            foreach ($Keys as $key) {
                if (in_array($lower, self::FIELD_AUTO_MAP_RULES[$key])) {
                    $searchMap[$key][] = $info;
                }
            }
        }

        // 去除空的
        $searchMap = array_filter($searchMap);

        $insertCode = "    public const DEFAULT_SEARCH_MAP = " . var_export($searchMap, true) . ";\n";

        // 获取模型文件路径
        $filePath = App::getAppPath() . 'model/' . str_replace('\\', '/', $modelName) . '.php';

        if (!is_file($filePath)) {
            $output->error("找不到模型文件：{$filePath}");
            return;
        }

        $content = file_get_contents($filePath);

        if (str_contains($content, 'DEFAULT_SEARCH_MAP')) {
            $output->warning("模型文件中已存在 DEFAULT_SEARCH_MAP，跳过写入。");
            return;
        }

        // 写入常量到类中
        $content = preg_replace(
            '/(class\s+\w+\s+extends\s+[^\s]+\s*\{)/',
            "\$1\n\n$insertCode",
            $content
        );

        file_put_contents($filePath, $content);

        $output->info("DEFAULT_SEARCH_MAP 已成功写入模型文件：{$filePath}");
    }
}
