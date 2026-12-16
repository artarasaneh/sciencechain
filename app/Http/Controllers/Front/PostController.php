<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Repositories\Contracts\PostRepositoryInterface;
use Artesaos\SEOTools\Facades\SEOMeta;
use Artesaos\SEOTools\Facades\OpenGraph;
use Illuminate\Http\Request;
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
        $perPage = \App\Support\BlogArchiveSettings::postsPerPage();
        // پیش‌نمایش زنده‌ی پنل (فقط مدیر): مقدار پیش‌نویس «تعداد پست‌ها» بدون ذخیره
        $pvPerPage = $request->filled('bs_pv_per_page') && $request->user()?->hasAnyRole(['admin', 'super-admin'])
            ? max(1, min(50, (int) $request->get('bs_pv_per_page'))) : null;
        $posts = $this->postRepository->getAll($filters, $pvPerPage ?? $perPage);
        if ($pvPerPage !== null) {
            $posts->appends('bs_pv_per_page', $pvPerPage);
        }

        SEOMeta::setTitle('وبلاگ');
        SEOMeta::setDescription('آخرین مطالب و مقالات');
        \App\Support\SeoContext::set('blog', ['title' => 'وبلاگ', 'term' => 'وبلاگ']); // قالب عنوان ماژول سئو (فاز ۴b)
        \App\Support\ArchiveSeo::apply($posts, 'وبلاگ'); // canonical/prev/next/«صفحه N» — سئو فاز ۲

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

        return $this->renderPost($post);
    }

    /**
     * صفحه‌ی کامل یک نوشته (قالب تک‌نوشته‌ی آرت‌منتور یا ویوی قالب) — بدون بررسی وضعیت و بدون شمارش بازدید.
     *
     * ۲۰۲۶-۱۲-۰۸ — از show() جدا شد تا کانواس آرت‌منتور (Modules\ArtMentor\Http\Controllers\PostBuilderController::canvasFrame)
     * دقیقاً همین صفحه را با همین قالب/ستون کناری/متا بسازد، بی آن‌که بازدید بشمارد یا پیش‌نویس را ۴۰۴ کند.
     *
     * @param  \App\Models\Post  $post
     * @return View
     */
    public function renderPost(\App\Models\Post $post): View
    {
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

        // ۲۰۲۶-۱۱-۰۸ — «قالب تک‌نوشته (آرت‌منتور)»: اگر در کاستومایزر برگه‌ای انتخاب شده، همه‌ی نوشته‌ها با آن
        // برگه نمایش داده می‌شوند؛ ویجت‌های پویا مقدارشان را از همین نوشته می‌گیرند ($loopRecord).
        $templatePage = $this->singleTemplatePage();
        if ($templatePage !== null) {
            request()->attributes->set('pb_current_post', $post);

            return view('artmentor::single-post', ['page' => $templatePage, 'post' => $post]);
        }

        return view('frontend.posts.show', compact('post', 'relatedPosts', 'prevPost', 'nextPost'));
    }

    /**
     * برگه‌ی «قالب تک‌نوشته» (فقط وقتی آرت‌منتور فعال است و برگه واقعاً محتوای آرت‌منتوری دارد).
     */
    private function singleTemplatePage(): ?\App\Models\Page
    {
        $id = \App\Support\BlogSingleSettings::templatePageId();
        if ($id === null || ! module_active('art-mentor') || ! view()->exists('artmentor::single-post')) {
            return null;
        }
        $page = \App\Models\Page::find($id);

        return ($page && ! empty($page->config['containers'])) ? $page : null;
    }

    /**
     * تنظیم SEO meta tags با seotools
     */
    private function setSeoMeta(\App\Models\Post $post): void
    {
        $title       = $post->meta_title       ?: $post->title;
        // اول strip_tags بعد برش (قبلاً برش وسط تگ HTML انجام می‌شد و توضیح ناقص/کوتاه‌تر درمی‌آمد)
        $description = $post->meta_description ?: trim(mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($post->excerpt ?: $post->content)))), 0, 160));

        SEOMeta::setTitle($title);
        SEOMeta::setDescription($description);
        // زمینه‌ی قالب عنوان/توضیحات ماژول سئو (فاز ۴b)
        \App\Support\SeoContext::set('post', ['title' => $title, 'excerpt' => \App\Support\SeoContext::excerpt($post->excerpt ?: $post->content),
            'category' => $post->category?->name, 'has_desc' => trim((string) $post->meta_description) !== '']);

        if ($post->meta_keywords) {
            SEOMeta::setKeywords(explode(',', $post->meta_keywords));
        }

        SEOMeta::setCanonical(route('blog.show', $post->slug));

        // Open Graph
        OpenGraph::setTitle($title);
        OpenGraph::setDescription($description);
        OpenGraph::setUrl(route('blog.show', $post->slug));
        OpenGraph::setType('article');
        // ۲۰۲۶-۱۱-۰۹: addProperty پیشوند og: می‌گذاشت (og:article:published_time، نام غیرمعتبر) ⇒ setArticle
        // خروجی استاندارد article:* می‌دهد؛ modified_time و section هم اضافه شد
        OpenGraph::setArticle([
            'published_time' => $post->published_at?->toIso8601String(),
            'modified_time'  => $post->updated_at?->toIso8601String(),
            'author'         => $post->user?->display_name ?: $post->user?->name,
            'section'        => $post->category?->name,
        ]);

        // ماژول سئو (اگر فعال): تصویر اختصاصی شبکه‌های اجتماعی جای تصویر شاخص — App\Contracts\SeoOverrides
        $ogImage = \App\Support\SeoExtension::get()?->ogImage($post);
        if ($ogImage) {
            OpenGraph::addImage($ogImage);
        } elseif ($post->featured_image) {
            // آدرس مطلق — شبکه‌های اجتماعی آدرس نسبی (/storage/...) را باز نمی‌کنند (الگوی تصویر پست: CLAUDE.md)
            OpenGraph::addImage(asset('storage/' . $post->featured_image));
        }

        // ۲۰۲۶-۱۱-۰۹ سئو فاز ۲: JSON-LD BlogPosting + راهنمای مسیر پیش‌فرض (قالب تک‌نوشته‌ی آرت‌منتور نوار عنوان ندارد؛
        // در قالب عادی، _title_bar همین را با راهنمای مسیر واقعی خودش جایگزین می‌کند)
        \App\Support\SeoSchema::add(\App\Support\SeoSchema::article($post, route('blog.show', $post->slug), $description));
        \App\Support\SeoSchema::breadcrumb(array_values(array_filter([['خانه', url('/')], ['وبلاگ', route('blog.index')],
            $post->category ? [$post->category->name, route('category.show', $post->category->slug)] : null, [$post->title, null]])));

        // ماژول سئو (اگر فعال): canonical/robots/og دلخواه این نوشته، بعد از متای پایه
        \App\Support\SeoExtension::get()?->apply($post);
    }
}
