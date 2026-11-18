<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 博客工具使用日志表迁移
 *
 * 记录工具使用次数与来源，用于分析工具热度与排查滥用。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_blogtool_logs')) {
            return;
        }

        Schema::create('app_cmspro_blogtool_logs', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('tool_id')->comment('工具ID，关联 app_cmspro_blogtool_tools 表');
            $table->string('ip', 45)->nullable()->comment('来源IP');
            $table->string('target', 500)->nullable()->comment('检测目标地址（如被检测的博客地址）');
            $table->string('result', 255)->nullable()->comment('执行结果摘要');
            $table->unsignedTinyInteger('is_success')->default(1)->comment('是否成功：0-失败 1-成功');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('tool_id');
            $table->index('create_time');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `app_cmspro_blogtool_logs` COMMENT '博客工具使用日志表'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_blogtool_logs');
    }
};