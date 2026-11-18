<?php

namespace App\Apps\CmsproBlogtool\Tests;

use App\Apps\CmsproBlogread\Services\RssParser;
use App\Apps\CmsproBlogtool\Models\Category;
use App\Apps\CmsproBlogtool\Models\Tool;
use App\Apps\CmsproBlogtool\Models\ToolLog;
use App\Apps\CmsproBlogtool\ServiceProvider;
use App\Models\AdminRole;
use App\Models\AdminUser;
use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase as BaseTestCase;

/**
 * 博客工具应用测试基类
 *
 * 工具频道依赖聚合阅读（RssParser 复用），setUp 中同时注册两个应用 Provider；
 * 聚合阅读仅需要其 Service 类可用，无需加载其迁移。
 */
abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->runAppMigrations();

        // 聚合阅读 Provider 注册以加载其配置与 Service 解析（RssParser 为无状态服务）
        $blogreadProvider = \App\Apps\CmsproBlogread\ServiceProvider::class;
        if (!$this->app->providerIsLoaded($blogreadProvider)) {
            $this->app->register($blogreadProvider);
        }

        $provider = ServiceProvider::class;
        if (!$this->app->providerIsLoaded($provider)) {
            $this->app->register($provider);
        }

        app('router')->getRoutes()->refreshNameLookups();

        $this->clearAppData();
    }

    /**
     * 加载应用迁移文件并执行 up()
     */
    protected function runAppMigrations(): void
    {
        $migrationsPath = __DIR__ . '/../Migrations';

        if (!is_dir($migrationsPath)) {
            return;
        }

        foreach (glob($migrationsPath . '/*.php') as $file) {
            $migration = require $file;
            if (method_exists($migration, 'up')) {
                $migration->up();
            }
        }
    }

    /**
     * 清空应用业务数据与配置
     */
    protected function clearAppData(): void
    {
        ToolLog::query()->delete();
        Tool::query()->delete();
        Category::query()->delete();
        ConfigItem::query()->delete();
        ConfigGroup::query()->delete();
    }

    /**
     * 创建超级管理员并登录 admin guard
     *
     * @return AdminUser
     */
    protected function loginAsAdmin(): AdminUser
    {
        $role = AdminRole::create([
            'name' => '超级管理员',
            'code' => 'super_admin',
            'status' => 1,
        ]);

        $user = AdminUser::create([
            'username' => 'admin',
            'password' => bcrypt('password'),
            'name' => '管理员',
            'status' => 1,
        ]);

        $user->roles()->attach($role->id);

        $this->actingAs($user, 'admin');

        return $user;
    }

    /**
     * 写入应用配置项
     *
     * @param string $name  配置项 name
     * @param string $value 配置值
     */
    protected function setAppConfig(string $name, string $value): void
    {
        $group = ConfigGroup::firstOrCreate(
            ['code' => 'app_cmspro_blogtool_blogtool'],
            ['name' => '工具频道设置', 'app_id' => 'cmspro.blogtool', 'sort' => 0, 'status' => 1]
        );

        ConfigItem::updateOrCreate(
            ['group_id' => $group->id, 'code' => 'app_cmspro_blogtool_' . $name],
            ['name' => $name, 'value' => $value, 'type' => 'text', 'status' => 1]
        );
    }

    /**
     * 创建工具分类
     *
     * @param array<string,mixed> $overrides
     * @return Category
     */
    protected function createCategory(array $overrides = []): Category
    {
        return Category::create(array_merge([
            'name' => '检测工具',
            'slug' => 'check',
            'icon' => 'fa fa-check-circle-o',
            'sort' => 1,
            'status' => 1,
        ], $overrides));
    }

    /**
     * 创建工具记录
     *
     * @param array<string,mixed> $overrides
     * @return Tool
     */
    protected function createTool(array $overrides = []): Tool
    {
        return Tool::create(array_merge([
            'name' => '友链检测',
            'slug' => 'friendlink-check',
            'tool_key' => 'friendlink_check',
            'description' => '批量检测友链页中每个链接的可访问性',
            'icon' => 'fa fa-link',
            'status' => Tool::STATUS_ON,
        ], $overrides));
    }

    /**
     * 前端 URL（默认 path 模式前缀 tools）
     *
     * @param string $path
     * @return string
     */
    protected function homeUrl(string $path = ''): string
    {
        return '/tools/' . ltrim($path, '/');
    }

    /**
     * RSS 解析服务实例（工具频道复用聚合阅读的解析器）
     *
     * @return RssParser
     */
    protected function rssParser(): RssParser
    {
        return app(RssParser::class);
    }
}