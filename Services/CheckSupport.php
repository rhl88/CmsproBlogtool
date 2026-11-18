<?php

namespace App\Apps\CmsproBlogtool\Services;

use App\Models\ConfigItem;

/**
 * 检测类工具公共支撑
 *
 * 集中读取超时、User-Agent 等配置，并提供 URL 校验与目标地址安全校验，
 * 避免各工具重复实现，也便于统一收敛配置。
 */
class CheckSupport
{
    /**
     * 读取检测超时（秒）
     *
     * @return int 超时秒数，默认 10
     */
    public static function timeout(): int
    {
        $value = (int) self::config('check_timeout', 10);

        // 收敛到合理区间，避免过长请求拖垮进程或过短导致误判
        return max(3, min(30, $value));
    }

    /**
     * 读取检测 User-Agent
     *
     * @return string
     */
    public static function userAgent(): string
    {
        return self::config('check_user_agent', 'Blog123Tool/1.0');
    }

    /**
     * 读取应用配置项
     *
     * @param string $name    配置项 name
     * @param mixed  $default 默认值
     * @return string 配置值
     */
    public static function config(string $name, mixed $default = ''): string
    {
        try {
            $value = ConfigItem::where('code', 'app_cmspro_blogtool_' . $name)->value('value');
            return (string) ($value ?? $default);
        } catch (\Throwable $e) {
            return (string) $default;
        }
    }

    /**
     * 校验是否为合法的 http(s) 地址（拒绝 javascript:、file: 等协议）
     *
     * @param string $url 待校验地址
     * @return bool
     */
    public static function isValidUrl(string $url): bool
    {
        if (!preg_match('#^https?://#i', $url)) {
            return false;
        }

        $host = parse_url($url, PHP_URL_HOST);

        return is_string($host) && $host !== '';
    }

    /**
     * 校验目标地址是否允许作为检测对象
     *
     * 拒绝内网与回环地址，避免工具被用作探测内网的服务（SSRF）。
     *
     * @param string $url 待检测地址
     * @return bool 允许返回 true
     */
    public static function isAllowedTarget(string $url): bool
    {
        if (!self::isValidUrl($url)) {
            return false;
        }

        $host = parse_url($url, PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            return false;
        }

        // parse_url 对 IPv6 返回带方括号的形式（如 [::1]），统一去掉再比较
        $host = trim($host, '[]');

        // 回环与常见内网域名
        if (in_array(strtolower($host), ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)) {
            return false;
        }

        // 解析为 IP 时拒绝私有网段与回环
        $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : (gethostbyname($host) ?: '');
        if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        return true;
    }
}