<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * نقشه‌ی سایت — سئو فاز ۲ (۲۰۲۶-۱۱-۰۹): /sitemap.xml یک «sitemap index» است و هر نوع محتوا نقشه‌ی جدای خودش را
 * دارد (/sitemap-{type}.xml) — هم‌شکل Rank Math/Yoast؛ هر نقشه حداکثر ۵۰٬۰۰۰ آدرس (سقف پروتکل)، lastmod از updated_at،
 * تصویر شاخص نوشته‌ها/برگه‌ها با image:image. خروجی هر نقشه یک ساعت کش می‌شود و با ذخیره/حذف نوشته، برگه، دسته،
 * برچسب یا هر تنظیم پاک می‌شود (AppServiceProvider ‹ SitemapController::flushCache).
 *
 * محدودیت آگاهانه: پروژه‌ها و محصولات (ماژول فروشگاه) هنوز در نقشه نیستند — مثل قبل؛ تنظیم «کدام نوع در نقشه» در
 * فاز ماژول سئو اضافه می‌شود.
 *
 * ماژول‌ها نوع خودشان را با `App\Support\SitemapTypes::register()` اضافه می‌کنند (۲۰۲۶-۱۲-۰۸، دوره‌ها و دسته‌های
 * دوره‌ی ماژول آموزش): بعد از نوع‌های هسته می‌آیند و بی ماژول سئو هم روشن‌اند.
 */
class SitemapController extends Controller
{
    /** انواع نقشه‌های فرزند به ترتیب نمایش در index. */
    public const TYPES = ['pages', 'posts', 'categories', 'tags', 'projects', 'project-categories', 'project-tags', 'teams', 'products', 'product-categories'];

    /** نوع‌های پیش‌فرض بدون ماژول سئو (همان نقشه‌ی قبلی). */
    public const DEFAULT_TYPES = ['pages', 'posts', 'categories', 'tags'];

    private const CACHE_PREFIX = 'sitemap_xml_';

    /**
     * کدهای زبانی که کش نقشه‌هایشان هم باید باطل شود — ماژول چندزبانگی پرش می‌کند
     * (هر زبان نقشه‌ی سایت جدای خودش را دارد). خالی = سایت تک‌زبانه، مثل قبل.
     *
     * @var array<int, string>
     */
    public static array $cacheLocales = [];

    private const MAX_URLS = 50000;

    /**
     * مترجم آدرس‌های هم‌ارز هر ردیف نقشه (`xhtml:link rel=alternate hreflang`) — ماژول
     * چندزبانگی پرش می‌کند. null = سایت تک‌زبانه و خروجی نقشه مثل قبل، بدون هیچ xhtml.
     *
     * ورودی: همان مجموعه‌ی ردیف‌ها (هر ردیف `model` یا `alt_route` دارد)؛ خروجی: همان
     * مجموعه با کلید `alternates` روی ردیف‌هایی که نسخه‌ی زبان دیگری دارند.
     *
     * @var null|callable(Collection<int, array<string, mixed>>): Collection<int, array<string, mixed>>
     */
    private static $alternatesResolver = null;

    /**
     * ثبت مترجم آدرس‌های هم‌ارز (null = حذف).
     *
     * @param  null|callable  $resolver
     * @return void
     */
    public static function resolveAlternatesUsing(?callable $resolver): void
    {
        self::$alternatesResolver = $resolver;
    }

    /**
     * افزودن `alternates` به ردیف‌ها و پاک‌کردن کلیدهای کمکی (که فقط برای مترجم بودند).
     *
     * @param  Collection<int, array<string, mixed>>  $urls
     * @return Collection<int, array<string, mixed>>
     */
    private static function withAlternates(Collection $urls): Collection
    {
        if (self::$alternatesResolver !== null && $urls->isNotEmpty()) {
            $urls = collect(call_user_func(self::$alternatesResolver, $urls));
        }

        return $urls->map(function (array $u) {
            unset($u['model'], $u['alt_route']);

            return $u;
        })->values();
    }

    /**
     * /sitemap.xml — فهرست نقشه‌های فرزند (فقط نوع‌هایی که حداقل یک آدرس دارند).
     *
     * @return Response
     */
    public function index(): Response
    {
        $xml = Cache::remember(self::CACHE_PREFIX . app()->getLocale() . '_' . 'index', 3600, function () {
            $maps = [];
            foreach (self::enabledTypes() as $type) {
                $urls = $this->urls($type);
                if ($urls->isNotEmpty()) {
                    $maps[] = ['loc' => route('sitemap.type', $type), 'lastmod' => $urls->max('lastmod')];
                }
            }

            return view('frontend.sitemap-index', compact('maps'))->render();
        });

        return $this->xml($xml);
    }

    /**
     * /sitemap-{type}.xml — آدرس‌های یک نوع محتوا.
     *
     * @param  string  $type
     * @return Response
     */
    public function show(string $type): Response
    {
        abort_unless(in_array($type, self::enabledTypes(), true), 404);

        $xml = Cache::remember(self::CACHE_PREFIX . app()->getLocale() . '_' . $type, 3600, function () use ($type) {
            $urls = $this->urls($type);
            abort_if($urls->isEmpty(), 404);

            $urls = self::withAlternates($urls);

            return view('frontend.sitemap', [
                'urls'   => $urls,
                'xhtml'  => $urls->contains(fn (array $u) => ! empty($u['alternates'])),
            ])->render();
        });

        return $this->xml($xml);
    }

    /**
     * نوع‌های فعال: ماژول سئو (فاز ۴b — تیک «نقشه سایت» هر نوع، شامل پروژه/محصول و نوع‌های ماژول‌ها) وگرنه همان
     * چهار نوع قبلی به‌علاوه‌ی نوع‌هایی که ماژول‌ها ثبت کرده‌اند (`App\Support\SitemapTypes`).
     *
     * @return array<int, string>
     */
    public static function enabledTypes(): array
    {
        $types = \App\Support\SeoExtension::get()?->sitemapTypes()
            ?? array_merge(self::DEFAULT_TYPES, \App\Support\SitemapTypes::keys());

        return array_values(array_intersect(array_merge(self::TYPES, \App\Support\SitemapTypes::keys()), $types));
    }

    /**
     * پاک‌کردن کش همه‌ی نقشه‌ها (بعد از تغییر محتوا/تنظیمات).
     *
     * @return void
     */
    public static function flushCache(): void
    {
        $locales = array_values(array_unique(array_merge([app()->getLocale()], self::$cacheLocales)));

        foreach (array_merge(['index'], self::TYPES, \App\Support\SitemapTypes::keys()) as $key) {
            Cache::forget(self::CACHE_PREFIX . $key); // کلید نسخه‌های قبلی (بدون زبان)
            foreach ($locales as $locale) {
                Cache::forget(self::CACHE_PREFIX . $locale . '_' . $key);
            }
        }
    }

    /**
     * آدرس‌های یک نوع: هر آیتم ['loc' => string, 'lastmod' => ?string(ISO), 'image' => ?string].
     *
     * @param  string  $type
     * @return Collection<int, array<string, ?string>>
     */
    private function urls(string $type): Collection
    {
        $iso = fn ($d) => $d?->toAtomString();

        return match ($type) {
            // صفحه‌ی اصلی و /blog همیشه اول نقشه‌ی برگه‌ها (مثل نقشه‌ی تک‌فایلی قبلی)
            'pages' => collect([['loc' => route('home'), 'lastmod' => null, 'image' => null, 'alt_route' => ['home', []]],
                ['loc' => route('blog.index'), 'lastmod' => $iso(Post::published()->latest('updated_at')->first(['updated_at'])?->updated_at), 'image' => null,
                    'alt_route' => ['blog.index', []]]])
                ->concat(Page::published()
                    ->when(\App\Support\Page404::selectedId(), fn ($q, $id) => $q->whereKeyNot($id)) // «برگه ۴۰۴»
                    ->when(\App\Support\PatternPage::sitePartIds(), fn ($q, $ids) => $q->whereKeyNot($ids)) // سربرگ/پاورقی کل سایت
                    // برگه‌های سیستمی آرت‌منتور (__header__، __footer__، __loop-item-…__ — در فرانت ۴۰۴)؛ substr به‌جای LIKE:
                    // «_» در LIKE حرف‌عام است و escape بین MySQL/SQLite فرق دارد
                    ->whereRaw("substr(slug, 1, 2) <> '__'")
                    // صفحه‌ی نخست (نسخه‌ی اصلی‌اش «/» است) و «قالب تک‌نوشته» — App\Support\PageSeo
                    ->when(\App\Support\PageSeo::nonIndexableIds(), fn ($q, $ids) => $q->whereKeyNot($ids))
                    // ماژول سئو: برگه‌های noindex
                    ->when(\App\Support\SeoExtension::get()?->sitemapExcludedIds((new Page)->getMorphClass()), fn ($q, $ids) => $q->whereKeyNot($ids))
                    ->orderBy('order_column')->limit(self::MAX_URLS)->get()
                    ->map(fn (Page $p) => ['loc' => route('page.show', $p->slug), 'lastmod' => $iso($p->updated_at),
                        'image' => \App\Support\PageSeo::imageUrl($p) ?: null, 'model' => $p])),
            'posts' => Post::published()->select('id', 'slug', 'updated_at', 'published_at', 'featured_image')
                ->when(\App\Support\SeoExtension::get()?->sitemapExcludedIds((new Post)->getMorphClass()), fn ($q, $ids) => $q->whereKeyNot($ids)) // ماژول سئو: noindex
                ->latest('published_at')->limit(self::MAX_URLS)->get()
                ->map(fn (Post $p) => ['loc' => route('blog.show', $p->slug), 'lastmod' => $iso($p->updated_at ?? $p->published_at),
                    'image' => $p->featured_image ? asset('storage/' . $p->featured_image) : null, 'model' => $p]),
            // ستون id لازم است: مترجم آدرس‌های هم‌ارز با کلید رکورد کار می‌کند
            'categories' => Category::active()->select('id', 'slug', 'updated_at')->orderBy('order_column')->limit(self::MAX_URLS)->get()
                ->map(fn (Category $c) => ['loc' => route('category.show', $c->slug), 'lastmod' => $iso($c->updated_at), 'image' => null, 'model' => $c]),
            // 🐛 (قبلی) having() روی withCount در SQLite خطا می‌داد ⇒ فیلتر صفرها با Collection.
            // 🐛 رفع ۲۰۲۶-۱۱-۰۹: select() بعد از withCount ستون posts_count را دور می‌ریخت ⇒ هیچ برچسبی هرگز در نقشه نبود؛
            // حالا select اول و فقط نوشته‌های منتشرشده شمرده می‌شوند (برچسبِ فقط-پیش‌نویس صفحه‌ی خالی است)
            'tags' => Tag::select('id', 'slug', 'updated_at')->withCount(['posts' => fn ($q) => $q->published()])->get()
                ->filter(fn ($t) => $t->posts_count > 0)->take(self::MAX_URLS)->values()
                ->map(fn (Tag $t) => ['loc' => route('tag.show', $t->slug), 'lastmod' => $iso($t->updated_at), 'image' => null, 'model' => $t]),
            // ── سئو فاز ۴b: پروژه‌ها و محصولات (فقط با ماژول سئو و تیک نوع؛ پروژه‌ها فقط وقتی «غیرفعال کردن پروژه‌ها» خاموش است) ──
            'projects' => $this->projectsOn() ? \App\Models\Project::published()->select('id', 'slug', 'updated_at', 'featured_image')->latest('published_at')
                ->limit(self::MAX_URLS)->get()->map(fn ($p) => ['loc' => route('projects.show', $p->slug), 'lastmod' => $iso($p->updated_at),
                    'image' => $p->featured_image ? asset('storage/' . $p->featured_image) : null, 'model' => $p]) : collect(),
            'project-categories' => $this->projectsOn() ? \App\Models\ProjectCategory::active()->whereHas('projects', fn ($q) => $q->published())
                ->limit(self::MAX_URLS)->get(['id', 'slug', 'updated_at'])->map(fn ($c) => ['loc' => route('project-category.show', $c->slug), 'lastmod' => $iso($c->updated_at), 'image' => null]) : collect(),
            'project-tags' => $this->projectsOn() ? \App\Models\ProjectTag::whereHas('projects', fn ($q) => $q->published())
                ->limit(self::MAX_URLS)->get(['id', 'slug', 'updated_at'])->map(fn ($t) => ['loc' => route('project-tag.show', $t->slug), 'lastmod' => $iso($t->updated_at), 'image' => null]) : collect(),
            // تیم (۲۰۲۶-۱۱-۱۴): مثل پروژه‌ها فقط با ماژول سئو و تیک نوع؛ فقط اعضای منتشرشده‌ای که مدیر «نوایندکس» نکرده
            'teams' => \App\Models\TeamMember::published()->where('noindex', false)->ordered()->limit(self::MAX_URLS)
                ->get(['id', 'slug', 'photo', 'updated_at'])->map(fn ($m) => ['loc' => route('teams.show', $m->slug), 'lastmod' => $iso($m->updated_at),
                    'image' => ($u = $m->photoUrl()) ? (str_starts_with($u, '/') ? url($u) : $u) : null]),
            'products' => module_active('shop') && \Illuminate\Support\Facades\Route::has('shop.show')
                ? \Modules\Shop\Models\Product::published()->with(['mainImage', 'images'])
                    ->when(\App\Support\SeoExtension::get()?->sitemapExcludedIds((new \Modules\Shop\Models\Product)->getMorphClass()), fn ($q, $ids) => $q->whereKeyNot($ids)) // ماژول سئو: noindex
                    ->limit(self::MAX_URLS)->get(['id', 'slug', 'title', 'updated_at'])
                    ->map(function ($p) use ($iso) {
                        $img = $p->mainImage ?? $p->images->first(); // همان منبع main_image_url محصول (بدون placeholder خارجی)

                        return ['loc' => route('shop.show', $p->slug), 'lastmod' => $iso($p->updated_at),
                            'image' => $img ? asset('storage/' . $img->image_path) : null, 'model' => $p];
                    }) : collect(),
            // دسته‌ی محصول route جدا ندارد ⇒ /shop?category={slug} (همان پیوند منو/فیلتر فروشگاه)
            'product-categories' => module_active('shop')
                ? \Modules\Shop\Models\ProductCategory::active()
                    // ماژول سئو: دسته‌ی noindex (مثل /category/website از Botble) — Modules\Shop\Support\ProductSeo::robots()
                    ->when(\App\Support\SeoExtension::get()?->sitemapExcludedIds((new \Modules\Shop\Models\ProductCategory)->getMorphClass()), fn ($q, $ids) => $q->whereKeyNot($ids))
                    ->limit(self::MAX_URLS)->get(['id', 'slug', 'updated_at'])
                    ->map(fn ($c) => ['loc' => route('shop.index', ['category' => $c->slug]), 'lastmod' => $iso($c->updated_at), 'image' => null]) : collect(),
            // نوع‌هایی که ماژول‌ها ثبت کرده‌اند (دوره‌ها، دسته‌های دوره، …)
            default => \App\Support\SitemapTypes::urls($type, self::MAX_URLS),
        };
    }

    /**
     * پروژه‌ها روشن‌اند؟ (قالب صفحه‌ی پروژه دارد و «غیرفعال کردن پروژه‌ها» خاموش است — همان شرط ProjectController)
     */
    private function projectsOn(): bool
    {
        return \Illuminate\Support\Facades\Route::has('projects.show') && view()->exists('frontend.projects.show')
            && ! filter_var(\App\Models\Setting::get('bootstrap_theme_project_module_disabled', false), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * پاسخ XML.
     *
     * @param  string  $xml
     * @return Response
     */
    private function xml(string $xml): Response
    {
        return response($xml, 200)->header('Content-Type', 'application/xml; charset=utf-8');
    }
}
