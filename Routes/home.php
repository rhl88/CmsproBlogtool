<?php

/**
 * CmsproBlogtool 前端路由
 *
 * 由 ServiceProvider::registerHomeRoutes() 加载，使用 web 中间件。
 * 默认通过 /tools/ 路径前缀访问（路径前缀可在后台设置中修改）。
 *
 * 路由清单：
 * - GET  /   工具频道首页
 * - GET  /{slug}   工具使用页
 * - POST /api/{slug}   站内工具执行接口
 *
 * 说明：工具使用页为 catch-all 形态（按 slug 动态匹配），
 * 新增站内工具只需登记 ToolRegistry 并提供视图，无需新增路由。
 */

use App\Apps\CmsproBlogtool\Controllers\Home\ToolController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ToolController::class, 'index'])->name('blogtool.home');
// 执行接口会对外部站点发起 HTTP 请求，属于资源密集操作：
// 限流至每分钟 20 次，防止被用作扫描器或造成出站带宽滥用
Route::post('api/{slug}', [ToolController::class, 'execute'])
    ->where('slug', '[a-z0-9\-]+')
    ->middleware(['throttle:20,1'])
    ->name('blogtool.execute');
Route::get('{slug}', [ToolController::class, 'show'])
    ->where('slug', '[a-z0-9\-]+')
    ->name('blogtool.tool.show');