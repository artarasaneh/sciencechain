<?php

namespace Modules\ArtMentor\Support;

use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * ویجت «ناوبری نوشته» (post-navigation) — هم‌ارز رفتار Post Navigation المنتور پرو، با کد خودمان
 * (۲۰۲۶-۱۲-۰۹، گام ۴ نقشه‌ی راه): پیوند به نوشته‌ی قبلی (قدیمی‌تر) و بعدی (تازه‌تر) نسبت به رکورد جاری.
 *
 *  - نوشته (قالب تک‌نوشته، نوشته‌ساز، آیتم «شبکه حلقه»): ترتیب «تاریخ انتشار»، هم‌تاریخ‌ها با شناسه.
 *  - محصول (قالب تک‌محصول): ترتیب شناسه (همان ترتیب «جدیدترین» ویجت محصولات).
 *  - هر جای دیگر (برگه‌ی قالب که مستقیم یا در کانواس دیده می‌شود): «پیش‌نمایش» با دومین نوشته‌ی تازه‌ی
 *    منتشرشده تا هر دو طرف دیده شوند (همان الگوی «مشخصات نوشته»: برگه‌ی قالب با داده‌ی نمونه).
 *  - «در همان طبقه‌بندی»: فقط نوشته/محصولی که دسته (یا برچسب) مشترک دارد — مثل in_same_term المنتور.
 *
 * رندر سایت + کانواس نسخه‌ی ۲: views/widgets/post-navigation.blade.php — CSS: public/css/artmentor/post-navigation.css
 */
final class PostNavigation
{
    /**
     * رکورد جاری + قبلی/بعدی.
     *
     * @param  array<string, mixed>  $content
     * @param  array<string, mixed>|null  $loopRecord
     * @return array{kind: string, preview: bool, prev: ?array{url: string, title: string}, next: ?array{url: string, title: string}}
     */
    public static function context(array $content, ?array $loopRecord): array
    {
        $term = in_array($content['sameTerm'] ?? '', ['category', 'tag'], true) ? $content['sameTerm'] : null;
        $source = $loopRecord['source'] ?? '';
        $model = $loopRecord['model'] ?? null;

        try {
            if ($source === 'products' && $model instanceof Model && $model->exists && ProductTemplate::available()) {
                return ['kind' => 'products', 'preview' => false] + self::productNeighbors($model, $term);
            }
            if ($source === 'posts' && $model instanceof Post && $model->exists) {
                return ['kind' => 'posts', 'preview' => false] + self::postNeighbors($model, $term);
            }
            $sample = self::samplePost();

            return ['kind' => 'posts', 'preview' => true]
                + ($sample ? self::postNeighbors($sample, $term) : ['prev' => null, 'next' => null]);
        } catch (\Throwable) {
            return ['kind' => 'posts', 'preview' => true, 'prev' => null, 'next' => null]; // جدول‌ها هنوز migrate نشده‌اند
        }
    }

    /**
     * @return array{prev: ?array{url: string, title: string}, next: ?array{url: string, title: string}}
     */
    private static function postNeighbors(Post $post, ?string $term): array
    {
        $base = Post::published()->where('posts.id', '!=', $post->id);
        if ($term === 'category') {
            $post->category_id ? $base->where('category_id', $post->category_id) : $base->whereNull('category_id');
        } elseif ($term === 'tag') {
            $ids = $post->tags()->pluck('tags.id')->all();
            $base->whereHas('tags', fn (Builder $q) => $q->whereIn('tags.id', $ids ?: [0]));
        }

        // پیش‌نویس (نوشته‌ساز پیش از انتشار) تاریخ ندارد ⇒ مثل «الان»: قبلی = تازه‌ترین منتشرشده، بعدی ندارد
        $at = $post->published_at ?? now();
        $prev = (clone $base)->where(fn (Builder $q) => $q->where('published_at', '<', $at)
            ->orWhere(fn (Builder $q) => $q->where('published_at', $at)->where('posts.id', '<', $post->id)))
            ->orderByDesc('published_at')->orderByDesc('posts.id')->first(['posts.id', 'title', 'slug']);
        $next = (clone $base)->where(fn (Builder $q) => $q->where('published_at', '>', $at)
            ->orWhere(fn (Builder $q) => $q->where('published_at', $at)->where('posts.id', '>', $post->id)))
            ->orderBy('published_at')->orderBy('posts.id')->first(['posts.id', 'title', 'slug']);

        $link = fn (?Post $p) => $p ? ['url' => route('blog.show', $p->slug), 'title' => (string) $p->title] : null;

        return ['prev' => $link($prev), 'next' => $link($next)];
    }

    /**
     * @return array{prev: ?array{url: string, title: string}, next: ?array{url: string, title: string}}
     */
    private static function productNeighbors(Model $product, ?string $term): array
    {
        $class = $product::class;
        $base = $class::published()->where('products.id', '!=', $product->getKey());
        if ($term !== null) {
            $rel = $term === 'tag' ? 'tags' : 'categories';
            $ids = $product->{$rel}()->pluck($product->{$rel}()->getRelated()->getTable() . '.id')->all();
            $base->whereHas($rel, fn (Builder $q) => $q->whereIn($q->getModel()->getTable() . '.id', $ids ?: [0]));
        }
        $prev = (clone $base)->where('products.id', '<', $product->getKey())->orderByDesc('products.id')->first(['products.id', 'title', 'slug']);
        $next = (clone $base)->where('products.id', '>', $product->getKey())->orderBy('products.id')->first(['products.id', 'title', 'slug']);

        $link = fn ($p) => $p ? ['url' => route('shop.show', $p->slug), 'title' => (string) $p->title] : null;

        return ['prev' => $link($prev), 'next' => $link($next)];
    }

    /**
     * نوشته‌ی نمونه برای برگه‌ی قالب: دومین نوشته‌ی تازه (تا «قبلی» و «بعدی» هر دو باشند)، وگرنه تنها نوشته.
     */
    private static function samplePost(): ?Post
    {
        $attrs = request()->attributes;
        if (! $attrs->has('pb_postnav_sample')) {
            $latest = Post::published()->orderByDesc('published_at')->orderByDesc('id')->take(2)->get();
            $attrs->set('pb_postnav_sample', $latest->get(1) ?? $latest->first());
        }

        return $attrs->get('pb_postnav_sample');
    }

    /**
     * CSS پایه — فقط اولین ویجت هر درخواست.
     */
    public static function assets(): string
    {
        $attrs = request()->attributes;
        if ($attrs->get('pb_postnav_assets')) {
            return '';
        }
        $attrs->set('pb_postnav_assets', true);

        return '<link rel="stylesheet" href="' . e(\App\Support\BuilderRuntime::asset('css/artmentor/post-navigation.css')) . '">';
    }
}
