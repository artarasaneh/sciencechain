<?php

namespace Modules\Seo\Console;

use Illuminate\Console\Command;
use Modules\Seo\Support\GscClient;
use Modules\Seo\Support\IndexStatusService;

/**
 * اسکن وضعیت ایندکس از خط فرمان — برای cron هاست (ماژول سئو، ۲۰۲۶-۱۵-۱۱).
 *
 * نمونه‌ی cron روزانه (هر شب ۳ بامداد، با سقف ۱۵۰۰ آدرس تا سهمیه‌ی ۲۰۰۰ گوگل ته نکشد):
 *   0 3 * * * cd /home/USER/Arta-CMS && php artisan seo:index-scan --limit=1500 >/dev/null 2>&1
 */
class ScanIndexStatusCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'seo:index-scan {--limit=500 : حداکثر آدرس در این اجرا} {--sync : اول فهرست آدرس‌ها را با محتوای سایت هم‌گام کن}';

    /**
     * @var string
     */
    protected $description = 'بررسی وضعیت ایندکس آدرس‌های سایت در گوگل (URL Inspection API سرچ کنسول)';

    /**
     * @return int
     */
    public function handle(): int
    {
        if (! GscClient::configured()) {
            $this->error('اتصال به سرچ کنسول تنظیم نشده است (سئو ‹ وضعیت ایندکس).');

            return self::FAILURE;
        }

        if ($this->option('sync')) {
            $r = IndexStatusService::sync();
            $this->info("فهرست آدرس‌ها: {$r['total']} آدرس ({$r['added']} تازه، {$r['removed']} حذف‌شده).");
        }

        $limit   = max(1, (int) $this->option('limit'));
        $checked = $errors = 0;
        $bar     = $this->output->createProgressBar(min($limit, IndexStatusService::remaining()));

        while ($checked < $limit && GscClient::remainingToday() > 0) {
            $batch = IndexStatusService::scanBatch(min(IndexStatusService::BATCH, $limit - $checked));
            if ($batch['checked'] === 0) {
                break;
            }
            $checked += $batch['checked'];
            $errors  += $batch['errors'];
            $bar->advance($batch['checked']);
            if ($batch['remaining'] === 0) {
                break;
            }
        }
        $bar->finish();
        $this->newLine(2);

        $this->info("بررسی‌شده: {$checked} | خطا: {$errors} | باقی‌مانده: " . IndexStatusService::remaining()
            . ' | سهمیه‌ی امروز: ' . GscClient::remainingToday());

        foreach (IndexStatusService::counts() as $bucket => $count) {
            if ($count > 0) {
                $this->line('  ' . \Modules\Seo\Models\SeoIndexStatus::BUCKETS[$bucket][0] . ': ' . $count);
            }
        }

        return self::SUCCESS;
    }
}
