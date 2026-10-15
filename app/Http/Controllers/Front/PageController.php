<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Artesaos\SEOTools\Facades\SEOMeta;
use Illuminate\View\View;

class PageController extends Controller
{
    /**
     * نمایش صفحه — اگر config builder دارد و ماژول ArtMentor فعال است
     * artmentor::render را رندر می‌کند؛ وگرنه به رندر متنی معمولی fallback می‌شود
     */
    public function show(string $slug): View
    {
        // صفحات سیستمی (شروع با __) در فرانت‌اند قابل دسترسی نیستند
        abort_if(str_starts_with($slug, '__'), 404);

        $page = Page::where('slug', $slug)->firstOrFail();

        // «برگه ۴۰۴» (عمومی ‹ صفحه خطا ۴۰۴): آدرس مستقیم خودش هم ۴۰۴ واقعی است (همان برگه با کد ۴۰۴)،
        // تا موتور جستجو آن را یک صفحه‌ی معمولی ایندکس نکند — App\Support\Page404
        abort_if(\App\Support\Page404::isSelected($page), 404);

        // «برگه نوشته‌ها» (تنظیمات صفحه خانه): این برگه به‌جای محتوای خودش، لیست نوشته‌ها را نشان می‌دهد
        if (\App\Models\Setting::get('bootstrap_theme_home_display', 'static-page') === 'static-page'
            && (string) \App\Models\Setting::get('bootstrap_theme_home_posts_page', '') === 'page:' . $page->id
            && $page->status === 'published') {
            return app(PostController::class)->index(request());
        }

        // صفحات page builder — نیازی به published ندارند (preview هم کار کند)
        if (!empty($page->config['containers']) && module_active('art-mentor')) {
            return view('artmentor::render', compact('page'));
        }

        // صفحات استاتیک — باید published باشند
        abort_unless($page->status === 'published', 404);

        $title       = $page->meta_title       ?: $page->title;
        $description = $page->meta_description ?: strip_tags(mb_substr($page->content ?? '', 0, 160));

        SEOMeta::setTitle($title);
        SEOMeta::setDescription($description);
        SEOMeta::setCanonical(route('page.show', $page->slug));

        return view('frontend.page.show', compact('page'));
    }
}
