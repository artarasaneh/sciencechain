<?php

namespace Modules\FlashSale\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * @property int         $id
 * @property string      $title
 * @property string|null $subtitle
 * @property string|null $background_image
 * @property \Carbon\Carbon $starts_at
 * @property \Carbon\Carbon $ends_at
 * @property bool        $is_active
 */
class FlashSale extends Model
{
    protected $fillable = [
        'title', 'subtitle', 'background_image',
        'starts_at', 'ends_at', 'is_active',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at'   => 'datetime',
        'is_active' => 'boolean',
    ];

    // ─── Relationships ────────────────────────────────────────────────────────

    /** @return HasMany<FlashSaleItem> */
    public function items(): HasMany
    {
        return $this->hasMany(FlashSaleItem::class)->orderBy('sort_order')->orderBy('id');
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    /** حراج‌هایی که الان در حال اجرا هستند */
    public function scopeCurrentlyActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
                     ->where('starts_at', '<=', now())
                     ->where('ends_at', '>', now())
                     ->orderByDesc('starts_at');
    }

    // ─── Accessors ────────────────────────────────────────────────────────────

    /** تعداد ثانیه‌های باقی‌مانده تا پایان حراج */
    public function getSecondsLeftAttribute(): int
    {
        return max(0, (int) now()->diffInSeconds($this->ends_at, false));
    }

    /** آیا حراج هنوز فعال است */
    public function isRunning(): bool
    {
        return $this->is_active
            && $this->starts_at->isPast()
            && $this->ends_at->isFuture();
    }

    /** URL تصویر پس‌زمینه */
    public function getBackgroundUrlAttribute(): string
    {
        if ($this->background_image) {
            return asset('uploads/flash-sale/' . $this->background_image);
        }

        // پس‌زمینه‌ی پیش‌فرض خنثی و طراحی خودمان (تصویر قالب RedParts با خود قالب حذف شد — ۲۰۲۶-۱۲-۰۸)
        return asset('images/placeholders/sale-banner.svg');
    }

    // ─── Static Helpers ───────────────────────────────────────────────────────

    /** بررسی نصب بودن ماژول */
    public static function isModuleInstalled(): bool
    {
        try {
            return DB::table('flash_sale_settings')
                ->where('key', 'is_installed')
                ->value('value') === '1';
        } catch (\Throwable) {
            return false;
        }
    }
}
