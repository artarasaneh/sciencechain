<?php

namespace Modules\Seo\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Seo\Support\RedirectService;

/**
 * یک ریدایرکت (ماژول سئو فاز ۴c).
 *
 * @property string $source
 * @property string $match_type
 * @property string|null $target
 * @property int $status_code
 * @property bool $is_auto
 * @property bool $is_active
 * @property int $hits
 */
class SeoRedirect extends Model
{
    protected $table = 'seo_redirects';

    /** کدهای مجاز. */
    public const CODES = [301 => '301 — دائمی', 302 => '302 — موقت', 307 => '307 — موقت (حفظ متد)', 410 => '410 — حذف‌شده'];

    /** نوع‌های تطبیق. */
    public const MATCH_TYPES = ['exact' => 'دقیقاً', 'prefix' => 'شروع با'];

    /**
     * @var list<string>
     */
    protected $fillable = ['source', 'source_hash', 'match_type', 'target', 'status_code', 'is_auto', 'is_active', 'hits', 'last_hit_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_auto' => 'boolean', 'is_active' => 'boolean', 'hits' => 'integer', 'status_code' => 'integer', 'last_hit_at' => 'datetime'];
    }

    /**
     * هش source همیشه هم‌زمان؛ کش نقشه‌ی ریدایرکت‌ها با هر تغییر پاک می‌شود.
     */
    protected static function booted(): void
    {
        static::saving(fn (self $r) => $r->source_hash = sha1($r->source));
        static::saved(fn () => RedirectService::flush());
        static::deleted(fn () => RedirectService::flush());
    }
}
