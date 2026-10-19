<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\Theme;
use Illuminate\Http\UploadedFile;

/**
 * «عمومی ‹ برچسب سفید» — جایگزینی نام/لوگوی آرتا رسانه و ArtaCMS با برند آژانس.
 *
 * فقط جاهایی که در این پروژه واقعاً وجود دارند (Honest Gap، RULES.md ۴.۵):
 *  - آیکون منو        ⇒ لوگوی بالای نوار کناری پنل مدیریت (جای 🖥)
 *  - نام/توضیح/تصویر  ⇒ کارت «بوت‌استرپ کلاسیک» در /admin/themes
 *  - نام هسته         ⇒ «ArtaCMS» در «به‌روزرسانی سیستم» و گزارش‌های مدیریتی (PDF/ایمیل هفتگی)
 *  - سازنده (نام/لینک) ⇒ «طراحی و توسعه توسط …» در پاورقی سایت + کارت قالب
 * نقشه‌ی کامل فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/white-label.blade.php
 */
class WhiteLabel
{
    /** قالبی که این تنظیمات مال آن است (کلیدهای bootstrap_theme_*). */
    public const THEME_SLUG = 'bootstrap-classic';

    public const DEFAULT_CORE_NAME = 'ArtaCMS';

    public const DEFAULT_AUTHOR_NAME = 'آرتا رسانه';

    public const DEFAULT_AUTHOR_LINK = 'https://artarasaneh.ir';

    /**
     * مقدار متنی یک فیلد (trim شده؛ '' وقتی تنظیم نشده).
     */
    private static function get(string $key): string
    {
        return trim((string) Setting::get('bootstrap_theme_wl_' . $key, ''));
    }

    /**
     * تصویر «آیکون منو» (data-URI یا آدرس)؛ '' ⇒ همان 🖥 پیش‌فرض.
     */
    public static function menuIcon(): string
    {
        return self::get('menu_icon');
    }

    /**
     * آپلود واقعی «آیکون منو» — به‌جای data-URI داخل DB (سقف قبلی ~۳۰KB، ستون settings مشترک پنل).
     * بلندترین ضلع ۲۵۶px (همون قرارداد HeaderSocial::storeImage برای آیکون‌های کوچک).
     */
    public static function storeMenuIcon(UploadedFile $file): string
    {
        return BrandingImageUpload::store($file, 'wl_menu_icon_', 256, 'آیکون');
    }

    /**
     * آپلود واقعی «تصویر قالب» (کارت قالب در /admin/themes) — بلندترین ضلع ۱۲۰۰px (کارت با
     * object-cover در h-40 رندر می‌شه، این اندازه برای صفحه‌های رتینا هم کافیه).
     */
    public static function storeThemeImage(UploadedFile $file): string
    {
        return BrandingImageUpload::store($file, 'wl_theme_image_', 1200, 'تصویر');
    }

    /**
     * نام هسته (جای «ArtaCMS»).
     */
    public static function coreName(): string
    {
        $name = self::get('plugin_name');

        return $name !== '' ? $name : self::DEFAULT_CORE_NAME;
    }

    /**
     * سازنده‌ی سایت: ['name' => …, 'link' => …|'']. نام خالی ⇒ آرتا رسانه با لینک خودش؛
     * نام دلخواه بدون لینک ⇒ متن ساده (لینک آرتا رسانه به نام دیگری نمی‌چسبد).
     *
     * @return array{name: string, link: string}
     */
    public static function author(): array
    {
        $name = self::get('author_name');
        if ($name === '') {
            return ['name' => self::DEFAULT_AUTHOR_NAME, 'link' => self::DEFAULT_AUTHOR_LINK];
        }

        return ['name' => $name, 'link' => self::safeLink(self::get('author_link'))];
    }

    /**
     * فقط http/https (جلوی javascript: و مشابه در href)؛ بقیه ⇒ ''.
     */
    public static function safeLink(string $link): string
    {
        return preg_match('#^https?://#i', $link) ? $link : '';
    }

    /**
     * داده‌ی نمایشی کارت یک قالب در /admin/themes — فقط «بوت‌استرپ کلاسیک» برچسب سفید می‌گیرد.
     *
     * @return array{name: string, description: string, image: string, author: string}
     */
    public static function themeCard(Theme $theme): array
    {
        $card = [
            'name'        => (string) $theme->name,
            'description' => (string) $theme->description,
            'image'       => $theme->preview_image ? asset($theme->preview_image) : '',
            'author'      => (string) $theme->author,
        ];
        if ($theme->slug !== self::THEME_SLUG) {
            return $card;
        }
        foreach (['name' => 'theme_name', 'description' => 'theme_description', 'image' => 'theme_image'] as $cardKey => $key) {
            $value = self::get($key);
            if ($value !== '') {
                $card[$cardKey] = $value;
            }
        }
        if (self::get('author_name') !== '') {
            $card['author'] = self::get('author_name');
        }

        return $card;
    }
}
