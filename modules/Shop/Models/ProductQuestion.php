<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * پرسش مشتری درباره‌ی یک محصول (با پاسخ اختیاری ادمین).
 *
 * @property int         $id
 * @property int         $product_id
 * @property int|null    $user_id
 * @property string      $name
 * @property string      $question
 * @property string|null $answer
 * @property string      $status
 */
class ProductQuestion extends Model
{
    public const STATUS_PENDING  = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = ['product_id', 'user_id', 'name', 'question', 'answer', 'status', 'answered_at'];

    protected $casts = ['answered_at' => 'datetime'];

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<\App\Models\User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    /** فقط پرسش‌های تأییدشده (قابل نمایش عمومی) */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED);
    }
}
