<?php

namespace App\Support;

use App\Models\Post;

/**
 * داده‌ی ساختاریافته‌ی JSON-LD (schema.org) — سئو فاز ۲، ۲۰۲۶-۱۱-۰۹.
 *
 * هر صفحه یک بلوک `<script type="application/ld+json">` با یک `@graph` می‌گیرد (خروجی در <head> لایوت تم):
 * - همیشه: WebSite (+ SearchAction جستجوی سایت) و Organization (تصمیم کاربر: سایت = سازمان؛ نام + لوگوی سربرگ +
 *   لینک‌های «شبکه‌های اجتماعی» سربرگ به‌عنوان sameAs)
 * - صفحه‌ی خاص: BlogPosting (نوشته)، WebPage (برگه)، CollectionPage (بایگانی‌ها) — با add() از کنترلر
 * - BreadcrumbList: از همان راهنمای مسیر نوار عنوان (breadcrumb())
 *
 * گره‌ها در request attributes نگه داشته می‌شوند (نه static) تا بین درخواست‌ها (تست‌ها/worker) نشت نکنند.
 */
class SeoSchema
{
    private const NODES = 'seo_schema_nodes';

    private const CRUMBS = 'seo_schema_breadcrumb';

    /**
     * قلاب «زبان صفحه» — ماژول چندزبانگی زبان جاری را اعلام می‌کند (fa-IR, en, …)؛ بدون
     * ماژول همان fa-IR قبلی می‌ماند.
     *
     * @var (callable(): string)|null
     */
    private static $languageResolver = null;

    /**
     * ثبت تعیین‌کننده‌ی زبان داده‌ی ساختاریافته.
     *
     * @param  (callable(): string)|null  $resolver
     * @return void
     */
    public static function resolveLanguageUsing(?callable $resolver): void
    {
        self::$languageResolver = $resolver;
    }

    /**
     * برچسب زبان صفحه برای `inLanguage` (پیش‌فرض fa-IR).
     *
     * @return string
     */
    public static function language(): string
    {
        return self::$languageResolver !== null ? (string) (self::$languageResolver)() : 'fa-IR';
    }

    /**
     * افزودن یک گره به graph همین صفحه.
     *
     * @param  array<string, mixed>  $node
     * @return void
     */
    public static function add(array $node): void
    {
        $nodes = request()->attributes->get(self::NODES, []);
        $nodes[] = $node;
        request()->attributes->set(self::NODES, $nodes);
    }

    /**
     * ثبت راهنمای مسیر صفحه (قالب [برچسب، آدرس|null]؛ آدرس null آخرین آیتم = آدرس همین صفحه).
     * فراخوانی بعدی جای قبلی را می‌گیرد (فقط یک BreadcrumbList در هر صفحه).
     *
     * @param  array<int, array{0: string, 1?: ?string}>  $crumbs
     * @return void
     */
    public static function breadcrumb(array $crumbs): void
    {
        request()->attributes->set(self::CRUMBS, $crumbs);
    }

    /**
     * راهنمای مسیر ثبت‌شده‌ی همین صفحه (همان چیزی که BreadcrumbList از آن ساخته می‌شود).
     * ویجت «بردکرامب» آرت‌منتور آن را سمت سرور رندر می‌کند (۲۰۲۶-۱۱-۲۵).
     *
     * @return array<int, array{0: string, 1?: ?string}>
     */
    public static function crumbs(): array
    {
        return request()->attributes->get(self::CRUMBS, []);
    }

    /**
     * شناسه‌ی گره‌های سراسری (برای ارجاع @id در publisher/isPartOf).
     *
     * @param  string  $type  website|organization
     * @return string
     */
    public static function id(string $type): string
    {
        return url('/') . '/#' . $type;
    }

    /**
     * گره BlogPosting یک نوشته.
     *
     * @param  Post  $post
     * @param  string  $url  آدرس canonical نوشته
     * @param  string  $description
     * @return array<string, mixed>
     */
    public static function article(Post $post, string $url, string $description): array
    {
        $node = [
            '@type'            => SeoExtension::get()?->schemaType($post) ?? 'BlogPosting', // ماژول سئو ‹ تب «اسکیما»
            '@id'              => $url . '#article',
            'headline'         => mb_substr((string) ($post->meta_title ?: $post->title), 0, 110),
            'description'      => $description,
            'url'              => $url,
            'mainEntityOfPage' => $url,
            'datePublished'    => $post->published_at?->toIso8601String(),
            'dateModified'     => ($post->updated_at ?? $post->published_at)?->toIso8601String(),
            'inLanguage'       => self::language(),
            'publisher'        => ['@id' => self::id('organization')],
            'isPartOf'         => ['@id' => self::id('website')],
        ];
        if ($post->user) {
            $node['author'] = ['@type' => 'Person', 'name' => $post->user->display_name ?: $post->user->name];
            // نویسنده به صفحه‌ی «تیم» وصل است (از روی ایمیل) ⇒ آدرس پروفایل، سمت، تصویر و شبکه‌ها (E-E-A-T)
            if ($member = \App\Models\TeamMember::forUser($post->user)) {
                $photo = $member->photoUrl();
                $node['author'] += array_filter([
                    'url'      => $member->url(),
                    'jobTitle' => $member->position,
                    'image'    => $photo ? (str_starts_with($photo, '/') && ! str_starts_with($photo, '//') ? url($photo) : $photo) : null,
                    'sameAs'   => array_values($member->filledSocials()) ?: null,
                ]);
            }
        }
        if ($post->featured_image) {
            $node['image'] = asset('storage/' . $post->featured_image);
        }
        if ($post->category) {
            $node['articleSection'] = $post->category->name;
        }
        if ($post->relationLoaded('tags') && $post->tags->isNotEmpty()) {
            $node['keywords'] = $post->tags->pluck('name')->implode('، ');
        }

        return array_filter($node, fn ($v) => $v !== null && $v !== '');
    }

    /**
     * گره‌های سراسری WebSite و Organization.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function siteNodes(): array
    {
        $name = bs_site_title();
        $org = ['@type' => 'Organization', '@id' => self::id('organization'), 'name' => $name, 'url' => url('/')];
        if (($logo = self::absolute(HeaderLogo::url())) !== '') {
            $org['logo'] = ['@type' => 'ImageObject', 'url' => $logo];
        }
        $sameAs = [];
        foreach ((array) (HeaderSocial::networks() ?: []) as $n) {
            $link = trim((string) ($n['link'] ?? ''));
            if (preg_match('#^https?://#i', $link)) {
                $sameAs[] = $link;
            }
        }
        if ($sameAs !== []) {
            $org['sameAs'] = array_values(array_unique($sameAs));
        }

        $site = ['@type' => 'WebSite', '@id' => self::id('website'), 'url' => url('/'), 'name' => $name,
            'inLanguage' => self::language(), 'publisher' => ['@id' => self::id('organization')]];
        if (bs_site_tagline() !== '') {
            $site['description'] = bs_site_tagline();
        }
        if (\Illuminate\Support\Facades\Route::has('search')) {
            $site['potentialAction'] = ['@type' => 'SearchAction',
                'target' => ['@type' => 'EntryPoint', 'urlTemplate' => route('search') . '?q={search_term_string}'],
                'query-input' => 'required name=search_term_string'];
        }

        return [$site, $org];
    }

    /**
     * تبدیل آدرس نسبی (/storage/...) به مطلق؛ '' برای مقدار خالی یا data-URI.
     *
     * @param  ?string  $url
     * @return string
     */
    public static function absolute(?string $url): string
    {
        $url = trim((string) $url);
        if ($url === '' || str_starts_with($url, 'data:')) {
            return '';
        }

        return preg_match('#^https?://#i', $url) ? $url : url($url);
    }

    /**
     * کل بلوک <script> JSON-LD صفحه.
     *
     * @return string
     */
    public static function render(): string
    {
        $graph = array_merge(self::siteNodes(), request()->attributes->get(self::NODES, []));

        $crumbs = request()->attributes->get(self::CRUMBS, []);
        if (count($crumbs) > 1) {
            $items = [];
            foreach (array_values($crumbs) as $i => $c) {
                $isLast = $i === count($crumbs) - 1;
                $item = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => strip_tags((string) ($c[0] ?? ''))];
                $link = $c[1] ?? null;
                if ($link || $isLast) {
                    $item['item'] = self::absolute($link ?: url()->current());
                }
                $items[] = $item;
            }
            $graph[] = ['@type' => 'BreadcrumbList', '@id' => url()->current() . '#breadcrumb', 'itemListElement' => $items];
        }

        // JSON_HEX_TAG: «</script>» داخل عنوان/توضیح نمی‌تواند بلوک را ببندد
        $json = json_encode(['@context' => 'https://schema.org', '@graph' => $graph],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);

        return $json === false ? '' : '<script type="application/ld+json">' . $json . '</script>';
    }
}
