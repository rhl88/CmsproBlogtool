<?php

namespace App\Apps\CmsproBlogtool\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 博客工具模型
 *
 * 对应表：app_cmspro_blogtool_tools
 * 站内工具（tool_key）与外部工具（external_url）互斥。
 */
class Tool extends BaseModel
{
    protected $table = 'app_cmspro_blogtool_tools';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    /**
     * 上线状态常量
     */
    public const STATUS_OFF = 0; // 下线
    public const STATUS_ON = 1;  // 上线

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'tool_key',
        'external_url',
        'description',
        'icon',
        'usage_hint',
        'usage_count',
        'is_recommend',
        'sort',
        'status',
    ];

    protected $casts = [
        'category_id' => 'integer',
        'usage_count' => 'integer',
        'is_recommend' => 'integer',
        'sort' => 'integer',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 关联分类（多对一）
     *
     * @return BelongsTo
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }

    /**
     * 关联使用日志（一对多）
     *
     * @return HasMany
     */
    public function logs(): HasMany
    {
        return $this->hasMany(ToolLog::class, 'tool_id', 'id');
    }

    /**
     * 仅为上线的工具作用域
     *
     * @param  \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ON);
    }

    /**
     * 推荐优先 + 排序值排序作用域
     *
     * @param  \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOrdered($query)
    {
        return $query->orderByDesc('is_recommend')
            ->orderBy('sort', 'asc')
            ->orderByDesc('id');
    }

    /**
     * 是否为站内工具
     *
     * @return bool
     */
    public function getIsInternalAttribute(): bool
    {
        return !empty($this->tool_key) && empty($this->external_url);
    }
}