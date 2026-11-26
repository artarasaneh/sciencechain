<?php

namespace Modules\Translation\Support;

/**
 * تگ‌های سئوی چندزبانگی و اصلاح `<html lang/dir>` روی خروجی نهایی HTML.
 *
 * چرا روی خروجی و نه داخل قالب؟ `<html lang="fa" dir="rtl">` در لایوت **هر قالب** هاردکد
 * است (و قالب فعال یک کپی کامل و مستقل از لایوت هسته دارد — docs/ARCHITECTURE.md). راه
 * قابل‌اعتماد و مستقل از قالب، تزریق سطح-response است؛ همان الگوی
 * `App\Http\Middleware\InjectAdminToolbar` هسته.
 *
 * خروجی سئو (طبق مستندات گوگل برای سایت چندزبانه):
 * - یک `link rel=alternate hreflang` برای **هر** زبانی که واقعاً نسخه‌ی این صفحه را دارد،
 *   شامل خودِ همین زبان (self-reference اجباری است).
 * - `hreflang="x-default"` به نسخه‌ی زبان پیش‌فرض.
 * - `og:locale` زبان جاری + `og:locale:alternate` بقیه.
 * - canonical هر نسخه به **خودش** اشاره می‌کند (هسته با `route()` می‌سازد و پیشوند زبان
 *   خودبه‌خود داخلش است) — هرگز canonical متقابل بین زبان‌ها، چون آن یعنی «این صفحه را
 *   ایندکس نکن».
 */
class HeadTags
{
    /**
     * HTML تگ‌های hreflang و og:locale برای صفحه‌ی جاری (رشته‌ی خالی وقتی تک‌زبانه است).
     *
     * @return string
     */
    public static function html(): string
    {
        if (! Locales::multilingual()) {
            return '';
        }

        $alternates = PageContext::alternates();
        if (count($alternates) < 2) {
            return ''; // فقط یک نسخه دارد ⇒ hreflang بی‌معنی است
        }

        $defaultCode = Locales::defaultCode();
        $currentCode = Locales::currentCode();
        $lines = [];

        foreach ($alternates as $code => $alt) {
            $lines[] = '<link rel="alternate" hreflang="' . e($alt['language']->hreflangTag()) . '" href="' . e($alt['url']) . '">';
            if ($code === $defaultCode) {
                $lines[] = '<link rel="alternate" hreflang="x-default" href="' . e($alt['url']) . '">';
            }
        }

        foreach ($alternates as $code => $alt) {
            if ($code === $currentCode) {
                continue;
            }
            $lines[] = '<meta property="og:locale:alternate" content="' . e(self::ogLocale($alt['language']->appLocale())) . '">';
        }

        return implode("\n    ", $lines) . "\n";
    }

    /**
     * شکل درست `og:locale` (زیرخط، نه خط تیره): fa_IR, en_US.
     *
     * @param  string  $locale
     * @return string
     */
    public static function ogLocale(string $locale): string
    {
        return str_replace('-', '_', $locale);
    }

    /**
     * اصلاح خروجی HTML: lang/dir روی `<html>`، og:locale زبان جاری و افزودن تگ‌های hreflang.
     *
     * @param  string  $content
     * @return string
     */
    public static function inject(string $content): string
    {
        $language = Locales::current();
        if ($language === null) {
            return $content;
        }

        $content = self::rewriteHtmlTag($content, $language->code, $language->dir());

        if (Locales::multilingual()) {
            $og = self::ogLocale($language->appLocale());
            // og:locale هسته در لایوت قالب هاردکد است (fa_IR) ⇒ با زبان جاری جایگزین می‌شود
            $content = preg_replace(
                '/<meta property="og:locale" content="[^"]*"\s*\/?>/',
                '<meta property="og:locale" content="' . e($og) . '">',
                $content,
                1
            ) ?? $content;
        }

        $tags = self::html();
        if ($tags !== '' && ! str_contains($content, 'rel="alternate" hreflang=')) {
            $pos = stripos($content, '</head>');
            if ($pos !== false) {
                $content = substr($content, 0, $pos) . '    ' . $tags . substr($content, $pos);
            }
        }

        return $content;
    }

    /**
     * جایگزینی (یا افزودن) ویژگی‌های lang و dir روی تگ `<html>`.
     *
     * @param  string  $content
     * @param  string  $lang
     * @param  string  $dir
     * @return string
     */
    public static function rewriteHtmlTag(string $content, string $lang, string $dir): string
    {
        return (string) preg_replace_callback('/<html\b([^>]*)>/i', function (array $m) use ($lang, $dir): string {
            $attrs = $m[1];

            $attrs = preg_match('/\blang\s*=\s*"[^"]*"/i', $attrs)
                ? (string) preg_replace('/\blang\s*=\s*"[^"]*"/i', 'lang="' . $lang . '"', $attrs, 1)
                : ' lang="' . $lang . '"' . $attrs;

            $attrs = preg_match('/\bdir\s*=\s*"[^"]*"/i', $attrs)
                ? (string) preg_replace('/\bdir\s*=\s*"[^"]*"/i', 'dir="' . $dir . '"', $attrs, 1)
                : ' dir="' . $dir . '"' . $attrs;

            return '<html' . $attrs . '>';
        }, $content, 1);
    }
}
