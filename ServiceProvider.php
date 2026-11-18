<?php

namespace App\Apps\CmsproBlogtool;

use App\Models\ConfigItem;
use App\Services\HookManager;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

/**
 * CmsproBlogtool 应用服务提供者
 *
 * 职责：
 * - 注册后台 / 前端路由
 * - 注册视图命名空间 cmspro.blogtool::
 * - 合并应用默认配置（Config/blogtool.php → config('apps.cmspro.blogtool')）
 * - 注册钩子与 View Composer
 */
class ServiceProvider extends BaseServiceProvider
{
    /**
     * 应用根目录相对路径（基于 base_path()）
     */
    private const APP_PATH = 'app/Apps/CmsproBlogtool';

    /**
     * 应用 ID（与 manifest.json 的 id 字段一致）
     */
    private const APP_ID = 'cmspro.blogtool';

    /**
     * 应用配置命名空间
     */
    private const CONFIG_KEY = 'apps.cmspro.blogtool';

    /**
     * 视图命名空间
     */
    private const VIEW_NAMESPACE = 'cmspro.blogtool';

    /**
     * 注册应用配置
     */
    public function register(): void
    {
        $helpersPath = base_path(self::APP_PATH . '/helpers.php');
        if (file_exists($helpersPath)) {
            require_once $helpersPath;
        }

        $this->mergeConfigFrom(
            base_path(self::APP_PATH . '/Config/blogtool.php'),
            self::CONFIG_KEY
        );
    }

    /**
     * 启动应用服务
     */
    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
        $this->registerHooks();
        $this->registerViewComposer();
    }

    /**
     * 注册路由
     */
    protected function registerRoutes(): void
    {
        Route::prefix('admin/cmspro/blogtool')
            ->middleware(['web', 'auth:admin', 'permission:admin'])
            ->namespace('App\Apps\CmsproBlogtool\Controllers\Admin')
            ->group(base_path(self::APP_PATH . '/Routes/admin.php'));

        $this->registerHomeRoutes();
    }

    /**
     * 根据访问模式注册前端路由
     *
     * 两种模式（本应用不提供根路径模式，主域名根路径由博客联盟占用）：
     * 1. path（路径前缀模式）：Route::prefix($path)，默认 /tools/。
     * 2. domain（子域名模式）：Route::domain($domain)。
     */
    protected function registerHomeRoutes(): void
    {
        $accessMode = $this->getConfigValue('access_mode', 'path');

        if ($accessMode === 'domain') {
            $domainConfig = $this->getConfigValue('access_domain', '');
            if (empty($domainConfig)) {
                return;
            }

            $domains = array_filter(array_map('trim', explode(',', $domainConfig)));

            foreach ($domains as $domain) {
                Route::domain($domain)
                    ->middleware(['web'])
                    ->namespace('App\Apps\CmsproBlogtool\Controllers\Home')
                    ->group(base_path(self::APP_PATH . '/Routes/home.php'));
            }

            return;
        }

        $path = $this->getConfigValue('access_path', 'tools');
        Route::prefix($path)
            ->middleware(['web'])
            ->namespace('App\Apps\CmsproBlogtool\Controllers\Home')
            ->group(base_path(self::APP_PATH . '/Routes/home.php'));
    }

    /**
     * 读取应用配置项
     *
     * @param string $name    配置项 name
     * @param string $default 默认值
     * @return string 配置值
     */
    protected function getConfigValue(string $name, string $default = ''): string
    {
        try {
            $value = ConfigItem::where('code', 'app_cmspro_blogtool_' . $name)->value('value');
            return $value ?? $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    /**
     * 加载视图并注册 cmspro.blogtool:: 命名空间
     */
    protected function loadViews(): void
    {
        $this->loadViewsFrom(
            base_path(self::APP_PATH . '/Views'),
            self::VIEW_NAMESPACE
        );
    }

    /**
     * 注册钩子
     */
    protected function registerHooks(): void
    {
        $hooks = $this->app->make(HookManager::class);
        $hooksInstance = new Hooks();
        $hooksInstance->register($hooks);
    }

    /**
     * 注册视图合成器：为前端布局注入频道设置
     */
    protected function registerViewComposer(): void
    {
        View::composer('cmspro.blogtool::layouts.home', function ($view) {
            $view->with('settings', $this->getChannelSettings());
        });
    }

    /**
     * 读取前端频道设置
     *
     * @return array<string,string>
     */
    protected function getChannelSettings(): array
    {
        return [
            'channel_title' => $this->getConfigValue('channel_title', '博客工具'),
            'channel_subtitle' => $this->getConfigValue('channel_subtitle', ''),
            'icp_number' => $this->getGlobalConfigValue('app_cmspro_blogunion_icp_number', ''),
        ];
    }

    /**
     * 读取其他应用的配置项（用于复用联盟备案号）
     *
     * @param string $code    完整配置 code
     * @param string $default 默认值
     * @return string
     */
    protected function getGlobalConfigValue(string $code, string $default = ''): string
    {
        try {
            $value = ConfigItem::where('code', $code)->value('value');
            return $value ?? $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }
}