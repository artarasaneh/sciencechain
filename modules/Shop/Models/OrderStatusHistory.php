<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderStatusHistory extends Model
{
    protected $table = 'order_status_history';

    public $timestamps = false;

    protected $fillable = [
        'order_id', 'from_status', 'to_status',
        'comment', 'is_customer_notified', 'changed_by', 'created_at',
    ];

    protected $casts = [
        'is_customer_notified' => 'boolean',
        'created_at'           => 'datetime',
    ];

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<\App\Models\User, $this> */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'changed_by');
    }

    public function getToStatusLabelAttribute(): string
    {
        return Order::statusLabel($this->to_status);
    }
}
