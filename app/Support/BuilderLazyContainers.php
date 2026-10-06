<?php

namespace App\Support;

use App\Models\Setting;

/**
 * «عناصر سازنده صفحه بدون سئو» — کانتینرهای آرت‌منتور با سوییچ «رندر با
 * تأخیر (بدون سئو)» (تب پیشرفته ‹ واکنشگرا، `advanced.lazyRender`) — جزء «عناصر
 * سازنده صفحه بدون سئو» در «سرعت و عملکرد ‹ اجزای تأخیر رندر» (انتخاب کاربر،
 * ۲۰۲۶-۱۰-۰۶: سوییچ دستی روی هر کانتینر).
 *
 * مصرف‌کننده: renderContainer() در modules/ArtMentor/Resources/views/partials/_render_functions.blade.php
 * اسکریپت ساخت: modules/ArtMentor/Resources/views/partials/_lazy_container_script.blade.php
 * راه‌اندازی دوباره‌ی ویجت‌های تعاملی: pbOnScope/pbInitScope در modules/ArtMentor/Resources/views/render.blade.php
 *
 * وقتی هر دو روشن‌ان، خودِ کانتینر (`.pb-c` — پس‌زمینه، روکش، ذرات، انیمیشن
 * ورود) زنده می‌مونه و فقط فرزندانش (`.pb-ci` + صفحه‌بندی) داخل
 * <template class="pb-lazy-tpl"> می‌رن (نه DOM زنده، نه تصاویر)؛ با نزدیک شدن به
 * دید یا اولین تعامل ساخته می‌شن (bsOnNearViewport هسته‌ی تم؛ بدون اون ⇒ فوراً)
 * ⇒ ساخت بیرون از دید، بدون CLS. ⚠️ محتوای این کانتینرها تا اون لحظه در HTML
 * صفحه نیست — فقط برای بخش‌های بدون ارزش سئو.
 */
class BuilderLazyContainers
{
    /**
     * سوییچ «سرعت و عملکرد ‹ اجزای تأخیر رندر ‹ عناصر سازنده صفحه بدون سئو».
     */
    public static function delayEnabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_speed_delay_page_builder_elements_no_seo', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * فرزندان این کانتینر با تأخیر ساخته بشن؟
     *
     * @param  array<string, mixed>  $container
     */
    public static function deferred(array $container): bool
    {
        return ! empty($container['advanced']['lazyRender']) && self::delayEnabled();
    }

    /**
     * تگ بازکننده‌ی template دور فرزندان کانتینر.
     */
    public static function open(): string
    {
        return '<template class="pb-lazy-tpl">';
    }

    /**
     * بستن template + اسکریپت ساخت (درست بعد از تگ بسته‌ی کانتینر میاد).
     */
    public static function close(): string
    {
        return '</template>';
    }

    /**
     * اسکریپت ساخت که درست بعد از تگ بسته‌ی کانتینر قرار می‌گیره.
     */
    public static function script(): string
    {
        return view('artmentor::partials._lazy_container_script')->render();
    }
}
