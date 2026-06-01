<?php

namespace Modules\MultiVendor\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CommissionRule extends Model
{
    public const TYPE_GLOBAL   = 'global';
    public const TYPE_VENDOR   = 'vendor';
    public const TYPE_CATEGORY = 'category';
    public const TYPE_PRODUCT  = 'product';

    protected $fillable = ['name', 'type', 'reference_id', 'rate', 'is_active', 'priority'];

    protected $casts = [
        'rate'      => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /** @param Builder<self> $q */
    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /** اولویت‌بندی: product > vendor > category > global */
    public static function priorityOrder(): array
    {
        return [
            self::TYPE_PRODUCT  => 4,
            self::TYPE_VENDOR   => 3,
            self::TYPE_CATEGORY => 2,
            self::TYPE_GLOBAL   => 1,
        ];
    }
}
