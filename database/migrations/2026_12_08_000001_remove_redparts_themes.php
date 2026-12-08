<?php

use App\Models\Theme;
use App\Services\ThemeService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * قالب‌های RedShop (default-shop) و «قالب نمایشی» (demo-theme) از هسته حذف شدند:
 * هر دو کپی/مشتق قالب تجاری RedParts (Kos، ThemeForest 24735474) بودند و لایسنس
 * Envato فقط برای یک سایت است — در بسته‌ی فروش ArtaCMS نمی‌توانند باشند.
 * سایتی که یکی از این دو فعالش بود به قالب پایه (bootstrap-classic) منتقل می‌شود؛
 * رکوردهایشان پاک می‌شود تا در «قالب‌ها» گزینه‌ای بی‌فایل نماند.
 */
return new class extends Migration
{
    private const REMOVED = ['default-shop', 'demo-theme'];

    /**
     * قالب پایه را در صورت نبود ثبت و جای قالب حذف‌شده‌ی فعال را با آن پر می‌کند.
     */
    public function up(): void
    {
        if (! Schema::hasTable('themes')) {
            return;
        }

        $base = Theme::firstOrCreate(
            ['slug' => ThemeService::BASE_THEME],
            [
                'name'          => 'بوت‌استرپ کلاسیک',
                'description'   => 'قالب پیش‌فرض سایت بر اساس Bootstrap 5 (self-hosted، بدون CDN).',
                'preview_image' => null,
                'is_active'     => false,
                'version'       => '1.0.0',
                'author'        => 'آرتا رسانه',
            ]
        );

        if (Theme::whereIn('slug', self::REMOVED)->where('is_active', true)->exists()) {
            Theme::query()->update(['is_active' => false]);
            $base->update(['is_active' => true]);
        }

        Theme::whereIn('slug', self::REMOVED)->delete();

        Cache::forget('active_theme');
    }

    /**
     * برگشت‌ناپذیر: فایل‌های این دو قالب از هسته حذف شده‌اند، پس ساختن دوباره‌ی
     * رکوردشان فقط گزینه‌ای بی‌فایل در «قالب‌ها» می‌سازد.
     */
    public function down(): void
    {
        //
    }
};
