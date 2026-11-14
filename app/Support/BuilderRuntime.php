<?php

namespace App\Support;

/**
 * runtime آرت‌منتور (CSS پایه‌ی ویجت‌ها + اسکریپت‌های تعاملی: اسلایدر/تب/آکاردئون/شمارنده/ذرات/انیمیشن ورود/
 * سبد منو/...) برای محتوای آرت‌منتوری که **بیرون** از صفحه‌ی کامل آرت‌منتور رندر می‌شه: الگوهای دلخواه
 * (App\Support\PatternPage) و سربرگ/پاورقی ساخته‌شده با آرت‌منتور (`__header__`/`__footer__`).
 *
 * 🐛 قبلاً این محتوا فقط HTML + CSS واکنشگرا می‌گرفت، بدون runtime ⇒ ویجت‌های تعاملی نمایش داده می‌شدن ولی کار
 * نمی‌کردن (پاورقی آرت‌منتوری قالب پیش‌فرض فقط یک نسخه‌ی ناقص — انیمیشن ورود/ذرات/تب/آکاردئون — داشت).
 *
 * منبع واحد runtime: modules/ArtMentor/Resources/views/partials/_runtime_head|_runtime_scripts.blade.php
 * (همون فایل‌هایی که render.blade.php صفحه‌ی آرت‌منتوری هم include می‌کنه — یک کد، دو مصرف‌کننده).
 *
 * - block(): هر بلوک آرت‌منتوری رو در <div data-pb-page="{id}"> می‌پیچه (ویجت‌های صفحه‌محور مثل «سبد خرید منو»
 *   شناسه‌ی برگه‌ی خودشون رو از همین می‌خونن) و بار اول، بخش «سر» runtime رو جلوش می‌ذاره.
 * - tail(): درست قبل از @stack('scripts') لایوت، اگه در این درخواست بلوکی رندر شده: «سر» (دوباره — برای حالتی
 *   که بلوک اول داخل یک <template> تأخیری بوده و CSSش هنوز فعال نیست؛ تکرار CSS بی‌ضرره) + اسکریپت‌ها + یک
 *   MutationObserver که هر بلوک دیرتر واردشده (ساخت <template>های «سرعت و عملکرد») رو با pbInitScope راه می‌ندازه.
 * - صفحه‌ی آرت‌منتوری کامل (render.blade.php) خودش runtime داره ⇒ markPageRuntime() ⇒ هیچ‌چیز تکراری اضافه نمی‌شه.
 *
 * وضعیت در request()->attributes نگه داشته می‌شه (نه static) تا بین درخواست‌ها (تست‌ها/پردازه‌ی ماندگار) نشت نکنه.
 */
class BuilderRuntime
{
    private const USED = 'pb_runtime_used';

    private const HEAD = 'pb_runtime_head';

    private const PAGE = 'pb_runtime_page';

    /**
     * آدرس یک فایل استاتیک runtime آرت‌منتور (public/js|css/artmentor/*) با ?v=filemtime — ۲۰۲۶-۱۱-۱۰: کد/CSS ثابت
     * runtime دیگر inline در HTML هر صفحه تکرار نمی‌شود؛ مرورگر یک‌بار می‌گیرد و با هر تغییر فایل، نسخه‌ی تازه.
     *
     * @param  string  $path  مسیر نسبت به public (مثلاً 'js/artmentor/runtime-core.js')
     * @return string
     */
    public static function asset(string $path): string
    {
        return asset($path) . '?v=' . (@filemtime(real_public_path($path)) ?: 1);
    }

    /**
     * صفحه‌ی آرت‌منتوری کامل runtime رو خودش (در stackهای styles/scripts) داره.
     */
    public static function markPageRuntime(): void
    {
        request()->attributes->set(self::PAGE, true);
    }

    /**
     * یک بلوک محتوای آرت‌منتوری (HTML کانتینرها + CSS خودش) داخل صفحه‌ی قالب.
     */
    public static function block(int $pageId, string $html): string
    {
        return self::open() . '<div data-pb-page="' . $pageId . '">' . $html . '</div>';
    }

    /**
     * شروع یک بلوک آرت‌منتوری که wrapper خودش رو داره (سربرگ/پاورقی آرت‌منتوری: data-pb-page روی خودِ
     * <header>/<footer>): «سر» runtime بار اول + علامت‌گذاری برای tail().
     */
    public static function open(): string
    {
        $attrs = request()->attributes;
        $attrs->set(self::USED, true);
        if ($attrs->get(self::PAGE) || $attrs->get(self::HEAD)) {
            return '';
        }
        $attrs->set(self::HEAD, true);

        return view('artmentor::partials._runtime_head')->render();
    }

    /**
     * runtime اسکریپتی (یک‌بار، آخر صفحه) — '' وقتی بلوکی رندر نشده یا صفحه خودش runtime داره.
     */
    public static function tail(): string
    {
        $attrs = request()->attributes;
        if (! $attrs->get(self::USED) || $attrs->get(self::PAGE)) {
            return '';
        }

        // 🐛 ۲۰۲۶-۱۱-۰۹ (سئو فاز ۳): قبلاً همیشه full() ⇒ «سر» runtime (~۲۴KB CSS + لینک builder-animations.css) که open()
        // همین صفحه قبلاً چاپ کرده بود دوباره آخر صفحه تکرار می‌شد
        return ($attrs->get(self::HEAD) ? '' : view('artmentor::partials._runtime_head')->render())
            . view('artmentor::partials._runtime_scripts', ['page' => null])->render()
            . self::lateBlocksScript();
    }

    /**
     * runtime کامل بدون شرط — endpoint /_bsc/builder-runtime برای پیش‌نمایش زنده‌ی کاستومایزر
     * (frontend/partials/_builder_runtime_preview.blade.php قالب).
     */
    public static function full(): string
    {
        return view('artmentor::partials._runtime_head')->render()
            . view('artmentor::partials._runtime_scripts', ['page' => null])->render()
            . self::lateBlocksScript();
    }

    /**
     * بلوک‌هایی که بعد از لود صفحه وارد DOM می‌شن (ساخت <template>های تأخیری) هم راه بیفتن.
     */
    private static function lateBlocksScript(): string
    {
        return <<<'HTML'
<script>
    (function () {
        if (!window.pbInitScope || !window.MutationObserver) return;
        document.querySelectorAll('[data-pb-page]').forEach(function (el) { el.setAttribute('data-pb-ready', '1'); });
        new MutationObserver(function (records) {
            records.forEach(function (r) {
                r.addedNodes.forEach(function (n) {
                    if (n.nodeType !== 1) return;
                    var blocks = n.matches('[data-pb-page]') ? [n] : Array.prototype.slice.call(n.querySelectorAll('[data-pb-page]'));
                    blocks.forEach(function (b) {
                        if (b.getAttribute('data-pb-ready')) return;
                        b.setAttribute('data-pb-ready', '1');
                        window.pbInitScope(b);
                    });
                });
            });
        }).observe(document.body, { childList: true, subtree: true });
    })();
</script>
HTML;
    }
}
