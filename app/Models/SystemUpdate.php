<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * یک اجرای آپدیت سیستم (از آپلود زیپ تا پایان/برگشت) — وضعیت مرحله‌ای و لاگ.
 *
 * @property int $id
 * @property string $from_version
 * @property string $to_version
 * @property string $status
 * @property array|null $cursor
 * @property array|null $notes
 * @property int $file_count
 * @property string|null $log
 * @property string|null $error
 */
class SystemUpdate extends Model
{
    /** بسته اعتبارسنجی شده، منتظر شروع */
    public const READY = 'ready';

    /** استخراج فایل‌ها در پوشه‌ی موقت (سایت زنده دست‌نخورده) */
    public const STAGING = 'staging';

    /** پشتیبان دیتابیس */
    public const BACKING_UP = 'backing_up';

    /** جایگذاری فایل‌ها روی سایت (یک درخواست، با برگشت خودکار) */
    public const SWAPPING = 'swapping';

    /** اجرای migrationهای جدید */
    public const MIGRATING = 'migrating';

    /** پاک‌سازی کش و خروج از حالت تعمیر */
    public const FINALIZING = 'finalizing';

    public const COMPLETED = 'completed';

    /** شکست قبل از تغییر سایت — هیچ فایلی عوض نشده */
    public const FAILED = 'failed';

    /** شکست بعد از جایگذاری — فایل‌ها به نسخه‌ی قبل برگشتند */
    public const ROLLED_BACK = 'rolled_back';

    /** وضعیت‌هایی که هنوز در جریان‌اند (مرحله‌ی بعدی دارند) */
    public const RUNNING = [self::STAGING, self::BACKING_UP, self::SWAPPING, self::MIGRATING, self::FINALIZING];

    protected $fillable = [
        'from_version',
        'to_version',
        'status',
        'cursor',
        'notes',
        'file_count',
        'log',
        'error',
        'user_id',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'cursor'      => 'array',
        'notes'       => 'array',
        'started_at'  => 'datetime',
        'finished_at' => 'datetime',
    ];

    /**
     * آیا این آپدیت هنوز در جریان است؟
     *
     * @return bool
     */
    public function isRunning(): bool
    {
        return in_array($this->status, self::RUNNING, true);
    }

    /**
     * افزودن یک خط به لاگ (با زمان).
     *
     * @param  string  $line
     * @return void
     */
    public function appendLog(string $line): void
    {
        $this->log = ltrim(($this->log ?? '') . "\n[" . now()->format('H:i:s') . '] ' . $line);
    }

    /**
     * پوشه‌ی کاری این آپدیت (بسته، فایل‌های موقت، پشتیبان‌ها).
     *
     * @param  string  $sub
     * @return string
     */
    public function workPath(string $sub = ''): string
    {
        return storage_path('app/updates/' . $this->id . ($sub !== '' ? '/' . $sub : ''));
    }
}
