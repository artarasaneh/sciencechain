<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * «تایپوگرافی» — فونت‌های دلخواه آپلودی (@font-face)، فونت‌های ویرایشگرها («افزودن فونت به Arta CMS») و فونت‌های
 * گوگل (اختیاری). نقشه‌ی کامل فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/typography.blade.php
 *
 * فونت‌های گوگل تنها استثنای آگاهانه‌ی قانون «CDN فونت ممنوع» هستند (تصمیم کاربر ۲۰۲۶-۱۰-۱۶) و طوری ساخته شده‌اند
 * که برای ThemeForest/GDPR امن بمانند: پیش‌فرض خاموش (opt-in صریح ادمین)، فقط روی سایت و بوم ویرایشگر (هرگز روی خودِ
 * پنل مدیریت)، فقط از API رسمی css2 با display=swap، و همه‌ی فونت‌های گوگل مجوز OFL/Apache دارند (سازگار با فروش).
 */
class CustomFonts
{
    /** پسوندهای بین‌المللی فونت وب — به ترتیب `src` در @font-face (قدیمی‌ترین مرورگر اول برای eot). */
    public const FORMATS = [
        'eot' => 'embedded-opentype',
        'woff2' => 'woff2',
        'woff' => 'woff',
        'ttf' => 'truetype',
        'otf' => 'opentype',
        'svg' => 'svg',
    ];

    public const WEIGHTS = ['100', '200', '300', '400', '500', '600', '700', '800', '900'];

    public const STYLES = ['normal', 'italic'];

    /** فونت‌های داخلی که همیشه در دسترس‌اند (Vazirmatn + لیست @fontsource پروژه). */
    public const BUILT_IN = ['Vazirmatn', 'Roboto', 'Open Sans', 'Lato', 'Montserrat', 'Poppins', 'Inter', 'Playfair Display'];

    /** نام CSS فونت — بدون کاراکترهایی که از رشته‌ی CSS بیرون بزنند. */
    public const FAMILY_PATTERN = '/^[\p{L}\p{N} _-]{1,64}$/u';

    /** آدرس مجاز فایل فونت: آپلود همین سایت، http(s)، یا data-URI قدیمی (کارت تکیِ پیش از ۲۰۲۶-۱۰-۱۶). */
    public const URL_PATTERN = '#^(/storage/fonts/[A-Za-z0-9._-]+|https?://[^\s\'"()<>\\\\]+|data:[a-z\-/+.]+;base64,[A-Za-z0-9+/=]+)$#';

    /** سقف حجم آپلود (کیلوبایت). */
    public const MAX_KB = 20480;

    /**
     * فونت‌های دلخواه ذخیره‌شده: [{family, weight, style, files: {ext: url}}].
     *
     * @return array<int, array{family: string, weight: string, style: string, files: array<string, string>}>
     */
    public static function fonts(): array
    {
        $raw = json_decode((string) Setting::get('bootstrap_theme_typo_custom_fonts', ''), true);
        if (is_array($raw)) {
            return self::sanitizeFonts($raw);
        }

        // سازگاری: کارت تکیِ قدیمی (نام + یک فیلد برای هر پسوند) ⇒ یک آیتم
        $name = trim((string) Setting::get('bootstrap_theme_typo_custom_font_name', ''));
        $files = [];
        foreach (['otf', 'ttf', 'woff', 'woff2', 'svg'] as $ext) {
            $url = trim((string) Setting::get('bootstrap_theme_typo_custom_font_' . $ext, ''));
            if ($url !== '') {
                $files[$ext] = $url;
            }
        }

        return self::sanitizeFonts($name !== '' && $files ? [['family' => $name, 'files' => $files]] : []);
    }

    /**
     * فقط آیتم‌های معتبر (نام امن + حداقل یک فایل با آدرس امن)؛ وزن/سبک نامعتبر ⇒ ۴۰۰/normal.
     *
     * @param  array<int, mixed>  $items
     * @return array<int, array{family: string, weight: string, style: string, files: array<string, string>}>
     */
    public static function sanitizeFonts(array $items): array
    {
        $out = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $family = trim((string) ($item['family'] ?? ''));
            $files = [];
            foreach (array_keys(self::FORMATS) as $ext) {
                $url = trim((string) ($item['files'][$ext] ?? ''));
                if ($url !== '' && preg_match(self::URL_PATTERN, $url)) {
                    $files[$ext] = $url;
                }
            }
            $out[] = [
                'family' => $family,
                'weight' => in_array((string) ($item['weight'] ?? ''), self::WEIGHTS, true) ? (string) $item['weight'] : '400',
                'style' => in_array((string) ($item['style'] ?? ''), self::STYLES, true) ? (string) $item['style'] : 'normal',
                'files' => $files,
            ];
        }

        return $out;
    }

    /**
     * CSS کامل @font-face همه‌ی فونت‌های کامل (نام + حداقل یک فایل).
     */
    public static function fontFaceCss(): string
    {
        $css = '';
        foreach (self::fonts() as $f) {
            if (! preg_match(self::FAMILY_PATTERN, $f['family']) || ! $f['files']) {
                continue;
            }
            $src = [];
            foreach (self::FORMATS as $ext => $format) {
                if (isset($f['files'][$ext])) {
                    $url = $f['files'][$ext] . ($ext === 'eot' ? '?#iefix' : '');
                    $src[] = "url('" . $url . "') format('" . $format . "')";
                }
            }
            $css .= "@font-face{font-family:'" . $f['family'] . "';src:" . implode(',', $src)
                . ';font-weight:' . $f['weight'] . ';font-style:' . $f['style'] . ';font-display:swap}';
        }

        return $css;
    }

    /**
     * «بارگذاری فونت‌های گوگل» روشن است؟ (پیش‌فرض خاموش).
     */
    public static function googleEnabled(): bool
    {
        return filter_var(Setting::get('bootstrap_theme_typo_google_fonts_enabled', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * فهرست فونت‌های گوگل: هر خط/کامای فارسی «نام» یا «نام:وزن،وزن» ⇒ [['family' => ..., 'weights' => [...]]].
     *
     * @return array<int, array{family: string, weights: array<int, string>}>
     */
    public static function googleFonts(?string $raw = null): array
    {
        $raw ??= (string) Setting::get('bootstrap_theme_typo_google_fonts', '');
        $out = [];
        foreach (preg_split('/[\n;|]+/u', $raw) as $line) {
            [$family, $weights] = array_pad(explode(':', $line, 2), 2, '');
            $family = trim($family);
            if ($family === '' || ! preg_match(self::FAMILY_PATTERN, $family)) {
                continue;
            }
            $w = array_values(array_unique(array_intersect(
                array_map('trim', preg_split('/[,،\s]+/u', $weights)),
                self::WEIGHTS
            )));
            sort($w);
            $out[$family] = ['family' => $family, 'weights' => $w ?: ['400', '700']];
        }

        return array_values($out);
    }

    /**
     * آدرس API رسمی css2 گوگل ('' وقتی خاموش یا خالی).
     */
    public static function googleCssUrl(): string
    {
        if (! self::googleEnabled()) {
            return '';
        }
        $parts = [];
        foreach (self::googleFonts() as $g) {
            $parts[] = 'family=' . str_replace('%20', '+', rawurlencode($g['family'])) . ':wght@' . implode(';', $g['weights']);
        }

        return $parts ? 'https://fonts.googleapis.com/css2?' . implode('&', $parts) . '&display=swap' : '';
    }

    /**
     * «افزودن فونت به Arta CMS»: نام‌هایی که ادمین به ویرایشگرها اضافه کرده.
     *
     * @return array<int, string>
     */
    public static function editorFonts(): array
    {
        $raw = json_decode((string) Setting::get('bootstrap_theme_typo_editor_fonts', ''), true);
        if (! is_array($raw)) {
            // سازگاری: فیلد تکیِ قدیمی «خانواده فونت»
            $raw = [trim((string) Setting::get('bootstrap_theme_typo_wp_editor_font_family', ''))];
        }

        return array_values(array_unique(array_filter(array_map(
            fn ($f) => trim((string) $f),
            $raw
        ), fn ($f) => preg_match(self::FAMILY_PATTERN, $f))));
    }

    /**
     * همه‌ی خانواده‌های فونت قابل‌استفاده در ویرایشگرها (پاپ‌آپ استایل، آرت‌منتور): داخلی + دلخواه + گوگل (اگر روشن)
     * + «افزودن فونت به Arta CMS» — بدون تکرار.
     *
     * @return array<int, string>
     */
    public static function editorFamilies(): array
    {
        $families = self::BUILT_IN;
        foreach (self::fonts() as $f) {
            if (preg_match(self::FAMILY_PATTERN, $f['family']) && $f['files']) {
                $families[] = $f['family'];
            }
        }
        if (self::googleEnabled()) {
            foreach (self::googleFonts() as $g) {
                $families[] = $g['family'];
            }
        }

        return array_values(array_unique(array_merge($families, self::editorFonts())));
    }

    /**
     * HTML داخل <head> سایت و بوم ویرایشگر: @font-face فونت‌های دلخواه + لینک گوگل (اگر روشن). '' وقتی هیچ‌کدام.
     */
    public static function headHtml(): HtmlString
    {
        $html = '';
        $css = self::fontFaceCss();
        if ($css !== '') {
            $html .= '<style id="bscTypoFonts">' . $css . '</style>' . "\n";
        }
        $google = self::googleCssUrl();
        if ($google !== '') {
            $html .= '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n"
                . '<link rel="stylesheet" id="bscGoogleFonts" href="' . e($google) . '">' . "\n";
        }

        return new HtmlString($html);
    }

    /**
     * آیا محتوای فایل واقعاً همان فونتِ پسوندش است؟ (امضای باینری؛ SVG بدون اسکریپت/رویداد).
     */
    public static function looksLikeFont(UploadedFile $file, string $ext): bool
    {
        $head = (string) file_get_contents($file->getRealPath(), false, null, 0, 64);
        $sfnt = str_starts_with($head, "\x00\x01\x00\x00") || str_starts_with($head, 'true') || str_starts_with($head, 'OTTO');

        return match ($ext) {
            'woff2' => str_starts_with($head, 'wOF2'),
            'woff' => str_starts_with($head, 'wOFF'),
            'ttf', 'otf' => $sfnt,
            'eot' => strlen($head) >= 36 && substr($head, 34, 2) === 'LP',
            'svg' => self::isSafeSvgFont((string) file_get_contents($file->getRealPath())),
            default => false,
        };
    }

    /**
     * SVG فونت (قدیمی، فقط برای مرورگرهای خیلی قدیمی): باید <font داشته باشد و هیچ اسکریپت/رویداد/لینک js نداشته باشد —
     * چون از همان دامنه سرو می‌شود و باز کردن مستقیمش نباید XSS بسازد.
     */
    public static function isSafeSvgFont(string $svg): bool
    {
        return stripos($svg, '<svg') !== false
            && stripos($svg, '<font') !== false
            && ! preg_match('/<script|<foreignObject|\son[a-z]+\s*=|javascript:|<iframe|<embed|<object/i', $svg);
    }

    /**
     * ذخیره‌ی فایل فونت آپلودی در storage/app/public/fonts و برگرداندن آدرس نسبی (/storage/fonts/…) — مستقل از دامنه.
     */
    public static function store(UploadedFile $file, string $ext): string
    {
        $name = Str::uuid()->toString() . '.' . $ext;
        Storage::disk('public')->putFileAs('fonts', $file, $name);

        return '/storage/fonts/' . $name;
    }
}
