<?php

namespace App\Apps\CmsproBlogtool\Services\Handlers;

use App\Apps\CmsproBlogread\Services\RssParser;
use App\Apps\CmsproBlogtool\Contracts\ToolHandler;
use App\Apps\CmsproBlogtool\Services\CheckSupport;

/**
 * RSS 检测工具
 *
 * 输入一个 RSS 地址，校验其是否可访问、是否为合法订阅源，
 * 并解析出最新文章条目（标题、链接、发布时间）供站长自检。
 *
 * 复用聚合阅读应用（cmspro.blogread）的 RssParser，保证解析口径一致：
 * 聚合阅读抓取失败的源，在这里也能看到同样的失败原因。
 */
class RssChecker implements ToolHandler
{
    /**
     * 校验输入
     *
     * @param array<string,mixed> $input
     * @return array<string,string>
     */
    public function validate(array $input): array
    {
        $url = trim((string) ($input['rss_url'] ?? ''));

        if ($url === '') {
            return ['rss_url' => '请填写 RSS 地址'];
        }

        if (!CheckSupport::isValidUrl($url)) {
            return ['rss_url' => '地址格式不正确，需以 http:// 或 https:// 开头'];
        }

        if (!CheckSupport::isAllowedTarget($url)) {
            return ['rss_url' => '该地址不允许检测（不支持内网与本地地址）'];
        }

        return [];
    }

    /**
     * 执行检测
     *
     * @param array<string,mixed> $input
     * @return array{success:bool,message:string,details:array<string,mixed>}
     */
    public function run(array $input): array
    {
        $url = trim((string) $input['rss_url']);
        $timeout = CheckSupport::timeout();
        $userAgent = CheckSupport::userAgent();

        /** @var RssParser $parser */
        $parser = app(RssParser::class);

        // 抓取并解析，取最近 10 条用于展示
        $items = $parser->fetch($url, $userAgent, 10, 200, $timeout);

        if (empty($items)) {
            return [
                'success' => false,
                'message' => '未能解析出文章条目：地址无法访问、超时，或不是有效的 RSS/Atom 订阅源',
                'details' => ['url' => $url],
            ];
        }

        return [
            'success' => true,
            'message' => '检测通过，成功解析 ' . count($items) . ' 条最新文章',
            'details' => [
                'url' => $url,
                'count' => count($items),
                'items' => $items,
            ],
        ];
    }
}