<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 博客工具注册表迁移
 *
 * tool_key 标识站内工具的实现（对应 Handler 类），external_url 用于收录外部工具。
 * 二者互斥：站内工具填 tool_key，外部工具填 external_url。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_blogtool_tools')) {
            return;
        }

        Schema::create('app_cmspro_blogtool_tools', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('category_id')->nullable()->comment('分类ID，关联 app_cmspro_blogtool_categories 表');
            $table->string('name', 100)->comment('工具名称');
            $table->string('slug', 100)->unique()->comment('工具别名（URL标识，站内工具页路径）');
            $table->string('tool_key', 50)->nullable()->comment('站内工具实现标识，对应 Handler 类；与 external_url 互斥');
            $table->string('external_url', 500)->nullable()->comment('外部工具地址；与 tool_key 互斥');
            $table->text('description')->nullable()->comment('工具简介');
            $table->string('icon', 100)->nullable()->comment('工具图标（FontAwesome 类名）');
            $table->string('usage_hint', 500)->nullable()->comment('使用说明（展示在工具页顶部）');
            $table->unsignedInteger('usage_count')->default(0)->comment('使用次数');
            $table->unsignedTinyInteger('is_recommend')->default(0)->comment('是否推荐：0-否 1-是');
            $table->unsignedInteger('sort')->default(0)->comment('排序值，越小越靠前');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-下线 1-上线');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('category_id');
            $table->index('tool_key');
            $table->index('status');
            $table->index('sort');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `app_cmspro_blogtool_tools` COMMENT '博客工具注册表'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_blogtool_tools');
    }
};