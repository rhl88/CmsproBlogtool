<?php

namespace App\Apps\CmsproBlogtool\Tests\Unit;

use App\Apps\CmsproBlogtool\Services\Handlers\FriendlinkChecker;
use App\Apps\CmsproBlogtool\Services\ToolRegistry;
use PHPUnit\Framework\TestCase;

/**
 * 友链检测处理器与工具注册表单元测试
 *
 * 覆盖链接提取（去重/排除自身/仅保留外链）与注册表解析。
 * 不涉及网络请求（extractLinks/checkLink 的网络部分由 Feature 测试覆盖）。
 */
class FriendlinkCheckerTest extends TestCase
{
    private FriendlinkChecker $checker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->checker = new FriendlinkChecker();
    }

    public function test_注册表包含三个内置工具(): void
    {
        $registry = new ToolRegistry();

        $this->assertSame(['friendlink_check', 'rss_check', 'markdown_editor'], $registry->keys());
        $this->assertTrue($registry->has('friendlink_check'));
        $this->assertFalse($registry->has('unknown_tool'));
        $this->assertSame('友链检测', $registry->label('friendlink_check'));
    }

    public function test_注册表可解析友链检测处理器(): void
    {
        // ToolRegistry::handler 依赖容器，此处仅验证常量映射存在
        $this->assertSame(FriendlinkChecker::class, ToolRegistry::TOOLS['friendlink_check']['handler']);
        $this->assertNull(ToolRegistry::TOOLS['markdown_editor']['handler'], '纯客户端工具不应有处理器');
    }

    public function test_校验空目标地址返回错误(): void
    {
        $errors = $this->checker->validate([]);

        $this->assertArrayHasKey('target', $errors);
    }

    public function test_校验非法协议返回错误(): void
    {
        $errors = $this->checker->validate(['target' => 'javascript:alert(1)']);

        $this->assertArrayHasKey('target', $errors);
    }

    public function test_校验合法目标地址通过(): void
    {
        $errors = $this->checker->validate(['target' => 'https://example.com/links']);

        $this->assertSame([], $errors);
    }

    public function test_从页面提取外部链接(): void
    {
        $method = new \ReflectionMethod(FriendlinkChecker::class, 'extractLinks');
        $method->setAccessible(true);

        $html = <<<'HTML'
<html><body>
<a href="https://friend1.com/">朋友一</a>
<a href="https://friend2.com/blog">朋友二</a>
<a href="https://mysite.com/about">本站页面（应排除）</a>
<a href="/relative/path">相对链接（应排除）</a>
<a href="#section">锚点（应排除）</a>
<a href="mailto:me@example.com">邮箱（应排除）</a>
<a href="https://friend1.com/">重复链接（应去重）</a>
</body></html>
HTML;

        $links = $method->invoke($this->checker, $html, 'https://mysite.com/links');

        $this->assertSame(['https://friend1.com/', 'https://friend2.com/blog'], $links);
    }

    public function test_页面无外部链接时提取为空数组(): void
    {
        $method = new \ReflectionMethod(FriendlinkChecker::class, 'extractLinks');
        $method->setAccessible(true);

        $html = '<html><body><p>没有链接的页面</p></body></html>';

        $links = $method->invoke($this->checker, $html, 'https://mysite.com/links');

        $this->assertSame([], $links);
    }
}