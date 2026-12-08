<?php

namespace Modules\Academy\Console;

use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Academy\Console\Concerns\RunsImport;
use Modules\Academy\Import\ImportReport;
use Modules\Academy\Import\Rocket\CatalogImporter;
use Modules\Academy\Import\Rocket\CertificateImporter;
use Modules\Academy\Import\Rocket\OrderImporter;
use Modules\Academy\Import\Rocket\SaleImporter;
use Modules\Academy\Import\Rocket\UserImporter as RocketUsers;
use Modules\Academy\Import\WooCommerce\UserImporter as WooUsers;
use Modules\Academy\Models\LegacyMap;
use Modules\Academy\Models\LegacyRecord;
use Modules\Shop\Models\Order;
use RuntimeException;

/**
 * بازگرداندن حسابی از سامانه‌ی قبلی که در ورود کنار رفته بود — ۲۰۲۶-۱۲-۰۷.
 *
 * دامپ خام روز تعویض پاک می‌شود؛ این دستور فقط از `academy_legacy_records` می‌خواند:
 *
 * - حساب کنارگذاشته (فهرست مدیر، ایمیل نامعتبر) یا حذف‌شده در مبدأ با همان قواعد ورود ساخته
 *   می‌شود؛ اگر صاحبش در سایت تازه با همان ایمیل ثبت‌نام کرده، فقط به همان حساب وصل می‌شود. ردیف
 *   خام هش رمز ندارد، پس حساب تازه با «فراموشی رمز» وارد می‌شود.
 * - Rocket: سفارش‌های بی‌حساب همان شخص به حساب وصل می‌شوند، و فروش‌ها و گواهی‌هایی که «منتظر صاحب»
 *   بایگانی شده بودند با همان قواعد واردکننده ثبت‌نام و گواهی می‌شوند.
 * - ووکامرس: فقط حساب (در داده‌ی این سایت هیچ سفارشی منتظر حساب کنارگذاشته‌ی ووکامرس نیست).
 * - حساب ادغام‌شده بازگردانده نمی‌شود: ثبت‌نام‌ها و سفارش‌هایش روی حساب هدف‌اند و جداکردنشان کار
 *   دستی است.
 *
 * حساب را با شناسه‌ی قدیمی یا با ایمیلش پیدا می‌کند؛ خروجی فقط شمارش و شناسه است.
 */
class LegacyRestoreCommand extends Command
{
    use ConfirmableTrait;
    use RunsImport;

    /** @var string */
    protected $signature = 'academy:legacy-restore
        {source : rocket یا woocommerce}
        {account : شناسه‌ی حساب در سامانه‌ی قبلی، یا ایمیلش}
        {--email= : ایمیل درست، برای حسابی که با ایمیل نامعتبر کنار رفته بود}
        {--dry-run : اجرا در تراکنش و برگرداندن در پایان}
        {--force : در محیط production بدون پرسش}';

    /** @var string */
    protected $description = 'حسابی از Rocket LMS یا ووکامرس را که در ورود کنار رفته بود، با سفارش‌ها، ثبت‌نام‌ها و گواهی‌هایش بازمی‌گرداند';

    /** نام مبدأ در دستور ⇐ نام مبدأ در نگاشت‌ها */
    private const SOURCES = ['rocket' => CatalogImporter::SOURCE, 'woocommerce' => WooUsers::SOURCE];

    /** ستون ایمیل در ردیف خام هر مبدأ */
    private const EMAIL_KEYS = [CatalogImporter::SOURCE => 'email', WooUsers::SOURCE => 'user_email'];

    /**
     * اجرای دستور.
     *
     * @return int
     */
    public function handle(): int
    {
        $source = self::SOURCES[strtolower(trim((string) $this->argument('source')))] ?? null;
        if ($source === null) {
            $this->error('مبدأ باید rocket یا woocommerce باشد.');

            return self::FAILURE;
        }

        $account = trim((string) $this->argument('account'));
        $records = $this->find($source, $account);
        if ($records->count() > 1) {
            $this->error('بیش از یک حساب کنارگذاشته با این ایمیل هست؛ با شناسه‌ی قدیمی بازگردان.');

            return self::FAILURE;
        }
        $record = $records->first();
        if ($record === null) {
            $local = ctype_digit($account) ? LegacyMap::localId($source, RocketUsers::ENTITY, (int) $account) : null;
            if ($local !== null) {
                $this->info("این حساب از قبل در سایت است: کاربر #{$local}.");

                return self::SUCCESS;
            }
            $this->error('حسابی با این شناسه یا ایمیل در حساب‌های کنارگذاشته‌ی این مبدأ نیست.');

            return self::FAILURE;
        }
        if ($record->reason === LegacyRecord::REASON_MERGED) {
            $this->error("حساب قدیم #{$record->legacy_id} در کاربر #{$record->merged_into} سایت ادغام شده است. این دستور ادغام را باز نمی‌کند: ثبت‌نام‌ها و سفارش‌هایش روی همان حساب‌اند.");

            return self::FAILURE;
        }

        $payload = $record->payload;
        $emailKey = self::EMAIL_KEYS[$source];
        $email = mb_strtolower(trim((string) ($this->option('email') ?? $payload[$emailKey] ?? '')));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('ایمیل این حساب معتبر نیست؛ ایمیل درست را با --email بده.');

            return self::FAILURE;
        }
        $payload[$emailKey] = $email;

        $dryRun = (bool) $this->option('dry-run');
        if (! $dryRun && ! $this->confirmToProceed('حساب در دیتابیس همین سایت ساخته یا وصل می‌شود.')) {
            return self::FAILURE;
        }

        $legacyId = (int) $record->legacy_id;
        $report = new ImportReport();
        $report->note("حساب قدیم #{$legacyId}: " . ($record->reason === LegacyRecord::REASON_DELETED ? 'در مبدأ حذف‌شده بود.' : 'کنار گذاشته شده بود.'));

        return $this->runImport($report, $dryRun, 'بازگرداندن حساب…', function () use ($source, $payload, $legacyId, $report, $dryRun): void {
            DB::transaction(function () use ($source, $payload, $legacyId, $report, $dryRun): void {
                if ($source === WooUsers::SOURCE) {
                    $meta = (array) ($payload['meta'] ?? []);
                    unset($payload['meta']);
                    $userId = WooUsers::restore($report, (object) $payload, $meta, $dryRun);
                } else {
                    $userId = RocketUsers::restore($report, (object) $payload, $dryRun);
                    if ($userId !== null) {
                        $this->attachOrders($report, $legacyId, $userId);
                        SaleImporter::replay($report, $this->waiting(SaleImporter::ENTITY, 'buyer_id', $legacyId)->map(fn (LegacyRecord $r): object => (object) $r->payload));
                        CertificateImporter::replay($report, $this->waiting(CertificateImporter::ENTITY, 'student_id', $legacyId)->map(fn (LegacyRecord $r): object => (object) $r->payload));
                    }
                }

                if ($userId === null) {
                    throw new RuntimeException('حساب ساخته نشد.');
                }
                $report->note("کاربر سایت: #{$userId}");
            });
        });
    }

    /**
     * ردیف کنارگذاشته‌ی حساب، با شناسه‌ی قدیمی یا ایمیل (بزرگی حروف مهم نیست).
     *
     * @param  string  $source
     * @param  string  $account
     * @return Collection<int, LegacyRecord>
     */
    private function find(string $source, string $account): Collection
    {
        $query = LegacyRecord::query()->where('source', $source)->where('entity', RocketUsers::ENTITY);
        if (ctype_digit($account)) {
            return $query->where('legacy_id', (int) $account)->get();
        }

        $email = mb_strtolower($account);
        $key = self::EMAIL_KEYS[$source];

        return $query->get()->filter(fn (LegacyRecord $r): bool => mb_strtolower(trim((string) ($r->payload[$key] ?? ''))) === $email)->values();
    }

    /**
     * ردیف‌های «منتظر صاحب» یک حساب Rocket.
     *
     * @param  string  $entity
     * @param  string  $ownerKey  ستون صاحب در ردیف خام
     * @param  int  $legacyId
     * @return Collection<int, LegacyRecord>
     */
    private function waiting(string $entity, string $ownerKey, int $legacyId): Collection
    {
        return LegacyRecord::query()->where('source', CatalogImporter::SOURCE)->where('entity', $entity)
            ->where('reason', LegacyRecord::REASON_NO_OWNER)->orderBy('legacy_id')->get()
            ->filter(fn (LegacyRecord $r): bool => (int) ($r->payload[$ownerKey] ?? 0) === $legacyId)->values();
    }

    /**
     * سفارش‌های بی‌حساب همان شخص ⇐ حساب بازگردانده. ثبت‌نام از فروش‌ها می‌آید، نه از سفارش.
     *
     * @param  ImportReport  $report
     * @param  int  $legacyId
     * @param  int  $userId
     * @return void
     */
    private function attachOrders(ImportReport $report, int $legacyId, int $userId): void
    {
        foreach ($this->waiting(OrderImporter::ENTITY, 'user_id', $legacyId) as $record) {
            $orderId = LegacyMap::localId(CatalogImporter::SOURCE, OrderImporter::ENTITY, (int) $record->legacy_id);
            $attached = $orderId !== null
                ? Order::query()->whereKey($orderId)->whereNull('user_id')->update(['user_id' => $userId])
                : 0;
            $report->add('سفارش Rocket', $attached > 0 ? 'به حساب بازگردانده وصل شد' : 'در سایت نبود یا صاحب دیگری دارد');
            $record->delete();
        }
    }
}
