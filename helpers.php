<?php

use App\Models\ConfigItem;

if (!function_exists('blogtool_url')) {
    /**
     * 生成博客工具频道前端 URL
     *
     * 根据访问模式动态生成正确的前端 URL：
     * - domain 模式：返回绑定域名下的绝对 URL
     * - path 模式：返回路径前缀下的相对 URL（默认 /tools/）
     *
     * @param string $path 相对路径（如 friendlink_check）
     * @return string 完整 URL
     */
    function blogtool_url(string $path = ''): string
    {
        try {
            $accessMode = ConfigItem::where('code', 'app_cmspro_blogtool_access_mode')->value('value') ?? 'path';

            if ($accessMode === 'domain') {
                $domainConfig = ConfigItem::where('code', 'app_cmspro_blogtool_access_domain')->value('value') ?? '';
                $domains = array_filter(array_map('trim', explode(',', $domainConfig)));

                $currentHost = request()->getHost();
                $domain = in_array($currentHost, $domains) ? $currentHost : ($domains[0] ?? '');

                if (!empty($domain)) {
                    $scheme = request()->isSecure() ? 'https' : 'http';
                    return rtrim("{$scheme}://{$domain}", '/') . '/' . ltrim($path, '/');
                }
            }

            $prefix = ConfigItem::where('code', 'app_cmspro_blogtool_access_path')->value('value') ?? 'tools';

            return '/' . trim($prefix, '/') . '/' . ltrim($path, '/');
        } catch (\Throwable $e) {
            return '/tools/' . ltrim($path, '/');
        }
    }
}