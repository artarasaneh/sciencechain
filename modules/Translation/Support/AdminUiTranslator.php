<?php

namespace Modules\Translation\Support;

use Modules\Translation\Models\TranslationString;

/**
 * ترجمه‌ی رابط **پنل مدیریت** روی خروجی نهایی HTML.
 *
 * چرا این‌طور و نه `__()` در ویوها؟ اندازه‌گیری ۲۰۲۶-۱۱-۲۶: پنل ۱۹۳ فایل ویو، ۲۷٬۱۷۳ خط و
 * ۱٬۸۴۶ رشته‌ی فارسیِ ثابت دارد. ویرایش دستی همه‌ی آن‌ها هم چند جلسه کار است هم پرریسک (دام‌های
 * parse بلید در `docs/ARCHITECTURE.md`: `@php` داخل کامنت، `@php($x=…)` یک‌خطی، `ltrim` پارشال‌ها).
 * در عوض همان الگوی تزریق سطح-response پروژه (`InjectAdminToolbar`) به‌کار می‌رود: یک فرهنگ
 * «فارسی ⇒ ترجمه» روی متن خروجی اعمال می‌شود و **کل** پنل — شامل ماژول‌های فروشگاه/سئو/
 * آرت‌منتور و کاستومایزر — بدون یک خط تغییر در ویوها پوشش داده می‌شود.
 *
 * ایمنی جایگزینی (مهم): HTML دوباره سریال نمی‌شود. فقط
 * (۱) متنِ بین دو تگ و (۲) چند ویژگی‌ی مشخص (title/placeholder/aria-label/alt) عوض می‌شوند؛
 * محتوای `<script>`، `<style>`، `<pre>`، `<code>` و `<textarea>` (محتوای خودِ کاربر) اصلاً لمس
 * نمی‌شود. تطبیق هم **دقیق** است (بعد از یکدست‌کردن فاصله‌ها)، نه جست‌وجوی زیررشته‌ای — پس
 * هیچ‌وقت نیمی از یک کلمه یا یک شناسه‌ی فنی عوض نمی‌شود.
 */
class AdminUiTranslator
{
    /** گروه این رشته‌ها در جدول `translation_strings`. */
    public const GROUP = 'admin_ui';

    /** سقف رشته‌های تازه‌ای که در هر درخواست ثبت می‌شوند (جلوگیری از نوشتن سنگین). */
    private const COLLECT_LIMIT = 60;

    /** بیشینه‌ی طول یک رشته‌ی قابل‌ترجمه (متن‌های بلندتر معمولاً محتوای کاربرند). */
    private const MAX_LEN = 300;

    /** ویژگی‌هایی که متنشان به کاربر نشان داده می‌شود. */
    private const ATTRS = ['title', 'placeholder', 'aria-label', 'alt'];

    /** بخش‌هایی که محتوایشان هرگز ترجمه نمی‌شود. */
    private const SKIP_TAGS = ['script', 'style', 'pre', 'code', 'textarea'];

    /** @var array<string, string>|null فرهنگ زبان جاری پنل */
    private static ?array $map = null;

    /** @var string|null زبانی که $map برای آن ساخته شده */
    private static ?string $mapLocale = null;

    /** @var array<int, string> رشته‌های تازه‌ی همین درخواست (هنوز ترجمه ندارند) */
    private static array $seen = [];

    /**
     * ترجمه‌ی HTML پنل به زبان داده‌شده (بدون تغییر، اگر زبان همان زبان پیش‌فرض باشد).
     *
     * @param  string  $html
     * @param  string  $locale
     * @return string
     */
    public static function apply(string $html, string $locale): string
    {
        if ($locale === Locales::defaultCode()) {
            return $html;
        }

        self::$seen = [];
        $map = self::map($locale);

        $out = self::eachTranslatableChunk($html, function (string $chunk) use ($map): string {
            $chunk = self::replaceTexts($chunk, $map);

            return self::replaceAttributes($chunk, $map);
        });

        // `lang` درست شود تا صفحه با متن انگلیسی، فارسی اعلام نشود.
        // ⚠️ `dir` عمداً دست‌نخورده می‌ماند: چیدمان پنل کاملاً RTL طراحی شده (سایدبار راست،
        // حاشیه‌های یک‌طرفه) و برگرداندنش به LTR ظاهر پنل را می‌شکند — محدودیت ثبت‌شده در README.
        $language = Locales::byCode($locale);
        if ($language !== null) {
            $out = HeadTags::rewriteHtmlTag($out, $language->code, self::htmlDir($out));
        }

        self::collect($locale);

        return $out;
    }

    /**
     * جهت فعلیِ تگ `<html>` (دست‌نخورده نگه داشته می‌شود).
     *
     * @param  string  $html
     * @return string
     */
    private static function htmlDir(string $html): string
    {
        return preg_match('/<html\b[^>]*\bdir\s*=\s*"(rtl|ltr)"/i', $html, $m) ? $m[1] : 'rtl';
    }

    /**
     * فرهنگ یک زبان: ترجمه‌های ذخیره‌شده‌ی پنل روی ترجمه‌های پیش‌فرضِ همراه ماژول.
     *
     * @param  string  $locale
     * @return array<string, string>
     */
    public static function map(string $locale): array
    {
        if (self::$map !== null && self::$mapLocale === $locale) {
            return self::$map;
        }

        $seed = self::seed($locale);
        $saved = array_filter(Strings::map($locale, self::GROUP), fn ($v) => trim((string) $v) !== '');

        self::$mapLocale = $locale;
        self::$map = array_merge($seed, $saved);

        return self::$map;
    }

    /**
     * ترجمه‌های پیش‌فرضِ همراه ماژول برای یک زبان (فایل داده، نه دیتابیس).
     *
     * @param  string  $locale
     * @return array<string, string>
     */
    public static function seed(string $locale): array
    {
        $path = module_path('translation', 'Database/data/admin-ui-' . $locale . '.php');

        if (! is_file($path)) {
            return [];
        }

        $rows = require $path;

        return is_array($rows) ? $rows : [];
    }

    /**
     * اجرای یک تبدیل روی همه‌ی بخش‌های قابل‌ترجمه‌ی HTML (بیرون از script/style/pre/code/textarea).
     *
     * @param  string  $html
     * @param  callable(string): string  $callback
     * @return string
     */
    private static function eachTranslatableChunk(string $html, callable $callback): string
    {
        $pattern = '#(<(' . implode('|', self::SKIP_TAGS) . ')\b[^>]*>.*?</\2\s*>)#is';
        $parts = preg_split($pattern, $html, -1, PREG_SPLIT_DELIM_CAPTURE);

        if (! is_array($parts)) {
            return $html;
        }

        // ⚠️ `PREG_SPLIT_DELIM_CAPTURE` **هر دو** گروه را برمی‌گرداند: کل بلوک جداکننده و بعد از
        // آن نام تگِ گروه دوم (`script`/`style`/…). اگر آن نام تگ هم به خروجی اضافه شود، متنِ
        // «script style» بالای صفحه ظاهر می‌شود — پس عمداً دور ریخته می‌شود.
        $out = '';
        $dropNext = false;
        foreach ($parts as $part) {
            if ($dropNext) {
                $dropNext = false;

                continue; // نام تگ، نه محتوا
            }
            if ($part !== '' && preg_match($pattern, $part) === 1) {
                $out .= $part;   // بلوک محافظت‌شده، دست‌نخورده
                $dropNext = true;

                continue;
            }
            $out .= $callback($part);
        }

        return $out;
    }

    /**
     * جایگزینی متنِ بین تگ‌ها.
     *
     * @param  string  $chunk
     * @param  array<string, string>  $map
     * @return string
     */
    private static function replaceTexts(string $chunk, array $map): string
    {
        return (string) preg_replace_callback('/>([^<>]+)</u', function (array $m) use ($map): string {
            return '>' . self::swap($m[1], $map) . '<';
        }, $chunk);
    }

    /**
     * جایگزینی مقدار ویژگی‌های نمایشی.
     *
     * @param  string  $chunk
     * @param  array<string, string>  $map
     * @return string
     */
    private static function replaceAttributes(string $chunk, array $map): string
    {
        $attrs = implode('|', self::ATTRS);

        return (string) preg_replace_callback('/\b(' . $attrs . ')="([^"]*)"/u', function (array $m) use ($map): string {
            return $m[1] . '="' . self::swap($m[2], $map, true) . '"';
        }, $chunk);
    }

    /**
     * یک قطعه متن را — با حفظ فاصله‌های ابتدا/انتها — ترجمه می‌کند؛ اگر ترجمه نداشت، ثبتش می‌کند.
     *
     * @param  string  $raw
     * @param  array<string, string>  $map
     * @param  bool  $isAttribute
     * @return string
     */
    private static function swap(string $raw, array $map, bool $isAttribute = false): string
    {
        $key = self::normalize($raw);

        if ($key === '' || ! self::translatable($key)) {
            return $raw;
        }

        if (isset($map[$key])) {
            $value = e($map[$key], false);

            if ($isAttribute) {
                return $value;
            }

            // فاصله/خط‌های ابتدا و انتها عیناً حفظ می‌شوند تا چیدمان HTML عوض نشود
            preg_match('/^(\s*)(.*?)(\s*)$/su', $raw, $m);

            return $m[1] . $value . $m[3];
        }

        if (count(self::$seen) < self::COLLECT_LIMIT && ! in_array($key, self::$seen, true)) {
            self::$seen[] = $key;
        }

        return $raw;
    }

    /**
     * یکدست‌کردن فاصله‌ها (کلید فرهنگ همیشه شکل یکدست است).
     *
     * @param  string  $text
     * @return string
     */
    public static function normalize(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * آیا این رشته ارزش ترجمه دارد؟ (فارسی باشد، خیلی بلند نباشد، کد/عدد/آدرس نباشد)
     *
     * @param  string  $key
     * @return bool
     */
    public static function translatable(string $key): bool
    {
        if (mb_strlen($key) < 2 || mb_strlen($key) > self::MAX_LEN) {
            return false;
        }

        // دست‌کم دو حرف فارسیِ پشت‌سرهم: «،» یا «۱۲۳» یا نشانه‌های تنها، رشته‌ی قابل ترجمه نیستند
        if (! preg_match('/\p{Arabic}{2,}/u', $key)) {
            return false;
        }

        // قطعه‌ای از وسط یک جمله که با تگ درون‌خطی (<b>, <code>, …) بریده شده و با نشانه‌ی
        // پایانی شروع می‌شود، یک «رشته‌ی رابط» نیست و نباید در فهرست ترجمه بیاید
        if (preg_match('/^[\)\]\}،؛:.!؟?»]/u', $key)) {
            return false;
        }

        // توکن‌های قالب/آلپاین که ممکن است رندر نشده باشند
        return ! str_contains($key, '{{') && ! str_contains($key, '{!!');
    }

    /**
     * ثبت رشته‌های تازه‌ی این درخواست با مقدار خالی، تا در «ترجمه‌ی رشته‌ها ‹ پنل مدیریت» دیده و
     * پر شوند. این‌طور کل پنل (شامل ماژول‌ها) بدون فهرست‌کردن دستی ۱٬۸۴۶ رشته قابل ترجمه می‌شود.
     *
     * @param  string  $locale
     * @return void
     */
    private static function collect(string $locale): void
    {
        if (self::$seen === []) {
            return;
        }

        try {
            $existing = TranslationString::query()
                ->where('locale', $locale)->where('group', self::GROUP)
                ->whereIn('key', self::$seen)->pluck('key')->all();

            $rows = [];
            foreach (array_diff(self::$seen, $existing) as $key) {
                $rows[] = ['locale' => $locale, 'group' => self::GROUP, 'key' => $key,
                    'value' => null, 'created_at' => now(), 'updated_at' => now()];
            }

            if ($rows !== []) {
                TranslationString::query()->insertOrIgnore($rows);
            }
        } catch (\Throwable) {
            // جدول نیست یا دیتابیس فقط-خواندنی است — ترجمه‌ی صفحه به‌هرحال انجام شده
        }

        self::$seen = [];
    }

    /**
     * خالی‌کردن حافظه‌ی فرهنگ (بعد از ذخیره در پنل / در تست).
     *
     * @return void
     */
    public static function flush(): void
    {
        self::$map = null;
        self::$mapLocale = null;
        self::$seen = [];
    }
}
