<?php

namespace app\command;

use think\console\Command;
use think\console\Input;
use think\console\input\Option;
use think\console\Output;
use think\facade\Db;
use think\helper\Str;

/**
 * CRUD 生成命令类
 *
 * 用于根据数据库表自动生成 Model、Controller、Service、API、Vue 等 CRUD 模板
 * 支持生成以下文件：
 * 1. Model: 数据模型
 * 2. Service: 业务逻辑层
 * 3. Controller: 后台控制器
 * 4. API Controller: 前端 API 控制器
 * 5. API: 前端 API 接口
 * 6. Vue: 前端页面
 * 7. 路由配置
 * 8. 菜单配置
 */
class GenerateCrud extends Command
{
    /**
     * @var Input
     */
    protected $input;

    /**
     * @var Output
     */
    protected $output;

    /**
     * 配置命令
     *
     * - table: 数据表名称（不带前缀）
     * - force: 强制覆盖已存在的文件
     * - skip-menu: 跳过菜单生成
     * - force-menu: 强制覆盖已存在的菜单
     * - parent-menu: 指定父级菜单ID
     * - menu-icon: 指定菜单图标
     * - menu-sort: 指定菜单排序
     * - skip-route: 跳过路由生成
     * - module: 业务模块名，用于分目录（如 system、order 等）
     * - no-search: 不在 Vue 中生成搜索区域
     * - no-columns: 不在 Vue 中生成表格字段
     */
    protected function configure()
    {
        $this->setName('gen:crud')
            ->addArgument('table', null, '数据表名称（不带前缀）')
            ->addOption('force', 'f', null, '如果文件已存在则强制覆盖')
            ->addOption('skip-menu', null, null, '跳过菜单生成')
            ->addOption('force-menu', null, null, '强制覆盖已存在的菜单')
            ->addOption('parent-menu', null, Option::VALUE_REQUIRED, '指定父级菜单ID，默认为0')
            ->addOption('menu-icon', null, Option::VALUE_REQUIRED, '指定菜单图标，默认为 el-icon-s-custom')
            ->addOption('menu-sort', null, Option::VALUE_REQUIRED, '指定菜单排序，默认为100')
            ->addOption('skip-route', null, null, '跳过路由生成')
            ->addOption('module', null, Option::VALUE_REQUIRED, '业务模块名，如 system、order 等')
            ->addOption('no-search', null, null, '不生成 Vue 搜索区域')
            ->addOption('no-columns', null, null, '不生成 Vue 表格字段')
            ->setDescription('根据数据库表自动生成 Model、Controller、Service、API、Vue 等 CRUD 模板');
    }

    /**
     * 执行命令
     *
     * @param Input $input
     * @param Output $output
     * @return int
     */
    public function execute(Input $input, Output $output)
    {
        $this->input = $input;
        $this->output = $output;

        $table = $input->getArgument('table');
        $force = $input->getOption('force');

        if (!$table) {
            $output->error('请提供表名，例如：php think gen:crud user');
            return 1;
        }

        // 获取表结构
        $tableInfo = $this->getTableColumns($table);
        if (empty($tableInfo['columns'])) {
            $output->error("表 {$table} 不存在或没有字段（请传不带前缀的表名，例如 user，而不是 tp_user）");
            return 1;
        }

        // 构建模型名称（StudlyCase，如 ClientStore）
        $modelName = $this->buildModelName($table);

        // 根据表名构建子路径，例如 user_profile => user
        $subPath = $this->buildModelPath($table);

        // 业务模块名（命令行传入）例如 --module=system
        $module = $input->getOption('module') ?: '';

        /**
         * 最终 namespace 规则：
         * - 不传 module：   使用 subPath（兼容旧逻辑）
         * - 传 module：     module/subPath
         *
         * 例：
         *   表 user_profile, --module=system   => system/user
         *   表 user_profile, 不传 module      => user
         *   表 user,          --module=system => system
         */
        if ($module) {
            $namespace = strtolower(trim($module . ($subPath ? '/' . $subPath : ''), '/'));
        } else {
            $namespace = $subPath;
        }

        // 构建替换变量（内部会根据 namespace 算 modelPath/controllerPath）
        $replace = $this->buildReplace($table, $modelName, $namespace);

        /**
         * ===== Vue 相关可选项 =====
         * 是否生成“搜索区域”和“表格字段”
         *  - 可通过 --no-search / --no-columns 直接关闭
         *  - 默认会询问一次
         */
        // 搜索区域
        $generateSearch = true;
        if ($input->getOption('no-search')) {
            $generateSearch = false;
        } else {
            $generateSearch = $this->confirm('是否在 Vue 中生成搜索区域？', false);
        }
        if (!$generateSearch) {
            $replace['{{searchFormFields}}'] = '';
            $replace['{{searchFormReset}}'] = '';
            $replace['{{searchFormItems}}'] = '';
        }

        // 表格字段
        $generateColumns = true;
        if ($input->getOption('no-columns')) {
            $generateColumns = false;
        } else {
            $generateColumns = $this->confirm('是否在 Vue 中生成表格字段？', false);
        }
        if (!$generateColumns) {
            $replace['{{tableColumns}}'] = '';
        }

        // 用于拼接文件目录前缀，例如 system/user/
        $dirPrefix = $namespace ? trim($namespace, '/') . '/' : '';

        // 文件覆盖确认模式
        $overwriteMode = 'none';
        if (!$force) {
            $choices = ['全部覆盖', '部分覆盖', '全部不覆盖'];
            $choiceValue = $output->choice(
                $input,
                '请选择文件覆盖模式',
                $choices,
                '全部不覆盖'
            );
            $overwriteMode = $choices[array_search($choiceValue, $choices, true)];
        } else {
            $overwriteMode = '全部覆盖';
        }

        // ---------- 菜单生成 ----------
        if (!$input->getOption('skip-menu')) {
            if ($this->confirm('是否生成菜单？', true)) {
                $this->handleMenuGeneration($input, $output, $table, $modelName, $namespace);
            }
        }

        // ---------- 路由生成 ----------
        if (!$input->getOption('skip-route')) {
            if ($this->confirm('是否生成路由？', true)) {
                $this->handleRouteGeneration($input, $output, $table, $modelName, $namespace);
            }
        }

        // ---------- 生成 Model ----------
        $modelFile = app_path() . "model/{$dirPrefix}{$modelName}Model.php";
        if (!$this->handleOneFile($modelFile, 'model.stub', $replace, $overwriteMode, 'Model')) {
            return 1;
        }

        // ---------- 生成 Service ----------
        $serviceFile = app_path() . "service/{$dirPrefix}{$modelName}Service.php";
        if (!$this->handleOneFile($serviceFile, 'service.stub', $replace, $overwriteMode, 'Service')) {
            return 1;
        }

        // ---------- 生成 后台 Controller ----------
        $controllerFile = app_path() . "controller/admin/{$dirPrefix}{$modelName}Controller.php";
        if (!$this->handleOneFile($controllerFile, 'controller.stub', $replace, $overwriteMode, 'Controller')) {
            return 1;
        }

        // ---------- 生成 前端 API ----------
        // 现在生成在 src/api/{dirPrefix}{camelModelName}.js
        // 比如：src/api/client/clientStore.js
        $apiFile = base_path() . "frontend/src/api/" . $dirPrefix . lcfirst($modelName) . ".js";
        if (!$this->handleOneFile($apiFile, 'api.stub', $replace, $overwriteMode, '前端 API')) {
            return 1;
        }

        // ---------- 生成 前端 API Controller ----------
        $apiControllerFile = app_path() . "controller/api/{$dirPrefix}{$modelName}Controller.php";
        if (!$this->handleOneFile($apiControllerFile, 'api_controller.stub', $replace, $overwriteMode, '前端 API Controller')) {
            return 1;
        }

        // ---------- 生成前端 Vue ----------
        $vueDir = base_path() . "frontend/src/view/" . ($dirPrefix ? "{$dirPrefix}" : "") . strtolower($modelName);
        if (!is_dir($vueDir)) {
            mkdir($vueDir, 0755, true);
        }
        $vueFile = $vueDir . "/index.vue";
        if (!$this->handleOneFile($vueFile, 'vue.stub', $replace, $overwriteMode, '前端 Vue')) {
            return 1;
        }

        $output->info("✅ CRUD 文件生成完成");
        return 0;
    }

    /**
     * 统一处理单个文件生成逻辑
     * @param string $file
     * @param string $stub
     * @param array $replace
     * @param string $overwriteMode
     * @param string $label
     * @return bool
     */
    protected function handleOneFile(string $file, string $stub, array $replace, string $overwriteMode, string $label): bool
    {
        $exists = file_exists($file);

        if ($overwriteMode === '部分覆盖' && $exists) {
            if (!$this->confirm("{$label} 文件已存在，是否覆盖？", true)) {
                $this->output->info("已跳过 {$label} 生成");
                return true;
            }
            if (!$this->writeFile($file, $stub, $replace, true)) {
                $this->output->error("生成 {$label} 失败");
                return false;
            }
            return true;
        }

        if ($overwriteMode === '全部覆盖') {
            if (!$this->writeFile($file, $stub, $replace, true)) {
                $this->output->error("生成 {$label} 失败");
                return false;
            }
            return true;
        }

        // 全部不覆盖
        if (!$this->writeFile($file, $stub, $replace, false)) {
            // 如果是“文件已存在，跳过”，这里直接认为 OK
            return true;
        }
        return true;
    }

    /**
     * 处理菜单生成
     *
     * @param Input $input
     * @param Output $output
     * @param string $table
     * @param string $modelName
     * @param string $namespace 业务模块 + 子路径，例如 system/user
     * @return bool
     */
    protected function handleMenuGeneration(Input $input, Output $output, string $table, string $modelName, string $namespace): bool
    {
        try {
            // 获取表信息
            $tableInfo = $this->getTableColumns($table);
            $menuTitle = $tableInfo['comment'] ?: $modelName;

            // 视图组件路径，例如 system/user/user/index
            $viewPath = ($namespace ? trim($namespace, '/') . '/' : '') . strtolower($modelName) . '/index';

            // 检查菜单是否已存在
            $existingMenu = Db::name('system_menu')->where([
                ['name', '=', strtolower($modelName)],
                ['status', '<>', 2]
            ])->find();

            if ($existingMenu) {
                $output->writeln("<comment>发现已存在的菜单配置：{$menuTitle}</comment>");

                if (!$input->getOption('force-menu')) {
                    $choices = ['写入新菜单', '更新已有菜单', '跳过菜单生成'];
                    $choiceValue = $output->choice(
                        $input,
                        '请选择操作',
                        $choices,
                        '跳过菜单生成'
                    );
                    $choice = array_search($choiceValue, $choices, true) + 1;  // 1,2,3

                    switch ($choice) {
                        case 3: // 跳过
                            $output->info("已跳过菜单生成");
                            return false;
                        case 1:
                            // 继续往下走，创建新菜单
                            break;
                        case 2: // 更新已有菜单
                            $menuId = $existingMenu['id'];

                            // 处理父级菜单
                            $parentId = $input->getOption('parent-menu');
                            if (!$parentId) {
                                $parentMenus = Db::name('system_menu')
                                    ->where([
                                        ['type', '=', 1],
                                        ['status', '=', 1],
                                        ['pid', '=', 0]
                                    ])
                                    ->field('id, title')
                                    ->select()
                                    ->toArray();

                                $choices = ['顶级菜单'];
                                $ids = ['0'];
                                foreach ($parentMenus as $menu) {
                                    $choices[] = $menu['title'];
                                    $ids[] = (string)$menu['id'];
                                }

                                if (count($choices) === 1) {
                                    $parentId = '0';
                                } else {
                                    $selectedTitle = $output->choice(
                                        $input,
                                        '请选择父级菜单',
                                        $choices,
                                        $choices[0]
                                    );
                                    $selectedIndex = array_search($selectedTitle, $choices, true);
                                    $parentId = $ids[$selectedIndex];
                                }
                            }

                            Db::name('system_menu')->where('id', $existingMenu['id'])->update([
                                'pid' => $parentId,
                                'title' => $menuTitle,
                                'type' => 1,
                                'path' => strtolower($modelName),
                                'name' => strtolower($modelName),
                                'icon' => 'el-icon-s-custom',
                                'component' => $viewPath,
                                'sort' => 100,
                                'is_hide_menu' => 0,
                                'is_cache' => 1,
                                'status' => 1,
                                'update_time' => date('Y-m-d H:i:s'),
                            ]);
                            $output->info("更新菜单：{$menuTitle}");

                            // 按钮权限
                            if ($this->confirm('是否生成按钮权限？', false)) {
                                $defaultButtons = [
                                    'add' => '添加',
                                    'edit' => '编辑',
                                    'del' => '删除',
                                ];

                                $extraButtons = [];
                                if ($this->confirm('是否生成导入按钮？', false)) {
                                    $extraButtons['import'] = '导入';
                                }
                                if ($this->confirm('是否生成导出按钮？', false)) {
                                    $extraButtons['export'] = '导出';
                                }

                                $selectedButtons = array_merge($defaultButtons, $extraButtons);
                                if (!empty($selectedButtons)) {
                                    foreach ($selectedButtons as $key => $label) {
                                        $buttonName = $key . strtolower($modelName) . 'Btn';
                                        $buttonTitle = $label . $modelName;

                                        $exists = Db::name('system_menu')->where([
                                            ['pid', '=', $existingMenu['id']],
                                            ['type', '=', 2],
                                            ['name', '=', $buttonName],
                                            ['status', '<>', 2]
                                        ])->find();

                                        if ($exists) {
                                            Db::name('system_menu')->where('id', $exists['id'])->update([
                                                'title' => $buttonTitle,
                                                'name' => $buttonName,
                                                'icon' => 'el-icon-user-solid',
                                                'update_time' => date('Y-m-d H:i:s')
                                            ]);
                                            $output->info("更新按钮权限：{$buttonTitle}");
                                        } else {
                                            Db::name('system_menu')->insert([
                                                'pid' => $existingMenu['id'],
                                                'type' => 2,
                                                'title' => $buttonTitle,
                                                'name' => $buttonName,
                                                'icon' => 'el-icon-user-solid',
                                                'sort' => 0,
                                                'is_hide_menu' => 1,
                                                'is_cache' => 1,
                                                'status' => 1,
                                                'create_time' => date('Y-m-d H:i:s')
                                            ]);
                                            $output->info("创建按钮权限：{$buttonTitle}");
                                        }
                                    }
                                }
                            }

                            return true;
                    }
                }
            }

            // 新建菜单
            $parentId = $input->getOption('parent-menu');
            if (!$parentId) {
                $parentMenus = Db::name('system_menu')
                    ->where([
                        ['type', '=', 1],
                        ['status', '=', 1],
                        ['pid', '=', 0]
                    ])
                    ->field('id, title')
                    ->select()
                    ->toArray();

                $choices = ['顶级菜单'];
                $ids = ['0'];
                foreach ($parentMenus as $menu) {
                    $choices[] = $menu['title'];
                    $ids[] = (string)$menu['id'];
                }

                if (count($choices) === 1) {
                    $parentId = '0';
                } else {
                    $selectedTitle = $output->choice(
                        $input,
                        '请选择父级菜单',
                        $choices,
                        $choices[0]
                    );
                    $selectedIndex = array_search($selectedTitle, $choices, true);
                    $parentId = $ids[$selectedIndex];
                }
            }

            $menuId = Db::name('system_menu')->insertGetId([
                'pid' => $parentId,
                'type' => 1,
                'title' => $menuTitle,
                'path' => strtolower($modelName),
                'name' => strtolower($modelName),
                'icon' => 'el-icon-s-custom',
                'component' => $viewPath,
                'sort' => 100,
                'is_hide_menu' => 0,
                'is_cache' => 1,
                'status' => 1,
                'create_time' => date('Y-m-d H:i:s'),
            ]);
            $output->info("创建菜单：{$menuTitle}");

            if ($this->confirm('是否生成按钮权限？', false)) {
                $defaultButtons = [
                    'add' => '添加',
                    'edit' => '编辑',
                    'del' => '删除'
                ];

                $extraButtons = [];
                if ($this->confirm('是否生成导入按钮？', false)) {
                    $extraButtons['import'] = '导入';
                }
                if ($this->confirm('是否生成导出按钮？', false)) {
                    $extraButtons['export'] = '导出';
                }

                $selectedButtons = array_merge($defaultButtons, $extraButtons);
                if (!empty($selectedButtons)) {
                    $this->generateMenuButtons($menuId, $modelName, $output, $selectedButtons);
                }
            }

            return true;
        } catch (\Throwable $e) {
            $output->error('Exception: ' . $e->getMessage());
            $output->error($e->getTraceAsString());
            return false;
        }
    }

    /**
     * 简化的确认提示方法
     *
     * @param string $question
     * @param bool $default
     * @return bool
     */
    protected function confirm(string $question, bool $default = true): bool
    {
        $defaultText = $default ? 'Y' : 'N';
        $answer = strtolower($this->output->ask(
            $this->input,
            $question . " (y/n)",
            $defaultText
        ));

        return $answer === 'y' || ($answer === '' && $default);
    }

    /**
     * 生成菜单按钮权限
     * @param int $menuId
     * @param string $modelName
     * @param Output $output
     * @param array $buttons
     */
    protected function generateMenuButtons(int $menuId, string $modelName, Output $output, array $buttons): void
    {
        foreach ($buttons as $key => $label) {
            $buttonName = $key . strtolower($modelName) . 'Btn';
            $buttonTitle = $label . $modelName;

            $exists = Db::name('system_menu')->where([
                ['pid', '=', $menuId],
                ['name', '=', $buttonName],
                ['status', '<>', 2]
            ])->find();

            if (!$exists) {
                Db::name('system_menu')->insert([
                    'pid' => $menuId,
                    'type' => 2,
                    'title' => $buttonTitle,
                    'name' => $buttonName,
                    'icon' => 'el-icon-user-solid',
                    'sort' => 0,
                    'is_hide_menu' => 1,
                    'is_cache' => 1,
                    'status' => 1,
                    'create_time' => date('Y-m-d H:i:s')
                ]);
                $output->info("创建按钮权限：{$buttonTitle}");
            } else {
                $output->info("按钮权限已存在，跳过：{$buttonTitle}");
            }
        }
    }

    /**
     * 处理后台路由生成
     *
     * @param Input $input
     * @param Output $output
     * @param string $table
     * @param string $modelName
     * @param string $namespace
     * @return bool
     */
    protected function handleRouteGeneration(Input $input, Output $output, string $table, string $modelName, string $namespace): bool
    {
        $routeFile = root_path() . 'route/app.php';
        if (!file_exists($routeFile)) {
            $output->error('路由文件不存在：' . $routeFile);
            return false;
        }

        $tableInfo = $this->getTableColumns($table);
        $tableComment = $tableInfo['comment'] ?: $table;

        $oldContent = file_get_contents($routeFile);

        // 检测用的小驼峰 Route::group('clientStore', function () {
        $routeGroup = "Route::group('" . lcfirst($modelName) . "', function () {";
        if (strpos($oldContent, $routeGroup) !== false) {
            $output->writeln("<comment>发现已存在的路由配置：" . lcfirst($modelName) . "</comment>");

            if (!$this->confirm('是否重新生成路由？', false)) {
                $output->info("已跳过路由生成");
                return false;
            }
        }

        $stubPath = app_path() . 'stub' . DIRECTORY_SEPARATOR . 'route.stub';
        if (!file_exists($stubPath)) {
            $output->error('路由模板文件不存在：' . $stubPath);
            return false;
        }
        $routeStub = file_get_contents($stubPath);

        // controllerPath 形如 admin.system.user
        $controllerPath = $namespace
            ? 'admin.' . str_replace('/', '.', trim($namespace, '/'))
            : 'admin';

        $camelName = lcfirst($modelName);

        $newGroup = str_replace(
            ['{{ModelName}}', '{{modelName}}', '{{controllerPath}}', '{{tableComment}}'],
            [$modelName, $camelName, $controllerPath, $tableComment],
            $routeStub
        );

        // 移除 PHP 开头标记
        $newGroup = preg_replace('/^<\?php\s+/', '', $newGroup);

        $insertPoint = "})->allowCrossDomain()->middleware(\\app\\middleware\\Auth::class);";
        $pos = strpos($oldContent, $insertPoint);
        if ($pos !== false) {
            $newContent = substr($oldContent, 0, $pos)
                . $newGroup . "\n"
                . $insertPoint
                . substr($oldContent, $pos + strlen($insertPoint));
        } else {
            $newContent = rtrim($oldContent) . "\n\n" . $newGroup . "\n";
        }

        if (file_put_contents($routeFile, $newContent)) {
            $output->info("路由生成成功：" . $camelName);
            return true;
        } else {
            $output->error("路由生成失败");
            return false;
        }
    }

    /**
     * 处理前端 API 路由生成（如果你将来想启用）
     *
     * @param Input $input
     * @param Output $output
     * @param string $table
     * @param string $modelName
     * @param string $namespace
     * @return bool
     */
    protected function handleApiRouteGeneration(Input $input, Output $output, string $table, string $modelName, string $namespace): bool
    {
        $routeFile = root_path() . 'route/api.php';
        if (!file_exists($routeFile)) {
            $output->error('API 路由文件不存在：' . $routeFile);
            return false;
        }

        $tableInfo = $this->getTableColumns($table);
        $tableComment = $tableInfo['comment'] ?: $table;

        $oldContent = file_get_contents($routeFile);

        $routeGroup = "Route::group('" . lcfirst($modelName) . "', function () {";
        if (strpos($oldContent, $routeGroup) !== false) {
            $output->writeln("<comment>发现已存在的 API 路由配置：" . lcfirst($modelName) . "</comment>");

            if (!$this->confirm('是否重新生成 API 路由？', false)) {
                $output->info("已跳过 API 路由生成");
                return false;
            }
        }

        $stubPath = app_path() . 'stub' . DIRECTORY_SEPARATOR . 'api_route.stub';
        if (!file_exists($stubPath)) {
            $output->error('API 路由模板文件不存在：' . $stubPath);
            return false;
        }
        $routeStub = file_get_contents($stubPath);

        $controllerPath = $namespace
            ? 'api.' . str_replace('/', '.', trim($namespace, '/'))
            : 'api';

        $camelName = lcfirst($modelName);

        $newGroup = str_replace(
            ['{{ModelName}}', '{{modelName}}', '{{controllerPath}}', '{{tableComment}}'],
            [$modelName, $camelName, $controllerPath, $tableComment],
            $routeStub
        );

        $newGroup = preg_replace('/^<\?php\s+/', '', $newGroup);

        $insertPoint = "})->middleware([\\app\\middleware\\ApiAuthMiddleware::class])->name(\"鉴权类接口\");";
        $pos = strpos($oldContent, $insertPoint);
        if ($pos !== false) {
            $newContent = substr($oldContent, 0, $pos)
                . $newGroup . "\n"
                . $insertPoint
                . substr($oldContent, $pos + strlen($insertPoint));
        } else {
            $newContent = rtrim($oldContent) . "\n\n" . $newGroup . "\n";
        }

        if (file_put_contents($routeFile, $newContent)) {
            $output->info("API 路由生成成功：" . $camelName);
            return true;
        } else {
            $output->error("API 路由生成失败");
            return false;
        }
    }

    /**
     * 写入文件
     *
     * @param string $file
     * @param string $stub
     * @param array $replace
     * @param bool $force
     * @return bool
     */
    protected function writeFile(string $file, string $stub, array $replace, bool $force = false): bool
    {
        try {
            $stubFile = rtrim(app_path(), '/') . '/stub/' . $stub;
            if (!file_exists($stubFile)) {
                $this->output->error("模板文件不存在：{$stubFile}");
                return false;
            }

            if (file_exists($file) && !$force) {
                $this->output->warning("文件已存在，跳过：{$file}");
                return false;
            }

            $dir = dirname($file);
            if (!is_dir($dir)) {
                if (!mkdir($dir, 0755, true) && !is_dir($dir)) {
                    $this->output->error("无法创建目录：{$dir}");
                    return false;
                }
            }

            $content = file_get_contents($stubFile);
            if ($content === false) {
                $this->output->error("无法读取模板文件：{$stubFile}");
                return false;
            }

            $content = str_replace(array_keys($replace), array_values($replace), $content);

            if (file_put_contents($file, $content) === false) {
                $this->output->error("无法写入文件：{$file}");
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            $this->output->error("生成文件时发生错误：" . $e->getMessage());
            return false;
        }
    }

    /**
     * 构建属性注释
     * @param array $columns
     * @return string
     */
    protected function buildProperties(array $columns): string
    {
        $properties = [];
        $addedProperties = [];

        foreach ($columns as $column => $info) {
            if ($column === 'id') {
                continue;
            }

            if (in_array($column, $addedProperties, true)) {
                continue;
            }

            $type = $this->getPhpType($info['type']);
            $comment = $info['comment'] ?: ucfirst($column);
            $properties[] = " * @property {$type} \${$column} {$comment}";
            $addedProperties[] = $column;
        }
        return implode("\n", $properties);
    }

    /**
     * 构建隐藏字段
     * @param array $columns
     * @return string
     */
    protected function buildHiddenFields(array $columns): string
    {
        $hidden = ['delete_time'];
        return "'" . implode("', '", $hidden) . "'";
    }

    /**
     * 获取PHP类型
     * @param string $dbType
     * @return string
     */
    protected function getPhpType(string $dbType): string
    {
        $typeMap = [
            'tinyint' => 'int',
            'smallint' => 'int',
            'int' => 'int',
            'bigint' => 'int',
            'decimal' => 'float',
            'float' => 'float',
            'double' => 'float',
            'datetime' => 'string',
            'timestamp' => 'string',
            'date' => 'string',
            'time' => 'string',
            'year' => 'string',
            'char' => 'string',
            'varchar' => 'string',
            'tinytext' => 'string',
            'text' => 'string',
            'mediumtext' => 'string',
            'longtext' => 'string',
            'enum' => 'string',
            'set' => 'string',
            'json' => 'array'
        ];

        foreach ($typeMap as $key => $type) {
            if (strpos($dbType, $key) !== false) {
                return $type;
            }
        }

        return 'string';
    }

    /**
     * 构建 Service 方法（如果你的 service.stub 用得上）
     * @param array $columns
     * @param string $modelName
     * @return string
     */
    protected function buildServiceMethods(array $columns, string $modelName): string
    {
        $methods = [];

        $methods[] = <<<PHP
    /**
     * 获取列表
     * @param array \$where
     * @param array \$order
     * @param int   \$page
     * @param int   \$limit
     * @return array
     */
    public function getList(array \$where = [], array \$order = [], int \$page = 1, int \$limit = 20): array
    {
        \$model = new {$modelName}Model();

        \$query = \$model->where('1=1');
        foreach (\$where as \$field => \$value) {
            if (is_array(\$value)) {
                \$query->where(\$field, \$value[0], \$value[1]);
            } else {
                \$query->where(\$field, \$value);
            }
        }

        \$count = \$query->count();

        if (!empty(\$order)) {
            foreach (\$order as \$field => \$sort) {
                \$query->order(\$field, \$sort);
            }
        }

        \$list = \$query->page(\$page, \$limit)->select();

        return [
            'list'  => \$list,
            'count' => \$count,
            'page'  => \$page,
            'limit' => \$limit,
        ];
    }

PHP;

        $methods[] = <<<PHP
    /**
     * 添加数据
     * @param array \$data
     * @return int|bool
     */
    public function add(array \$data)
    {
        \$model = new {$modelName}Model();
        return \$model->save(\$data);
    }

PHP;

        $methods[] = <<<PHP
    /**
     * 编辑数据
     * @param int   \$id
     * @param array \$data
     * @return bool
     */
    public function edit(int \$id, array \$data): bool
    {
        \$model = new {$modelName}Model();
        return \$model->where('id', \$id)->update(\$data);
    }

PHP;

        $methods[] = <<<PHP
    /**
     * 删除数据
     * @param int \$id
     * @return bool
     */
    public function del(int \$id): bool
    {
        \$model = new {$modelName}Model();
        return (bool) \$model->destroy(\$id);
    }

PHP;

        $methods[] = <<<PHP
    /**
     * 导入数据
     * @param array \$data
     * @return bool
     */
    public function import(array \$data): bool
    {
        \$model = new {$modelName}Model();
        \$model->saveAll(\$data);
        return true;
    }

PHP;

        $methods[] = <<<PHP
    /**
     * 导出数据
     * @param array \$where
     * @return array
     */
    public function export(array \$where = []): array
    {
        \$model = new {$modelName}Model();

        \$query = \$model->where('1=1');
        foreach (\$where as \$field => \$value) {
            if (is_array(\$value)) {
                \$query->where(\$field, \$value[0], \$value[1]);
            } else {
                \$query->where(\$field, \$value);
            }
        }

        return \$query->select()->toArray();
    }

PHP;

        return implode("\n", $methods);
    }

    /**
     * 构建 postFields
     * @param array $columns
     * @return string
     */
    protected function buildPostFields(array $columns): string
    {
        $fields = [];
        foreach ($columns as $column => $info) {
            if (in_array($column, ['id', 'create_time', 'update_time', 'delete_time'], true)) {
                continue;
            }

            $default = null;
            if (in_array($info['type'], ['varchar', 'char', 'text', 'tinytext', 'mediumtext', 'longtext'], true)) {
                $default = "''";
            } elseif (in_array($info['type'], ['int', 'tinyint', 'smallint', 'bigint'], true)) {
                $default = 0;
            } else {
                $default = "''";
            }

            $fields[] = "{$column}: {$default}";
        }
        return implode(",\n            ", $fields);
    }

    /**
     * 构建搜索表单字段
     * @param array $columns
     * @return string
     */
    protected function buildSearchFormFields(array $columns): string
    {
        $fields = [];
        foreach ($columns as $column => $info) {
            if (in_array($column, ['id', 'create_time', 'update_time', 'delete_time'], true)) {
                continue;
            }

            if (preg_match('/_(img|sw|date|time|datetime|des|sel|radio|checkbox)$/', $column)) {
                continue;
            }

            $fields[] = "{$column}: ''";
        }
        return implode(",\n        ", $fields);
    }

    /**
     * 构建搜索表单重置字段
     * @param array $columns
     * @return string
     */
    protected function buildSearchFormReset(array $columns): string
    {
        return $this->buildSearchFormFields($columns);
    }

    /**
     * 构建搜索表单项
     * @param array $columns
     * @return string
     */
    protected function buildSearchFormItems(array $columns): string
    {
        $items = [];
        foreach ($columns as $column => $info) {
            if (in_array($column, ['id', 'create_time', 'update_time', 'delete_time'], true)) {
                continue;
            }

            if (preg_match('/_(img|sw|date|time|datetime|des|sel|radio|checkbox)$/', $column)) {
                continue;
            }

            $comment = $info['comment'] ?: $column;
            $items[] = $this->buildSearchInputField($column, $comment);
        }
        return implode("\n", $items);
    }

    /**
     * 构建表单验证规则
     * @param array $columns
     * @return string
     */
    protected function buildFormRules(array $columns): string
    {
        $rules = [];
        foreach ($columns as $column => $info) {
            if (in_array($column, ['id', 'create_time', 'update_time', 'delete_time'], true)) {
                continue;
            }

            $comment = $info['comment'] ?: $column;
            $rules[] = <<<JS
        {$column}: [
          { required: true, message: '请输入{$comment}', trigger: 'blur' }
        ]
JS;
        }
        return implode(",\n        ", $rules);
    }

    /**
     * 构建表格列
     * @param array $columns
     * @return string
     */
    protected function buildTableColumns(array $columns): string
    {
        $cols = [];
        $cols[] = "{ type: 'seq', title: '序号', width: 80 }";

        foreach ($columns as $column => $info) {
            if (in_array($column, ['id', 'delete_time'], true)) {
                continue;
            }

            $comment = $info['comment'] ?: $column;

            if (preg_match('/_img$/', $column)) {
                $cols[] = <<<JS
          {
            field: '{$column}',
            title: '{$comment}',
            slots: {
              default: ({ row }) => {
                if (!row.{$column}) return "";
                return (
                  <el-image
                    style="width: 70px; height: 70px; border-radius: 10px"
                    src={row.{$column}}
                    preview-src-list={[row.{$column}]}
                  />
                );
              },
            },
          }
JS;
            } else {
                $cols[] = "{ field: '{$column}', title: '{$comment}' }";
            }
        }

        $cols[] = "{ title: '操作', slots: { default: 'actions' } }";

        return implode(",\n          ", $cols);
    }

    /**
     * 构建表单字段
     * @param array $columns
     * @param string $modelName
     * @return string
     */
    protected function buildFormItems(array $columns, string $modelName): string
    {
        $items = [];
        foreach ($columns as $column => $info) {
            if (in_array($column, ['id', 'create_time', 'update_time', 'delete_time'], true)) {
                continue;
            }

            $comment = $info['comment'] ?: $column;
            $fieldType = $this->getFieldType($column, $info['type']);

            switch ($fieldType['type']) {
                case 'upload':
                    $items[] = $this->buildUploadField($column, $comment, $fieldType['props'], $modelName);
                    break;
                case 'editor':
                    $items[] = $this->buildEditorField($column, $comment, $fieldType['props'], $modelName);
                    break;
                case 'switch':
                    $items[] = $this->buildSwitchField($column, $comment, $fieldType['props'], $modelName);
                    break;
                case 'select':
                    $items[] = $this->buildSelectField($column, $comment, $fieldType['props'], $fieldType['options'], $modelName);
                    break;
                case 'date-picker':
                    $items[] = $this->buildDatePickerField($column, $comment, $fieldType['props'], $modelName);
                    break;
                case 'time-picker':
                    $items[] = $this->buildTimePickerField($column, $comment, $fieldType['props'], $modelName);
                    break;
                case 'radio-group':
                    $items[] = $this->buildRadioGroupField($column, $comment, $fieldType['options'], $modelName);
                    break;
                case 'checkbox-group':
                    $items[] = $this->buildCheckboxGroupField($column, $comment, $fieldType['options'], $modelName);
                    break;
                default:
                    $items[] = $this->buildInputField($column, $comment, $modelName);
            }
        }
        return implode("\n", $items);
    }

    /**
     * 构建输入框字段
     */
    protected function buildInputField(string $column, string $comment, string $modelName): string
    {
        return <<<HTML
        <el-form-item label="{$comment}" prop="{$column}">
          <el-input v-model="{$modelName}Info.{$column}" placeholder="请输入{$comment}"></el-input>
        </el-form-item>
HTML;
    }

    /**
     * 构建图片上传字段
     */
    protected function buildUploadField(string $column, string $comment, array $props, string $modelName): string
    {
        return <<<HTML
        <el-form-item label="{$comment}" prop="{$column}">
          <showUpImg
            :initial-files="{$modelName}Info.{$column}"
            :file-type="'image'"
            :upload-limit="1"
            @update:files="(value) => handleFilesUpdate(value, '{$column}')"
          />
        </el-form-item>
HTML;
    }

    /**
     * 构建富文本编辑器字段
     */
    protected function buildEditorField(string $column, string $comment, array $props, string $modelName): string
    {
        return <<<HTML
        <el-form-item label="{$comment}" prop="{$column}">
          <wang-editor ref="WangEdit" v-if="{$modelName}Show" v-model="{$modelName}Info.{$column}" />
        </el-form-item>
HTML;
    }

    /**
     * 构建开关字段
     */
    protected function buildSwitchField(string $column, string $comment, array $props, string $modelName): string
    {
        return <<<HTML
        <el-form-item label="{$comment}" prop="{$column}">
          <el-switch
            v-model="{$modelName}Info.{$column}"
            :active-value="1"
            :inactive-value="0"
          />
        </el-form-item>
HTML;
    }

    /**
     * 构建选择器字段
     */
    protected function buildSelectField(string $column, string $comment, array $props, array $options, string $modelName): string
    {
        $propsStr = $this->buildPropsString($props);
        $optionsStr = $this->buildOptionsString($options);
        return <<<HTML
        <el-form-item label="{$comment}" prop="{$column}">
          <el-select
            v-model="{$modelName}Info.{$column}"
            {$propsStr}
          >
            {$optionsStr}
          </el-select>
        </el-form-item>
HTML;
    }

    /**
     * 构建日期选择器字段
     */
    protected function buildDatePickerField(string $column, string $comment, array $props, string $modelName): string
    {
        $propsStr = $this->buildPropsString($props);
        return <<<HTML
        <el-form-item label="{$comment}" prop="{$column}">
          <el-date-picker
            v-model="{$modelName}Info.{$column}"
            type="daterange"
            range-separator="至"
            start-placeholder="开始日期"
            end-placeholder="结束日期"
            value-format="timestamp"
            {$propsStr}
          />
        </el-form-item>
HTML;
    }

    /**
     * 构建时间选择器字段
     */
    protected function buildTimePickerField(string $column, string $comment, array $props, string $modelName): string
    {
        $propsStr = $this->buildPropsString($props);
        return <<<HTML
        <el-form-item label="{$comment}" prop="{$column}">
          <el-date-picker
            v-model="{$modelName}Info.{$column}"
            type="datetimerange"
            range-separator="至"
            start-placeholder="开始日期"
            end-placeholder="结束日期"
            value-format="timestamp"
            {$propsStr}
          />
        </el-form-item>
HTML;
    }

    /**
     * 构建单选框组字段
     */
    protected function buildRadioGroupField(string $column, string $comment, array $options, string $modelName): string
    {
        $optionsStr = $this->buildOptionsString($options);
        return <<<HTML
        <el-form-item label="{$comment}" prop="{$column}">
          <el-radio-group v-model="{$modelName}Info.{$column}">
            {$optionsStr}
          </el-radio-group>
        </el-form-item>
HTML;
    }

    /**
     * 构建多选框组字段
     */
    protected function buildCheckboxGroupField(string $column, string $comment, array $options, string $modelName): string
    {
        $optionsStr = $this->buildOptionsString($options);
        return <<<HTML
        <el-form-item label="{$comment}" prop="{$column}">
          <el-checkbox-group v-model="{$modelName}Info.{$column}">
            {$optionsStr}
          </el-checkbox-group>
        </el-form-item>
HTML;
    }

    /**
     * 构建属性字符串
     */
    protected function buildPropsString(array $props): string
    {
        $str = [];
        foreach ($props as $key => $value) {
            if (is_bool($value)) {
                if ($value) {
                    $str[] = $key;
                }
            } else {
                $str[] = "{$key}=\"{$value}\"";
            }
        }
        return implode(' ', $str);
    }

    /**
     * 构建选项字符串
     */
    protected function buildOptionsString(array $options): string
    {
        $str = [];
        foreach ($options as $option) {
            $str[] = "<el-option label=\"{$option['label']}\" value=\"{$option['value']}\"></el-option>";
        }
        return implode("\n            ", $str);
    }

    /**
     * 构建替换变量
     * @param string $tableName
     * @param string $modelName StudlyCase，例如 ClientStore
     * @param string $namespace 例如 "", "system", "system/user"
     * @return array
     */
    protected function buildReplace($tableName, $modelName, $namespace = '')
    {
        $camelModelName = lcfirst($modelName);        // clientStore
        $modelPath = $namespace ? strtolower($namespace) . '/' : '';
        $controllerPath = $namespace ? strtolower(str_replace('/', '.', $namespace)) . '.' : '';

        // API 路径：用于 vue.stub 里 import '@/api/{{apiPath}}'
        // 例如：namespace=client, model=ClientStore => client/clientStore
        $apiPath = $namespace
            ? strtolower($namespace) . '/' . $camelModelName
            : $camelModelName;

        $tableInfo = $this->getTableColumns($tableName);
        $columns = $tableInfo['columns'];

        $formFields = [];
        foreach ($columns as $column => $info) {
            if (!in_array($column, ['id', 'create_time', 'update_time', 'delete_time'], true)) {
                $formFields[] = "['{$column}', ]";
            }
        }
        $formFieldsStr = implode(",\n                ", $formFields);

        // 组件导入处理
        $imports = [];
        $components = [];
        foreach ($columns as $column => $info) {
            if (preg_match('/_img$/', $column)) {
                $imports[] = "import showUpImg from \"@/components/Upload/showUpImg.vue\";";
                $components[] = "showUpImg";
            }
            if (preg_match('/_des$/', $column)) {
                $imports[] = "import WangEditor from \"@/components/wangEditor/index.vue\";";
                $components[] = "WangEditor";
            }
        }

        $imports = array_unique($imports);
        $components = array_unique($components);

        $componentsStr = implode(",\n    ", $components);
        $importsStr = implode("\n", $imports);

        $modelNamespace = $namespace ? "app\\model\\" . str_replace('/', '\\', strtolower($namespace)) : "app\\model";
        $serviceNamespace = $namespace ? "app\\service\\" . str_replace('/', '\\', strtolower($namespace)) : "app\\service";
        $controllerNamespace = $namespace ? "app\\controller\\admin\\" . str_replace('/', '\\', strtolower($namespace)) : "app\\controller\\admin";
        $apiControllerNamespace = $namespace ? "app\\controller\\api\\" . str_replace('/', '\\', strtolower($namespace)) : "app\\controller\\api";

        return [
            '{{tableName}}' => $tableName,
            '{{table}}' => $tableName,
            '{{modelName}}' => $camelModelName,        // 小驼峰：clientStore
            '{{ModelName}}' => $modelName,             // 大驼峰：ClientStore
            '{{namespace}}' => $namespace,
            '{{modelPath}}' => $modelPath,
            '{{controllerPath}}' => $controllerPath,
            '{{apiPath}}' => $apiPath,
            '{{formFields}}' => $formFieldsStr,
            '{{properties}}' => $this->buildProperties($columns),
            '{{hiddenFields}}' => $this->buildHiddenFields($columns),
            '{{postFields}}' => $this->buildPostFields($columns),
            '{{searchFormFields}}' => $this->buildSearchFormFields($columns),
            '{{searchFormReset}}' => $this->buildSearchFormReset($columns),
            '{{searchFormItems}}' => $this->buildSearchFormItems($columns),
            '{{formRules}}' => $this->buildFormRules($columns),
            '{{tableColumns}}' => $this->buildTableColumns($columns),
            '{{formItems}}' => $this->buildFormItems($columns, $modelName),
            '{{componentImports}}' => $importsStr,
            '{{componentRegistrations}}' => $componentsStr,
            '{{modelNamespace}}' => $modelNamespace,
            '{{serviceNamespace}}' => $serviceNamespace,
            '{{controllerNamespace}}' => $controllerNamespace,
            '{{apiControllerNamespace}}' => $apiControllerNamespace,
        ];
    }

    /**
     * 获取表字段信息
     * @param string $table
     * @return array
     */
    protected function getTableColumns($table)
    {
        $prefix = config('database.connections.mysql.prefix', '');
        $fullTable = $prefix . $table;

        $status = Db::query("SHOW TABLE STATUS LIKE '{$fullTable}'");
        $tableComment = $status[0]['Comment'] ?? '';

        $columns = Db::getFields($fullTable);

        return [
            'columns' => $columns,
            'comment' => $tableComment ?: $table
        ];
    }

    /**
     * 构建模型名称
     * @param string $table
     * @return string
     */
    protected function buildModelName($table)
    {
        return Str::studly($table);
    }

    /**
     * 构建模型路径（子目录）
     * @param string $table
     * @return string
     */
    protected function buildModelPath($table)
    {
        if (strpos($table, '_') !== false) {
            return strtolower(substr($table, 0, strpos($table, '_')));
        }
        return '';
    }

    /**
     * 根据字段名和类型推断前端组件类型
     *
     * @param string $fieldName
     * @param string $dbType
     * @return array{type:string,props:array,options:array}
     */
    protected function getFieldType(string $fieldName, string $dbType): array
    {
        $type = 'input';
        $props = [];
        $options = [];

        if (preg_match('/_img$/', $fieldName)) {
            $type = 'upload';
            $props = [
                'file-type' => 'image',
                'upload-limit' => 1
            ];
        } elseif (preg_match('/_des$/', $fieldName)) {
            $type = 'editor';
        } elseif (preg_match('/_sw$/', $fieldName)) {
            $type = 'switch';
            $props = [
                'active-value' => 1,
                'inactive-value' => 0
            ];
        } elseif (preg_match('/_sel$/', $fieldName)) {
            $type = 'select';
            $props = [
                'placeholder' => '请选择',
                'clearable' => true,
                'filterable' => true
            ];
            if ($fieldName === 'sex_sel') {
                $options = [
                    ['label' => '未知', 'value' => 0],
                    ['label' => '男', 'value' => 1],
                    ['label' => '女', 'value' => 2]
                ];
            } else {
                $options = [
                    ['label' => '选项1', 'value' => 1],
                    ['label' => '选项2', 'value' => 2],
                ];
            }
        } elseif (preg_match('/_date$/', $fieldName)) {
            $type = 'date-picker';
            $props = [
                'type' => 'date',
                'placeholder' => '选择日期'
            ];
        } elseif (preg_match('/_time$/', $fieldName)) {
            $type = 'time-picker';
            $props = [
                'placeholder' => '选择时间'
            ];
        } elseif (preg_match('/_datetime$/', $fieldName)) {
            $type = 'date-picker';
            $props = [
                'type' => 'datetime',
                'placeholder' => '选择日期时间'
            ];
        } elseif (preg_match('/_radio$/', $fieldName)) {
            $type = 'radio-group';
            $options = [
                ['label' => '选项1', 'value' => 1],
                ['label' => '选项2', 'value' => 2],
            ];
        } elseif (preg_match('/_checkbox$/', $fieldName)) {
            $type = 'checkbox-group';
            $options = [
                ['label' => '选项1', 'value' => 1],
                ['label' => '选项2', 'value' => 2],
            ];
        }

        return [
            'type' => $type,
            'props' => $props,
            'options' => $options,
        ];
    }

    /**
     * 构建搜索输入框字段
     */
    protected function buildSearchInputField(string $column, string $comment): string
    {
        return <<<HTML
        <el-form-item label="{$comment}">
          <el-input
            v-model="SearchForm.{$column}"
            placeholder="根据{$comment}搜索"
            clearable
          ></el-input>
        </el-form-item>
HTML;
    }

    /**
     * 构建搜索选择器字段（目前暂未在流程中自动使用）
     */
    protected function buildSearchSelectField(string $column, string $comment, array $props, array $options): string
    {
        $propsStr = $this->buildPropsString($props);
        $optionsStr = $this->buildOptionsString($options);

        return <<<HTML
        <el-form-item label="{$comment}">
          <el-select v-model="SearchForm.{$column}" {$propsStr} clearable>
            {$optionsStr}
          </el-select>
        </el-form-item>
HTML;
    }
}

if (!function_exists('camel_case')) {
    function camel_case($str)
    {
        return str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $str)));
    }
}
