<?php

namespace Modules\Translation\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Throwable;

/**
 * «الان کدام محتوا را نشان می‌دهیم؟» — بدون دست‌زدن به هیچ کنترلری.
 *
 * چرا این‌طور؟ تگ‌های hreflang و سوییچر زبان باید به **ترجمه‌ی همین صفحه** اشاره کنند، نه
 * به صفحه‌ی خانه (توصیه‌ی صریح گوگل). اگر می‌خواستیم هر کنترلر خودش محتوا را اعلام کند،
 * باید کنترلرهای هسته + فروشگاه + هر ماژول آینده را عوض می‌کردیم. در عوض از آدرس همین
 * درخواست، محتوا را پیدا می‌کنیم: برای هر نوع ترجمه‌شدنی، رکورد با نامک آخرین قطعه‌ی مسیر
 * را می‌خوانیم و اگر آدرس تولیدی‌اش دقیقاً همین مسیر بود، همان محتوای این صفحه است
 * (یعنی همه‌ی تنظیمات «پیوندهای یکتا» خودبه‌خود رعایت می‌شود).
 */
class PageContext
{
    /** کلید attribute درخواست: مسیر بدون پیشوند زبان. */
    public const PATH_ATTR = 'translation_path';

    /** @var Model|false|null نتیجه‌ی حافظه‌شده */
    private static Model|false|null $memo = null;

    /** @var Model|null محتوایی که صریحاً اعلام شده (برای کنترلرهای خاص) */
    private static ?Model $explicit = null;

    /**
     * اعلام صریح محتوای این صفحه (اختیاری؛ وقتی تشخیص از آدرس کافی نیست).
     *
     * @param  Model|null  $model
     * @return void
     */
    public static function set(?Model $model): void
    {
        self::$explicit = $model;
        self::$memo = null;
    }

    /**
     * مسیر درخواست جاری، بدون پیشوند زبان (همیشه با اسلش ابتدایی).
     *
     * @param  Request|null  $request
     * @return string
     */
    public static function path(?Request $request = null): string
    {
        $request ??= request();
        if ($request === null) {
            return '/';
        }

        $stored = $request->attributes->get(self::PATH_ATTR);
        if (is_string($stored) && $stored !== '') {
            return $stored;
        }

        return '/' . trim($request->path(), '/');
    }

    /**
     * محتوای صفحه‌ی جاری (null وقتی صفحه یک بایگانی/صفحه‌ی سیستمی است).
     *
     * @return Model|null
     */
    public static function content(): ?Model
    {
        if (self::$explicit !== null) {
            return self::$explicit;
        }
        if (self::$memo !== null) {
            return self::$memo === false ? null : self::$memo;
        }

        self::$memo = false;
        $path = self::path();
        $slug = basename(trim($path, '/'));

        if ($slug === '' || str_starts_with($slug, '__')) {
            return null;
        }

        $segments = count(explode('/', trim($path, '/')));

        foreach (Translatable::available() as $key => $meta) {
            if ($meta['route'] === null) {
                continue;
            }
            // فقط نوع‌هایی را کوئری بزن که شکل آدرسشان با همین مسیر می‌خواند (یک قطعه ⇒ فقط
            // نوع‌های بی‌پیشوند). هر نوعِ کنارگذاشته‌شده یک کوئری کمتر در هر درخواست است.
            if (! self::shapeMatches($key, $segments)) {
                continue;
            }

            try {
                /** @var class-string<Model> $class */
                $class = $meta['model'];
                $row = $class::query()->where('slug', $slug)->first()
                    ?? $class::query()->withoutGlobalScopes()->where('slug', $slug)->first();
            } catch (Throwable) {
                continue;
            }

            if ($row === null) {
                continue;
            }

            $url = Translatable::urlOf($row);
            if ($url === null) {
                continue;
            }

            if (self::samePath($url, $path)) {
                self::$memo = $row;

                return $row;
            }
        }

        return null;
    }

    /**
     * نسخه‌های این صفحه در زبان‌های دیگر: [کد زبان ⇒ ['language' => Language, 'url' => آدرس]].
     *
     * محتوای واقعی ⇒ آدرس ترجمه‌ی همان محتوا (فقط زبان‌هایی که واقعاً ترجمه دارند).
     * بایگانی/صفحه‌ی سیستمی ⇒ همان مسیر زیر پیشوند هر زبان (این صفحات در همه‌ی زبان‌ها هستند).
     *
     * @return array<string, array{language: \Modules\Translation\Models\Language, url: string}>
     */
    public static function alternates(): array
    {
        if (! Locales::multilingual()) {
            return [];
        }

        $content = self::content();
        if ($content !== null) {
            return TranslationLinks::alternates($content);
        }

        $path = self::path();
        $out = [];
        foreach (Locales::all() as $language) {
            $out[$language->code] = ['language' => $language, 'url' => LocaleUrl::absolute($path, $language)];
        }

        return $out;
    }

    /**
     * آیا شکل آدرس این نوع محتوا با تعداد قطعه‌های مسیر جاری می‌خواند؟
     *
     * پیشوند هر نوع از «تنظیمات ‹ پیوندهای یکتا» می‌آید (ممکن است خالی باشد) ⇒ یک مسیر
     * تک‌قطعه‌ای فقط می‌تواند نوع‌های بی‌پیشوند باشد و برعکس.
     *
     * @param  string  $key
     * @param  int  $segments
     * @return bool
     */
    private static function shapeMatches(string $key, int $segments): bool
    {
        $base = match ($key) {
            'page'             => '',
            'post'             => \App\Support\Permalinks::postBase(),
            'category'         => \App\Support\Permalinks::postCategoryBase(),
            'product'          => \App\Support\Permalinks::productBase(),
            'product_category' => \App\Support\Permalinks::productCategoryBase(),
            'tag'              => 'tag',
            default            => null, // نوع‌های با پیشوند پویا (پروژه‌ها) — همیشه بررسی می‌شوند
        };

        if ($base === null) {
            return true;
        }

        $expected = $base === '' ? 1 : count(explode('/', trim($base, '/'))) + 1;

        return $segments === $expected;
    }

    /**
     * آیا آدرس تولیدشده و مسیر درخواست یکی‌اند؟ (مقایسه‌ی فقط مسیر، مستقل از دامنه/پروتکل
     * و پیشوند زبان — روی هاست پشت پراکسی ممکن است scheme فرق کند)
     *
     * @param  string  $url
     * @param  string  $path
     * @return bool
     */
    private static function samePath(string $url, string $path): bool
    {
        $urlPath = (string) (parse_url($url, PHP_URL_PATH) ?: '/');
        [, $urlPath] = LocaleUrl::split($urlPath);

        return trim(rawurldecode($urlPath), '/') === trim(rawurldecode($path), '/');
    }

    /**
     * خالی‌کردن حافظه (هر درخواست/تست).
     *
     * @return void
     */
    public static function flush(): void
    {
        self::$memo = null;
        self::$explicit = null;
    }
}
