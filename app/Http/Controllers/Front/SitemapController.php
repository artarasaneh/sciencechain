<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /**
     * تولید sitemap.xml برای موتورهای جستجو
     * شامل پست‌ها، دسته‌بندی‌ها، تگ‌ها و صفحات استاتیک
     */
    public function index(): Response
    {
        $posts = Post::published()
            ->select('slug', 'updated_at', 'published_at', 'is_featured')
            ->latest('published_at')
            ->get();

        $categories = Category::active()
            ->select('slug', 'updated_at')
            ->orderBy('order_column')
            ->get();

        // 🐛 رفع باگ واقعی: having() روی یک ستون withCount (ساب‌کوئری، نه
        // GROUP BY واقعی) توی SQLite خطای «HAVING clause on a non-aggregate
        // query» می‌داد (کل sitemap.xml رو ۵۰۰ می‌کرد) — همون کلاس باگی که
        // در posts/index.blade.php، posts/show.blade.php و ابزارک «ابر
        // برچسب» رفع شد؛ فیلتر صفرها با Collection بعد از get() انجام می‌شه.
        $tags = Tag::withCount('posts')
            ->select('slug', 'updated_at')
            ->get()
            ->filter(fn ($t) => $t->posts_count > 0)
            ->values();

        $pages = Page::published()
            ->when(\App\Support\Page404::selectedId(), fn ($q, $id) => $q->whereKeyNot($id)) // «برگه ۴۰۴» در نقشه‌ی سایت نیست
            ->when(\App\Support\PatternPage::sitePartIds(), fn ($q, $ids) => $q->whereKeyNot($ids)) // سربرگ/پاورقی کل سایت (محتوای تکراری)
            // ۲۰۲۶-۱۱-۰۹: برگه‌های سیستمی آرت‌منتور (__header__، __footer__، __loop-item-…__ — همه در فرانت ۴۰۴)،
            // صفحه‌ی نخست (نسخه‌ی اصلی‌اش «/» است، بالاتر آمده) و «قالب تک‌نوشته» — App\Support\PageSeo
            ->whereRaw("substr(slug, 1, 2) <> '__'") // substr به‌جای LIKE: «_» در LIKE حرف‌عام است و escape بین MySQL/SQLite فرق دارد
            ->when(\App\Support\PageSeo::nonIndexableIds(), fn ($q, $ids) => $q->whereKeyNot($ids))
            ->select('slug', 'updated_at')
            ->orderBy('order_column')
            ->get();

        $content = view('frontend.sitemap', compact('posts', 'categories', 'tags', 'pages'))->render();

        return response($content, 200)
            ->header('Content-Type', 'application/xml; charset=utf-8');
    }
}
