<?php

namespace Modules\Seo\Support;

use App\Models\Page;
use App\Models\Post;
use Illuminate\Database\Eloquent\Model;
use Modules\Seo\Models\SeoMeta;

/**
 * درون‌ریزی داده‌ی سئوی Yoast / Rank Math از فایل خروجی وردپرس (WXR، «ابزارها ‹ برون‌بری») — ماژول سئو فاز ۴d.
 *
 * تصمیم‌های کاربر: فقط برای نوشته/برگه‌ای که این‌جا با همان نامک هست (محتوا وارد نمی‌شود)؛ فقط مقادیر «واقعی» (مقدار حاوی
 * متغیر قالب — %%..%% یوست یا %..% رنک‌مث — رد می‌شود)؛ فقط فیلدهای خالی پر می‌شوند (هیچ مقداری بازنویسی نمی‌شود)؛
 * پیش‌نمایش قبل از اعمال.
 *
 * امنیت: XMLReader با LIBXML_NONET (بدون بارگذاری شبکه/entity بیرونی)؛ مقدار سریال‌شده‌ی robots رنک‌مث unserialize نمی‌شود.
 */
class WordPressImporter
{
    /** فیلدهای قابل درون‌ریزی ⇒ برچسب فارسی. */
    public const FIELDS = [
        'meta_title'       => 'عنوان سئو',
        'meta_description' => 'توضیحات سئو',
        'focus_keyword'    => 'کلمه کلیدی',
        'canonical'        => 'canonical',
        'robots_noindex'   => 'noindex',
        'og_title'         => 'عنوان شبکه‌ها',
        'og_description'   => 'توضیحات شبکه‌ها',
    ];

    /** کلیدهای postmeta ⇒ فیلد ما. */
    private const KEYS = [
        '_yoast_wpseo_title'                 => 'meta_title',
        '_yoast_wpseo_metadesc'              => 'meta_description',
        '_yoast_wpseo_focuskw'               => 'focus_keyword',
        '_yoast_wpseo_canonical'             => 'canonical',
        '_yoast_wpseo_meta-robots-noindex'   => 'robots_noindex',
        '_yoast_wpseo_opengraph-title'       => 'og_title',
        '_yoast_wpseo_opengraph-description' => 'og_description',
        'rank_math_title'                    => 'meta_title',
        'rank_math_description'              => 'meta_description',
        'rank_math_focus_keyword'            => 'focus_keyword',
        'rank_math_canonical_url'            => 'canonical',
        'rank_math_robots'                   => 'robots_noindex',
        'rank_math_facebook_title'           => 'og_title',
        'rank_math_facebook_description'     => 'og_description',
    ];

    /**
     * خواندن فایل WXR ⇒ آیتم‌های نوشته/برگه که حداقل یک مقدار سئو دارند.
     *
     * @param  string  $path
     * @return array<int, array{type: string, slug: string, title: string, source: string, fields: array<string, mixed>}>
     *
     * @throws \RuntimeException فایل XML معتبر WXR نیست
     */
    public static function parse(string $path): array
    {
        $reader = new \XMLReader;
        if (! @$reader->open($path, null, LIBXML_NONET | LIBXML_COMPACT)) {
            throw new \RuntimeException('فایل قابل خواندن نیست.');
        }
        $items = [];
        $wpNs = null;
        $sawRss = false;
        while (@$reader->read()) {
            if ($reader->nodeType !== \XMLReader::ELEMENT) {
                continue;
            }
            if ($reader->localName === 'rss') {
                $sawRss = true;
                $wpNs = $reader->getAttribute('xmlns:wp');
                continue;
            }
            if ($reader->localName !== 'item' || $wpNs === null) {
                continue;
            }
            $node = @$reader->expand();
            if (! $node) {
                continue;
            }
            $item = simplexml_import_dom((new \DOMDocument)->importNode($node, true));
            $wp = $item->children($wpNs);
            $type = (string) $wp->post_type;
            if (! in_array($type, ['post', 'page'], true)) {
                continue;
            }
            $fields = [];
            $source = '';
            foreach ($wp->postmeta as $pm) {
                $key = (string) $pm->meta_key;
                if (! isset(self::KEYS[$key])) {
                    continue;
                }
                $value = self::value($key, (string) $pm->meta_value);
                if ($value !== null && ! array_key_exists(self::KEYS[$key], $fields)) {
                    $fields[self::KEYS[$key]] = $value;
                    $source = str_starts_with($key, 'rank_math') ? 'Rank Math' : 'Yoast';
                }
            }
            $slug = rawurldecode((string) $wp->post_name);
            if ($fields !== [] && $slug !== '') {
                $items[] = ['type' => $type, 'slug' => $slug, 'title' => (string) $item->title, 'source' => $source, 'fields' => $fields];
            }
        }
        $reader->close();
        if (! $sawRss || $wpNs === null) {
            throw new \RuntimeException('این فایل، خروجی وردپرس (WXR) نیست.');
        }

        return $items;
    }

    /**
     * مقدار تمیز یک کلید (یا null = رد): متغیر قالب ⇒ رد؛ robots ⇒ true فقط برای noindex؛ کلمه کلیدی رنک‌مث ⇒ اولی.
     */
    private static function value(string $key, string $raw): mixed
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }
        if ($key === '_yoast_wpseo_meta-robots-noindex') {
            return $raw === '1' ? true : null;
        }
        if ($key === 'rank_math_robots') {
            return str_contains($raw, '"noindex"') ? true : null; // آرایه‌ی سریال‌شده — عمداً unserialize نمی‌شود
        }
        if (str_contains($raw, '%%') || preg_match('/%[a-z_]+%/i', $raw)) {
            return null; // متغیر قالب ⇒ همان پیش‌فرض قالب وردپرس، نه مقدار اختصاصی
        }
        if ($key === 'rank_math_focus_keyword') {
            $raw = trim(explode(',', $raw)[0]);
        }
        if (str_ends_with($key, 'canonical') || $key === 'rank_math_canonical_url') {
            return preg_match('#^https?://[^\s"<>]+$#i', $raw) ? mb_substr($raw, 0, 500) : null;
        }

        return mb_substr(strip_tags($raw), 0, 300);
    }

    /**
     * برنامه‌ی اعمال: هر آیتم + مدل این‌جا (با همان نامک) + فیلدهایی که واقعاً پر می‌شوند (فقط خالی‌ها).
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    public static function plan(array $items): array
    {
        $rows = [];
        foreach ($items as $it) {
            $class = $it['type'] === 'page' ? Page::class : Post::class;
            $model = $class::where('slug', $it['slug'])->first();
            $fill = $model ? self::fillable($model, $it['fields']) : [];
            $rows[] = $it + ['id' => $model?->getKey(), 'local_title' => $model?->title, 'fill' => $fill];
        }

        return $rows;
    }

    /**
     * فیلدهایی از $fields که روی این مدل خالی‌اند.
     *
     * @param  Model  $model
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    private static function fillable(Model $model, array $fields): array
    {
        $meta = SeoMeta::for($model);
        $current = [
            'meta_title'       => $model->meta_title,
            'meta_description' => $model->meta_description,
            'focus_keyword'    => $meta?->focus_keyword,
            'canonical'        => $meta?->canonical,
            'robots_noindex'   => $meta?->robots_noindex ? true : null,
            'og_title'         => $meta?->og_title,
            'og_description'   => $meta?->og_description,
        ];

        return array_filter($fields, fn ($v, $k) => trim((string) ($current[$k] ?? '')) === '', ARRAY_FILTER_USE_BOTH);
    }

    /**
     * اعمال برنامه (دوباره با وضعیت فعلی محاسبه می‌شود تا بین پیش‌نمایش و اعمال چیزی بازنویسی نشود).
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return int  تعداد نوشته/برگه‌ی به‌روزشده
     */
    public static function apply(array $items): int
    {
        $count = 0;
        foreach (self::plan($items) as $row) {
            if (! $row['id'] || $row['fill'] === []) {
                continue;
            }
            $class = $row['type'] === 'page' ? Page::class : Post::class;
            $model = $class::find($row['id']);
            $f = $row['fill'];
            $own = array_intersect_key($f, array_flip(['meta_title', 'meta_description']));
            if ($model instanceof Page) {
                // همان سقف فرم برگه (۶۰/۱۶۰) تا ویرایش بعدی برگه به خطای اعتبارسنجی نخورد
                $own = array_map(fn ($v, $k) => mb_substr((string) $v, 0, $k === 'meta_title' ? 60 : 160), $own, array_keys($own));
                $own = array_combine(array_keys(array_intersect_key($f, array_flip(['meta_title', 'meta_description']))), $own);
            }
            if ($own) {
                $model->update($own);
            }
            $meta = SeoMeta::firstOrNew(['seoable_type' => $model->getMorphClass(), 'seoable_id' => $model->getKey()]);
            foreach (['focus_keyword', 'canonical', 'og_title', 'og_description'] as $k) {
                if (isset($f[$k])) {
                    $meta->{$k} = $f[$k];
                }
            }
            if (! empty($f['robots_noindex'])) {
                $meta->robots_noindex = true;
            }
            $meta->score = SeoMetaService::analyzeModel($model->refresh(), $meta->focus_keyword)['score'];
            $meta->save();
            $count++;
        }

        return $count;
    }
}
