<?php

namespace Modules\Seo\Support;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

/**
 * ساخت پویای `/llms.txt` — «معرفی سایت به موتورهای هوش مصنوعی» (ماژول سئو، ۲۰۲۶-۱۱-۱۵).
 *
 * قالب استاندارد llmstxt.org: یک `#` عنوان، یک `>` خلاصه، بعد بخش‌های `##` با فهرست پیوند.
 *
 * منبع بخش‌بندی عمداً **منوی اصلی سایت** است، نه یک فهرست خودکار از همه‌ی برگه‌ها: آن منو را خودِ مدیر
 * دسته‌بندی کرده و همان گروه‌بندی‌ای است که برای بازدیدکننده معنا دارد؛ یک فهرست تخت از ۶۵ برگه برای
 * مدل‌ها بی‌فایده است. اگر منویی نباشد، همه‌ی برگه‌های منتشرشده زیر یک بخش می‌آیند.
 */
class LlmsTxt
{
    /** کلید کش. */
    private const CACHE_KEY = 'seo_llms_txt';

    /** کلید تنظیم: متن معرفی دلخواه (خالی ⇒ شعار سایت). */
    public const KEY_INTRO = 'seo_llms_intro';

    /**
     * متن معرفی سقف طولی ندارد (درخواست صریح کاربر). ستون `settings.value` با migration
     * ۲۰۲۶_۱۱_۱۵_۱۰۰۰۰۸ به LONGTEXT عریض شده تا سقف ۶۵KB نوع TEXT هم برداشته شود.
     */

    /** حداکثر دسته‌ی مقاله در خروجی. */
    private const MAX_CATEGORIES = 30;

    /**
     * متن کامل فایل (کش یک‌ساعته).
     *
     * @return string
     */
    public static function render(): string
    {
        return Cache::remember(self::CACHE_KEY, 3600, fn () => self::build());
    }

    /**
     * پاک‌کردن کش (با هر تغییر برگه/دسته/منو/تنظیمات).
     */
    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * ساخت متن.
     *
     * @return string
     */
    public static function build(): string
    {
        $name  = trim((string) (Setting::get('site_name') ?: config('app.name')));
        $intro = trim((string) Setting::get(self::KEY_INTRO, ''));
        if ($intro === '') {
            $intro = trim((string) (Setting::get('site_description') ?: Setting::get('site_tagline') ?: ''));
        }

        $out = '# ' . $name . "\n\n";
        if ($intro !== '') {
            // خلاصه باید یک بلوک «>» باشد؛ خطوط چندتایی هم هرکدام «>» بگیرند.
            // ⚠️ مودیفایر u الزامی است: بدون آن \R بایت 0x85 را «خط جدید» می‌گیرد و متن فارسی را
            // وسط حرف می‌شکند (مثلاً «م» = D9 85 دو نیم می‌شد).
            $out .= '> ' . implode("\n> ", preg_split('/\R+/u', $intro) ?: [$intro]) . "\n\n";
        }
        $out .= 'وب‌سایت: ' . rtrim(url('/'), '/') . "\n";
        $out .= "زبان محتوا: فارسی\n\n";
        $out .= "راهنمای ساختار آدرس‌ها: " . self::urlShape() . "\n";

        // یک آدرس فقط یک‌بار بیاید: در منو معمولاً سرگروه و یکی از فرزندانش به یک صفحه می‌روند
        // (مثلاً «برنامه نویسی بلاکچین» سه بار) و تکرار برای مدل‌ها فقط نویز است.
        // دسته‌های مقاله عمداً از بخش‌های منو کنار گذاشته می‌شوند: در بخش «مقالات آموزشی» با تعداد
        // مقاله می‌آیند که آگاهی‌بخش‌تر است، و منو درباره‌ی خدمات می‌ماند نه محتوا.
        $categories = self::categorySection();
        $seen = [];
        foreach ($categories as [, $catUrl]) {
            $seen[$catUrl] = true;
        }
        foreach (self::menuSections() as $heading => $links) {
            $rows = [];
            foreach ($links as [$label, $url, $desc]) {
                if (isset($seen[$url])) {
                    continue;
                }
                $seen[$url] = true;
                $rows[] = '- [' . $label . '](' . $url . ')' . ($desc !== '' ? ': ' . $desc : '');
            }
            if ($rows === []) {
                continue; // همه‌ی پیوندهای این بخش قبلاً آمده‌اند
            }
            $out .= "\n## " . $heading . "\n\n" . implode("\n", $rows) . "\n";
        }

        if ($categories !== []) {
            $out .= "\n## مقالات آموزشی\n\n";
            foreach ($categories as [$label, $url, $desc]) {
                $out .= '- [' . $label . '](' . $url . '): ' . $desc . "\n";
            }
        }

        $out .= "\n## Optional\n\n";
        foreach (self::sitemapLinks() as [$label, $url, $desc]) {
            $out .= '- [' . $label . '](' . $url . '): ' . $desc . "\n";
        }

        return $out;
    }

    /**
     * یک جمله درباره‌ی شکل آدرس‌ها — مدل‌ها برای ساختن پیوند درست به این نیاز دارند.
     *
     * @return string
     */
    private static function urlShape(): string
    {
        $root  = '/{نامک}';
        $flat  = ['نوشته‌ها', 'برگه‌ها'];
        $parts = [];
        foreach (['category.show' => 'دسته‌ها', 'tag.show' => 'برچسب‌ها', 'teams.show' => 'اعضای تیم', 'projects.show' => 'نمونه‌کارها'] as $route => $label) {
            if (! Route::has($route)) {
                continue;
            }
            $pattern = self::pattern($route);
            // اگر همان الگوی ریشه است (پیشوند خالی)، جدا توضیح ندادنش خواناتر است
            if ($pattern === $root) {
                $flat[] = $label;

                continue;
            }
            $parts[] = $label . ' زیر `' . $pattern . '`';
        }
        array_unshift($parts, implode('، ', $flat) . ' مستقیماً زیر ریشه قرار دارند (`' . $root . '`)');

        return implode('، ', $parts) . '.';
    }

    /**
     * الگوی مسیر یک route با نامک نمونه (مثل `/tag/{نامک}`).
     *
     * @param  string  $route
     * @return string
     */
    private static function pattern(string $route): string
    {
        return str_replace('__SLUG__', '{نامک}', (string) parse_url(route($route, '__SLUG__'), PHP_URL_PATH));
    }

    /**
     * بخش‌ها از روی منوی اصلی: هر آیتم سطح-اول با فرزند ⇒ یک بخش؛ آیتم‌های بدون فرزند ⇒ بخش «صفحات اصلی».
     *
     * @return array<string, array<int, array{0: string, 1: string, 2: string}>>
     */
    private static function menuSections(): array
    {
        $menu = Menu::query()->where('location', 'main_menu')->first() ?? Menu::query()->first();
        $items = is_array($menu?->items) ? $menu->items : [];

        if ($items === []) {
            return self::allPagesSection();
        }

        $sections = [];
        $loose    = [];
        foreach ($items as $item) {
            // ⚠️ آیتم سطح-اولِ دراپ‌داون معمولاً url ندارد (یا «#» است) — آن فقط یک سرتیتر است،
            // پس نبودِ آدرس نباید کل بخش و فرزندانش را حذف کند.
            if (! self::heading($item)) {
                continue;
            }
            $children = array_values(array_filter((array) ($item['children'] ?? []), fn ($c) => self::usable($c)));
            if ($children === []) {
                if (self::usable($item)) {
                    $loose[] = [self::label($item), self::absolute((string) $item['url']), ''];
                }

                continue;
            }
            $links = [];
            foreach ($children as $child) {
                $grand = array_values(array_filter((array) ($child['children'] ?? []), fn ($c) => self::usable($c)));
                $links[] = [self::label($child), self::absolute($child['url']), ''];
                foreach ($grand as $g) {
                    $links[] = [self::label($g), self::absolute($g['url']), ''];
                }
            }
            $sections[self::label($item)] = $links;
        }
        if ($loose !== []) {
            $sections['صفحات اصلی'] = $loose;
        }

        return $sections !== [] ? $sections : self::allPagesSection();
    }

    /**
     * جایگزین وقتی منویی تنظیم نشده: همه‌ی برگه‌های منتشرشده (بدون برگه‌های داخلی آرت‌منتور).
     *
     * @return array<string, array<int, array{0: string, 1: string, 2: string}>>
     */
    private static function allPagesSection(): array
    {
        if (! Route::has('page.show')) {
            return [];
        }
        $links = [];
        foreach (Page::query()->where('status', 'published')->orderBy('id')->get(['slug', 'title']) as $page) {
            if (IndexStatusService::isInternalSlug((string) $page->slug) || (string) $page->slug === '') {
                continue;
            }
            $links[] = [(string) $page->title, route('page.show', $page->slug), ''];
        }

        return $links === [] ? [] : ['صفحات' => $links];
    }

    /**
     * دسته‌های نوشته با تعداد مقاله (پرمحتواترین اول) — همان چیزی که مدل‌ها برای پیمایش آرشیو لازم دارند.
     *
     * @return array<int, array{0: string, 1: string, 2: string}>
     */
    private static function categorySection(): array
    {
        if (! Route::has('category.show') || ! class_exists(Category::class)) {
            return [];
        }
        $rows = [];
        if (Route::has('blog.index')) {
            $rows[] = ['همه‌ی مقالات', route('blog.index'), 'فهرست کامل وبلاگ'];
        }
        $categories = Category::query()->withCount(['posts' => fn ($q) => $q->where('status', 'published')])
            ->orderByDesc('posts_count')->limit(self::MAX_CATEGORIES)->get();
        foreach ($categories as $c) {
            if ((int) $c->posts_count === 0) {
                continue;
            }
            $rows[] = [(string) $c->name, route('category.show', $c->slug), SeoAnalyzer::fa((int) $c->posts_count) . ' مقاله'];
        }

        return $rows;
    }

    /**
     * پیوندهای نقشه‌ی سایت (فهرست ماشین‌خوانِ کامل).
     *
     * @return array<int, array{0: string, 1: string, 2: string}>
     */
    private static function sitemapLinks(): array
    {
        if (! Route::has('sitemap')) {
            return [];
        }
        $links = [['نقشه‌ی سایت', route('sitemap'), 'فهرست کامل و ماشین‌خوان همه‌ی آدرس‌ها']];
        if (! Route::has('sitemap.type')) {
            return $links;
        }
        $labels = ['posts' => 'نقشه‌ی نوشته‌ها', 'pages' => 'نقشه‌ی برگه‌ها', 'categories' => 'نقشه‌ی دسته‌ها', 'teams' => 'نقشه‌ی اعضای تیم'];
        $active = (array) (Setting::get('seo_sitemap_types') ?: array_keys($labels));
        foreach ($labels as $type => $label) {
            if (in_array($type, $active, true)) {
                $links[] = [$label, route('sitemap.type', $type), 'فهرست کامل این بخش'];
            }
        }

        return $links;
    }

    /**
     * آیتم می‌تواند سرتیتر یک بخش باشد؟ (فعال و دارای برچسب — آدرس لازم نیست)
     *
     * @param  mixed  $item
     * @return bool
     */
    private static function heading(mixed $item): bool
    {
        return is_array($item) && ($item['is_active'] ?? true) && trim((string) ($item['label'] ?? '')) !== '';
    }

    /**
     * آیتم منو قابل استفاده به‌عنوان «پیوند» است؟ (فعال، با برچسب و آدرس واقعی)
     *
     * @param  mixed  $item
     * @return bool
     */
    private static function usable(mixed $item): bool
    {
        return is_array($item) && ($item['is_active'] ?? true) && trim((string) ($item['label'] ?? '')) !== ''
            && trim((string) ($item['url'] ?? '')) !== '' && ($item['url'] ?? '') !== '#';
    }

    /**
     * برچسب تمیزشده.
     *
     * @param  array<string, mixed>  $item
     * @return string
     */
    private static function label(array $item): string
    {
        return trim(preg_replace('/\s+/u', ' ', strip_tags((string) $item['label'])) ?? '');
    }

    /**
     * آدرس مطلق از آدرس منو (که معمولاً نسبی است).
     *
     * @param  string  $url
     * @return string
     */
    private static function absolute(string $url): string
    {
        $url = trim($url);

        return preg_match('#^https?://#i', $url) ? $url : rtrim(url('/'), '/') . '/' . ltrim($url, '/');
    }
}
