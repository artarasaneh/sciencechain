<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * زبان پیش‌فرض سایت از `config('app.locale')` (روی این پروژه: fa) ساخته می‌شود — با پیشوند
 * **خالی**، تا نصب ماژول روی یک سایت زنده هیچ آدرسی را عوض نکند.
 *
 * هیچ ردیفی در `translation_links` ساخته نمی‌شود: محتوای بدون پیوند، طبق قاعده‌ی ماژول،
 * از قبل متعلق به زبان پیش‌فرض است.
 */
return new class extends Migration
{
    /** نام/جهت/hreflang پیش‌فرض زبان‌های پرکاربرد (برای پیش‌پر کردن فرم). */
    public const KNOWN = [
        'fa' => ['name' => 'فارسی', 'native' => 'فارسی', 'locale' => 'fa_IR', 'hreflang' => 'fa-IR', 'dir' => 'rtl', 'flag' => '🇮🇷'],
        'en' => ['name' => 'انگلیسی', 'native' => 'English', 'locale' => 'en_US', 'hreflang' => 'en', 'dir' => 'ltr', 'flag' => '🇬🇧'],
        'ar' => ['name' => 'عربی', 'native' => 'العربية', 'locale' => 'ar', 'hreflang' => 'ar', 'dir' => 'rtl', 'flag' => '🇸🇦'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('translation_languages')) {
            return;
        }
        if (DB::table('translation_languages')->exists()) {
            return; // قبلاً ساخته شده (اجرای دوباره‌ی migration)
        }

        $code = (string) (config('app.locale') ?: 'fa');
        $meta = self::KNOWN[$code] ?? ['name' => $code, 'native' => $code, 'locale' => $code, 'hreflang' => $code, 'dir' => 'rtl', 'flag' => null];

        DB::table('translation_languages')->insert([
            'code'         => $code,
            'url_prefix'   => '',           // زبان پیش‌فرض: بدون پیشوند
            'name'         => $meta['name'],
            'native_name'  => $meta['native'],
            'locale'       => $meta['locale'],
            'hreflang'     => $meta['hreflang'],
            'direction'    => $meta['dir'],
            'flag'         => $meta['flag'],
            'is_default'   => true,
            'is_active'    => true,
            'order_column' => 0,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);
    }

    public function down(): void
    {
        if (Schema::hasTable('translation_languages')) {
            DB::table('translation_languages')->where('is_default', true)->delete();
        }
    }
};
