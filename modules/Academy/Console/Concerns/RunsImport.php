<?php

namespace Modules\Academy\Console\Concerns;

use Closure;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Academy\Import\ImportReport;
use Throwable;

/**
 * روال مشترک دستورهای ورود داده‌ی قدیمی (Rocket، ووکامرس) — ۲۰۲۶-۱۲-۰۷.
 *
 * انتخاب بخش‌ها با `--only`، اجرای آزمایشی در یک تراکنش بیرونی که در پایان برمی‌گردد، و چاپ
 * گزارش فقط-شمارشی. پیام خطا هم پیش از چاپ از ایمیل و شماره پاک می‌شود، چون خطای کلید تکراری
 * مقدار ردیف واقعی را در متن می‌آورد.
 */
trait RunsImport
{
    /**
     * بخش‌های خواسته‌شده با `--only`، به ترتیب اجرای ثابت.
     *
     * @param  list<string>  $available  همه‌ی بخش‌ها به ترتیب اجرا
     * @return list<string>
     *
     * @throws InvalidArgumentException
     */
    protected function requestedSections(array $available): array
    {
        $only = array_filter(array_map('trim', explode(',', (string) $this->option('only'))));
        if ($only === []) {
            return $available;
        }

        $unknown = array_diff($only, $available);
        if ($unknown !== []) {
            throw new InvalidArgumentException('بخش ناشناخته: ' . implode('، ', $unknown) . ' (مجاز: ' . implode('، ', $available) . ')');
        }

        return array_values(array_intersect($available, $only));
    }

    /**
     * اجرای کار و چاپ گزارش. در اجرای آزمایشی همه‌چیز در پایان برمی‌گردد؛ در اجرای واقعی هر
     * بخش تراکنش خودش را دارد، پس خطا فقط بخش یا دسته‌ی نیمه‌کاره را برمی‌گرداند.
     *
     * @param  ImportReport  $report
     * @param  bool  $dryRun
     * @param  string  $startMessage
     * @param  Closure(): void  $work
     * @return int
     */
    protected function runImport(ImportReport $report, bool $dryRun, string $startMessage, Closure $work): int
    {
        $this->info($dryRun ? 'اجرای آزمایشی: هیچ تغییری نمی‌ماند.' : $startMessage);

        if ($dryRun) {
            DB::beginTransaction();
        }
        try {
            $work();
        } catch (Throwable $e) {
            $this->error(($dryRun ? 'اجرای آزمایشی متوقف شد: ' : 'ورود متوقف شد؛ بخش یا دسته‌ی نیمه‌کاره برگشت و بخش‌های کامل‌شده ماندند (اجرای دوباره ادامه می‌دهد): ')
                . self::mask($e->getMessage()));

            return self::FAILURE;
        } finally {
            if ($dryRun) {
                DB::rollBack();
            }
        }

        $this->table(['بخش', 'شمارنده', 'تعداد'], $report->rows());
        foreach ($report->notes() as $note) {
            $this->line('• ' . $note);
        }

        return self::SUCCESS;
    }

    /**
     * پیام خطا بدون ایمیل و شماره.
     *
     * @param  string  $message
     * @return string
     */
    public static function mask(string $message): string
    {
        $message = (string) preg_replace('/[^\s\'"@]+@[^\s\'"@]+/u', '[email]', $message);

        return (string) preg_replace('/\+?\d[\d\s-]{6,}\d/u', '[number]', $message);
    }
}
