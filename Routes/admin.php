<?php

/**
 * CmsproBlogtool 后台路由
 *
 * 由 ServiceProvider::registerRoutes() 加载，统一前缀 /admin/cmspro/blogtool，
 * 使用 web + auth:admin + permission:admin 中间件。
 *
 * 路由清单：
 * - 工具管理：GET /tools（列表页）、GET /tools/form（表单页）、/tools/api/*（API）
 * - 分类管理：GET /categories（列表页）、GET /categories/form（表单页）、/categories/api/*（API）
 * - 使用记录：GET /logs（列表页）、/logs/api/*（API）
 * - 设置：GET/POST /settings
 */

use App\Apps\CmsproBlogtool\Controllers\Admin\CategoryController;
use App\Apps\CmsproBlogtool\Controllers\Admin\LogController;
use App\Apps\CmsproBlogtool\Controllers\Admin\SettingController;
use App\Apps\CmsproBlogtool\Controllers\Admin\ToolController;
use Illuminate\Support\Facades\Route;

// 工具管理
Route::get('tools', [ToolController::class, 'index'])->name('blogtool.admin.tools.index');
Route::get('tools/form', [ToolController::class, 'form'])->name('blogtool.admin.tools.form');
Route::prefix('tools/api')->group(function () {
    Route::get('list', [ToolController::class, 'list'])->name('blogtool.admin.tools.list');
    Route::get('registry', [ToolController::class, 'registry'])->name('blogtool.admin.tools.registry');
    Route::get('{id}', [ToolController::class, 'show'])->where('id', '[0-9]+')->name('blogtool.admin.tools.show');
    Route::post('store', [ToolController::class, 'store'])->name('blogtool.admin.tools.store');
    Route::put('update/{id}', [ToolController::class, 'update'])->where('id', '[0-9]+')->name('blogtool.admin.tools.update');
    Route::delete('destroy/{id}', [ToolController::class, 'destroy'])->where('id', '[0-9]+')->name('blogtool.admin.tools.destroy');
    Route::post('status/{id}', [ToolController::class, 'changeStatus'])->where('id', '[0-9]+')->name('blogtool.admin.tools.status');
});

// 分类管理
Route::get('categories', [CategoryController::class, 'index'])->name('blogtool.admin.categories.index');
Route::get('categories/form', [CategoryController::class, 'form'])->name('blogtool.admin.categories.form');
Route::prefix('categories/api')->group(function () {
    Route::get('list', [CategoryController::class, 'list'])->name('blogtool.admin.categories.list');
    Route::get('{id}', [CategoryController::class, 'show'])->where('id', '[0-9]+')->name('blogtool.admin.categories.show');
    Route::post('store', [CategoryController::class, 'store'])->name('blogtool.admin.categories.store');
    Route::put('update/{id}', [CategoryController::class, 'update'])->where('id', '[0-9]+')->name('blogtool.admin.categories.update');
    Route::delete('destroy/{id}', [CategoryController::class, 'destroy'])->where('id', '[0-9]+')->name('blogtool.admin.categories.destroy');
});

// 使用记录
Route::get('logs', [LogController::class, 'index'])->name('blogtool.admin.logs.index');
Route::prefix('logs/api')->group(function () {
    Route::get('list', [LogController::class, 'list'])->name('blogtool.admin.logs.list');
    Route::delete('destroy/{id}', [LogController::class, 'destroy'])->where('id', '[0-9]+')->name('blogtool.admin.logs.destroy');
    Route::post('clear', [LogController::class, 'clear'])->name('blogtool.admin.logs.clear');
});

// 设置
Route::get('settings', [SettingController::class, 'index'])->name('blogtool.admin.settings');
Route::post('settings', [SettingController::class, 'save']);