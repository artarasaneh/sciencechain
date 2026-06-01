<?php

namespace Modules\ShopAnalytics\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AnalyticsSnapshot extends Model
{
    protected $fillable = [
        'date', 'type', 'revenue', 'orders_count', 'avg_order_value',
        'new_customers', 'returning_customers', 'total_visitors',
        'top_products', 'top_categories', 'data',
    ];

    protected $casts = [
        'date'          => 'date',
        'top_products'  => 'array',
        'top_categories'=> 'array',
        'data'          => 'array',
    ];

    /** @param Builder<self> $query */
    public function scopeDaily(Builder $query): Builder
    {
        return $query->where('type', 'daily');
    }

    /** @param Builder<self> $query */
    public function scopeMonthly(Builder $query): Builder
    {
        return $query->where('type', 'monthly');
    }
}
