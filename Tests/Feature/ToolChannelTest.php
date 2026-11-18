<?php

namespace App\Apps\CmsproBlogtool\Tests\Feature;

use App\Apps\CmsproBlogtool\Models\Tool;
use App\Apps\CmsproBlogtool\Models\ToolLog;
use App\Apps\CmsproBlogtool\Tests\TestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

/**
 * 博客工具功能测试
 *
 * 覆盖：迁移建表、首页/工具页渲染、站内工具执行（友链/RSS）、
 * 使用次数与日志、后台 CRUD 与 tool_key 注册表校验。
 */
class ToolChannelTest extends TestCase
{
    public function test_迁移创建三张表(): void
    {
        $this->assertTrue(Schema::hasTable('app_cmspro_blogtool_categories'));
        $this->assertTrue(Schema::hasTable('app_cmspro_blogtool_tools'));
        $this->assertTrue(Schema::hasTable('app_cmspro_blogtool_logs'));
    }

    public function test_首页展示上线工具(): void
    {
        $category = $this->createCategory();
        $this->createTool(['name' => '友链检测', 'category_id' => $category->id]);
        $this->createTool([
            'name' => '已下线工具', 'slug' => 'offline-tool', 'tool_key' => 'rss_check',
            'status' => Tool::STATUS_OFF,
        ]);

        $response = $this->get($this->homeUrl(''));

        $response->assertOk();
        $response->assertSee('友链检测');
        $response->assertDontSee('已下线工具');
    }

    public function test_外部工具展示跳转页(): void
    {
        $this->createTool([
            'name' => '外部测速',
            'slug' => 'external-speed',
            'tool_key' => null,
            'external_url' => 'https://speed.example.com',
        ]);

        $response = $this->get($this->homeUrl('external-speed'));

        $response->assertOk();
        $response->assertSee('speed.example.com');
        $response->assertSee('前往使用');
    }

    public function test_站内工具页可访问(): void
    {
        $this->createTool();

        $response = $this->get($this->homeUrl('friendlink-check'));

        $response->assertOk();
        $response->assertSee('友链检测');
        $response->assertSee('友链页地址');
    }

    public function test_不存在的工具页不可访问(): void
    {
        $response = $this->get($this->homeUrl('no-such-tool'));
        $response->assertOk();
        $response->assertDontSee('开始检测');
    }

    public function test_执行友链检测并计入使用次数与日志(): void
    {
        $tool = $this->createTool();

        Http::fake([
            'friend1.com*' => Http::response('', 200),
            'friend2.com*' => Http::response('', 500),
            'mysite.com/links' => Http::response('<a href="https://friend1.com/">友1</a><a href="https://friend2.com/">友2</a>', 200),
            // 兜底：任何未显式声明的地址一律不发起真实请求
            '*' => Http::response('', 404),
        ]);

        $response = $this->postJson($this->homeUrl('api/friendlink-check'), [
            'target' => 'https://mysite.com/links',
        ]);

        $response->assertOk();
        $response->assertJsonPath('code', 0);
        $response->assertJsonPath('data.success', true);
        $this->assertSame(2, $response->json('data.details.checked'));
        $this->assertSame(1, $response->json('data.details.dead'));

        // 使用次数 +1
        $this->assertSame(1, $tool->fresh()->usage_count);

        // 日志已写入
        $this->assertDatabaseHas('app_cmspro_blogtool_logs', [
            'tool_id' => $tool->id,
            'is_success' => 1,
        ]);
    }

    public function test_友链检测拒绝内网地址(): void
    {
        $this->createTool();

        // validate 只校验格式；内网拒绝在 isAllowedTarget，对友链检测入口同样需要生效
        $response = $this->postJson($this->homeUrl('api/friendlink-check'), [
            'target' => 'http://192.168.1.10/links',
        ]);

        // SSRF 防护：内网地址不应被抓取
        Http::fake();
        Http::assertNothingSent();

        $response->assertOk();
        // 请求本身成功返回（code=0），但业务上不应成功抓取内网
        $this->assertFalse((bool) $response->json('data.success'));
    }

    public function test_友链检测校验空输入(): void
    {
        $this->createTool();

        $response = $this->postJson($this->homeUrl('api/friendlink-check'), ['target' => '']);

        $response->assertOk();
        $response->assertJsonPath('code', 422);
    }

    public function test_执行_rss_检测复用聚合阅读解析器(): void
    {
        $tool = $this->createTool([
            'name' => 'RSS 检测', 'slug' => 'rss-check', 'tool_key' => 'rss_check',
        ]);

        $rssXml = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<rss version="2.0"><channel><title>测试源</title>'
            . '<item><title>文章一</title><link>https://blog.example.com/1</link>'
            . '<description>摘要</description><pubDate>Thu, 10 Sep 2026 10:00:00 +0800</pubDate></item>'
            . '</channel></rss>';

        Http::fake([
            'https://blog.example.com/feed' => Http::response($rssXml, 200),
            '*' => Http::response('', 404),
        ]);

        $response = $this->postJson($this->homeUrl('api/rss-check'), [
            'rss_url' => 'https://blog.example.com/feed',
        ]);

        $response->assertOk();
        $response->assertJsonPath('code', 0);
        $response->assertJsonPath('data.success', true);
        $this->assertSame(1, $response->json('data.details.count'));

        $this->assertSame(1, $tool->fresh()->usage_count);
    }

    public function test_rss_检测拒绝内网地址(): void
    {
        $this->createTool(['name' => 'RSS 检测', 'slug' => 'rss-check', 'tool_key' => 'rss_check']);

        $response = $this->postJson($this->homeUrl('api/rss-check'), [
            'rss_url' => 'http://10.0.0.5/feed',
        ]);

        Http::fake();
        Http::assertNothingSent();

        $response->assertOk();
        $response->assertJsonPath('code', 422);
    }

    public function test_纯客户端工具无服务端执行(): void
    {
        $this->createTool([
            'name' => 'Markdown 编辑器', 'slug' => 'markdown-editor', 'tool_key' => 'markdown_editor',
        ]);

        $response = $this->postJson($this->homeUrl('api/markdown-editor'), []);

        $response->assertOk();
        $response->assertJsonPath('code', 500);
    }

    public function test_关闭日志开关后不写日志(): void
    {
        $this->setAppConfig('enable_log', '0');
        $tool = $this->createTool();

        Http::fake([
            'friend1.com*' => Http::response('', 200),
            'mysite.com/links' => Http::response('<a href="https://friend1.com/">友1</a>', 200),
            '*' => Http::response('', 404),
        ]);

        $this->postJson($this->homeUrl('api/friendlink-check'), ['target' => 'https://mysite.com/links']);

        $this->assertSame(0, ToolLog::count(), '日志开关关闭时不应写入日志');
        // 但使用次数仍应计入
        $this->assertSame(1, $tool->fresh()->usage_count);
    }

    public function test_后台工具列表接口(): void
    {
        $this->loginAsAdmin();
        $this->createTool();

        $response = $this->getJson('/admin/cmspro/blogtool/tools/api/list');

        $response->assertOk();
        $response->assertJsonPath('code', 0);
        $this->assertSame(1, $response->json('data.pagination.total'));
    }

    public function test_后台注册表接口返回内置工具(): void
    {
        $this->loginAsAdmin();

        $response = $this->getJson('/admin/cmspro/blogtool/tools/api/registry');

        $response->assertOk();
        $this->assertSame(3, count($response->json('data')));
    }

    public function test_后台新增站内工具(): void
    {
        $this->loginAsAdmin();
        $category = $this->createCategory();

        $response = $this->postJson('/admin/cmspro/blogtool/tools/api/store', [
            'name' => 'RSS 检测',
            'slug' => 'rss-check',
            'tool_key' => 'rss_check',
            'category_id' => $category->id,
            'is_recommend' => 1,
            'status' => 1,
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('app_cmspro_blogtool_tools', [
            'slug' => 'rss-check',
            'tool_key' => 'rss_check',
        ]);
    }

    public function test_后台拒绝未注册的_tool_key(): void
    {
        $this->loginAsAdmin();

        $response = $this->postJson('/admin/cmspro/blogtool/tools/api/store', [
            'name' => '不存在的工具',
            'slug' => 'ghost-tool',
            'tool_key' => 'ghost_key_not_registered',
        ]);

        $response->assertStatus(422);
    }

    public function test_后台新增外部工具(): void
    {
        $this->loginAsAdmin();

        $response = $this->postJson('/admin/cmspro/blogtool/tools/api/store', [
            'name' => '外部工具',
            'slug' => 'ext-tool',
            'external_url' => 'https://tool.example.com',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('app_cmspro_blogtool_tools', [
            'slug' => 'ext-tool',
            'external_url' => 'https://tool.example.com',
            'tool_key' => null,
        ]);
    }

    public function test_后台同时填写_tool_key时忽略外部地址(): void
    {
        $this->loginAsAdmin();

        $this->postJson('/admin/cmspro/blogtool/tools/api/store', [
            'name' => '站内工具',
            'slug' => 'internal-tool',
            'tool_key' => 'rss_check',
            'external_url' => 'https://tool.example.com',
        ])->assertOk();

        $this->assertDatabaseHas('app_cmspro_blogtool_tools', [
            'slug' => 'internal-tool',
            'tool_key' => 'rss_check',
            'external_url' => null,
        ]);
    }

    public function test_后台更新与删除工具(): void
    {
        $this->loginAsAdmin();
        $tool = $this->createTool();

        $this->putJson('/admin/cmspro/blogtool/tools/api/update/' . $tool->id, [
            'name' => '改名工具', 'slug' => 'friendlink-check', 'tool_key' => 'friendlink_check',
        ])->assertOk();
        $this->assertDatabaseHas('app_cmspro_blogtool_tools', ['id' => $tool->id, 'name' => '改名工具']);

        $this->deleteJson('/admin/cmspro/blogtool/tools/api/destroy/' . $tool->id)->assertOk();
        $this->assertDatabaseMissing('app_cmspro_blogtool_tools', ['id' => $tool->id]);
    }

    public function test_后台日志接口与清空(): void
    {
        $this->loginAsAdmin();
        $tool = $this->createTool();
        ToolLog::create(['tool_id' => $tool->id, 'ip' => '1.2.3.4', 'result' => '测试', 'is_success' => 1]);

        $list = $this->getJson('/admin/cmspro/blogtool/logs/api/list');
        $list->assertOk();
        $this->assertSame(1, $list->json('data.pagination.total'));

        $this->postJson('/admin/cmspro/blogtool/logs/api/clear')->assertOk();
        $this->assertSame(0, ToolLog::count());
    }

    public function test_后台页面可访问(): void
    {
        $this->loginAsAdmin();

        $this->get('/admin/cmspro/blogtool/tools')->assertOk();
        $this->get('/admin/cmspro/blogtool/tools/form')->assertOk();
        $this->get('/admin/cmspro/blogtool/categories')->assertOk();
        $this->get('/admin/cmspro/blogtool/categories/form')->assertOk();
        $this->get('/admin/cmspro/blogtool/logs')->assertOk();
        $this->get('/admin/cmspro/blogtool/settings')->assertOk();
    }

    public function test_后台接口未登录时拒绝访问(): void
    {
        $this->getJson('/admin/cmspro/blogtool/tools/api/list')->assertStatus(401);
    }
}