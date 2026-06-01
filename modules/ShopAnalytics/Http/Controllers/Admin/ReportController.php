<?php

namespace Modules\ShopAnalytics\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\ShopAnalytics\Exports\SalesCsvExport;
use Modules\ShopAnalytics\Exports\SalesPdfExport;
use Modules\ShopAnalytics\Models\AbandonedCart;
use Modules\ShopAnalytics\Services\ReportService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $report) {}

    // ─── Views ────────────────────────────────────────────────────────────────

    /** داشبورد اصلی آنالیتیک */
    public function dashboard(): View
    {
        return view('shop-analytics::admin.dashboard');
    }

    /** گزارش فروش */
    public function sales(Request $request): View
    {
        [$from, $to] = $this->parseDateRange($request);
        $groupBy     = $request->input('group_by', 'day');
        $categoryId  = $request->integer('category_id') ?: null;
        $vendorId    = $request->integer('vendor_id') ?: null;

        $data = $this->report->getSalesReport($from, $to, $groupBy, $categoryId, $vendorId);

        $categories = \Illuminate\Support\Facades\DB::table('product_categories')
            ->where('is_active', true)->select('id', 'name')->orderBy('name')->get();

        return view('shop-analytics::admin.sales', compact('data', 'from', 'to', 'groupBy', 'categories'));
    }

    /** گزارش محصولات */
    public function products(Request $request): View
    {
        [$from, $to] = $this->parseDateRange($request);
        $by          = $request->input('by', 'revenue');

        $top   = $this->report->getTopProducts($from, $to, $by);
        $worst = $this->report->getWorstProducts($from, $to);

        return view('shop-analytics::admin.products', compact('top', 'worst', 'from', 'to', 'by'));
    }

    /** گزارش موجودی */
    public function inventory(Request $request): View
    {
        $threshold = $request->integer('threshold') ?: null;

        $lowStock  = $this->report->getLowStockProducts($threshold);
        $outStock  = $this->report->getOutOfStockProducts();
        $value     = $this->report->getInventoryValue();

        return view('shop-analytics::admin.inventory', compact('lowStock', 'outStock', 'value'));
    }

    /** گزارش مشتریان */
    public function customers(Request $request): View
    {
        [$from, $to] = $this->parseDateRange($request);

        $newCustomers = $this->report->getNewCustomers($from, $to);
        $rfm          = $this->report->getRfmAnalysis();
        $topCustomers = $this->report->getTopCustomers();

        return view('shop-analytics::admin.customers', compact('newCustomers', 'rfm', 'topCustomers', 'from', 'to'));
    }

    /** سبدهای رها شده */
    public function abandonedCarts(Request $request): View
    {
        [$from, $to] = $this->parseDateRange($request);

        $carts = $this->report->getAbandonedCarts($from, $to);
        $stats = $this->report->getAbandonedCartStats($from, $to);

        return view('shop-analytics::admin.abandoned-carts', compact('carts', 'stats', 'from', 'to'));
    }

    /** گزارش ROI */
    public function roi(Request $request): View
    {
        [$from, $to] = $this->parseDateRange($request);

        $roiData  = $this->report->getRoiReport($from, $to);
        $coupons  = $this->report->getCouponPerformance($from, $to);

        return view('shop-analytics::admin.roi', compact('roiData', 'coupons', 'from', 'to'));
    }

    // ─── API (ApexCharts) ────────────────────────────────────────────────────

    /** KPI داشبورد — JSON */
    public function apiKpis(): JsonResponse
    {
        return response()->json($this->report->getDashboardKpis());
    }

    /** داده نمودار فروش روزانه — JSON */
    public function apiSalesChart(Request $request): JsonResponse
    {
        $days = min(365, max(7, $request->integer('days', 30)));

        return response()->json($this->report->getSalesChart($days));
    }

    /** سفارشات بر اساس وضعیت — JSON */
    public function apiOrdersByStatus(): JsonResponse
    {
        return response()->json($this->report->getOrdersByStatus());
    }

    /** نمودار فروش برای گزارش فروش — JSON */
    public function apiSalesReport(Request $request): JsonResponse
    {
        [$from, $to] = $this->parseDateRange($request);
        $groupBy     = $request->input('group_by', 'day');

        return response()->json(
            $this->report->getSalesReport($from, $to, $groupBy)
        );
    }

    // ─── Exports ─────────────────────────────────────────────────────────────

    /** خروجی CSV/Excel گزارش فروش */
    public function exportSalesCsv(Request $request): StreamedResponse
    {
        [$from, $to] = $this->parseDateRange($request);
        $data        = $this->report->getSalesReport($from, $to, $request->input('group_by', 'day'));

        return (new SalesCsvExport($data, $from, $to))->download();
    }

    /** خروجی PDF گزارش فروش */
    public function exportSalesPdf(Request $request): \Illuminate\Http\Response
    {
        [$from, $to] = $this->parseDateRange($request);
        $data        = $this->report->getSalesReport($from, $to, $request->input('group_by', 'day'));

        return (new SalesPdfExport($data, $from, $to))->download();
    }

    // ─── Actions ─────────────────────────────────────────────────────────────

    /** ارسال ایمیل یادآوری برای سبد رها شده */
    public function sendCartReminder(AbandonedCart $cart): \Illuminate\Http\RedirectResponse
    {
        if ($cart->email) {
            \Illuminate\Support\Facades\Mail::to($cart->email)
                ->queue(new \Modules\ShopAnalytics\Mail\AbandonedCartMail($cart));

            $cart->update(['reminder_sent_at' => now()]);
        }

        return back()->with('success', 'ایمیل یادآوری ارسال شد.');
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    /** @return array{0:Carbon,1:Carbon} */
    private function parseDateRange(Request $request): array
    {
        $from = $request->filled('from')
            ? Carbon::parse($request->input('from'))->startOfDay()
            : now()->startOfMonth();

        $to = $request->filled('to')
            ? Carbon::parse($request->input('to'))->endOfDay()
            : now()->endOfDay();

        return [$from, $to];
    }
}
