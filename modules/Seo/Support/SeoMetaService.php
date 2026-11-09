<?php

namespace Modules\Seo\Support;

use App\Models\Page;
use App\Models\Post;
use Artesaos\SEOTools\Facades\OpenGraph;
use Artesaos\SEOTools\Facades\SEOMeta as SeoTags; // نام مستعار: «SEOMeta» با مدل SeoMeta (نام کلاس PHP حساس به حروف نیست) تداخل دارد
use Illuminate\Database\Eloquent\Model;
use Modules\Seo\Models\SeoMeta;

/**
 * منطق مشترک ماژول سئو (فاز ۴a): ذخیره‌ی فیلدهای جعبه‌ی سئو، تحلیل یک نوشته/برگه، و اعمال روی خروجی سایت.
 */
class SeoMetaService
{
    /** انواع پشتیبانی‌شده در این فاز. */
    public const TYPES = ['post' => Post::class, 'page' => Page::class];

    /**
     * ذخیره‌ی فیلدهای جعبه‌ی سئو (request input «seo») + امتیاز تازه.
     *
     * @param  Model  $model
     * @param  array<string, mixed>  $in
     * @return SeoMeta
     */
    public static function save(Model $model, array $in): SeoMeta
    {
        $meta = SeoMeta::firstOrNew(['seoable_type' => $model->getMorphClass(), 'seoable_id' => $model->getKey()]);
        $meta->fill([
            'focus_keyword'   => self::clean($in['focus_keyword'] ?? null, 191),
            'canonical'       => self::cleanUrl($in['canonical'] ?? null),
            'robots_noindex'  => ! empty($in['robots_noindex']),
            'robots_nofollow' => ! empty($in['robots_nofollow']),
            'og_title'        => self::clean($in['og_title'] ?? null, 191),
            'og_description'  => self::clean($in['og_description'] ?? null, 300),
            'og_image'        => self::cleanImagePath($in['og_image'] ?? null),
        ]);
        $meta->score = self::analyzeModel($model, $meta->focus_keyword)['score'];
        $meta->save();

        return $meta;
    }

    /**
     * تحلیل یک مدل ذخیره‌شده (یا مقادیر هنوز ذخیره‌نشده‌ی فرم با $override).
     *
     * @param  Model  $model
     * @param  ?string  $keyword
     * @param  array<string, ?string>  $override  title/description/slug/content از فرم
     * @return array{score: int, checks: array<int, array<string, mixed>>}
     */
    public static function analyzeModel(Model $model, ?string $keyword, array $override = []): array
    {
        $title = $override['title'] ?? null;
        $title = trim((string) $title) !== '' ? $title : ((string) ($model->meta_title ?: $model->title));
        $desc = $override['description'] ?? $model->meta_description;
        $html = $override['content'] ?? null;
        if ($html === null || trim(strip_tags((string) $html)) === '') {
            $html = self::contentHtml($model);
        }

        return SeoAnalyzer::analyze([
            'keyword'                => $keyword,
            'title'                  => $title,
            'description'            => (string) $desc,
            'slug'                   => (string) ($override['slug'] ?? $model->slug),
            'html'                   => (string) $html,
            'site_host'              => (string) parse_url(url('/'), PHP_URL_HOST),
            'keyword_used_elsewhere' => self::keywordUsedElsewhere($keyword, $model),
        ]);
    }

    /**
     * HTML محتوای مدل: نوشته = content؛ برگه‌ی آرت‌منتوری = HTML رندرشده‌ی کانتینرها (پیش‌نویس هم).
     *
     * @param  Model  $model
     * @return string
     */
    public static function contentHtml(Model $model): string
    {
        if ($model instanceof Page && $model->exists) {
            return \App\Support\PatternPage::html((int) $model->id, false);
        }

        return (string) ($model->content ?? '');
    }

    /**
     * آیا این کلمه کلیدی کانونی صفحه‌ی دیگری (نوشته یا برگه) هم هست؟
     *
     * @param  ?string  $keyword
     * @param  Model  $model
     * @return bool
     */
    public static function keywordUsedElsewhere(?string $keyword, Model $model): bool
    {
        $kw = SeoAnalyzer::normalize((string) $keyword);
        if ($kw === '') {
            return false;
        }

        return SeoMeta::whereNotNull('focus_keyword')
            ->when($model->exists, fn ($q) => $q->where(fn ($w) => $w->where('seoable_type', '!=', $model->getMorphClass())->orWhere('seoable_id', '!=', $model->getKey())))
            ->pluck('focus_keyword')
            ->contains(fn ($k) => SeoAnalyzer::normalize((string) $k) === $kw);
    }

    /**
     * اعمال روی خروجی سایت — بعد از متای پایه‌ی هسته (رویداد «seo.resolved»): canonical دلخواه، noindex/nofollow،
     * عنوان/توضیحات/تصویر اختصاصی شبکه‌های اجتماعی.
     *
     * @param  Model  $model
     * @return void
     */
    public static function applyFrontend(Model $model): void
    {
        $meta = SeoMeta::for($model);
        if ($meta === null) {
            return;
        }
        if ($meta->canonical) {
            SeoTags::setCanonical($meta->canonical);
            OpenGraph::setUrl($meta->canonical);
        }
        if ($meta->robots_noindex || $meta->robots_nofollow) {
            SeoTags::setRobots(($meta->robots_noindex ? 'noindex' : 'index') . ', ' . ($meta->robots_nofollow ? 'nofollow' : 'follow'));
        }
        if ($meta->og_title) {
            OpenGraph::setTitle($meta->og_title);
        }
        if ($meta->og_description) {
            OpenGraph::setDescription($meta->og_description);
        }
    }

    /**
     * idهای یک نوع که noindex شده‌اند (برای نقشه‌ی سایت هسته).
     *
     * @param  string  $morphClass
     * @return array<int, int>
     */
    public static function noindexIds(string $morphClass): array
    {
        return SeoMeta::where('seoable_type', $morphClass)->where('robots_noindex', true)->pluck('seoable_id')->map(fn ($v) => (int) $v)->all();
    }

    /**
     * امتیاز ذخیره‌شده‌ی چند مدل یک نوع (برای ستون لیست) — [id => score|null].
     *
     * @param  string  $morphClass
     * @param  array<int, int>  $ids
     * @return array<int, ?int>
     */
    public static function scores(string $morphClass, array $ids): array
    {
        return SeoMeta::where('seoable_type', $morphClass)->whereIn('seoable_id', $ids)->pluck('score', 'seoable_id')->all();
    }

    /**
     * رنگ امتیاز (سبز/نارنجی/قرمز — آستانه‌های رایج Rank Math: ۸۰ و ۵۰).
     */
    public static function scoreLevel(?int $score): string
    {
        return $score === null ? 'none' : ($score >= 80 ? 'good' : ($score >= 50 ? 'ok' : 'bad'));
    }

    /** رشته‌ی تمیز با سقف طول؛ خالی ⇒ null. */
    private static function clean(mixed $v, int $max): ?string
    {
        $v = trim(strip_tags((string) $v));

        return $v === '' ? null : mb_substr($v, 0, $max);
    }

    /** فقط آدرس http(s) مطلق یا مسیر ریشه‌ای؛ بقیه ⇒ null. */
    private static function cleanUrl(mixed $v): ?string
    {
        $v = trim((string) $v);
        if ($v === '' || mb_strlen($v) > 500) {
            return null;
        }

        return preg_match('#^(https?://[^\s"<>]+|/[^\s"<>]*)$#i', $v) ? $v : null;
    }

    /** مسیر نسبی تصویر دیسک public از انتخابگر رسانه (بدون «..»/آدرس خارجی). */
    private static function cleanImagePath(mixed $v): ?string
    {
        $v = trim((string) $v);

        return preg_match('/^(?!.*\.\.)[A-Za-z0-9_\-\/\.]+\.(jpe?g|png|gif|webp)$/i', $v) ? $v : null;
    }
}
