<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * رفع CLS قالب تک‌نوشته (گزارش سئوی ۴ آذر ۱۴۰۵، بند ۵) — ۲۰۲۶-۱۱-۲۵.
 *
 * در «قالب تک‌نوشته»ی artarasaneh.com بردکرامب و جعبه‌ی مشخصات زیر H1 دو ویجت «HTML» بودند که
 * محتوایشان را یک اسکریپت درون‌خطی از JSON-LD می‌ساخت. روی گوشی کند این کار بعد از نمایش اول
 * انجام می‌شد: ارتفاع nav از ۲۴ به ۷۲ و ul از ۰ به ۱۸۶ پیکسل می‌رسید ⇒ اولین H2 حدود ۲۲۶ پیکسل
 * پایین می‌پرید (CLS داده‌ی میدانی ۰٫۶ در برابر ۰٫۰۲۵ آزمایشگاهی).
 *
 * این migration همان دو ویجت را به ویجت‌های سمت‌سروریِ تازه (`breadcrumb` و `post-meta`) تبدیل
 * می‌کند. شناسه، استایل، چیدمان و تنظیمات پیشرفته‌ی ویجت (از جمله کلاس‌های `ar-crumbs`/`ar-post-meta`
 * که CSS قالب به آن‌ها وصل است) دست‌نخورده می‌مانند ⇒ ظاهر عوض نمی‌شود، فقط HTML از سرور می‌آید.
 *
 * فقط ویجت‌های `html` که در محتوایشان `class="ar-crumbs"` یا `class="ar-meta-list"` دارند عوض
 * می‌شوند؛ هر برگه/نوشته‌ی دیگری دست نمی‌خورد. قابل‌تکرار است (بار دوم چیزی برای عوض‌کردن نیست).
 */
return new class extends Migration
{
    /**
     * تبدیل ویجت‌های HTML جاوااسکریپتی به ویجت‌های سمت سرور.
     */
    public function up(): void
    {
        foreach ([['pages', 'config'], ['posts', 'builder_data']] as [$table, $column]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }
            DB::table($table)->select('id', $column)->orderBy('id')->chunk(100, function ($rows) use ($table, $column) {
                foreach ($rows as $row) {
                    $raw = $row->{$column};
                    if (! is_string($raw) || $raw === '' || (! str_contains($raw, 'ar-meta-list') && ! str_contains($raw, 'ar-crumbs'))) {
                        continue;
                    }
                    $cfg = json_decode($raw, true);
                    if (! is_array($cfg)) {
                        continue;
                    }
                    $changed = 0;
                    $cfg = $this->walk($cfg, $changed);
                    if ($changed > 0) {
                        DB::table($table)->where('id', $row->id)->update([$column => json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
                    }
                }
            });
        }
    }

    /**
     * جست‌وجوی بازگشتی در درخت سازنده و تبدیل ویجت‌های هدف.
     *
     * @param  array<mixed>  $node
     * @param  int  $changed
     * @return array<mixed>
     */
    private function walk(array $node, int &$changed): array
    {
        if (($node['widget'] ?? null) === 'html') {
            $html = (string) ($node['content']['html'] ?? '');
            $new = str_contains($html, 'class="ar-crumbs"') ? 'breadcrumb'
                : (str_contains($html, 'class="ar-meta-list"') ? 'post-meta' : null);
            if ($new !== null) {
                $node['widget'] = $new;
                $node['content'] = $new === 'breadcrumb'
                    ? ['skipUrls' => '/blog', 'showCurrent' => true]
                    : ['showAuthor' => true, 'showCategory' => true, 'showPublished' => true, 'showUpdated' => true, 'showReadingTime' => true];
                $changed++;

                return $node;
            }
        }
        foreach ($node as $key => $value) {
            if (is_array($value) && $key !== 'content') {
                $node[$key] = $this->walk($value, $changed);
            }
        }

        return $node;
    }

    /**
     * برگشت‌پذیر نیست: HTML قدیمیِ جاوااسکریپتی عمداً نگه داشته نمی‌شود (همان خروجی را سرور می‌سازد).
     */
    public function down(): void
    {
        // عمداً خالی
    }
};
