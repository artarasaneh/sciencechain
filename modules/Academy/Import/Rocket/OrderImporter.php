<?php

namespace Modules\Academy\Import\Rocket;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Academy\Import\HistoricalOrders;
use Modules\Academy\Import\ImportReport;
use Modules\Academy\Import\LegacyTime;
use Modules\Academy\Import\ShopMoney;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\LegacyMap;
use Modules\Academy\Models\LegacyRecord;
use Modules\Shop\Models\Order;
use Modules\Shop\Support\Currency;

/**
 * سفارش‌های Rocket LMS ⇐ سفارش‌های تاریخی فروشگاه — ۲۰۲۶-۱۲-۰۷.
 *
 * بعد از دوره‌ها و کاربران. ثبت‌نام از این‌جا داده نمی‌شود: در Rocket دسترسی را ردیف «فروش» می‌دهد،
 * پس بخش فروش‌ها ثبت‌نام را می‌سازد و از راه همین نگاشت به سفارش وصلش می‌کند.
 *
 * - شماره `RL-{شناسه}`؛ مبلغ ریال مبدأ به واحد فروشگاه.
 * - پرداخت‌شده ⇐ تکمیل‌شده با ردیف پرداخت؛ در انتظار (سبد رهاشده) و ناموفق ⇐ لغو با دلیل.
 * - سفارش‌های فهرست نمونه (`--skip-sales`، داده‌ی دموی نصب Rocket) ساخته نمی‌شوند؛ ردیف خامشان با
 *   قلم‌ها در `academy_legacy_records` می‌ماند.
 * - قلم دوره به محصول همان دوره وصل می‌شود؛ قلم‌های دیگر (محصول فروشگاه Rocket، بسته، اشتراک…)
 *   فقط با عنوان و شناسه‌ی مبدأ در سفارش می‌مانند.
 * - سفارش حسابی که وارد نشده (مثلاً کنارگذاشته) بی‌حساب ساخته می‌شود و ردیف خامش «منتظر صاحب»
 *   (`no_owner`) می‌ماند تا `academy:legacy-restore` بعد از بازگرداندن حساب به آن وصلش کند.
 */
final class OrderImporter
{
    /** نوع نگاشت */
    public const ENTITY = 'order';

    /** پیشوند شماره‌ی سفارش واردشده */
    public const NUMBER_PREFIX = 'RL-';

    /** اندازه‌ی هر دسته */
    private const BATCH = 100;

    /**
     * وضعیت Rocket ⇐ [وضعیت سفارش، وضعیت پرداخت، دلیل لغو]
     *
     * @var array<string, array{0: string, 1: string, 2: string|null}>
     */
    private const STATUSES = [
        'paid'    => [Order::STATUS_COMPLETED, Order::PAYMENT_PAID, null],
        'pending' => [Order::STATUS_CANCELLED, Order::PAYMENT_UNPAID, 'در Rocket LMS پرداخت‌نشده رها شد.'],
        'fail'    => [Order::STATUS_CANCELLED, Order::PAYMENT_UNPAID, 'پرداخت در Rocket LMS ناموفق بود.'],
    ];

    /** ستون‌های شناسه‌ی قلم Rocket ⇐ نام نوع، به ترتیب بررسی */
    private const ITEM_TYPES = [
        'webinar_id' => 'دوره', 'bundle_id' => 'بسته', 'product_id' => 'محصول فروشگاه', 'subscribe_id' => 'اشتراک',
        'promotion_id' => 'تبلیغ', 'registration_package_id' => 'بسته‌ی ثبت‌نام', 'reserve_meeting_id' => 'جلسه‌ی خصوصی',
        'gift_id' => 'هدیه', 'installment_payment_id' => 'قسط', 'become_instructor_id' => 'درخواست مدرسی',
    ];

    /** @var array<int, int> شناسه‌ی کاربر Rocket ⇐ کاربر سایت */
    private array $users = [];

    /** @var Collection<int, Course> شناسه‌ی دوره‌ی Rocket ⇐ دوره */
    private Collection $courses;

    private HistoricalOrders $orders;

    /**
     * @param  string  $source
     * @param  ImportReport  $report
     * @param  array<int, true>  $skipped  شناسه‌ی سفارش‌های نمونه
     */
    public function __construct(
        private readonly string $source,
        private readonly ImportReport $report,
        private readonly array $skipped = [],
    ) {
        $this->orders = new HistoricalOrders($report);
    }

    /**
     * همه‌ی سفارش‌ها، دسته‌به‌دسته.
     *
     * @return void
     */
    public function run(): void
    {
        foreach (LegacyMap::allFor(CatalogImporter::SOURCE, UserImporter::ENTITY) as $rocketId => $map) {
            $this->users[$rocketId] = $map['local_id'];
        }
        $this->courses = Course::query()->whereNotNull('legacy_id')->get()->keyBy('legacy_id');

        DB::connection($this->source)->table('orders')->orderBy('id')->chunkById(self::BATCH, function (Collection $rows): void {
            $items = DB::connection($this->source)->table('order_items')->whereIn('order_id', $rows->pluck('id')->all())
                ->orderBy('id')->get()->groupBy('order_id');

            DB::transaction(function () use ($rows, $items): void {
                foreach ($rows as $row) {
                    $this->import($row, $items->get($row->id, collect()));
                }
            });
        });
    }

    /**
     * یک سفارش.
     *
     * @param  object  $row
     * @param  Collection<int, object>  $items
     * @return void
     */
    private function import(object $row, Collection $items): void
    {
        $id = (int) $row->id;
        if (isset($this->skipped[$id])) {
            LegacyRecord::keep(CatalogImporter::SOURCE, self::ENTITY, $id, LegacyRecord::REASON_SKIPPED,
                (array) $row + ['items' => $items->map(fn ($item): array => (array) $item)->all()]);
            $this->report->add('سفارش Rocket', 'نمونه‌ی نصب Rocket (بایگانی شد)');

            return;
        }

        $rocketStatus = (string) $row->status;
        if (! isset(self::STATUSES[$rocketStatus])) {
            $this->report->add('سفارش Rocket', "وضعیت «{$rocketStatus}» (وارد نشد)");

            return;
        }
        [$status, $paymentStatus, $cancelReason] = self::STATUSES[$rocketStatus];
        $this->report->add('سفارش Rocket', 'وضعیت قدیم ' . $rocketStatus);

        $money = fn ($value): int => max(0, ShopMoney::convert((float) ($value ?? 0), Currency::RIAL));
        $createdAt = LegacyTime::fromUnix($row->created_at ?? null) ?? now();
        $userId = $this->users[(int) $row->user_id] ?? null;
        if ($userId === null) {
            $this->report->add('سفارش Rocket', 'بی‌حساب در سایت');
        }

        $lines = [];
        foreach ($items as $item) {
            [$column, $type] = $this->itemType($item);
            $course = $column === 'webinar_id' ? $this->courses->get((int) $item->webinar_id) : null;
            $amount = $money($item->amount ?? null);
            $lines[] = [
                'product_id' => $course?->product_id,
                'title'      => $course?->title ?? ($type . ' Rocket #' . ($column !== null ? (int) $item->{$column} : (int) $item->id)),
                'slug'       => $course?->slug,
                'quantity'   => 1,
                'unit_price' => $amount,
                'subtotal'   => $amount,
                'discount'   => $money($item->discount ?? null),
                'total'      => $money($item->total_amount ?? null),
                'legacy'     => ['source' => CatalogImporter::SOURCE, 'item_id' => (int) $item->id, 'type' => $column, 'id' => $column !== null ? (int) $item->{$column} : null],
            ];
            if ($course === null) {
                $this->report->add('قلم سفارش', $column === 'webinar_id' ? 'دوره‌ی حذف‌شده' : 'غیر دوره (' . $type . ')');
            }
        }

        [$order, $created] = $this->orders->write([
            'number'           => self::NUMBER_PREFIX . $id,
            'user_id'          => $userId,
            'status'           => $status,
            'payment_status'   => $paymentStatus,
            'subtotal'         => (int) array_sum(array_column($lines, 'subtotal')),
            'discount'         => $money($row->total_discount ?? null),
            'coupon_code'      => null,
            'shipping'         => $money($row->product_delivery_fee ?? null),
            'tax'              => $money($row->tax ?? null),
            'total'            => $money($row->total_amount ?? null),
            'billing'          => null,
            'customer_notes'   => null,
            'admin_notes'      => "ورود از Rocket LMS: سفارش #{$id}، وضعیت قدیم {$rocketStatus}.",
            'cancelled_reason' => $cancelReason,
            'completed_at'     => $status === Order::STATUS_COMPLETED ? $createdAt : null,
            'created_at'       => $createdAt,
            'updated_at'       => $createdAt,
        ], $lines);

        if ($paymentStatus === Order::PAYMENT_PAID && (int) $order->total > 0) {
            $this->orders->payment($order, self::NUMBER_PREFIX . $id, 'legacy', $row->reference_id ?? null, [
                'source' => CatalogImporter::SOURCE,
                'method' => $row->payment_method ?? null,
            ], $createdAt);
        } elseif ($paymentStatus !== Order::PAYMENT_PAID) {
            $this->orders->revokeEnrollments($order);
        }

        LegacyMap::remember(CatalogImporter::SOURCE, self::ENTITY, $id, (int) $order->id);
        if ($userId === null && ! empty($row->user_id)) {
            // سفارش وارد شد ولی حسابش نه: نشانی صاحبش برای بازگرداندن بعدی همان حساب
            LegacyRecord::keep(CatalogImporter::SOURCE, self::ENTITY, $id, LegacyRecord::REASON_NO_OWNER, (array) $row);
        } else {
            LegacyRecord::query()->where('source', CatalogImporter::SOURCE)->where('entity', self::ENTITY)->where('legacy_id', $id)->delete();
        }
        $this->report->add('سفارش Rocket', $created ? 'ساخته شد' : 'به‌روز شد');
    }

    /**
     * ستون شناسه و نام نوع قلم.
     *
     * @param  object  $item
     * @return array{0: string|null, 1: string}
     */
    private function itemType(object $item): array
    {
        foreach (self::ITEM_TYPES as $column => $type) {
            if (! empty($item->{$column} ?? null)) {
                return [$column, $type];
            }
        }

        return [null, 'قلم'];
    }
}
