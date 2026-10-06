<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «جعبه تماس سریع» — «پاورقی ‹ تنظیمات بیشتر ‹ تماس سریع» (برگه‌ی انتخاب‌شده)
 * + جزء «جعبه تماس سریع» در «سرعت و عملکرد ‹ اجزای تأخیر رندر» (ساخته شد به
 * انتخاب کاربر، ۲۰۲۶-۱۰-۰۶؛ پیش از این دراپ‌داون فقط UI+ذخیره بود).
 *
 * رفتار: وقتی یک برگه‌ی منتشرشده انتخاب شده، کلیک روی دکمه‌ی تماس «پاورقی
 * ثابت» به‌جای رفتن به «لینک مستقیم»، یک جعبه‌ی شناور با محتوای همون برگه باز
 * می‌کنه (اولویت با جعبه). «پیش‌فرض» ⇒ همون رفتار قبلی (لینک مستقیم).
 *
 * مصرف‌کننده: resources/themes/bootstrap-classic/views/frontend/partials/_footer.blade.php
 * فرانت (باز/بسته کردن، تأخیر، آینه‌ی پیش‌نمایش): frontend/partials/_quick_contact_assets.blade.php
 *
 * تأخیر: جعبه تا کلیک مخفیه ⇒ وقتی روشنه، محتوا داخل <template class="bs-qc-tpl">
 * (نه DOM زنده، نه دانلود تصاویر) تا اولین تعامل یا باز شدن جعبه — بدون CLS.
 */
class QuickContactBox
{
    /** کلید تنظیم دراپ‌داون «تماس سریع» (بدون پیشوند bootstrap_theme_) */
    public const SETTING = 'footer_extra_quick_contact_select';

    /**
     * سوییچ «سرعت و عملکرد ‹ اجزای تأخیر رندر ‹ جعبه تماس سریع».
     */
    public static function delayEnabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_speed_delay_quick_contact_box', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * محتوای برگه‌ی منتشرشده‌ی انتخاب‌شده (رشته‌ی خالی ⇒ جعبه‌ای نیست).
     */
    public static function content(): string
    {
        $html = bs_pattern_html(self::SETTING);

        return trim($html) === '' ? '' : $html;
    }

    /**
     * جعبه (مخفی تا کلیک) یا رشته‌ی خالی.
     */
    public static function render(): string
    {
        $content = self::content();
        if ($content === '') {
            return '';
        }
        $body = self::delayEnabled() ? '<template class="bs-qc-tpl">' . $content . '</template>' : $content;

        return '<div class="bs-fx-qc shadow" id="bsFxQc" data-qc-on role="dialog" aria-label="تماس سریع" hidden>'
            . '<button type="button" class="btn-close bs-fx-qc-close" aria-label="بستن"></button>'
            . '<div class="bs-fx-qc-body">' . $body . '</div></div>';
    }
}
