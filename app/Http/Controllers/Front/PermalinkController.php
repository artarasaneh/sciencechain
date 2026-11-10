<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Post;
use App\Support\Permalinks;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * پاسخ‌دهنده‌ی آدرس‌های بدون پیشوند /{slug} — به ترتیب برگه ← نوشته ← محصول
 * دنبال نامک می‌گردد و درخواست را به کنترلر اصلی همان نوع می‌سپارد (همان
 * منطق انتشار/رندر/سئوی قبلی، بدون تکرار).
 *
 * مسیرهای page.show و (وقتی پیشوندشان خالی است) blog.show / shop.show به همین
 * کنترلر اشاره می‌کنند و fallback هستند، پس هیچ‌وقت جلوی مسیرهای واقعی (cart، blog، ...)
 * را نمی‌گیرند. نام پارامترشان عمداً متفاوت است ({slug}/{postSlug}/
 * {productSlug}) چون لاراول دو مسیر با URI یکسان را نگه نمی‌دارد.
 */
class PermalinkController extends Controller
{
    /**
     * یافتن و نمایش محتوای متناظر با نامک
     */
    public function show(Request $request): Response|\Illuminate\Contracts\View\View
    {
        $slug = (string) collect($request->route()->parameters())->first();

        abort_if($slug === '' || str_starts_with($slug, '__'), 404);

        $pageId = Page::where('slug', $slug)->value('id');
        if ($pageId !== null) {
            $response = app()->call([app(PageController::class), 'show'], ['slug' => $slug]);
            // برگه‌ای که سربرگ/پاورقی کل سایت شده: محتواش روی همه‌ی صفحات تکرار می‌شه ⇒ آدرس مستقیمش ایندکس نشه
            // (لینک‌هاش دنبال بشن) — App\Support\PatternPage::sitePartIds()؛ صفحه‌ی اصلی (HomepageResolver) از این مسیر رد نمی‌شه
            if (in_array((int) $pageId, \App\Support\PatternPage::sitePartIds(), true)) {
                $response = $response instanceof Response ? $response : response($response);
                $response->headers->set('X-Robots-Tag', 'noindex, follow');
            }

            return $response;
        }

        // اگر برای نوشته/محصول پیشوند تنظیم شده، آدرس بدون پیشوند با 301 به آدرس درست می‌رود
        if (Post::where('slug', $slug)->exists()) {
            if (Permalinks::postBase() !== '') {
                return redirect()->route('blog.show', $slug, 301);
            }

            return app()->call([app(PostController::class), 'show'], ['slug' => $slug]);
        }

        // دسته‌بندی بدون پیشوند (تنظیم permalink_post_category_base خالی)
        if (Permalinks::postCategoryBase() === '' && \App\Models\Category::where('slug', $slug)->exists()) {
            return app()->call([app(CategoryController::class), 'show'], ['slug' => $slug]);
        }

        if (module_active('shop') && \Modules\Shop\Models\Product::where('slug', $slug)->exists()) {
            if (Permalinks::productBase() !== '') {
                return redirect()->route('shop.show', $slug, 301);
            }

            return app()->call([app(\Modules\Shop\Http\Controllers\Front\ShopController::class), 'show'], ['slug' => $slug]);
        }

        abort(404);
    }
}
