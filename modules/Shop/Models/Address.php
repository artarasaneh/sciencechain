<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    protected $fillable = [
        'user_id', 'title', 'receiver_name', 'company', 'phone',
        'province', 'city', 'district', 'address', 'address2',
        'postal_code', 'lat', 'lng', 'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'lat'        => 'float',
        'lng'        => 'float',
    ];

    /** @return BelongsTo<\App\Models\User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    /** تنظیم به‌عنوان آدرس پیش‌فرض و لغو بقیه */
    public function makeDefault(): void
    {
        static::where('user_id', $this->user_id)->update(['is_default' => false]);
        $this->update(['is_default' => true]);
    }

    /** نمایش یک‌خطی آدرس */
    public function getShortAddressAttribute(): string
    {
        return "{$this->province}، {$this->city}، {$this->address}";
    }
}
