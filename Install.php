<?php

namespace App\Apps\CmsproBlogtool;

use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * CmsproBlogtool 应用安装器
 *
 * 职责：
 * - install()：首次安装时执行迁移兜底 + 同步默认配置 + 写入默认分类与内置工具
 * - upgrade()：升级时以 manifest.json 为基准做三向同步
 * - uninstall()：回滚迁移 + 清理配置数据与缓存
 */
class Install
{
    /**
     * 应用 ID（与 manifest.json 的 id 字段一致）
     */
    private const APP_ID = 'cmspro.blogtool';

    /**
     * 安装时执行
     */
    public function install(): void
    {
        $this->runMigrations();
        $this->seedDefaultConfigs();
        $this->seedDefaultCategories();
        $this->seedDefaultTools();
    }

    /**
     * 卸载时执行
     */
    public function uninstall(): void
    {
        $this->rollbackMigrations();
        $this->removeConfigs();
        Cache::flush();
    }

    /**
     * 升级时执行
     *
     * @param string $fromVersion 升级前版本号
     * @param string $toVersion   升级后版本号
     */
    public function upgrade(string $fromVersion, string $toVersion): void
    {
        $this->runMigrations();
        $this->seedDefaultConfigs();
    }

    /**
     * 迁移兜底：直接 require 迁移文件并调用 up()
     */
    protected function runMigrations(): void
    {
        $migrationsPath = __DIR__ . '/Migrations';
        $migrationFiles = glob($migrationsPath . '/*.php');

        foreach ($migrationFiles as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);

            if (DB::table('migrations')->where('migration', $migrationName)->exists()) {
                continue;
            }

            $migration = require $file;
            if (method_exists($migration, 'up')) {
                try {
                    $migration->up();

                    DB::table('migrations')->insert([
                        'migration' => $migrationName,
                        'batch' => DB::table('migrations')->max('batch') + 1,
                    ]);
                } catch (\Throwable $e) {
                    Log::error('CmsproBlogtool 迁移执行失败', [
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    /**
     * 迁移回滚兜底：逆序 require 迁移文件并调用 down()
     */
    protected function rollbackMigrations(): void
    {
        $migrationsPath = __DIR__ . '/Migrations';
        $migrationFiles = glob($migrationsPath . '/*.php');

        foreach (array_reverse($migrationFiles) as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);

            if (!DB::table('migrations')->where('migration', $migrationName)->exists()) {
                continue;
            }

            $migration = require $file;
            if (method_exists($migration, 'down')) {
                try {
                    $migration->down();
                    DB::table('migrations')->where('migration', $migrationName)->delete();
                } catch (\Throwable $e) {
                    Log::error('CmsproBlogtool 迁移回滚失败', [
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    /**
     * 写入默认工具分类种子数据
     *
     * 仅当分类表为空时写入。
     */
    protected function seedDefaultCategories(): void
    {
        $table = 'app_cmspro_blogtool_categories';
        if (!Schema::hasTable($table)) {
            return;
        }

        if (DB::table($table)->count() > 0) {
            return;
        }

        $categories = [
            ['name' => '检测工具', 'slug' => 'check', 'icon' => 'fa fa-check-circle-o', 'description' => '站点与链接可用性检测', 'sort' => 1],
            ['name' => '写作工具', 'slug' => 'writing', 'icon' => 'fa fa-pencil', 'description' => '内容撰写与排版辅助', 'sort' => 2],
            ['name' => 'SEO 工具', 'slug' => 'seo', 'icon' => 'fa fa-line-chart', 'description' => '收录、排名与站点分析', 'sort' => 3],
        ];

        foreach ($categories as $category) {
            DB::table($table)->insert([
                'name' => $category['name'],
                'slug' => $category['slug'],
                'icon' => $category['icon'],
                'description' => $category['description'],
                'sort' => $category['sort'],
                'status' => 1,
                'create_time' => now(),
                'update_time' => now(),
            ]);
        }
    }

    /**
     * 写入内置站内工具种子数据
     *
     * tool_key 与 ToolRegistry 中登记的标识一一对应，仅当工具表为空时写入。
     */
    protected function seedDefaultTools(): void
    {
        $table = 'app_cmspro_blogtool_tools';
        if (!Schema::hasTable($table)) {
            return;
        }

        if (DB::table($table)->count() > 0) {
            return;
        }

        // 按分类 slug 定位分类 ID
        $categoryIds = [];
        foreach (DB::table('app_cmspro_blogtool_categories')->get() as $row) {
            $categoryIds[$row->slug] = $row->id;
        }

        $tools = [
            [
                'name' => '友链检测',
                'slug' => 'friendlink-check',
                'tool_key' => 'friendlink_check',
                'category' => 'check',
                'description' => '批量检测友链页中每个链接的可访问性，快速发现对方站点已下线或单方面撤链的情况。',
                'icon' => 'fa fa-link',
                'usage_hint' => '填写你的友链页地址（如 https://yourblog.com/links），系统会抓取该页面中的所有外部链接并逐一检测可访问性。最多检测 30 个链接。',
                'is_recommend' => 1,
                'sort' => 1,
            ],
            [
                'name' => 'RSS 检测',
                'slug' => 'rss-check',
                'tool_key' => 'rss_check',
                'category' => 'check',
                'description' => '校验 RSS 地址是否可正常访问并解析，并可预览最新文章条目，用于提交联盟前自检。',
                'icon' => 'fa fa-rss',
                'usage_hint' => '填写你的 RSS 订阅地址（如 https://yourblog.com/feed），系统会尝试解析并列出最新文章。若解析失败，请检查地址是否正确或订阅源是否可用。',
                'is_recommend' => 1,
                'sort' => 2,
            ],
            [
                'name' => 'Markdown 编辑器',
                'slug' => 'markdown-editor',
                'tool_key' => 'markdown_editor',
                'category' => 'writing',
                'description' => '在线 Markdown 写作与实时预览工具，纯粹在浏览器本地运行，内容不会上传到服务器。',
                'icon' => 'fa fa-file-text-o',
                'usage_hint' => '在左侧输入 Markdown 文本，右侧实时预览效果。所有内容仅在浏览器本地处理，不会上传服务器。',
                'is_recommend' => 1,
                'sort' => 3,
            ],
        ];

        foreach ($tools as $tool) {
            DB::table($table)->insert([
                'category_id' => $categoryIds[$tool['category']] ?? null,
                'name' => $tool['name'],
                'slug' => $tool['slug'],
                'tool_key' => $tool['tool_key'],
                'external_url' => null,
                'description' => $tool['description'],
                'icon' => $tool['icon'],
                'usage_hint' => $tool['usage_hint'],
                'usage_count' => 0,
                'is_recommend' => $tool['is_recommend'],
                'sort' => $tool['sort'],
                'status' => 1,
                'create_time' => now(),
                'update_time' => now(),
            ]);
        }
    }

    /**
     * 从 manifest.json 同步配置到数据库
     */
    protected function seedDefaultConfigs(): void
    {
        $manifest = $this->readManifest();
        if ($manifest === null) {
            return;
        }

        $configGroups = $manifest['config_groups'] ?? [];
        $manifestCodes = [];

        foreach ($configGroups as $groupDef) {
            $group = $this->upsertConfigGroup($groupDef);
            foreach ($groupDef['items'] as $index => $item) {
                $fullCode = $this->buildItemCode($item['name']);
                $manifestCodes[] = $fullCode;
                $this->upsertConfigItem($group->id, $item, $fullCode, $index);
            }
        }

        $this->cleanupOrphanItems($manifestCodes);
        $this->cleanupOrphanGroups();
    }

    /**
     * 读取并解析 manifest.json
     *
     * @return array<string,mixed>|null
     */
    protected function readManifest(): ?array
    {
        $manifestPath = __DIR__ . '/manifest.json';
        if (!file_exists($manifestPath)) {
            Log::warning('CmsproBlogtool 安装失败：manifest.json 不存在', ['path' => $manifestPath]);
            return null;
        }

        $decoded = json_decode(file_get_contents($manifestPath), true);
        if (!is_array($decoded)) {
            Log::error('CmsproBlogtool 安装失败：manifest.json 解析失败', ['path' => $manifestPath]);
            return null;
        }

        return $decoded;
    }

    /**
     * 创建或更新配置组
     *
     * @param array<string,mixed> $groupDef
     * @return ConfigGroup
     */
    protected function upsertConfigGroup(array $groupDef): ConfigGroup
    {
        return ConfigGroup::updateOrCreate(
            ['code' => $this->buildGroupCode($groupDef['name'])],
            [
                'name' => $groupDef['title'],
                'app_id' => self::APP_ID,
                'sort' => 0,
                'status' => 1,
            ]
        );
    }

    /**
     * 创建或更新单个配置项（不覆盖用户已设置的值）
     *
     * @param int                 $groupId
     * @param array<string,mixed> $item
     * @param string              $code
     * @param int                 $sort
     */
    protected function upsertConfigItem(int $groupId, array $item, string $code, int $sort): void
    {
        $existing = ConfigItem::where('code', $code)->first();

        if ($existing) {
            $existing->update([
                'group_id' => $groupId,
                'name' => $item['title'],
                'type' => $item['type'] ?? 'text',
                'tips' => $item['tips'] ?? '',
                'sort' => $sort,
                'status' => 1,
            ]);
            return;
        }

        ConfigItem::create([
            'code' => $code,
            'group_id' => $groupId,
            'name' => $item['title'],
            'type' => $item['type'] ?? 'text',
            'value' => $item['value'] ?? '',
            'tips' => $item['tips'] ?? '',
            'sort' => $sort,
            'status' => 1,
        ]);
    }

    /**
     * 清理 manifest 中已删除的配置项
     *
     * @param array<int,string> $manifestCodes
     */
    protected function cleanupOrphanItems(array $manifestCodes): void
    {
        $appId = str_replace('.', '_', self::APP_ID);
        ConfigItem::where('code', 'like', 'app_' . $appId . '_%')
            ->whereNotIn('code', $manifestCodes)
            ->delete();
    }

    /**
     * 清理 manifest 中已删除的配置组
     */
    protected function cleanupOrphanGroups(): void
    {
        ConfigGroup::where('app_id', self::APP_ID)
            ->whereDoesntHave('items')
            ->delete();
    }

    /**
     * 卸载时全量清理本应用的配置组和配置项
     */
    protected function removeConfigs(): void
    {
        $groupIds = ConfigGroup::where('app_id', self::APP_ID)->pluck('id')->all();

        if (!empty($groupIds)) {
            ConfigItem::whereIn('group_id', $groupIds)->delete();
        }

        ConfigGroup::where('app_id', self::APP_ID)->delete();
    }

    /**
     * 构建配置组 code
     *
     * @param string $groupName
     * @return string
     */
    protected function buildGroupCode(string $groupName): string
    {
        $appId = str_replace('.', '_', self::APP_ID);
        return 'app_' . $appId . '_' . $groupName;
    }

    /**
     * 构建配置项 code
     *
     * @param string $itemName
     * @return string
     */
    protected function buildItemCode(string $itemName): string
    {
        $appId = str_replace('.', '_', self::APP_ID);
        return 'app_' . $appId . '_' . $itemName;
    }
}