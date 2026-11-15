<?php

namespace Modules\Seo\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * وضعیت ایندکس یک آدرس در گوگل (آخرین پاسخ URL Inspection API) — ماژول سئو، ۲۰۲۶-۱۱-۱۵.
 *
 * @property string $url
 * @property string $bucket
 * @property ?string $coverage_state
 */
class SeoIndexStatus extends Model
{
    protected $table = 'seo_index_statuses';

    /** دسته‌بندی‌ها: کلید ⇒ [برچسب فارسی، رنگ Tailwind، توضیح «چه کار کنم»]. */
    public const BUCKETS = [
        'indexed' => ['ایندکس شده', 'emerald', 'در گوگل هست — کاری لازم نیست.'],
        'crawled_not_indexed' => ['کراول شده، ایندکس نشده', 'amber',
            'گوگل صفحه را خوانده و تصمیم گرفته ایندکس نکند. این قضاوت کیفی است: محتوای کوتاه/تکراری یا نسخه‌ی قوی‌تری از همان موضوع. درخواست ایندکس درستش نمی‌کند؛ محتوا را تقویت یا ادغام کنید.'],
        'discovered_not_indexed' => ['کشف شده، کراول نشده', 'sky',
            'گوگل آدرس را می‌شناسد ولی هنوز نخوانده — مسئله‌ی بودجه‌ی کراول و لینک داخلی است. از صفحه‌های مهم به این‌ها لینک بدهید و آدرس‌های کم‌ارزش را کم کنید.'],
        'duplicate' => ['تکراری / کنونیکال متفاوت', 'violet',
            'گوگل آدرس دیگری را نسخه‌ی اصلی می‌داند. کنونیکال و لینک‌های داخلی را یکدست کنید.'],
        'excluded' => ['عمداً خارج از ایندکس', 'gray',
            'نوایندکس یا بسته‌شده با robots — اگر عمدی است درست است.'],
        'error' => ['خطا در بررسی', 'rose', 'پاسخ سرچ کنسول خطا بود؛ متن خطا در ستون آخر.'],
        'unknown' => ['نامشخص', 'gray', 'هنوز بررسی نشده یا پاسخ قابل تفسیر نبود.'],
    ];

    /**
     * @var list<string>
     */
    protected $fillable = ['url', 'url_hash', 'subject_type', 'subject_id', 'bucket', 'verdict', 'coverage_state',
        'robots_state', 'indexing_state', 'page_fetch_state', 'google_canonical', 'user_canonical',
        'last_crawl_at', 'checked_at', 'error'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['last_crawl_at' => 'datetime', 'checked_at' => 'datetime'];
    }

    /**
     * هش آدرس همیشه هم‌زمان با خود آدرس.
     */
    protected static function booted(): void
    {
        static::saving(fn (self $s) => $s->url_hash = sha1($s->url));
    }

    /**
     * محتوای مرتبط (نوشته/برگه/پروژه/…)، اگر آدرس به یک مدل وصل باشد.
     *
     * @return MorphTo
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * برچسب فارسی دسته.
     */
    public function bucketLabel(): string
    {
        return self::BUCKETS[$this->bucket][0] ?? $this->bucket;
    }

    /**
     * رنگ دسته (پایه‌ی کلاس‌های Tailwind).
     */
    public function bucketColor(): string
    {
        return self::BUCKETS[$this->bucket][1] ?? 'gray';
    }

    /**
     * پیوند مستقیم ابزار بازرسی سرچ کنسول برای همین آدرس (دکمه‌ی رسمی «Request Indexing» آن‌جاست).
     *
     * @param  string  $siteUrl  شناسه‌ی property در سرچ کنسول
     * @return string
     */
    public function inspectUrl(string $siteUrl): string
    {
        return 'https://search.google.com/search-console/inspect?resource_id=' . rawurlencode($siteUrl)
            . '&id=' . rawurlencode($this->url);
    }
}
