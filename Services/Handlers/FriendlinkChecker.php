<?php

namespace App\Apps\CmsproBlogtool\Services\Handlers;

use App\Apps\CmsproBlogtool\Contracts\ToolHandler;
use App\Apps\CmsproBlogtool\Services\CheckSupport;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\Http;

/**
 * 友链检测工具
 *
 * 批量检测目标页面（通常是博主自己的友链页）中每个链接的可访问性，
 * 用于发现对方站点已下线、单方面撤链或长期无法访问的情况。
 *
 * 说明：受浏览器同源策略限制，前端无法直接探测第三方站点，
 * 因此本工具在服务端执行检测。意向检测需对方站点配合，未做实现。
 */
class FriendlinkChecker implements ToolHandler
{
    /**
     * 单次最多检测的链接数，防止滥用与超时
     */
    private const MAX_LINKS = 30;

    /**
     * 校验输入
     *
     * @param array<string,mixed> $input
     * @return array<string,string>
     */
    public function validate(array $input): array
    {
        $target = trim((string) ($input['target'] ?? ''));

        if ($target === '') {
            return ['target' => '请填写要检测的友链页地址'];
        }

        if (!CheckSupport::isValidUrl($target)) {
            return ['target' => '地址格式不正确，需以 http:// 或 https:// 开头'];
        }

        // SSRF 防护：拒绝内网与回环地址作为检测目标
        if (!CheckSupport::isAllowedTarget($target)) {
            return ['target' => '该地址不允许检测（不支持内网与本地地址）'];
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
        $target = trim((string) $input['target']);
        $timeout = CheckSupport::timeout();
        $userAgent = CheckSupport::userAgent();

        // 抓取友链页
        try {
            $response = Http::timeout($timeout)->withHeaders(['User-Agent' => $userAgent])->get($target);
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => '无法访问该页面：' . $e->getMessage(),
                'details' => [],
            ];
        }

        if (!$response->successful()) {
            return [
                'success' => false,
                'message' => '页面返回状态码 ' . $response->status() . '，无法解析友链',
                'details' => [],
            ];
        }

        $links = $this->extractLinks($response->body(), $target);

        if (empty($links)) {
            return [
                'success' => false,
                'message' => '未在该页面中找到外部链接，请确认填写的是友链页地址',
                'details' => ['checked' => 0],
            ];
        }

        $total = count($links);
        $truncated = false;
        if ($total > self::MAX_LINKS) {
            $links = array_slice($links, 0, self::MAX_LINKS);
            $truncated = true;
        }

        // 逐个检测可访问性
        $results = [];
        $dead = 0;
        foreach ($links as $link) {
            $result = $this->checkLink($link, $timeout, $userAgent);
            if (!$result['ok']) {
                $dead++;
            }
            $results[] = $result;
        }

        $checkedCount = count($results);
        $message = "共检测 {$checkedCount} 个链接，其中 {$dead} 个无法访问";
        if ($truncated) {
            $message .= "（页面链接较多，仅检测前 " . self::MAX_LINKS . " 个）";
        }

        return [
            'success' => true,
            'message' => $message,
            'details' => [
                'target' => $target,
                'checked' => $checkedCount,
                'dead' => $dead,
                'items' => $results,
            ],
        ];
    }

    /**
     * 从 HTML 中提取外部链接（去重、排除本页自身）
     *
     * @param string $html   页面 HTML
     * @param string $target 页面地址（用于排除自身与锚点）
     * @return array<int,string>
     */
    protected function extractLinks(string $html, string $target): array
    {
        $host = parse_url($target, PHP_URL_HOST) ?: '';

        if (!preg_match_all('/<a\s[^>]*href\s*=\s*["\']([^"\']+)["\']/i', $html, $matches)) {
            return [];
        }

        $links = [];
        foreach ($matches[1] as $href) {
            $href = trim($href);

            // 跳过锚点、脚本协议与相对链接
            if ($href === '' || str_starts_with($href, '#') || str_starts_with($href, 'mailto:')) {
                continue;
            }

            // 仅保留绝对 HTTP(S) 链接
            if (!preg_match('#^https?://#i', $href)) {
                continue;
            }

            // 排除指向自身站点的链接
            $linkHost = parse_url($href, PHP_URL_HOST) ?: '';
            if ($linkHost !== '' && strcasecmp($linkHost, (string) $host) === 0) {
                continue;
            }

            $links[$href] = true;
        }

        return array_keys($links);
    }

    /**
     * 检测单个链接的可访问性
     *
     * 内网与回环地址直接标记为跳过，不发起请求（SSRF 防护）。
     *
     * @param string $url       链接地址
     * @param int    $timeout   超时秒数
     * @param string $userAgent 请求标识
     * @return array{url:string,ok:bool,status:string}
     */
    protected function checkLink(string $url, int $timeout, string $userAgent): array
    {
        // SSRF 防护：页面上提取到的链接也可能指向内网，逐个拦截
        if (!CheckSupport::isAllowedTarget($url)) {
            return [
                'url' => $url,
                'ok' => false,
                'status' => '已跳过（非公网地址）',
            ];
        }

        try {
            // 用 HEAD 请求降低对方站点开销，部分站点不支持时回退 GET
            $response = Http::timeout($timeout)->withHeaders(['User-Agent' => $userAgent])->head($url);

            if ($response->status() === 405 || $response->status() === 501) {
                $response = Http::timeout($timeout)->withHeaders(['User-Agent' => $userAgent])->get($url);
            }

            $ok = $response->successful() || $response->redirect();

            return [
                'url' => $url,
                'ok' => $ok,
                'status' => (string) $response->status(),
            ];
        } catch (\Throwable $e) {
            return [
                'url' => $url,
                'ok' => false,
                'status' => '无法访问',
            ];
        }
    }
}