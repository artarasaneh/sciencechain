<?php

namespace Modules\Aggregator\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Aggregator\Models\AggCategory;
use Modules\Aggregator\Models\AggRawProduct;
use Modules\Aggregator\Models\AggSite;
use Modules\Aggregator\Services\ProductSyncService;

/**
 * فاز ۳، بخش ۲.D — CRUD دستی محصولات برای سایت‌های manual (فروشگاه اصلی و
 * هر سایت مدیریتی مشابه در آینده). چون این سایت‌ها هیچ API/handshake ای
 * ندارند، تنها راه ورود/ویرایش محصول همین فرم ادمین است.
 *
 * عمداً به یک site_id خاص hardcode نشده — هر سایتی با connection_type=manual
 * می‌تواند از این کنترلر استفاده کند؛ فقط ادمین (میان‌افزار گروه route) و
 * فقط سایت‌های manual (بررسی صریح پایین) مجازند.
 *
 * نوشتن محصول همیشه از طریق همان ProductSyncService::apply() انجام می‌شود —
 * دقیقاً همان مسیری که sync API استفاده می‌کند — تا هیچ مسیر نوشتن موازی
 * دومی ساخته نشود و محصولات دستی هم از همان pipeline تطبیق (matching) عبور کنند.
 */
class ManualProductController extends Controller
{
    public function __construct(private readonly ProductSyncService $productSyncService)
    {
    }

    /**
     * لینک ثابت منوی ادمین به این CRUD نیاز دارد بدون این‌که id سایت را از قبل
     * بداند (چون فقط داخل route قابل تعیین است، نه در زمان رندر سایدبار) —
     * این اکشن همان تنها سایت is_primary_store=true را پیدا کرده و کاربر را
     * به index واقعی آن هدایت می‌کند.
     */
    public function redirectToPrimaryStore(): RedirectResponse
    {
        $primaryStore = AggSite::where('is_primary_store', true)->first();

        if (! $primaryStore) {
            return redirect()
                ->route('admin.aggregator.sites.index')
                ->with('error', 'هنوز هیچ «فروشگاه اصلی» ساخته نشده است (php artisan aggregator:setup-primary-store را اجرا کنید).');
        }

        return redirect()->route('admin.aggregator.manual-products.index', $primaryStore);
    }

    /** همان نیاز بالا، برای لینک منوی «افزودن محصول تکی» */
    public function redirectToPrimaryStoreCreate(): RedirectResponse
    {
        $primaryStore = AggSite::where('is_primary_store', true)->first();

        if (! $primaryStore) {
            return redirect()
                ->route('admin.aggregator.sites.index')
                ->with('error', 'هنوز هیچ «فروشگاه اصلی» ساخته نشده است (php artisan aggregator:setup-primary-store را اجرا کنید).');
        }

        return redirect()->route('admin.aggregator.manual-products.create', $primaryStore);
    }

    public function index(AggSite $site): View
    {
        $this->ensureManualSite($site);

        $products = $site->rawProducts()->latest()->paginate(20)->withQueryString();

        return view('aggregator::admin.manual-products.index', compact('site', 'products'));
    }

    public function create(AggSite $site): View
    {
        $this->ensureManualSite($site);

        $categoryTree = AggCategory::tree();

        return view('aggregator::admin.manual-products.create', compact('site', 'categoryTree'));
    }

    public function store(Request $request, AggSite $site): RedirectResponse
    {
        $this->ensureManualSite($site);

        $data = $this->validated($request);

        $nextExternalId = (int) (AggRawProduct::withTrashed()
            ->where('agg_site_id', $site->id)
            ->max('external_product_id') ?? 0) + 1;

        $row = $this->productSyncService->apply($site, $this->toSyncPayload($data, $nextExternalId));

        $this->backfillSelfUrlIfBlank($row);
        $this->syncCategories($row, $data);

        return redirect()
            ->route('admin.aggregator.manual-products.index', $site)
            ->with('success', 'محصول ایجاد شد.');
    }

    public function edit(AggSite $site, AggRawProduct $product): View
    {
        $this->ensureManualSite($site);
        abort_unless($product->agg_site_id === $site->id, 404);

        $categoryTree = AggCategory::tree();
        $selectedCategoryIds = $product->categories()->pluck('agg_categories.id')->all();

        return view('aggregator::admin.manual-products.edit', compact('site', 'product', 'categoryTree', 'selectedCategoryIds'));
    }

    public function update(Request $request, AggSite $site, AggRawProduct $product): RedirectResponse
    {
        $this->ensureManualSite($site);
        abort_unless($product->agg_site_id === $site->id, 404);

        $data = $this->validated($request);

        $row = $this->productSyncService->apply($site, $this->toSyncPayload($data, $product->external_product_id));

        $this->backfillSelfUrlIfBlank($row);
        $this->syncCategories($row, $data);

        return redirect()
            ->route('admin.aggregator.manual-products.index', $site)
            ->with('success', 'محصول به‌روزرسانی شد.');
    }

    public function destroy(AggSite $site, AggRawProduct $product): RedirectResponse
    {
        $this->ensureManualSite($site);
        abort_unless($product->agg_site_id === $site->id, 404);

        $product->delete();

        return back()->with('success', 'محصول حذف شد.');
    }

    /** این CRUD فقط برای سایت‌های manual معنا دارد — سایت‌های api باید فقط از طریق sync تغییر کنند */
    private function ensureManualSite(AggSite $site): void
    {
        abort_unless($site->connection_type === 'manual', 404);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'title'           => ['required', 'string', 'max:255'],
            'description'     => ['nullable', 'string'],
            'price'           => ['required', 'numeric', 'min:0'],
            'stock_quantity'  => ['nullable', 'integer', 'min:0'],
            'stock_status'    => ['required', Rule::in(['instock', 'outofstock'])],
            'sku'             => ['nullable', 'string', 'max:255'],
            'barcode_gtin'    => ['nullable', 'string', 'max:255'],
            'image_url'       => ['nullable', 'url', 'max:2000'],
            'product_url'     => ['nullable', 'url', 'max:2000'],
            'category_raw'    => ['nullable', 'string', 'max:255'],
            'attributes_json' => ['nullable', 'json'],
            'category_ids'    => ['nullable', 'array'],
            'category_ids.*'  => ['integer', 'exists:agg_categories,id'],
        ]);
    }

    /** @param array<string, mixed> $data */
    private function toSyncPayload(array $data, int|string $externalProductId): array
    {
        return [
            'external_product_id' => $externalProductId,
            'title'                => $data['title'],
            'description'          => $data['description'] ?? null,
            'price'                => $data['price'],
            'stock_quantity'       => $data['stock_quantity'] ?? null,
            'stock_status'         => $data['stock_status'],
            'sku'                  => $data['sku'] ?? null,
            'barcode_gtin'         => $data['barcode_gtin'] ?? null,
            'image_url'            => $data['image_url'] ?? null,
            // خالی به‌عمد — چون این محصول جای دیگری میزبانی نمی‌شود، لینک
            // نهایی همان صفحه‌ی عمومی خودش خواهد بود که فقط بعد از تولید
            // slug (داخل upsert) قابل محاسبه است؛ backfillSelfUrlIfBlank()
            // آن را بلافاصله بعد پر می‌کند
            'product_url'          => $data['product_url'] ?? '',
            'category_raw'         => $data['category_raw'] ?? null,
            'attributes'           => isset($data['attributes_json']) && $data['attributes_json'] !== ''
                ? json_decode($data['attributes_json'], true)
                : null,
        ];
    }

    /** اگر ادمین product_url را خالی گذاشته، بعد از ساخت رکورد (و مشخص‌شدن slug) خودمرجع پرش کن */
    private function backfillSelfUrlIfBlank(?AggRawProduct $row): void
    {
        if ($row && blank($row->product_url)) {
            $row->forceFill(['product_url' => url('/products/' . $row->slug)])->save();
        }
    }

    /**
     * فاز ۶ — واگذاری دسته‌بندی ساختاریافته فقط از طریق فرم ادمین (نه
     * ProductSyncService::apply()) چون این یک تصمیم ادمینی است، نه چیزی
     * که از payload sync سایت‌های API-connected بیاید.
     *
     * @param array<string, mixed> $data
     */
    private function syncCategories(?AggRawProduct $row, array $data): void
    {
        if ($row) {
            $row->categories()->sync($data['category_ids'] ?? []);
        }
    }
}
