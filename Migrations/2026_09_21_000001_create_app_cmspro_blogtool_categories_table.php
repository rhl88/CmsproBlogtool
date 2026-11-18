<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 博客工具分类表迁移
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_blogtool_categories')) {
            return;
        }

        Schema::create('app_cmspro_blogtool_categories', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('name', 50)->comment('分类名称');
            $table->string('slug', 50)->unique()->comment('分类别名（URL友好标识）');
            $table->string('icon', 100)->nullable()->comment('分类图标（FontAwesome 类名）');
            $table->string('description', 255)->nullable()->comment('分类描述');
            $table->unsignedInteger('sort')->default(0)->comment('排序值，越小越靠前');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('status');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `app_cmspro_blogtool_categories` COMMENT '博客工具分类表'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_blogtool_categories');
    }
};