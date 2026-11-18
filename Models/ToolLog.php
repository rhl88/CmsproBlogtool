<?php

namespace App\Apps\CmsproBlogtool\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 博客工具使用日志模型
 *
 * 对应表：app_cmspro_blogtool_logs
 */
class ToolLog extends BaseModel
{
    protected $table = 'app_cmspro_blogtool_logs';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'tool_id',
        'ip',
        'target',
        'result',
        'is_success',
    ];

    protected $casts = [
        'tool_id' => 'integer',
        'is_success' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 关联工具（多对一）
     *
     * @return BelongsTo
     */
    public function tool(): BelongsTo
    {
        return $this->belongsTo(Tool::class, 'tool_id', 'id');
    }
}