<?php

namespace App\Apps\CmsproBlogtool\Services;

use App\Apps\CmsproBlogtool\Contracts\ToolHandler;
use App\Apps\CmsproBlogtool\Services\Handlers\FriendlinkChecker;
use App\Apps\CmsproBlogtool\Services\Handlers\RssChecker;

/**
 * 站内工具注册表
 *
 * tool_key → 处理器类 的映射，是工具频道可扩展的核心：
 * 新增一个站内工具只需实现 ToolHandler 并在此登记，无需改动路由与控制器。
 *
 * 视图约定：每个 tool_key 对应 Views/Home/tools/{tool_key}.blade.php，
 * 工具使用页按此约定自动渲染，缺失时回退到通用提示页。
 */
class ToolRegistry
{
    /**
     * 已注册的站内工具
     *
     * tool_key => [处理器类, 工具名称]
     */
    public const TOOLS = [
        'friendlink_check' => [
            'handler' => FriendlinkChecker::class,
            'label' => '友链检测',
        ],
        'rss_check' => [
            'handler' => RssChecker::class,
            'label' => 'RSS 检测',
        ],
        'markdown_editor' => [
            'handler' => null, // 纯客户端工具，无服务端处理逻辑
            'label' => 'Markdown 编辑器',
        ],
    ];

    /**
     * 解析 tool_key 对应的处理器实例
     *
     * @param string $toolKey 工具标识
     * @return ToolHandler|null 未注册或为纯客户端工具时返回 null
     */
    public function handler(string $toolKey): ?ToolHandler
    {
        $class = self::TOOLS[$toolKey]['handler'] ?? null;

        if ($class === null || !class_exists($class)) {
            return null;
        }

        return app($class);
    }

    /**
     * tool_key 是否为已注册的站内工具
     *
     * @param string $toolKey 工具标识
     * @return bool
     */
    public function has(string $toolKey): bool
    {
        return isset(self::TOOLS[$toolKey]);
    }

    /**
     * 获取工具的中文名称
     *
     * @param string $toolKey 工具标识
     * @return string 未注册时返回原始标识
     */
    public function label(string $toolKey): string
    {
        return self::TOOLS[$toolKey]['label'] ?? $toolKey;
    }

    /**
     * 全部已注册工具的 tool_key 列表（供后台表单下拉选择）
     *
     * @return array<int,string>
     */
    public function keys(): array
    {
        return array_keys(self::TOOLS);
    }
}