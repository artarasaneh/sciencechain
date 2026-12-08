<?php

namespace Modules\ShopAnalytics\Services;

use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\ShopAnalytics\Models\AbandonedCart;
use Modules\ShopAnalytics\Models\AnalyticsSnapshot;

class ReportService
{
    private int $cacheTtl;

    public function __construct()
    {
        $this->cacheTtl = (int) config('shop-analytics.cache_ttl', 3600);
    }

    // ══════════════════════════════════════════════════════════════
    // داشبورد
    // ══════════════════════════════════════════════════════════════

    /**
     * KPIs اصلی داشبورد
     *
     * @return array{today:array,week:array,month:array,conversion_rate:float}
     */
    public function getDashboardKpis(): array
    {
        return Cache::remember(
            'analytics:kpis:' . today()->toDateString(),
            $this->cacheTtl,
            function () {
                return [
                    'today'           => $this->periodStats(today()->startOfDay(), today()->endOfDay()),
                    'week'            => $this->periodStats(now()->startOfWeek(), now()->endOfWeek()),
                    'month'           => $this->periodStats(now()->startOfMonth(), now()->endOfMonth()),
                    'conversion_rate' => $this->getConversionRate(),
                ];
            }
        );
    }

    /**
     * نمودار فروش روزانه (۳۰ روز اخیر)
     *
     * @return array{labels:array,revenue:array,orders:array}
     */
    public function getSalesChart(int $days = 30): array
    {
        return Cache::remember(
            "analytics:sales_chart:{$days}:" . today()->toDateString(),
            $this->cacheTtl,
            function () use ($days) {
                $rows = DB::table('orders')
                    ->where('created_at', '>=', now()->subDays($days)->startOfDay())
                    ->whereIn('payment_status', ['paid', 'partial_refund'])
                    ->selectRaw('DATE(created_at) as date, SUM(total) as revenue, COUNT(*) as cnt')
                    ->groupByRaw('DATE(created_at)')
                    ->orderBy('date')
                    ->get()
                    ->keyBy('date');

                $labels  = [];
                $revenue = [];
                $orders  = [];

                for ($i = $days; $i >= 0; $i--) {
                    $date      = now()->subDays($i)->toDateString();
                    $labels[]  = $date;
                    $revenue[] = (int) ($rows[$date]->revenue ?? 0);
                    $orders[]  = (int) ($rows[$date]->cnt ?? 0);
                }

                return compact('labels', 'revenue', 'orders');
            }
        );
    }

    /**
     * تعداد سفارش بر اساس وضعیت
     *
     * @return array<string,int>
     */
    public function getOrdersByStatus(): array
    {
        return Cache::remember(
            'analytics:orders_by_status:' . today()->toDateString(),
            $this->cacheTtl,
            fn () => DB::table('orders')
                ->selectRaw('status, COUNT(*) as cnt')
                ->groupBy('status')
                ->get()
                ->mapWithKeys(fn ($r) => [$r->status => (int) $r->cnt])
                ->toArray()
        );
    }

    // ══════════════════════════════════════════════════════════════
    // گزارش فروش
    // ══════════════════════════════════════════════════════════════

    /**
     * گزارش فروش در بازه دلخواه با مقایسه دوره قبل
     *
     * @return array{data:Collection,totals:array,comparison:array}
     */
    public function getSalesReport(
        Carbon $from,
        Carbon $to,
        string $groupBy = 'day',
        ?int $categoryId = null,
        ?int $vendorId = null
    ): array {
        $fmt = match ($groupBy) {
            'week'  => '%Y-%u',
            'month' => '%Y-%m',
            'year'  => '%Y',
            default => '%Y-%m-%d',
        };

        $query = DB::table('orders')
            ->whereBetween('orders.created_at', [$from->startOfDay(), $to->endOfDay()])
            ->whereIn('orders.payment_status', ['paid', 'partial_refund']);

        if ($categoryId) {
            $query->join('order_items', 'order_items.order_id', '=', 'orders.id')
                  ->join('category_product', 'category_product.product_id', '=', 'order_items.product_id')
                  ->where('category_product.product_category_id', $categoryId);
        }

        if ($vendorId) {
            $query->where('orders.vendor_id', $vendorId);
        }

        $data = $query
            ->selectRaw("DATE_FORMAT(orders.created_at, '{$fmt}') as period")
            ->selectRaw('SUM(orders.total) as revenue, COUNT(DISTINCT orders.id) as orders_count, AVG(orders.total) as avg_value')
            ->groupBy('period')
            ->orderBy('period')
            ->get();

        // مقایسه با دوره قبل
        $diffDays   = max(1, $from->diffInDays($to));
        $prevFrom   = $from->copy()->subDays($diffDays + 1);
        $prevTo     = $from->copy()->subDay();
        $prevRevenue = DB::table('orders')
            ->whereBetween('created_at', [$prevFrom->startOfDay(), $prevTo->endOfDay()])
            ->whereIn('payment_status', ['paid', 'partial_refund'])
            ->sum('total');

        $currRevenue = $data->sum('revenue');

        return [
            'data'       => $data,
            'totals'     => [
                'revenue'   => (int) $currRevenue,
                'orders'    => (int) $data->sum('orders_count'),
                'avg_value' => (int) ($data->avg('avg_value') ?? 0),
            ],
            'comparison' => [
                'prev_revenue' => (int) $prevRevenue,
                'change_pct'   => $prevRevenue > 0
                    ? round(($currRevenue - $prevRevenue) / $prevRevenue * 100, 1)
                    : null,
            ],
        ];
    }

    /**
     * فروش بر اساس دسته‌بندی
     */
    public function getSalesByCategory(Carbon $from, Carbon $to): Collection
    {
        return DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('category_product', 'category_product.product_id', '=', 'order_items.product_id')
            ->join('product_categories', 'product_categories.id', '=', 'category_product.product_category_id')
            ->whereBetween('orders.created_at', [$from->startOfDay(), $to->endOfDay()])
            ->whereIn('orders.payment_status', ['paid', 'partial_refund'])
            ->selectRaw('product_categories.id, product_categories.name, SUM(order_items.total) as revenue, SUM(order_items.quantity) as items_sold')
            ->groupBy('product_categories.id', 'product_categories.name')
            ->orderByDesc('revenue')
            ->get();
    }

    // ══════════════════════════════════════════════════════════════
    // گزارش محصولات
    // ══════════════════════════════════════════════════════════════

    /**
     * محصولات برتر بر اساس فروش، درآمد یا بازدید
     *
     * @param 'revenue'|'quantity'|'views' $by
     */
    public function getTopProducts(Carbon $from, Carbon $to, string $by = 'revenue', int $limit = 20): Collection
    {
        $query = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->whereBetween('orders.created_at', [$from->startOfDay(), $to->endOfDay()])
            ->whereIn('orders.payment_status', ['paid', 'partial_refund'])
            ->selectRaw('products.id, products.title, products.sku,
                         SUM(order_items.total) as revenue,
                         SUM(order_items.quantity) as quantity_sold,
                         COUNT(DISTINCT orders.id) as order_count')
            ->groupBy('products.id', 'products.title', 'products.sku');

        if ($by === 'views') {
            $query->selectRaw('(SELECT COUNT(*) FROM product_views WHERE product_views.product_id = products.id
                               AND product_views.created_at BETWEEN ? AND ?) as views_count', [
                $from->startOfDay(), $to->endOfDay(),
            ])->orderByDesc('views_count');
        } else {
            $query->orderByDesc($by === 'quantity' ? 'quantity_sold' : 'revenue');
        }

        return $query->limit($limit)->get();
    }

    /**
     * ضعیف‌ترین محصولات (کمترین فروش در دوره)
     */
    public function getWorstProducts(Carbon $from, Carbon $to, int $limit = 20): Collection
    {
        return DB::table('products')
            ->leftJoin('order_items', function ($join) use ($from, $to) {
                $join->on('order_items.product_id', '=', 'products.id')
                     ->whereExists(function ($q) use ($from, $to) {
                         $q->from('orders')
                           ->whereColumn('orders.id', 'order_items.order_id')
                           ->whereBetween('orders.created_at', [$from->startOfDay(), $to->endOfDay()])
                           ->whereIn('orders.payment_status', ['paid', 'partial_refund']);
                     });
            })
            ->where('products.status', 'published')
            ->selectRaw('products.id, products.title, products.sku, products.stock,
                         COALESCE(SUM(order_items.total), 0) as revenue,
                         COALESCE(SUM(order_items.quantity), 0) as quantity_sold')
            ->groupBy('products.id', 'products.title', 'products.sku', 'products.stock')
            ->orderBy('revenue')
            ->limit($limit)
            ->get();
    }

    /**
     * نرخ تبدیل هر محصول (خرید / بازدید)
     */
    public function getProductConversionRates(Carbon $from, Carbon $to, int $limit = 20): Collection
    {
        return DB::table('products')
            ->leftJoin(DB::raw('(SELECT product_id, COUNT(*) as view_cnt FROM product_views
                                 WHERE created_at BETWEEN ? AND ?
                                 GROUP BY product_id) as pv'), function ($join) use ($from, $to) {
                $join->on('pv.product_id', '=', 'products.id');
            })
            ->setBindings([$from->startOfDay(), $to->endOfDay()], 'join')
            ->leftJoin(DB::raw('(SELECT oi.product_id, COUNT(DISTINCT o.id) as purchase_cnt
                                 FROM order_items oi
                                 JOIN orders o ON o.id = oi.order_id
                                 WHERE o.created_at BETWEEN ? AND ?
                                   AND o.payment_status IN (\'paid\',\'partial_refund\')
                                 GROUP BY oi.product_id) as ps'), function ($join) use ($from, $to) {
                $join->on('ps.product_id', '=', 'products.id');
            })
            ->setBindings(array_merge([$from->startOfDay(), $to->endOfDay()], [$from->startOfDay(), $to->endOfDay()]), 'join')
            ->where('products.status', 'published')
            ->selectRaw('products.id, products.title,
                         COALESCE(pv.view_cnt, 0) as views,
                         COALESCE(ps.purchase_cnt, 0) as purchases,
                         CASE WHEN COALESCE(pv.view_cnt, 0) > 0
                              THEN ROUND(COALESCE(ps.purchase_cnt, 0) * 100.0 / pv.view_cnt, 2)
                              ELSE 0 END as conversion_rate')
            ->orderByDesc('conversion_rate')
            ->having('views', '>', 0)
            ->limit($limit)
            ->get();
    }

    // ══════════════════════════════════════════════════════════════
    // گزارش موجودی
    // ══════════════════════════════════════════════════════════════

    /**
     * محصولات کم‌موجود
     */
    public function getLowStockProducts(?int $threshold = null): LengthAwarePaginator
    {
        $threshold ??= (int) config('shop-analytics.low_stock_threshold', 10);

        return DB::table('products')
            ->where('manage_stock', true)
            ->where('stock', '>', 0)
            ->where('stock', '<=', $threshold)
            ->where('status', 'published')
            ->select('id', 'title', 'sku', 'stock')
            ->orderBy('stock')
            ->paginate(50);
    }

    /**
     * محصولات ناموجود
     */
    public function getOutOfStockProducts(): LengthAwarePaginator
    {
        return DB::table('products')
            ->where('manage_stock', true)
            ->where('stock', '<=', 0)
            ->where('status', 'published')
            ->select('id', 'title', 'sku', 'stock')
            ->orderBy('title')
            ->paginate(50);
    }

    /**
     * ارزش کل انبار
     *
     * @return array{total_value:int,products_count:int,avg_value:float}
     */
    public function getInventoryValue(): array
    {
        $row = DB::table('products')
            ->where('status', 'published')
            ->where('manage_stock', true)
            ->where('stock', '>', 0)
            ->selectRaw('SUM(stock * COALESCE(cost_price, price)) as total_value,
                         COUNT(*) as products_count,
                         AVG(stock * COALESCE(cost_price, price)) as avg_value')
            ->first();

        return [
            'total_value'    => (int) ($row->total_value ?? 0),
            'products_count' => (int) ($row->products_count ?? 0),
            'avg_value'      => round((float) ($row->avg_value ?? 0)),
        ];
    }

    // ══════════════════════════════════════════════════════════════
    // گزارش مشتریان
    // ══════════════════════════════════════════════════════════════

    /**
     * مشتریان جدید در بازه زمانی
     *
     * @return array{count:int,chart:Collection}
     */
    public function getNewCustomers(Carbon $from, Carbon $to): array
    {
        $count = DB::table('users')
            ->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])
            ->count();

        $chart = DB::table('users')
            ->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])
            ->selectRaw('DATE(created_at) as date, COUNT(*) as cnt')
            ->groupByRaw('DATE(created_at)')
            ->orderBy('date')
            ->get();

        return compact('count', 'chart');
    }

    /**
     * RFM Analysis — Recency, Frequency, Monetary
     * سه بُعد تحلیل مشتری برای دسته‌بندی به Champion/Loyal/At-Risk/Lost
     */
    public function getRfmAnalysis(int $limit = 100): Collection
    {
        $rows = DB::table('orders')
            ->join('users', 'users.id', '=', 'orders.user_id')
            ->whereNotNull('orders.user_id')
            ->whereIn('orders.payment_status', ['paid', 'partial_refund'])
            ->selectRaw('
                orders.user_id,
                users.name,
                users.email,
                DATEDIFF(NOW(), MAX(orders.created_at))  AS recency_days,
                COUNT(orders.id)                          AS frequency,
                SUM(orders.total)                         AS monetary
            ')
            ->groupBy('orders.user_id', 'users.name', 'users.email')
            ->orderByRaw('monetary DESC')
            ->limit($limit)
            ->get();

        // محاسبه امتیاز RFM (۱-۵) و segment
        return $rows->map(function ($row) {
            $r = $this->rfmScore($row->recency_days, 0, 365, true);
            $f = $this->rfmScore($row->frequency, 1, 20);
            $m = $this->rfmScore($row->monetary, 0, 10_000_000);

            $total = $r + $f + $m;

            $row->r_score   = $r;
            $row->f_score   = $f;
            $row->m_score   = $m;
            $row->rfm_score = $total;
            $row->segment   = $this->rfmSegment($r, $f, $m);

            return $row;
        });
    }

    /**
     * مشتریان با بیشترین خرید
     */
    public function getTopCustomers(int $limit = 20): Collection
    {
        return DB::table('orders')
            ->join('users', 'users.id', '=', 'orders.user_id')
            ->whereNotNull('orders.user_id')
            ->whereIn('orders.payment_status', ['paid', 'partial_refund'])
            ->selectRaw('
                orders.user_id,
                users.name,
                users.email,
                COUNT(orders.id)    AS orders_count,
                SUM(orders.total)   AS total_spent,
                MAX(orders.created_at) AS last_order_at
            ')
            ->groupBy('orders.user_id', 'users.name', 'users.email')
            ->orderByDesc('total_spent')
            ->limit($limit)
            ->get();
    }

    // ══════════════════════════════════════════════════════════════
    // سبدهای رها شده
    // ══════════════════════════════════════════════════════════════

    /**
     * لیست سبدهای رها شده با pagination
     */
    public function getAbandonedCarts(Carbon $from, Carbon $to): LengthAwarePaginator
    {
        return AbandonedCart::with('user')
            ->whereBetween('abandoned_at', [$from->startOfDay(), $to->endOfDay()])
            ->whereNull('recovered_at')
            ->orderByDesc('total_value')
            ->paginate(30);
    }

    /**
     * آمار کلی سبدهای رها شده
     *
     * @return array{total_count:int,total_value:int,recovered_count:int,recovery_rate:float}
     */
    public function getAbandonedCartStats(Carbon $from, Carbon $to): array
    {
        $all = AbandonedCart::whereBetween('abandoned_at', [$from->startOfDay(), $to->endOfDay()])->get();

        $totalCount     = $all->count();
        $recoveredCount = $all->whereNotNull('recovered_at')->count();

        return [
            'total_count'    => $totalCount,
            'total_value'    => (int) $all->whereNull('recovered_at')->sum('total_value'),
            'recovered_count'=> $recoveredCount,
            'recovery_rate'  => $totalCount > 0 ? round($recoveredCount / $totalCount * 100, 1) : 0.0,
        ];
    }

    // ══════════════════════════════════════════════════════════════
    // گزارش ROI و کوپن
    // ══════════════════════════════════════════════════════════════

    /**
     * مقایسه درآمد با هزینه تخفیف
     *
     * `discount_amount` کل تخفیف سفارش است و `coupon_discount` سهم کوپن از همان (فروشگاه هر دو را با مبلغ کوپن پر می‌کند)؛
     * پیش از ۲۰۲۶-۱۲-۰۸ جمع این دو تخفیف کوپن را دو بار می‌شمرد. حالا بزرگ‌ترِ دو ستون: سفارشی که فقط یکی را دارد (مثل
     * سفارش واردشده از سایت قبلی) هم درست شمرده می‌شود.
     *
     * @return array{revenue:int,discount:int,net:int,discount_pct:float}
     */
    public function getRoiReport(Carbon $from, Carbon $to): array
    {
        $row = DB::table('orders')
            ->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])
            ->whereIn('payment_status', ['paid', 'partial_refund'])
            ->selectRaw('SUM(total) as revenue, SUM(CASE WHEN discount_amount >= coupon_discount THEN discount_amount ELSE coupon_discount END) as total_discount')
            ->first();

        $revenue  = (int) ($row->revenue ?? 0);
        $discount = (int) ($row->total_discount ?? 0);

        return [
            'revenue'      => $revenue,
            'discount'     => $discount,
            'net'          => $revenue,
            'discount_pct' => ($revenue + $discount) > 0
                ? round($discount / ($revenue + $discount) * 100, 1)
                : 0.0,
        ];
    }

    /**
     * عملکرد کدهای تخفیف
     */
    public function getCouponPerformance(Carbon $from, Carbon $to): Collection
    {
        return DB::table('orders')
            ->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])
            ->whereNotNull('coupon_code')
            ->whereIn('payment_status', ['paid', 'partial_refund'])
            ->selectRaw('coupon_code, COUNT(*) as usage_count, SUM(coupon_discount) as discount_given, SUM(total) as revenue')
            ->groupBy('coupon_code')
            ->orderByDesc('usage_count')
            ->get();
    }

    // ══════════════════════════════════════════════════════════════
    // پاک‌سازی کش
    // ══════════════════════════════════════════════════════════════

    /** پاک کردن تمام کش‌های آنالیتیک */
    public function clearCache(): void
    {
        foreach (['kpis', 'sales_chart_30', 'orders_by_status'] as $key) {
            Cache::forget("analytics:{$key}:" . today()->toDateString());
        }
    }

    // ══════════════════════════════════════════════════════════════
    // متدهای کمکی خصوصی
    // ══════════════════════════════════════════════════════════════

    /** @return array{revenue:int,orders:int,avg_value:int} */
    private function periodStats(Carbon $from, Carbon $to): array
    {
        $row = DB::table('orders')
            ->whereBetween('created_at', [$from, $to])
            ->whereIn('payment_status', ['paid', 'partial_refund'])
            ->selectRaw('SUM(total) as revenue, COUNT(*) as cnt, AVG(total) as avg')
            ->first();

        return [
            'revenue'   => (int) ($row->revenue ?? 0),
            'orders'    => (int) ($row->cnt ?? 0),
            'avg_value' => (int) ($row->avg ?? 0),
        ];
    }

    /** نرخ تبدیل کلی: سفارشات پرداخت‌شده / بازدید محصولات (امروز) */
    private function getConversionRate(): float
    {
        $views  = DB::table('product_views')->whereDate('created_at', today())->count();
        $orders = DB::table('orders')->whereDate('created_at', today())
            ->whereIn('payment_status', ['paid', 'partial_refund'])->count();

        return $views > 0 ? round($orders / $views * 100, 2) : 0.0;
    }

    /** محاسبه امتیاز RFM بین ۱ تا ۵ */
    private function rfmScore(float $value, float $min, float $max, bool $inverse = false): int
    {
        if ($max <= $min) {
            return 3;
        }
        $normalized = ($value - $min) / ($max - $min);
        $score      = (int) ceil($normalized * 5);
        $score      = max(1, min(5, $score));

        return $inverse ? (6 - $score) : $score;
    }

    /** تعیین segment مشتری بر اساس امتیاز RFM */
    private function rfmSegment(int $r, int $f, int $m): string
    {
        $avg = ($r + $f + $m) / 3;

        if ($r >= 4 && $f >= 4 && $m >= 4) {
            return 'champion';
        }
        if ($r >= 3 && $f >= 3) {
            return 'loyal';
        }
        if ($r >= 4 && $f <= 2) {
            return 'new_customer';
        }
        if ($r <= 2 && $f >= 3) {
            return 'at_risk';
        }
        if ($r <= 2 && $f <= 2) {
            return 'lost';
        }

        return $avg >= 3 ? 'potential' : 'hibernating';
    }
}
