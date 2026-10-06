<?php

namespace Modules\Aggregator\Console\Commands;

use Illuminate\Console\Command;
use Modules\Aggregator\Jobs\LegacyBotbleImportJob;
use Modules\Aggregator\Models\AggLegacyImportBatch;
use Modules\Aggregator\Models\AggSite;

/**
 * فاز ۵ — این دستور فقط روی محیط LOCAL توسعه اجرا می‌شود (طبق بخش ۲.F اسپک):
 * از جداول staging محلی (legacy_ec_products و بقیه) می‌خواند و در LOCAL
 * agg_raw_products می‌نویسد. خروجی نهایی این دستور یک batch است که با
 * `aggregator:export-legacy-botble-sql {batch}` به یک فایل SQL بدون id
 * تبدیل می‌شود تا صاحب سایت آن را در production از طریق phpMyAdmin وارد کند.
 *
 * canonical_product_id عمداً NULL باقی می‌ماند (Safeguard 3) — تطبیق فقط با
 * دستور جدای `aggregator:match-legacy-botble-products` روی production اجرا
 * می‌شود، بعد از تأیید وارد شدن SQL.
 */
class ImportLegacyBotbleCatalogCommand extends Command
{
    protected $signature = 'aggregator:import-legacy-botble-catalog
                            {--queue : به‌جای اجرای همزمان (dispatchSync)، روی صف واقعی (Redis) اجرا شود}
                            {--skip-image-verify : بدون verify کردن HTTP واقعی هر image_url (برای تست سریع)}';

    protected $description = 'وارد کردن کاتالوگ قدیمی Botble (از جداول staging محلی) به primary store — فقط برای اجرای محلی، طبق فاز ۵';

    public function handle(): int
    {
        // ~۲۱۰۰ ردیف + verify کردن HTTP هر image_url حافظه‌ی پیش‌فرض CLI (128M)
        // را رد می‌کند، حتی بعد از غیرفعال‌کردن query log در Job — این فقط
        // یک اجرای محلی یک‌باره است، افزایش موقت اینجا امن‌تر از تغییر php.ini است
        ini_set('memory_limit', '512M');

        $site = AggSite::where('is_primary_store', true)->first();

        if (! $site) {
            $this->error('سایت فروشگاه اصلی پیدا نشد — اول php artisan aggregator:setup-primary-store را اجرا کنید.');

            return self::FAILURE;
        }

        $batch = AggLegacyImportBatch::create([
            'agg_site_id' => $site->id,
            'status'      => 'processing',
            'started_at'  => now(),
        ]);

        $verifyImages = ! $this->option('skip-image-verify');

        if ($this->option('queue')) {
            LegacyBotbleImportJob::dispatch($batch->id, $verifyImages);
            $this->info("batch #{$batch->id} روی صف قرار گرفت — با php artisan queue:work پردازش می‌شود.");
            $this->line('برای دیدن نتیجه، بعد از اتمام صف: SELECT * FROM agg_legacy_import_batches WHERE id = ' . $batch->id);

            return self::SUCCESS;
        }

        $this->info("در حال وارد کردن کاتالوگ قدیمی (batch #{$batch->id})...");

        try {
            LegacyBotbleImportJob::dispatchSync($batch->id, $verifyImages);
        } catch (\Throwable $e) {
            $this->error("import شکست خورد: {$e->getMessage()}");

            return self::FAILURE;
        }

        $batch->refresh();

        if ($batch->status !== 'completed') {
            $this->error("batch #{$batch->id} با وضعیت «{$batch->status}» تمام شد: {$batch->failure_message}");

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('نتیجه import:');
        $this->table(['فیلد', 'مقدار'], [
            ['کل پردازش‌شده', $batch->total_processed],
            ['ساخته‌شده (created)', $batch->created_count],
            ['به‌روزشده (updated)', $batch->updated_count],
            ['رد شده (skipped)', $batch->skipped_count],
            ['تصویر تأییدشده (200)', $batch->images_verified_ok],
            ['تصویر شکسته (404/خطا)', $batch->images_verified_broken],
        ]);

        if ($batch->skipped_count > 0) {
            $this->newLine();
            $this->comment('دلایل رد شدن (skipped):');
            foreach ($batch->skipped_json as $s) {
                $this->line("  - external_product_id={$s['external_product_id']}: {$s['reason']}");
            }
        }

        if ($batch->images_verified_broken > 0) {
            $this->newLine();
            $this->comment('تصاویر شکسته (404/خطا):');
            foreach ($batch->broken_images_json as $b) {
                $this->line("  - external_product_id={$b['external_product_id']}: {$b['image_url']}");
            }
        }

        $this->newLine();
        $this->info("مرحله بعد: php artisan aggregator:export-legacy-botble-sql --batch={$batch->id}");

        return self::SUCCESS;
    }
}
