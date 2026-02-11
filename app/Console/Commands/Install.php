<?php

namespace Modules\Workflow\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Lartrix\Models\Menu;
use Lartrix\Models\Permission;

class Install extends Command
{
    protected $signature = 'workflow:install {--force : 强制执行，跳过确认}';

    protected $description = '安装 Workflow 模块';

    public function handle(): int
    {
        $this->info('Installing Workflow module...');
        $this->line('');

        // 1. 运行迁移
        $this->info('Step 1: Running migrations...');
        Artisan::call('migrate', [
            '--path' => 'Modules/Workflow/database/migrations',
            '--force' => $this->option('force'),
        ]);
        $this->line(Artisan::output());

        // 2. 创建菜单
        $this->info('Step 2: Creating menus...');
        $this->createMenus();
        $this->line('  Menus created.');

        // 3. 创建权限
        $this->info('Step 3: Creating permissions...');
        $this->createPermissions();
        $this->line('  Permissions created.');

        $this->line('');
        $this->info('Workflow module installed successfully!');

        return self::SUCCESS;
    }

    /**
     * 创建菜单
     */
    protected function createMenus(): void
    {
        // 创建工作流父菜单
        $parent = Menu::updateOrCreate(
            ['name' => 'workflow'],
            [
                'parent_id' => null,
                'path' => '/workflow',
                'redirect' => '/workflow/definition',
                'title' => '工作流',
                'icon' => 'mdi:sitemap',
                'order' => 100,
                'hide_in_menu' => false,
            ]
        );

        // 流程定义
        Menu::updateOrCreate(
            ['name' => 'workflow.definition'],
            [
                'parent_id' => $parent->id,
                'path' => 'definition',
                'title' => '流程定义',
                'icon' => 'mdi:file-tree',
                'order' => 1,
                'use_json_renderer' => true,
                'schema_source' => '/api/admin/workflow/definitions?action_type=list_ui',
            ]
        );

        // 流程实例
        Menu::updateOrCreate(
            ['name' => 'workflow.instance'],
            [
                'parent_id' => $parent->id,
                'path' => 'instance',
                'title' => '流程实例',
                'icon' => 'mdi:clipboard-flow',
                'order' => 2,
                'use_json_renderer' => true,
                'schema_source' => '/api/admin/workflow/instances?action_type=list_ui',
            ]
        );
    }

    /**
     * 创建权限
     */
    protected function createPermissions(): void
    {
        $permissions = [
            [
                'name' => 'workflow',
                'title' => '工作流管理',
                'module' => 'workflow',
                'guard_name' => 'admin',
                'children' => [
                    [
                        'name' => 'workflow.definition',
                        'title' => '流程定义',
                        'children' => [
                            ['name' => 'workflow.definition.list', 'title' => '查看列表'],
                            ['name' => 'workflow.definition.create', 'title' => '创建流程'],
                            ['name' => 'workflow.definition.update', 'title' => '编辑流程'],
                            ['name' => 'workflow.definition.delete', 'title' => '删除流程'],
                        ],
                    ],
                    [
                        'name' => 'workflow.instance',
                        'title' => '流程实例',
                        'children' => [
                            ['name' => 'workflow.instance.list', 'title' => '查看列表'],
                            ['name' => 'workflow.instance.detail', 'title' => '查看详情'],
                        ],
                    ],
                ],
            ],
        ];

        $this->createPermissionsRecursive($permissions);
    }

    /**
     * 递归创建权限
     */
    protected function createPermissionsRecursive(array $permissions, ?int $parentId = null, ?string $module = null): void
    {
        foreach ($permissions as $permission) {
            $children = $permission['children'] ?? [];
            unset($permission['children']);

            $permission['module'] = $permission['module'] ?? $module;
            $permission['parent_id'] = $parentId;
            $permission['guard_name'] = $permission['guard_name'] ?? 'admin';

            $created = Permission::updateOrCreate(
                ['name' => $permission['name'], 'guard_name' => $permission['guard_name']],
                $permission
            );

            if (!empty($children)) {
                $this->createPermissionsRecursive($children, $created->id, $permission['module']);
            }
        }
    }
}
