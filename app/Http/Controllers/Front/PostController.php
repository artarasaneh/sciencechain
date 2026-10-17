<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Repositories\Contracts\PostRepositoryInterface;
use Artesaos\SEOTools\Facades\SEOMeta;
use Artesaos\SEOTools\Facades\OpenGraph;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PostController extends Controller
{
    public function __construct(private readonly PostRepositoryInterface $postRepository) {}

    /**
     * لیست پست‌های منتشرشده با فیلتر دسته‌بندی
     */
    public function index(Request $request): View
    {
        $filters = ['status' => 'published'];

        if ($request->filled('category')) {
            $filters['category_id'] = (int) $request->get('category');
        }

        // ابزارک «بایگانی‌ها» ‹ لینک هر ماه (?month=YYYY-MM). ⚠️ عمداً
        // date_from/date_to موجود در EloquentPostRepository استفاده نشد —
        // آن‌ها روی created_at فیلتر می‌کنن (برای جستجوی ادمین درسته)، ولی
        // یک «بایگانی» باید بر اساس published_at باشه (چون همون چیزیه که
        // لینک‌های ماه نشونش می‌دن)، پس اینجا مستقیم فیلتر جدا اضافه شد.
        if ($request->filled('month') && preg_match('/^\d{4}-\d{2}$/', (string) $request->get('month'))) {
            $filters['published_month'] = $request->get('month');
        }

        // ابزارک «تقویم» ‹ لینک هر روزِ دارای نوشته (?day=YYYY-MM-DD) —
        // همون منطق published_month بالا، فقط دقیق‌تر در حد یک روز.
        if ($request->filled('day') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->get('day'))) {
            $filters['published_day'] = $request->get('day');
        }

        // «تعداد پست‌ها در هر صفحه» از تنظیمات «وبلاگ ‹ تنظیمات بایگانی» (پنل Customizer)
        $perPage = max(1, min(50, (int) Setting::get('bootstrap_theme_blog_archive_posts_per_page', 4)));
        // پیش‌نمایش زنده‌ی پنل (فقط مدیر): مقدار پیش‌نویس «تعداد پست‌ها» بدون ذخیره
        $pvPerPage = $request->filled('bs_pv_per_page') && $request->user()?->hasAnyRole(['admin', 'super-admin'])
            ? max(1, min(50, (int) $request->get('bs_pv_per_page'))) : null;
        $posts = $this->postRepository->getAll($filters, $pvPerPage ?? $perPage);
        if ($pvPerPage !== null) {
            $posts->appends('bs_pv_per_page', $pvPerPage);
        }

        SEOMeta::setTitle('وبلاگ');
        SEOMeta::setDescription('آخرین مطالب و مقالات');

        return view('frontend.posts.index', compact('posts'));
    }

    /**
     * نمایش یک پست با slug
     * بازدید را increment می‌کند و پست‌های مرتبط و کامنت‌های تأییدشده را بارگذاری می‌کند
     */
    public function show(string $slug): View
    {
        $post = $this->postRepository->findBySlug($slug);

        abort_if($post === null || $post->status !== 'published', 404);

        // افزایش بازدید بدون لمس timestamps
        $this->postRepository->incrementViews($post->id);

        // بارگذاری کامنت‌های تأییدشده (فقط سطح اول)
        $post->load([
            'user:id,name,display_name,avatar',
            'category:id,name,slug',
            'tags:id,name,slug,color',
            'comments' => fn ($q) => $q->approved()->whereNull('parent_id')->with([
                'user:id,name,display_name,avatar',
                'replies' => fn ($r) => $r->approved()->with('user:id,name,display_name,avatar'),
            ])->latest(),
        ]);

        $relatedPosts = $this->postRepository->getRelated($post, 4);

        // «قبلی/بعدی»: نزدیک‌ترین نوشته‌های منتشرشده قبل و بعد از این نوشته (بر اساس تاریخ انتشار)
        $prevPost = \App\Models\Post::published()->where('id', '!=', $post->id)
            ->where('published_at', '<', $post->published_at)->orderByDesc('published_at')->first(['id', 'title', 'slug']);
        $nextPost = \App\Models\Post::published()->where('id', '!=', $post->id)
            ->where('published_at', '>', $post->published_at)->orderBy('published_at')->first(['id', 'title', 'slug']);

        // SEO meta tags
        $this->setSeoMeta($post);

        return view('frontend.posts.show', compact('post', 'relatedPosts', 'prevPost', 'nextPost'));
    }

    /**
     * تنظیم SEO meta tags با seotools
     */
    private function setSeoMeta(\App\Models\Post $post): void
    {
        $title       = $post->meta_title       ?: $post->title;
        $description = $post->meta_description ?: strip_tags(mb_substr($post->excerpt ?: $post->content, 0, 160));

        SEOMeta::setTitle($title);
        SEOMeta::setDescription($description);

        if ($post->meta_keywords) {
            SEOMeta::setKeywords(explode(',', $post->meta_keywords));
        }

        SEOMeta::setCanonical(route('blog.show', $post->slug));

        // Open Graph
        OpenGraph::setTitle($title);
        OpenGraph::setDescription($description);
        OpenGraph::setUrl(route('blog.show', $post->slug));
        OpenGraph::setType('article');
        OpenGraph::addProperty('article:published_time', $post->published_at?->toIso8601String());
        OpenGraph::addProperty('article:author', $post->user?->name);

        if ($post->featured_image) {
            OpenGraph::addImage(Storage::url($post->featured_image));
        }
    }
}
