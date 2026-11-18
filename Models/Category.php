<?php

namespace App\Apps\CmsproBlogtool\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * 博客工具分类模型
 *
 * 对应表：app_cmspro_blogtool_categories
 */
class Category extends BaseModel
{
    protected $table = 'app_cmspro_blogtool_categories';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'name',
        'slug',
        'icon',
        'description',
        'sort',
        'status',
    ];

    protected $casts = [
        'sort' => 'integer',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 关联工具（一对多）
     *
     * @return HasMany
     */
    public function tools(): HasMany
    {
        return $this->hasMany(Tool::class, 'category_id', 'id');
    }

    /**
     * 仅查询启用的分类作用域
     *
     * @param  \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeEnabled($query)
    {
        return $query->where('status', 1);
    }

    /**
     * 按排序查询的作用域
     *
     * @param  \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort', 'asc')->orderBy('id', 'asc');
    }
}