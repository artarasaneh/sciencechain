<?php

namespace App\Support;

use App\Models\Page;
use App\Models\Setting;

/**
 * «عمومی ‹ پیغام کوکی» — رضایت کوکی طبق GDPR/ePrivacy (۲۰۲۶-۱۰-۱۵، تصمیم‌های کاربر):
 * کوکی‌های غیرضروری فقط بعد از رضایت صریح؛ «پذیرش همه» و «رد همه» هم‌اندازه؛ انتخاب به‌تفکیک دسته
 * (ضروری همیشه روشن + تحلیلی/بازاریابی/عملکردی)؛ رضایت با نسخه و انقضا (پیش‌فرض ۶ ماه) در کوکی
 * `bsc_consent` و ثبت ناشناس در سرور (اثبات رضایت، GDPR ماده ۷)؛ پس‌گرفتن به همان سادگی (آیکون
 * شناور + هر لینک `#cookie-settings`). اسکریپت غیرضروری با برچسب استاندارد مسدود می‌ماند:
 * `<script type="text/plain" data-cookie-category="analytics">` (یا `data-src` برای فایل بیرونی)،
 * و `<iframe data-cookie-category="functional" data-src="...">`.
 *
 * نقشه‌ی کامل فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/cookie-notice.blade.php
 */
class CookieConsent
{
    /** موقعیت‌ها؛ `disabled` = بدون سیستم رضایت ⇒ همه‌ی اسکریپت‌های برچسب‌دار بی‌درنگ اجرا می‌شوند. */
    public const POSITIONS = ['disabled', 'bottom-bar', 'bottom-left', 'bottom-center', 'bottom-right', 'top-left', 'top-right'];

    /** دسته‌های قابل انتخاب (ضروری جدا و همیشه روشن است). */
    public const CATEGORIES = ['analytics', 'marketing', 'functional'];

    /** نام کوکی رضایت روی مرورگر بازدیدکننده. */
    public const COOKIE = 'bsc_consent';

    /** مدت اعتبار رضایت (روز) — ۶ ماه توصیه‌ی CNIL، سقف ۱۳ ماه (۳۹۵ روز). */
    public const DEFAULT_DAYS = 182;
    public const MAX_DAYS = 395;

    /**
     * متن‌های پیش‌فرض فارسی (کلید Setting بدون پیشوند `bootstrap_theme_cookie_`).
     *
     * @return array<string, string>
     */
    public static function textDefaults(): array
    {
        return [
            'title' => 'ما از کوکی استفاده می‌کنیم',
            'text' => 'کوکی‌های ضروری برای کارکرد درست سایت (ورود، سبد خرید، امنیت) همیشه فعال‌اند. با اجازه‌ی شما از کوکی‌های دیگر برای تحلیل بازدید، تبلیغات و امکانات بیشتر استفاده می‌کنیم. می‌توانید همه را بپذیرید، رد کنید یا دسته‌ها را جداگانه انتخاب کنید.',
            'accept_text' => 'پذیرش همه',
            'reject_text' => 'رد همه',
            'settings_text' => 'تنظیمات',
            'save_text' => 'ذخیره‌ی انتخاب‌ها',
            'policy_text' => 'بیشتر بدانید',
            'modal_title' => 'تنظیمات کوکی',
            'necessary_title' => 'ضروری',
            'necessary_desc' => 'برای کارکرد پایه‌ی سایت لازم‌اند (نشست ورود، سبد خرید، امنیت فرم‌ها) و قابل خاموش‌کردن نیستند.',
            'analytics_title' => 'تحلیلی و آماری',
            'analytics_desc' => 'به ما کمک می‌کنند بفهمیم بازدیدکننده‌ها چطور از سایت استفاده می‌کنند (مثل Google Analytics)؛ اطلاعات به‌صورت کلی جمع‌آوری می‌شود.',
            'marketing_title' => 'بازاریابی و تبلیغات',
            'marketing_desc' => 'برای نمایش تبلیغات مرتبط‌تر و سنجش کمپین‌ها، گاهی در سایت‌های دیگر هم، استفاده می‌شوند.',
            'functional_title' => 'عملکردی و ترجیحات',
            'functional_desc' => 'امکانات بیشتر مثل گفتگوی آنلاین یا ویدیوهای جاسازی‌شده (یوتیوب، آپارات) را فعال می‌کنند.',
        ];
    }

    /**
     * همه‌ی تنظیمات ذخیره‌شده (برای پنل و رندر).
     *
     * @return array<string, mixed>
     */
    public static function settings(): array
    {
        $s = [
            'position' => (string) Setting::get('bootstrap_theme_cookie_notice_position', 'disabled'),
            'days' => self::days(),
            'version' => max(1, (int) Setting::get('bootstrap_theme_cookie_version', 1)),
            'fab' => filter_var(Setting::get('bootstrap_theme_cookie_fab_enabled', true), FILTER_VALIDATE_BOOLEAN),
            'policy_page' => (string) Setting::get('bootstrap_theme_cookie_policy_page', ''),
        ];
        foreach (self::textDefaults() as $key => $default) {
            $s[$key] = (string) Setting::get('bootstrap_theme_cookie_' . $key, $default);
        }

        return $s;
    }

    /**
     * مدت اعتبار رضایت (روز)، محدود به ۱..۳۹۵.
     */
    public static function days(): int
    {
        return max(1, min(self::MAX_DAYS, (int) Setting::get('bootstrap_theme_cookie_days', self::DEFAULT_DAYS)));
    }

    /**
     * پیکربندی موتور JS سایت (window.BSC_COOKIE) — منبع واحد رندر بنر/پنجره (هم سایت، هم پیش‌نمایش زنده).
     *
     * @return array<string, mixed>
     */
    public static function config(): array
    {
        $s = self::settings();
        $s['policy_url'] = self::policyUrl($s['policy_page']);
        $s['endpoint'] = route('cookie-consent.store');
        $s['cookie'] = self::COOKIE;
        $s['categories'] = self::CATEGORIES;

        return $s;
    }

    /**
     * آدرس برگه‌ی سیاست کوکی (`page:{id}`) یا '' (⇒ لینک «بیشتر بدانید» نمایش داده نمی‌شود).
     */
    public static function policyUrl(string $value): string
    {
        if (! preg_match('/^page:(\d+)$/', $value, $m)) {
            return '';
        }
        $slug = Page::whereKey((int) $m[1])->value('slug');

        return $slug ? route('page.show', $slug) : '';
    }
}
