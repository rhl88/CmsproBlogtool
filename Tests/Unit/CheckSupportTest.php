<?php

namespace App\Apps\CmsproBlogtool\Tests\Unit;

use App\Apps\CmsproBlogtool\Services\CheckSupport;
use PHPUnit\Framework\TestCase;

/**
 * 检测支撑类单元测试
 *
 * 覆盖 URL 校验与 SSRF 防护（内网/回环地址拒绝）。
 */
class CheckSupportTest extends TestCase
{
    public function test_合法的_http_地址通过校验(): void
    {
        $this->assertTrue(CheckSupport::isValidUrl('https://example.com/feed'));
        $this->assertTrue(CheckSupport::isValidUrl('http://blog.example.com/links'));
        $this->assertTrue(CheckSupport::isValidUrl('https://example.com:8080/path?q=1'));
    }

    public function test_非_http协议与无效地址被拒绝(): void
    {
        $this->assertFalse(CheckSupport::isValidUrl('javascript:alert(1)'));
        $this->assertFalse(CheckSupport::isValidUrl('file:///etc/passwd'));
        $this->assertFalse(CheckSupport::isValidUrl('ftp://example.com'));
        $this->assertFalse(CheckSupport::isValidUrl('example.com/feed'));
        $this->assertFalse(CheckSupport::isValidUrl(''));
        $this->assertFalse(CheckSupport::isValidUrl('https://'));
    }

    public function test_公网地址允许检测(): void
    {
        $this->assertTrue(CheckSupport::isAllowedTarget('https://example.com/feed'));
    }

    public function test_回环地址禁止检测(): void
    {
        $this->assertFalse(CheckSupport::isAllowedTarget('http://localhost/feed'));
        $this->assertFalse(CheckSupport::isAllowedTarget('http://127.0.0.1/feed'));
        $this->assertFalse(CheckSupport::isAllowedTarget('http://[::1]/feed'));
        $this->assertFalse(CheckSupport::isAllowedTarget('http://0.0.0.0/feed'));
    }

    public function test_内网地址禁止检测(): void
    {
        $this->assertFalse(CheckSupport::isAllowedTarget('http://10.0.0.5/admin'));
        $this->assertFalse(CheckSupport::isAllowedTarget('http://192.168.1.10/'));
        $this->assertFalse(CheckSupport::isAllowedTarget('http://172.16.0.1/'));
    }

    public function test_非_http协议的目标禁止检测(): void
    {
        $this->assertFalse(CheckSupport::isAllowedTarget('file:///etc/passwd'));
        $this->assertFalse(CheckSupport::isAllowedTarget('javascript:alert(1)'));
    }
}