<?php

namespace Modules\Translation\Support;

use App\Models\Setting;

/**
 * بنر «این صفحه را به زبان خودت هم داریم» — ۲۰۲۶-۱۱-۲۸.
 *
 * ⚠️ عمداً **ریدایرکت خودکار نیست**. ریدایرکت بر اساس زبان مرورگر سه مشکل جدی دارد:
 * خزنده‌ی گوگل همیشه `Accept-Language` انگلیسی (یا هیچ) می‌فرستد و صفحه‌های زبان‌های دیگر
 * عملاً ایندکس نمی‌شوند؛ کاربری که آدرس فارسی را به‌عمد باز کرده پرت می‌شود؛ و آدرس اشتراکی
 * برای گیرنده چیز دیگری نشان می‌دهد. گوگل هم همین را توصیه می‌کند: پیشنهاد بده، جابه‌جا نکن.
 *
 * تشخیص **سمت مرورگر** انجام می‌شود (`navigator.languages`)، نه با هدر `Accept-Language`.
 * دلیل: خروجی صفحه برای همه‌ی بازدیدکننده‌ها یکسان می‌ماند، پس کش صفحه‌ی هسته
 * (`CacheGuestPages`) و هر کش لبه‌ای سر جایش می‌ماند و نیازی به هدر `Vary` نیست.
 *
 * پیش‌فرض **خاموش** است: تزریق یک نوار روی همه‌ی صفحه‌های یک سایت زنده باید تصمیم خودِ
 * مدیر باشد (`RULES.md` ۱.۴). روشن‌کردنش: «چندزبانگی ‹ زبان‌ها ‹ پیشنهاد زبان مرورگر».
 */
class LocaleBanner
{
    /** کلید تنظیم روشن/خاموش. */
    public const SETTING = 'translation_locale_banner';

    /** کلید متن پیشنهاد (در هر زبان جدا قابل ترجمه از «ترجمه‌ی رشته‌ها»). */
    public const SETTING_TEXT = 'translation_banner_text';

    /** کلید متن دکمه‌ی بستن. */
    public const SETTING_DISMISS = 'translation_banner_dismiss';

    public const DEFAULT_TEXT = 'This page is also available in :language';

    public const DEFAULT_DISMISS = 'Not now';

    /** نام کوکی «دیگر نشان نده». */
    public const COOKIE = 'arta_lang_hint';

    /**
     * آیا مدیر این بنر را روشن کرده؟
     *
     * @return bool
     */
    public static function enabled(): bool
    {
        return filter_var(Setting::get(self::SETTING, false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * داده‌ی بنر برای صفحه‌ی جاری: برای هر زبانِ **غیر از زبان جاری** که نسخه‌ی این صفحه را
     * دارد، آدرس و متن‌های همان زبان.
     *
     * @return array<string, mixed>
     */
    public static function data(): array
    {
        $alternates = PageContext::alternates();
        $currentCode = Locales::currentCode();

        if (count($alternates) < 2 || ! isset($alternates[$currentCode])) {
            return [];
        }

        $options = [];
        foreach ($alternates as $code => $alt) {
            if ($code === $currentCode) {
                continue;
            }
            /** @var \Modules\Translation\Models\Language $language */
            $language = $alt['language'];
            $label = $language->label();

            // متن‌ها در زبان **مقصد** خوانده می‌شوند (بنر انگلیسی باید انگلیسی باشد)
            [$text, $dismiss] = Locales::using($language, fn () => [
                (string) Setting::get(self::SETTING_TEXT, self::DEFAULT_TEXT),
                (string) Setting::get(self::SETTING_DISMISS, self::DEFAULT_DISMISS),
            ]);

            $options[] = [
                'code'     => $code,
                'base'     => strtolower(explode('-', $code)[0]),
                'label'    => $label,
                'dir'      => $language->dir(),
                'url'      => $alt['url'],
                'text'     => str_replace([':language', '%s'], $label, $text !== '' ? $text : self::DEFAULT_TEXT),
                'dismiss'  => $dismiss !== '' ? $dismiss : self::DEFAULT_DISMISS,
            ];
        }

        if ($options === []) {
            return [];
        }

        return [
            'current' => strtolower(explode('-', $currentCode)[0]),
            'cookie'  => self::COOKIE,
            'options' => $options,
        ];
    }

    /**
     * اسکریپت بنر (رشته‌ی خالی وقتی خاموش/تک‌زبانه/بدون نسخه‌ی زبان دیگر).
     *
     * @return string
     */
    public static function script(): string
    {
        if (! self::enabled() || ! Locales::multilingual()) {
            return '';
        }

        $data = self::data();
        if ($data === []) {
            return '';
        }

        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        return <<<HTML
<script id="arta-lang-hint" data-locale-banner>(function(){
var D = {$json};
try {
    if (document.cookie.indexOf(D.cookie + '=') !== -1) { return; }
    var prefs = (navigator.languages && navigator.languages.length) ? navigator.languages : [navigator.language || ''];
    var pick = null;
    for (var i = 0; i < prefs.length && !pick; i++) {
        var base = String(prefs[i] || '').toLowerCase().split('-')[0];
        if (!base) { continue; }
        if (base === D.current) { return; }           // بازدیدکننده همین حالا زبان خودش را می‌بیند
        for (var j = 0; j < D.options.length; j++) {
            if (D.options[j].base === base) { pick = D.options[j]; break; }
        }
    }
    if (!pick) { return; }

    var remember = function () {
        document.cookie = D.cookie + '=1; path=/; max-age=31536000; samesite=lax';
    };
    var bar = document.createElement('div');
    bar.setAttribute('dir', pick.dir);
    bar.setAttribute('role', 'region');
    bar.setAttribute('aria-label', pick.text);
    bar.style.cssText = 'position:fixed;z-index:2147483000;inset-inline:0;bottom:0;display:flex;flex-wrap:wrap;' +
        'align-items:center;justify-content:center;gap:12px;padding:12px 16px;background:#1f2937;color:#fff;' +
        'font:400 14px/1.6 system-ui,-apple-system,"Segoe UI",sans-serif;box-shadow:0 -2px 12px rgba(0,0,0,.18)';

    var msg = document.createElement('span');
    msg.textContent = pick.text;

    var go = document.createElement('a');
    go.href = pick.url;
    go.textContent = pick.label;
    go.setAttribute('hreflang', pick.code);
    go.style.cssText = 'background:#fff;color:#1f2937;text-decoration:none;font-weight:600;padding:6px 16px;border-radius:8px';
    go.addEventListener('click', remember);

    var no = document.createElement('button');
    no.type = 'button';
    no.textContent = pick.dismiss;
    no.style.cssText = 'background:transparent;color:#d1d5db;border:0;cursor:pointer;font:inherit;text-decoration:underline';
    no.addEventListener('click', function () { remember(); bar.remove(); });

    bar.appendChild(msg); bar.appendChild(go); bar.appendChild(no);
    document.body.appendChild(bar);
} catch (e) {}
})();</script>
HTML;
    }

    /**
     * تزریق اسکریپت پیش از `</body>`.
     *
     * @param  string  $content
     * @return string
     */
    public static function inject(string $content): string
    {
        if (str_contains($content, 'id="arta-lang-hint"')) {
            return $content;
        }

        $script = self::script();
        if ($script === '') {
            return $content;
        }

        $pos = strripos($content, '</body>');
        if ($pos === false) {
            return $content;
        }

        return substr($content, 0, $pos) . $script . "\n" . substr($content, $pos);
    }
}
