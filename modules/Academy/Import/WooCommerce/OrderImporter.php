<?php

namespace Modules\Academy\Import\WooCommerce;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Academy\Import\EnrollmentClaims;
use Modules\Academy\Import\HistoricalOrders;
use Modules\Academy\Import\ImportReport;
use Modules\Academy\Import\LegacyTime;
use Modules\Academy\Import\PhoneNumber;
use Modules\Academy\Import\ShopMoney;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseEnrollment;
use Modules\Academy\Models\LegacyMap;
use Modules\Shop\Models\Order;

/**
 * سفارش‌های ووکامرس ⇐ سفارش‌های تاریخی فروشگاه + ثبت‌نام دوره — ۲۰۲۶-۱۲-۰۷.
 *
 * بی‌صدا: هیچ رویدادی فرستاده نمی‌شود، پس نه ایمیلی می‌رود و نه شنونده‌ای اجرا می‌شود.
 *
 * - شماره‌ی سفارش `WC-{شناسه}`؛ اجرای دوباره همان سفارش را به‌روز می‌کند (قلم‌ها از نو)، یادداشت و
 *   تاریخچه فقط بار اول نوشته می‌شوند تا یادداشتی که مدیر بعداً گذاشته نماند.
 * - مبلغ با واحد خود سفارش (`_order_currency`: تومان، و از جایی ریال) به واحد فروشگاه می‌رود.
 * - تاریخ فقط از ستون‌های UTC و یونیکس؛ افزونه‌ی تاریخ شمسی بعضی `post_date_gmt`ها را شمسی کرده،
 *   آن‌ها از تاریخ پرداخت می‌آیند.
 * - از صورت‌حساب فقط نام، شماره و ایمیل؛ نشانی پستی برای محصول دیجیتال لازم نیست.
 * - تکمیل‌شده ⇐ پرداخت‌شده و ثبت‌نام مادام‌العمر برای هر قلمی که به دوره نگاشت می‌شود (خرید پولی،
 *   یا «رایگان» برای قلم صفر)؛ معلق و در انتظار ⇐ لغو با یادداشت؛ مسترد ⇐ ثبت‌نام نمی‌دهد و ثبت‌نامی
 *   را که اجرای قبلی از همین سفارش داده بود لغو می‌کند.
 * - محصول ⇐ دوره با نامک برابر، یا نگاشت صریح (`--product-map`)؛ قلم بی‌دوره فقط در سفارش می‌ماند.
 */
final class OrderImporter
{
    /** نوع نگاشت */
    public const ENTITY = 'order';

    /** پیشوند شماره‌ی سفارش واردشده */
    public const NUMBER_PREFIX = 'WC-';

    /** اندازه‌ی هر دسته، هر دسته یک تراکنش */
    private const BATCH = 100;

    /** متای سفارش که خوانده می‌شود */
    private const META = [
        '_customer_user', '_order_currency', '_order_total', '_cart_discount', '_order_shipping', '_order_tax',
        '_payment_method', '_payment_method_title', '_transaction_id', '_date_paid', '_date_completed',
        '_billing_first_name', '_billing_last_name', '_billing_email', '_billing_phone',
    ];

    /** متای قلم سفارش */
    private const ITEM_META = ['_product_id', '_variation_id', '_qty', '_line_subtotal', '_line_total'];

    /**
     * وضعیت ووکامرس ⇐ [وضعیت سفارش، وضعیت پرداخت، ثبت‌نام می‌دهد، دلیل لغو]
     *
     * @var array<string, array{0: string, 1: string, 2: bool, 3: string|null}>
     */
    private const STATUSES = [
        'wc-completed'  => [Order::STATUS_COMPLETED, Order::PAYMENT_PAID, true, null],
        'wc-processing' => [Order::STATUS_PROCESSING, Order::PAYMENT_PAID, true, null],
        'wc-refunded'   => [Order::STATUS_REFUNDED, Order::PAYMENT_REFUNDED, false, null],
        'wc-cancelled'  => [Order::STATUS_CANCELLED, Order::PAYMENT_UNPAID, false, null],
        'wc-failed'     => [Order::STATUS_CANCELLED, Order::PAYMENT_UNPAID, false, 'پرداخت در سایت قدیم ناموفق بود.'],
        'wc-on-hold'    => [Order::STATUS_CANCELLED, Order::PAYMENT_UNPAID, false, 'در سایت قدیم «معلق» ماند و پرداختش تأیید نشد.'],
        'wc-pending'    => [Order::STATUS_CANCELLED, Order::PAYMENT_UNPAID, false, 'در سایت قدیم «در انتظار پرداخت» ماند.'],
    ];

    /** @var array<int, Course> شناسه‌ی محصول ووکامرس ⇐ دوره */
    private array $courses = [];

    /** @var array<int, int> شناسه‌ی کاربر وردپرس ⇐ کاربر سایت */
    private array $users = [];

    /** @var array<string, int> ایمیل کوچک ⇐ کاربر سایت */
    private array $emails = [];

    private string $defaultCurrency = '';

    private EnrollmentClaims $claims;

    private HistoricalOrders $orders;

    /**
     * @param  WooTables  $tables
     * @param  ImportReport  $report
     * @param  array<int, string>  $productMap  شناسه‌ی محصول ⇐ نامک دوره (نگاشت صریح)
     */
    public function __construct(
        private readonly WooTables $tables,
        private readonly ImportReport $report,
        private readonly array $productMap = [],
    ) {
        $this->claims = new EnrollmentClaims($report);
        $this->orders = new HistoricalOrders($report);
    }

    /**
     * همه‌ی سفارش‌ها، دسته‌به‌دسته.
     *
     * @return void
     */
    public function run(): void
    {
        $this->courses = $this->courseMap();
        foreach (LegacyMap::allFor(UserImporter::SOURCE, UserImporter::ENTITY) as $wpId => $map) {
            $this->users[$wpId] = $map['local_id'];
        }
        foreach (DB::table('users')->get(['id', 'email']) as $user) {
            $this->emails[mb_strtolower(trim((string) $user->email))] = (int) $user->id;
        }
        $this->defaultCurrency = (string) ($this->tables->table('options')->where('option_name', 'woocommerce_currency')->value('option_value') ?? '');

        $this->tables->table('posts')->where('post_type', 'shop_order')->orderBy('ID')
            ->chunkById(self::BATCH, function (Collection $rows): void {
                $ids = $rows->pluck('ID')->map(fn ($id): int => (int) $id)->all();
                $meta = $this->tables->meta('postmeta', 'post_id', $ids, self::META);
                $items = $this->tables->table('woocommerce_order_items')->whereIn('order_id', $ids)->orderBy('order_item_id')->get()->groupBy('order_id');
                $itemIds = $items->flatten()->pluck('order_item_id')->map(fn ($id): int => (int) $id)->all();
                $itemMeta = $this->tables->meta('woocommerce_order_itemmeta', 'order_item_id', $itemIds, self::ITEM_META);
                $notes = $this->tables->table('comments')->whereIn('comment_post_ID', $ids)->where('comment_type', 'order_note')
                    ->orderBy('comment_ID')->get()->groupBy('comment_post_ID');
                $noteIds = $notes->flatten()->pluck('comment_ID')->map(fn ($id): int => (int) $id)->all();
                $noteMeta = $this->tables->meta('commentmeta', 'comment_id', $noteIds, ['is_customer_note']);

                DB::transaction(function () use ($rows, $meta, $items, $itemMeta, $notes, $noteMeta): void {
                    foreach ($rows as $row) {
                        $id = (int) $row->ID;
                        $this->import($row, $meta[$id] ?? [], $items->get($id, collect()), $itemMeta, $notes->get($id, collect()), $noteMeta);
                    }
                });
            }, 'ID');
    }

    /**
     * یک سفارش.
     *
     * @param  object  $row
     * @param  array<string, string>  $meta
     * @param  Collection<int, object>  $items
     * @param  array<int, array<string, string>>  $itemMeta
     * @param  Collection<int, object>  $notes
     * @param  array<int, array<string, string>>  $noteMeta
     * @return void
     */
    private function import(object $row, array $meta, Collection $items, array $itemMeta, Collection $notes, array $noteMeta): void
    {
        $id = (int) $row->ID;
        $wcStatus = (string) $row->post_status;
        if (! isset(self::STATUSES[$wcStatus])) {
            $this->report->add('سفارش ووکامرس', "وضعیت «{$wcStatus}» (وارد نشد)");

            return;
        }
        [$status, $paymentStatus, $grants, $cancelReason] = self::STATUSES[$wcStatus];
        $this->report->add('سفارش ووکامرس', 'وضعیت قدیم ' . $wcStatus);

        $currency = trim($meta['_order_currency'] ?? '') ?: $this->defaultCurrency;
        $money = fn (?string $value): int => max(0, ShopMoney::convert((float) ($value ?? 0), $currency));
        $this->report->add('سفارش ووکامرس', 'واحد ' . strtoupper($currency));

        $createdAt = LegacyTime::fromUtc($row->post_date_gmt ?? null);
        $paidAt = LegacyTime::fromUnix($meta['_date_paid'] ?? null);
        $completedAt = LegacyTime::fromUnix($meta['_date_completed'] ?? null);
        if ($createdAt === null) {
            $createdAt = $paidAt ?? $completedAt ?? LegacyTime::fromUtc($row->post_modified_gmt ?? null) ?? now();
            $this->report->add('سفارش ووکامرس', 'تاریخ ثبت خراب یا شمسی (از تاریخ پرداخت)');
        }
        $updatedAt = LegacyTime::fromUtc($row->post_modified_gmt ?? null) ?? $createdAt;

        $userId = $this->userId($meta);
        $lines = $this->lines($items, $itemMeta, $money);
        $total = $money($meta['_order_total'] ?? null);
        $discount = $money($meta['_cart_discount'] ?? null);
        $coupon = $items->firstWhere('order_item_type', 'coupon');

        [$order, $created] = $this->orders->write([
            'number'           => self::NUMBER_PREFIX . $id,
            'user_id'          => $userId,
            'status'           => $status,
            'payment_status'   => $paymentStatus,
            'subtotal'         => (int) array_sum(array_column($lines, 'subtotal')),
            'discount'         => $discount,
            'coupon_code'      => $coupon !== null ? Str::limit(trim((string) $coupon->order_item_name), 50, '') : null,
            'shipping'         => $money($meta['_order_shipping'] ?? null),
            'tax'              => $money($meta['_order_tax'] ?? null),
            'total'            => $total,
            'billing'          => $this->billing($meta),
            'customer_notes'   => trim((string) ($row->post_excerpt ?? '')) ?: null,
            'admin_notes'      => "ورود از ووکامرس: سفارش #{$id}، وضعیت قدیم {$wcStatus}.",
            'cancelled_reason' => $cancelReason,
            'completed_at'     => $status === Order::STATUS_COMPLETED ? ($completedAt ?? $paidAt ?? $createdAt) : null,
            'created_at'       => $createdAt,
            'updated_at'       => $updatedAt,
        ], array_map(fn (array $line): array => [
            'product_id' => $line['course']?->product_id,
            'title'      => $line['name'],
            'slug'       => $line['course']?->slug,
            'quantity'   => $line['quantity'],
            'unit_price' => $line['unit_price'],
            'subtotal'   => $line['subtotal'],
            'discount'   => $line['discount'],
            'total'      => $line['total'],
            'legacy'     => ['source' => UserImporter::SOURCE, 'product_id' => $line['product_id'], 'item_id' => $line['item_id']],
        ], $lines), $this->noteRows($notes, $noteMeta, $createdAt));

        foreach ($lines as $line) {
            if ($line['course'] === null) {
                $this->report->add('قلم سفارش', 'بی‌دوره (محصول حذف‌شده یا نگاشت‌نشده)');
            }
        }
        if ($total > 0 && $paymentStatus !== Order::PAYMENT_UNPAID) {
            $method = trim($meta['_payment_method'] ?? '');
            $this->orders->payment($order, self::NUMBER_PREFIX . $id, self::gateway($method), $meta['_transaction_id'] ?? null, [
                'source'       => UserImporter::SOURCE,
                'method'       => $method !== '' ? $method : null,
                'method_title' => trim($meta['_payment_method_title'] ?? '') ?: null,
            ], $paidAt ?? $createdAt);
        }

        LegacyMap::remember(UserImporter::SOURCE, self::ENTITY, $id, (int) $order->id);
        $this->report->add('سفارش ووکامرس', $created ? 'ساخته شد' : 'به‌روز شد');

        if ($grants) {
            $this->enroll($order, $userId, $lines, $paidAt ?? $completedAt ?? $createdAt);
        } else {
            $this->orders->revokeEnrollments($order);
        }
    }

    /**
     * قلم‌های محصول با مبلغ به واحد فروشگاه.
     *
     * @param  Collection<int, object>  $items
     * @param  array<int, array<string, string>>  $itemMeta
     * @param  \Closure(?string): int  $money
     * @return list<array{item_id: int, product_id: int, name: string, course: Course|null, quantity: int, unit_price: int, subtotal: int, discount: int, total: int}>
     */
    private function lines(Collection $items, array $itemMeta, \Closure $money): array
    {
        $lines = [];
        foreach ($items->where('order_item_type', 'line_item') as $item) {
            $meta = $itemMeta[(int) $item->order_item_id] ?? [];
            $productId = (int) ($meta['_product_id'] ?? 0);
            $quantity = max(1, min(65535, (int) ($meta['_qty'] ?? 1)));
            $subtotal = $money($meta['_line_subtotal'] ?? null);
            $total = $money($meta['_line_total'] ?? null);

            $lines[] = [
                'item_id'    => (int) $item->order_item_id,
                'product_id' => $productId,
                'name'       => trim((string) $item->order_item_name),
                'course'     => $this->courses[$productId] ?? null,
                'quantity'   => $quantity,
                'unit_price' => (int) round($subtotal / $quantity),
                'subtotal'   => $subtotal,
                'discount'   => max(0, $subtotal - $total),
                'total'      => $total,
            ];
        }

        return $lines;
    }

    /**
     * یادداشت‌های سفارش ووکامرس (یادداشت مشتری عمومی، بقیه خصوصی)، بدون HTML.
     *
     * @param  Collection<int, object>  $notes
     * @param  array<int, array<string, string>>  $noteMeta
     * @param  Carbon  $fallback
     * @return list<array{note: string, is_private: bool, created_at: Carbon}>
     */
    private function noteRows(Collection $notes, array $noteMeta, Carbon $fallback): array
    {
        $rows = [];
        foreach ($notes as $note) {
            $text = trim(html_entity_decode(strip_tags((string) $note->comment_content), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($text !== '') {
                $rows[] = [
                    'note'       => $text,
                    'is_private' => ($noteMeta[(int) $note->comment_ID]['is_customer_note'] ?? '0') !== '1',
                    'created_at' => LegacyTime::fromUtc($note->comment_date_gmt ?? null) ?? $fallback,
                ];
            }
        }

        return $rows;
    }

    /**
     * ثبت‌نام برای قلم‌هایی که به دوره می‌رسند.
     *
     * @param  Order  $order
     * @param  int|null  $userId
     * @param  list<array<string, mixed>>  $lines
     * @param  Carbon  $startedAt
     * @return void
     */
    private function enroll(Order $order, ?int $userId, array $lines, Carbon $startedAt): void
    {
        $courseLines = array_filter($lines, fn (array $line): bool => $line['course'] !== null);
        if ($courseLines === []) {
            return;
        }
        if ($userId === null) {
            $this->report->add('ثبت‌نام', 'سفارش بی‌حساب (ثبت‌نام ساخته نشد)');

            return;
        }

        foreach ($courseLines as $line) {
            $this->claims->apply($userId, $line['course'], [
                'source'      => $line['total'] > 0 ? CourseEnrollment::SOURCE_PURCHASE : CourseEnrollment::SOURCE_FREE,
                'order_id'    => (int) $order->id,
                'amount_paid' => $line['total'],
                'started_at'  => $startedAt,
                'expires_at'  => null,
            ]);
        }
    }

    /**
     * کاربر سایت: حساب نگاشت‌شده‌ی خریدار، یا برای سفارش مهمان حساب هم‌ایمیل صورت‌حساب.
     *
     * @param  array<string, string>  $meta
     * @return int|null
     */
    private function userId(array $meta): ?int
    {
        $wpId = (int) ($meta['_customer_user'] ?? 0);
        if ($wpId > 0 && isset($this->users[$wpId])) {
            return $this->users[$wpId];
        }

        $email = mb_strtolower(trim($meta['_billing_email'] ?? ''));
        if ($email !== '' && isset($this->emails[$email])) {
            $this->report->add('سفارش ووکامرس', $wpId > 0 ? 'خریدار نگاشت‌نشده (با ایمیل صورت‌حساب پیدا شد)' : 'مهمان (با ایمیل صورت‌حساب پیدا شد)');

            return $this->emails[$email];
        }

        $this->report->add('سفارش ووکامرس', 'بی‌حساب در سایت');

        return null;
    }

    /**
     * صورت‌حساب: فقط نام، شماره و ایمیل.
     *
     * @param  array<string, string>  $meta
     * @return array<string, string>|null
     */
    private function billing(array $meta): ?array
    {
        $billing = array_filter([
            'receiver_name' => trim(preg_replace('/\s+/u', ' ', trim($meta['_billing_first_name'] ?? '') . ' ' . trim($meta['_billing_last_name'] ?? '')) ?? ''),
            'phone'         => PhoneNumber::normalize($meta['_billing_phone'] ?? null) ?? '',
            'email'         => mb_strtolower(trim($meta['_billing_email'] ?? '')),
        ], fn (string $value): bool => $value !== '');

        return $billing === [] ? null : $billing;
    }

    /**
     * نام درگاه در فروشگاه از شناسه‌ی روش پرداخت ووکامرس.
     *
     * @param  string  $method
     * @return string
     */
    public static function gateway(string $method): string
    {
        return match (strtolower($method)) {
            ''                         => 'legacy',
            'wc_zpal', 'zarinpal'      => 'zarinpal',
            'cheque', 'bacs', 'cod'    => 'offline',
            default                    => Str::limit(Str::slug($method, '_'), 30, '') ?: 'legacy',
        };
    }

    /**
     * شناسه‌ی محصول ووکامرس ⇐ دوره: نگاشت صریح، وگرنه نامک برابر.
     *
     * @return array<int, Course>
     */
    private function courseMap(): array
    {
        $bySlug = Course::query()->get()->keyBy('slug');
        $map = [];

        $products = $this->tables->table('posts')->where('post_type', 'product')->get(['ID', 'post_name']);
        foreach ($products as $product) {
            $slug = rawurldecode((string) $product->post_name);
            if ($bySlug->has($slug)) {
                $map[(int) $product->ID] = $bySlug->get($slug);
            }
        }
        foreach ($this->productMap as $productId => $slug) {
            if ($bySlug->has($slug)) {
                $map[$productId] = $bySlug->get($slug);
            }
        }

        $this->report->add('محصول ووکامرس', 'به دوره نگاشت شد', count($map));
        $unmapped = $products->count() - count(array_intersect_key($map, $products->keyBy(fn ($p): int => (int) $p->ID)->all()));
        if ($unmapped > 0) {
            $this->report->add('محصول ووکامرس', 'بی‌دوره', $unmapped);
        }

        return $map;
    }
}
