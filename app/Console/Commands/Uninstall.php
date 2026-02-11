<?php

namespace Modules\Workflow\Console\Commands;

use Illuminate\Console\Command;
use Lartrix\Models\Menu;
use Lartrix\Models\Permission;

class Uninstall extends Command
{
    protected $signature = 'workflow:uninstall {--force : 强制执行，跳过确认}';

    protected $description = '卸载 Workflow 模块';

    public function handle(): int
    {
        if (!$this->option('force') && !$this->confirm('确定要卸载 Workflow 模块吗？这将删除相关菜单和权限。')) {
            $this->info('已取消卸载。');
            return self::SUCCESS;
        }

        $this->info('Uninstalling Workflow module...');
        $this->line('');

        // 1. 删除菜单
        $this->info('Step 1: Removing menus...');
        $this->removeMenus();
        $this->line('  Menus removed.');

        // 2. 删除权限
        $this->info('Step 2: Removing permissions...');
        $this->removePermissions();
        $this->line('  Permissions removed.');

        $this->line('');
        $this->info('Workflow module uninstalled successfully!');
        $this->warn('Note: Database tables were not removed. Run migrations rollback if needed.');

        return self::SUCCESS;
    }

    /**
     * 删除菜单
     */
    protected function removeMenus(): void
    {
        // 删除子菜单
        Menu::where('name', 'like', 'workflow.%')->delete();

        // 删除父菜单
        Menu::where('name', 'workflow')->delete();
    }

    /**
     * 删除权限
     */
    protected function removePermissions(): void
    {
        // 删除所有 workflow 相关权限
        Permission::where('name', 'like', 'workflow%')
            ->where('guard_name', 'admin')
            ->delete();
    }
}
