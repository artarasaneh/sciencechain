<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Seo\Support\RedirectService;

/**
 * گزارش سئوی ۴ آذر ۱۴۰۵ (بند ۱ و ۲) — آدرس‌های بازمانده‌ی سایت وردپرسی/بوتبل:
 *
 *  ۱) ۴۱۰ خانوادگی برای /wp-content، /wp-includes، /wp-admin، /wp-json (هم زیر /academy و
 *     /digitalmarketting)، بایگانی تاریخ /YYYY[/MM[/DD]]، portfolio-tag، project-category و
 *     academy/product-tag. این‌ها قبلاً یا ۴۰۴ می‌دادند یا به صفحه‌ی اصلی ۳۰۱ می‌شدند که از نگاه
 *     گوگل soft 404 است.
 *  ۲) ۴۱۰ دقیق برای ۹۴ آدرس مرده (soft 404ها، خبرهای کریپتوی حذف‌شده، تکه‌نامک‌های فارسی).
 *  ۳) ۳۰۱ یک‌پرشی برای ۸۷ نامک قدیمی فارسی/انگلیسی به صفحه‌ی هم‌موضوع (۵۸ مقصد، همه زنده).
 *  ۴) ردیف‌های قدیمیِ همین خانواده‌ها (۲۰۶ مورد با مقصدهای بی‌ربط مثل /wp-includes/fonts ⇒
 *     /buy-company-site) به ۴۱۰ تبدیل می‌شوند — وگرنه «تطبیق دقیق» جلوی قانون خانوادگی را می‌گرفت.
 *  ۵) ریدایرکت‌های دائمیِ برگه‌های کمکی (قالب‌ها، هدر/فوتر، /homepage) از ۳۰۲ به ۳۰۱ (گوگل‌بات
 *     ۳۰۲ دیده بود و ۳۰۲ صفحه را در ایندکس نگه می‌دارد). /register و /compare دست‌نخورده‌اند
 *     (اگر روزی فعال شوند، ۳۰۱ کش‌شده در مرورگر آن‌ها را از کار می‌انداخت).
 *
 * ⚠️ این قانون‌ها **مخصوص artarasaneh.com** هستند، نه هسته‌ی ArtaCMS: جدول ریدایرکت هر سایت دیگری
 * (مشتری‌های قالب) نباید ۳۰۰ ردیف آدرس وردپرسیِ این سایت را بگیرد. پس فقط وقتی اجرا می‌شود که میزبان
 * سایت `artarasaneh.com` باشد (از `app.url`)، یا `ARTA_LEGACY_URL_RULES=true` در `.env` باشد
 * (برای استیجینگ/انتقال دامنه).
 *
 * داده در `modules/Seo/Database/data/legacy-url-rules.php`. قابل‌تکرار و افزایشی (RULES.md ۴.۱۱):
 * هیچ ردیفی حذف نمی‌شود، فقط افزودن یا به‌روزرسانی. تصمیم‌های «بند ۴» (مقاله‌های خارج از تخصص)
 * عمداً این‌جا نیستند؛ آن‌ها فقط با `php artisan seo:offniche --apply` اعمال می‌شوند.
 */
return new class extends Migration
{
    /** مسیرهایی که اگر ریدایرکتشان ۳۰۲ است باید ۳۰۱ شود. */
    private const PERMANENT_302 = ['/homepage', '/site-header', '/site-footer', '/post-template', '/category-template'];

    /**
     * نوشتن قوانین در جدول ریدایرکت‌ها.
     */
    public function up(): void
    {
        if (! Schema::hasTable('seo_redirects') || ! self::isTargetSite()) {
            return; // ماژول سئو نصب نیست، یا این سایت artarasaneh.com نیست
        }

        $rules = require __DIR__ . '/../data/legacy-url-rules.php';
        $now   = now();
        $hasActive = Schema::hasColumn('seo_redirects', 'is_active');

        // ── ۱) خانواده‌های ۴۱۰ («شروع با») ─────────────────────────────────────────
        foreach ($rules['gone_prefix'] as $source) {
            $this->put($source, 'prefix', null, 410, $now, $hasActive);
        }

        // ── ۲) ۴۱۰ دقیق ───────────────────────────────────────────────────────────
        foreach (array_merge($rules['gone_exact_files'], $rules['gone_exact']) as $source) {
            $this->put($source, 'exact', null, 410, $now, $hasActive);
        }

        // ── ۳) ۳۰۱ یک‌پرشی ────────────────────────────────────────────────────────
        foreach ($rules['moved'] as $source => $target) {
            $this->put($source, 'exact', $target, 301, $now, $hasActive);
        }

        // ── ۴) ردیف‌های قدیمیِ خانواده‌های ۴۱۰ ⇒ ۴۱۰ ───────────────────────────────
        $families = array_values(array_filter($rules['gone_prefix'], fn ($p) => ! preg_match('~^/\d{4}$~', $p)));
        DB::table('seo_redirects')
            ->select('id', 'source', 'status_code')
            ->orderBy('id')
            ->chunk(500, function ($rows) use ($families, $now) {
                $ids = [];
                foreach ($rows as $row) {
                    if ((int) $row->status_code === 410) {
                        continue;
                    }
                    $src = $row->source;
                    $isDate   = (bool) preg_match('~^/(19|20)\d{2}(/\d{1,2}){0,2}$~', $src);
                    $inFamily = false;
                    foreach ($families as $p) {
                        if ($src === $p || str_starts_with($src, $p . '/')) {
                            $inFamily = true;
                            break;
                        }
                    }
                    if ($isDate || $inFamily) {
                        $ids[] = $row->id;
                    }
                }
                if ($ids !== []) {
                    DB::table('seo_redirects')->whereIn('id', $ids)
                        ->update(['target' => null, 'status_code' => 410, 'match_type' => 'exact', 'updated_at' => $now]);
                }
            });

        // ── ۵) ۳۰۲های دائمی ⇒ ۳۰۱ ─────────────────────────────────────────────────
        DB::table('seo_redirects')
            ->whereIn('source', self::PERMANENT_302)
            ->where('status_code', 302)
            ->update(['status_code' => 301, 'updated_at' => $now]);

        RedirectService::flush();
    }

    /**
     * فقط سایت artarasaneh.com (یا با پرچم صریح `.env`). روی هر نصب دیگری این migration بی‌اثر است.
     *
     * @return bool
     */
    public static function isTargetSite(): bool
    {
        if (filter_var(env('ARTA_LEGACY_URL_RULES', false), FILTER_VALIDATE_BOOLEAN)) {
            return true;
        }
        $host = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));

        return $host === 'artarasaneh.com' || str_ends_with($host, '.artarasaneh.com');
    }

    /**
     * افزودن یا به‌روزرسانی یک قانون بر اساس `source_hash` (یکتا). ردیف دست‌ساز مدیر با همان
     * مسیر هم به مقدار گزارش به‌روز می‌شود — چون همین تصمیم‌ها در گزارش تأیید شده‌اند.
     *
     * @param  string  $source  مسیر یکسان‌شده
     * @param  'exact'|'prefix'  $matchType
     * @param  string|null  $target  مقصد (null برای ۴۱۰)
     * @param  int  $code
     * @param  \Illuminate\Support\Carbon  $now
     * @param  bool  $hasActive
     */
    private function put(string $source, string $matchType, ?string $target, int $code, $now, bool $hasActive): void
    {
        $values = [
            'source'     => $source,
            'match_type' => $matchType,
            'target'     => $target,
            'status_code' => $code,
            'is_auto'    => false,
            'updated_at' => $now,
        ];
        if ($hasActive) {
            $values['is_active'] = true;
        }
        $existing = DB::table('seo_redirects')->where('source_hash', sha1($source))->first(['id']);
        if ($existing !== null) {
            DB::table('seo_redirects')->where('id', $existing->id)->update($values);

            return;
        }
        DB::table('seo_redirects')->insert($values + [
            'source_hash' => sha1($source),
            'hits'        => 0,
            'created_at'  => $now,
        ]);
    }

    /**
     * برگشت‌پذیر نیست: قانون‌ها داده‌ی سئویی‌اند و مدیر می‌تواند از «سئو ‹ ریدایرکت‌ها» غیرفعالشان کند.
     */
    public function down(): void
    {
        // عمداً خالی — هیچ ریدایرکتی خودکار حذف نمی‌شود (RULES.md ۴.۱۱.۲)
    }
};
