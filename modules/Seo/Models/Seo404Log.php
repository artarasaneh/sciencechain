<?php

namespace Modules\Seo\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * یک آدرس شکسته (۴۰۴) با تعداد بازدید (ماژول سئو فاز ۴c). تصمیم کاربر: بدون IP/مرورگر.
 *
 * @property string $path
 * @property int $hits
 * @property bool $is_probe اسکن خودکار ربات/هکر (نه لینک شکسته‌ی واقعی)
 */
class Seo404Log extends Model
{
    protected $table = 'seo_404_logs';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = ['path', 'path_hash', 'is_probe', 'hits', 'first_seen_at', 'last_seen_at', 'last_referrer'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['hits' => 'integer', 'is_probe' => 'boolean', 'first_seen_at' => 'datetime', 'last_seen_at' => 'datetime'];
    }
}
