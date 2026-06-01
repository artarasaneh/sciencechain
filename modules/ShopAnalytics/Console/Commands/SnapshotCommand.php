<?php

namespace Modules\ShopAnalytics\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Modules\ShopAnalytics\Models\AnalyticsSnapshot;

class SnapshotCommand extends Command
{
    protected $signature = 'shop:snapshot
                            {--date= : تاریخ snapshot (پیش‌فرض: دیروز)}
                            {--type=daily : نوع snapshot (daily|weekly|monthly)}';

    protected $description = 'ذخیره snapshot روزانه/هفتگی/ماهانه آمار فروشگاه در جدول analytics_snapshots';

    public function handle(): int
    {
        $type = $this->option('type');

        $date = $this->option('date')
            ? Carbon::parse($this->option('date'))
            : match ($type) {
                'weekly'  => now()->subWeek()->startOfWeek(),
                'monthly' => now()->subMonth()->startOfMonth(),
                default   => today()->subDay(),
            };

        $this->info("در حال ساخت snapshot نوع [{$type}] برای تاریخ {$date->toDateString()}...");

        [$from, $to] = match ($type) {
            'weekly'  => [$date->copy()->startOfWeek(), $date->copy()->endOfWeek()],
            'monthly' => [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()],
            default   => [$date->copy()->startOfDay(), $date->copy()->endOfDay()],
        };

        $stats = $this->gatherStats($from, $to);

        AnalyticsSnapshot::updateOrCreate(
            ['date' => $date->toDateString(), 'type' => $type],
            $stats
        );

        $this->info("✓ snapshot ذخیره شد — درآمد: {$stats['revenue']} تومان | سفارشات: {$stats['orders_count']}");

        return self::SUCCESS;
    }

    /** @return array<string,mixed> */
    private function gatherStats(Carbon $from, Carbon $to): array
    {
        // آمار سفارشات
        $orderRow = DB::table('orders')
            ->whereBetween('created_at', [$from, $to])
            ->whereIn('payment_status', ['paid', 'partial_refund'])
            ->selectRaw('SUM(total) as revenue, COUNT(*) as cnt, AVG(total) as avg')
            ->first();

        // مشتریان جدید
        $newCustomers = DB::table('users')
            ->whereBetween('created_at', [$from, $to])
            ->count();

        // مشتریان بازگشتی (قبلاً خرید کرده‌اند)
        $returningCustomers = DB::table('orders')
            ->whereBetween('orders.created_at', [$from, $to])
            ->whereIn('orders.payment_status', ['paid', 'partial_refund'])
            ->whereNotNull('orders.user_id')
            ->whereExists(function ($q) use ($from) {
                $q->from('orders as prev')
                  ->whereColumn('prev.user_id', 'orders.user_id')
                  ->where('prev.created_at', '<', $from)
                  ->whereIn('prev.payment_status', ['paid', 'partial_refund']);
            })
            ->distinct('user_id')
            ->count('user_id');

        // بازدید محصولات
        $totalVisitors = DB::table('product_views')
            ->whereBetween('created_at', [$from, $to])
            ->count();

        // محصولات برتر
        $topProducts = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->whereBetween('orders.created_at', [$from, $to])
            ->whereIn('orders.payment_status', ['paid', 'partial_refund'])
            ->selectRaw('products.id, products.title, SUM(order_items.total) as revenue, SUM(order_items.quantity) as qty')
            ->groupBy('products.id', 'products.title')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get()
            ->toArray();

        // دسته‌بندی‌های برتر
        $topCategories = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('category_product', 'category_product.product_id', '=', 'order_items.product_id')
            ->join('product_categories', 'product_categories.id', '=', 'category_product.product_category_id')
            ->whereBetween('orders.created_at', [$from, $to])
            ->whereIn('orders.payment_status', ['paid', 'partial_refund'])
            ->selectRaw('product_categories.id, product_categories.name, SUM(order_items.total) as revenue')
            ->groupBy('product_categories.id', 'product_categories.name')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get()
            ->toArray();

        return [
            'revenue'             => (int) ($orderRow->revenue ?? 0),
            'orders_count'        => (int) ($orderRow->cnt ?? 0),
            'avg_order_value'     => (int) ($orderRow->avg ?? 0),
            'new_customers'       => $newCustomers,
            'returning_customers' => $returningCustomers,
            'total_visitors'      => $totalVisitors,
            'top_products'        => $topProducts,
            'top_categories'      => $topCategories,
        ];
    }
}
