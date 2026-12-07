<?php

namespace Modules\Academy\Import\Rocket;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Academy\Import\EnrollmentClaims;
use Modules\Academy\Import\ImportReport;
use Modules\Academy\Import\LegacyTime;
use Modules\Academy\Import\ShopMoney;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseEnrollment;
use Modules\Academy\Models\LegacyMap;
use Modules\Academy\Models\LegacyRecord;
use Modules\Shop\Support\Currency;

/**
 * فروش‌های Rocket LMS ⇐ ثبت‌نام دوره — ۲۰۲۶-۱۲-۰۷.
 *
 * در Rocket هر دسترسی یک ردیف «فروش» است. بعد از دوره‌ها، کاربران و سفارش‌ها اجرا می‌شود:
 *
 * - افزوده‌ی دستی مدیر ⇐ منبع «دستی»، بی‌مهلت (در این سایت همان مهاجرت دسته‌جمعی خریدهای وردپرس است).
 * - پرداخت با درگاه و مبلغ بیش از صفر ⇐ «خرید» با سفارش واردشده‌ی همان فروش.
 * - بقیه (دوره‌ی رایگان، قیمت صفر) ⇐ «رایگان».
 * - مهلت: اگر دوره `access_days` دارد، از تاریخ فروش (همان رفتار Rocket)؛ وگرنه مادام‌العمر.
 * - ادغام با ثبت‌نام‌های ووکامرس قطعی است (`EnrollmentClaims`)، پس ترتیب دو دستور مهم نیست.
 * - فروش نمونه‌ی نصب (`--skip-sales`)، نوعی جز دوره، دوره‌ی حذف‌شده، بی‌خریدار یا خریدار واردنشده
 *   ثبت‌نامی نمی‌سازد و ردیف خامش در `academy_legacy_records` می‌ماند؛ فروش مسترد یا بی‌دسترسی
 *   ثبت‌نامی را که اجرای قبلی ساخته بود لغو می‌کند.
 * - فروش خریدار واردنشده «منتظر صاحب» (`no_owner`) بایگانی می‌شود: `academy:legacy-restore` بعد از
 *   بازگرداندن حساب آن را با همین قواعد دوباره اجرا می‌کند (`replay()`).
 */
final class SaleImporter
{
    /** نوع ردیف کنارگذاشته */
    public const ENTITY = 'sale';

    /** اندازه‌ی هر دسته */
    private const BATCH = 200;

    /** @var array<int, int> */
    private array $users = [];

    /** @var array<int, int> سفارش Rocket ⇐ سفارش فروشگاه */
    private array $orders = [];

    /** @var Collection<int, Course> */
    private Collection $courses;

    private EnrollmentClaims $claims;

    /**
     * @param  string  $source
     * @param  ImportReport  $report
     * @param  array<int, true>  $skipped  شناسه‌ی فروش‌های نمونه
     */
    public function __construct(
        private readonly string $source,
        private readonly ImportReport $report,
        private readonly array $skipped = [],
    ) {
        $this->claims = new EnrollmentClaims($report);
    }

    /**
     * همه‌ی فروش‌ها، دسته‌به‌دسته.
     *
     * @return void
     */
    public function run(): void
    {
        $this->load();

        DB::connection($this->source)->table('sales')->orderBy('id')->chunkById(self::BATCH, function (Collection $rows): void {
            DB::transaction(function () use ($rows): void {
                foreach ($rows as $row) {
                    $this->import($row);
                }
            });
        });
    }

    /**
     * اجرای دوباره‌ی فروش‌های بایگانی‌شده (ردیف خام از `academy_legacy_records`)، بدون دیتابیس مبدأ؛
     * برای `academy:legacy-restore` بعد از بازگرداندن حساب خریدار.
     *
     * @param  ImportReport  $report
     * @param  iterable<object>  $rows
     * @return void
     */
    public static function replay(ImportReport $report, iterable $rows): void
    {
        $importer = new self('', $report);
        $importer->load();

        DB::transaction(function () use ($importer, $rows): void {
            foreach ($rows as $row) {
                $importer->import($row);
            }
        });
    }

    /**
     * نگاشت کاربران، سفارش‌ها و دوره‌ها.
     *
     * @return void
     */
    private function load(): void
    {
        foreach (LegacyMap::allFor(CatalogImporter::SOURCE, UserImporter::ENTITY) as $rocketId => $map) {
            $this->users[$rocketId] = $map['local_id'];
        }
        foreach (LegacyMap::allFor(CatalogImporter::SOURCE, OrderImporter::ENTITY) as $rocketId => $map) {
            $this->orders[$rocketId] = $map['local_id'];
        }
        $this->courses = Course::query()->whereNotNull('legacy_id')->get()->keyBy('legacy_id');
    }

    /**
     * یک فروش.
     *
     * @param  object  $row
     * @return void
     */
    private function import(object $row): void
    {
        $id = (int) $row->id;
        $course = $this->courses->get((int) ($row->webinar_id ?? 0));
        $userId = $this->users[(int) ($row->buyer_id ?? 0)] ?? null;

        [$reason, $kept] = match (true) {
            isset($this->skipped[$id])              => ['نمونه‌ی نصب Rocket (بایگانی شد)', LegacyRecord::REASON_SKIPPED],
            ($row->type ?? 'webinar') !== 'webinar' => ['نوع «' . $row->type . '» (بایگانی شد)', LegacyRecord::REASON_SKIPPED],
            $course === null                        => ['دوره‌ی حذف‌شده (بایگانی شد)', LegacyRecord::REASON_SKIPPED],
            empty($row->buyer_id)                   => ['بی‌خریدار (بایگانی شد)', LegacyRecord::REASON_SKIPPED],
            $userId === null                        => ['خریدار وارد نشده (منتظر حسابش بایگانی شد)', LegacyRecord::REASON_NO_OWNER],
            ! empty($row->refund_at) || (isset($row->access_to_purchased_item) && ! $row->access_to_purchased_item)
                                                    => ['مسترد یا بی‌دسترسی (ثبت‌نام نداد)', LegacyRecord::REASON_SKIPPED],
            default                                 => [null, null],
        };
        if ($reason !== null) {
            LegacyRecord::keep(CatalogImporter::SOURCE, self::ENTITY, $id, $kept, (array) $row);
            $revoked = CourseEnrollment::query()->where('legacy_sale_id', $id)->whereNull('revoked_at')
                ->update(['revoked_at' => now(), 'revoke_reason' => 'فروش قدیمی Rocket #' . $id . ' دیگر دسترسی نمی‌دهد.']);
            $this->report->add('فروش Rocket', $reason);
            if ($revoked > 0) {
                $this->report->add('ثبت‌نام', 'لغو شد (فروشش دیگر دسترسی نمی‌دهد)', $revoked);
            }

            return;
        }

        $amount = max(0, ShopMoney::convert((float) ($row->total_amount ?? 0), Currency::RIAL));
        $manual = (bool) ($row->manual_added ?? false);
        $source = match (true) {
            $manual      => CourseEnrollment::SOURCE_MANUAL,
            $amount > 0  => CourseEnrollment::SOURCE_PURCHASE,
            default      => CourseEnrollment::SOURCE_FREE,
        };
        $startedAt = LegacyTime::fromUnix($row->created_at ?? null);
        $days = (int) ($course->access_days ?? 0);

        $this->claims->apply($userId, $course, [
            'source'         => $source,
            'order_id'       => ! empty($row->order_id) ? ($this->orders[(int) $row->order_id] ?? null) : null,
            'amount_paid'    => $manual ? 0 : $amount,
            'started_at'     => $startedAt,
            'expires_at'     => ! $manual && $days > 0 && $startedAt !== null ? $startedAt->copy()->addDays($days) : null,
            'legacy_sale_id' => $id,
        ]);

        LegacyRecord::query()->where('source', CatalogImporter::SOURCE)->where('entity', self::ENTITY)->where('legacy_id', $id)->delete();
        $this->report->add('فروش Rocket', match ($source) {
            CourseEnrollment::SOURCE_MANUAL   => 'افزوده‌ی دستی مدیر',
            CourseEnrollment::SOURCE_PURCHASE => 'خرید با درگاه',
            default                           => 'رایگان یا قیمت صفر',
        });
    }
}
