<?php

namespace Modules\Aggregator\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Aggregator\Models\AggRawProduct;

/**
 * فهرست عمومی محصولات تجمیع‌شده — GET /products.
 * فقط محصولات سایت‌های active که is_visible=true دارند. هر گروه canonical
 * (۲ عضو یا بیشتر) فقط یک ردیف نشان داده می‌شود تا از تکرار جلوگیری شود؛
 * محصولات مستقل یا canonical تک‌عضوی (first-mover) عادی نمایش داده می‌شوند.
 */
class PublicCatalogController extends Controller
{
    private const PER_PAGE = 24;

    public function index(Request $request): View
    {
        $page = (int) $request->get('page', 1);

        $groups = AggRawProduct::publiclyVisible()
            // بدون slug نمی‌شود لینک ساخت (route() پرتاب استثنا می‌کند) — چنین
            // رکوردهایی معمولاً باقیمانده‌ی قبل از اضافه‌شدن ستون slug هستند
            ->whereNotNull('slug')
            ->with(['site', 'canonicalProduct'])
            ->get()
            ->groupBy(fn (AggRawProduct $p) => $p->canonical_product_id ?? 'raw-' . $p->id)
            ->map(fn ($members) => (object) [
                // فاز ۳ — فروشگاه اصلی (is_primary_store) همیشه به‌عنوان نماینده‌ی
                // گروه اولویت دارد؛ در غیر این صورت همان معیار قبلی (اولین رکورد
                // بر اساس id) حفظ می‌شود، نه جایگزین می‌شود
                'representative' => $members->sortBy(fn (AggRawProduct $p) => [$p->site->is_primary_store ? 0 : 1, $p->id])->first(),
                'member_count'   => $members->count(),
            ])
            ->sortByDesc(fn ($group) => $group->representative->created_at)
            ->values();

        $products = new LengthAwarePaginator(
            $groups->forPage($page, self::PER_PAGE),
            $groups->count(),
            self::PER_PAGE,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('aggregator::front.products.index', compact('products'));
    }
}
