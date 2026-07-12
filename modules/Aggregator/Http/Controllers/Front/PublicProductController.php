<?php

namespace Modules\Aggregator\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Modules\Aggregator\Models\AggRawProduct;
use Modules\Aggregator\Services\HtmlSanitizerService;

/**
 * صفحه‌ی عمومی محصول تجمیع‌شده — GET /products/{slug}.
 * فقط محصولات سایت‌های تایید‌شده (status = active) نمایش داده می‌شوند؛ بقیه 404.
 * اگر محصول به یک canonical product با ۲+ عضو متصل باشد، جدول مقایسه فروشندگان
 * هم نمایش داده می‌شود؛ در غیر این صورت (مستقل یا first-mover تک‌عضوی) فقط خودش.
 */
class PublicProductController extends Controller
{
    public function __construct(private readonly HtmlSanitizerService $sanitizer)
    {
    }

    public function show(string $slug): View
    {
        $product = AggRawProduct::publiclyVisible()
            ->with(['site', 'canonicalProduct', 'categories'])
            ->where('slug', $slug)
            ->firstOrFail();

        $comparisonRows = $this->comparisonRowsFor($product);

        $displayTitle = $product->canonicalProduct->title ?? $product->title;
        $displayImage = $product->canonicalProduct->representative_image_url ?? $product->image_url;
        // توضیحات از سایت فروشنده (کمتر قابل‌اعتماد) می‌آید — قبل از رندر بدون
        // escape باید پاک‌سازی شود، وگرنه یک فروشنده می‌تواند stored XSS بگذارد
        $descriptionHtml = $this->sanitizer->sanitize($product->description);
        // long_description (فاز ۵ — محتوای بلند/مقاله SEO از کاتالوگ Botble
        // قدیمی) هم باید جدا و کامل نمایش داده شود، نه merge با description
        $longDescriptionHtml = $product->long_description !== null
            ? $this->sanitizer->sanitize($product->long_description)
            : null;

        return view('aggregator::front.products.show', compact('product', 'comparisonRows', 'displayTitle', 'displayImage', 'descriptionHtml', 'longDescriptionHtml'));
    }

    /** @return Collection<int, AggRawProduct> */
    private function comparisonRowsFor(AggRawProduct $product): Collection
    {
        if ($product->canonical_product_id === null) {
            return collect();
        }

        $members = AggRawProduct::publiclyVisible()
            ->where('canonical_product_id', $product->canonical_product_id)
            ->with('site')
            ->get();

        if ($members->count() < 2) {
            return collect();
        }

        // فاز ۳ — فروشگاه اصلی (is_primary_store) همیشه اولین ردیف است؛ این یک
        // تصمیم کسب‌وکاری تایید‌شده است (حتی با قیمت بالاتر باز هم اول نمایش
        // داده می‌شود)، نه سهو. معیار دوم همان قبلی (تاریخ عضویت سایت) است.
        // TODO(sort-by-price): بعد از اطمینان از دقت تطبیق، معیار دوم را به
        // قیمت صعودی تغییر بده — ولی is_primary_store باید همچنان اولین
        // کلید مرتب‌سازی باقی بماند، حتی بعد از این تغییر
        return $members->sortBy(fn (AggRawProduct $p) => [$p->site->is_primary_store ? 0 : 1, $p->site->created_at])->values();
    }
}
