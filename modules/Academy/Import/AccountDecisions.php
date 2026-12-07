<?php

namespace Modules\Academy\Import;

use InvalidArgumentException;

/**
 * تصمیم‌های حساب کاربری که مدیر پیش از ورود گرفته است — ۲۰۲۶-۱۲-۰۷.
 *
 * دو فایل CSV، فقط شناسه (هیچ نام، ایمیل یا شماره‌ای):
 *
 * - کنارگذاشته‌ها (`--skip-accounts`): ستون `rocket_id`؛ این حساب‌ها وارد نمی‌شوند و ردیف خامشان
 *   برای بازگرداندن در `academy_legacy_records` می‌ماند.
 * - ادغام‌ها (`--decisions`): ستون‌های `rocket_id`، `wp_id`، `decision` و `merge_into`. تصمیم
 *   `primary` و `separate` یعنی ورود عادی؛ `merge` یعنی این حساب ساخته نمی‌شود و همه‌چیزش (ثبت‌نام،
 *   سفارش) به حساب `merge_into` می‌رود: `R-12` حساب Rocket با شناسه‌ی ۱۲، `W-34` حساب وردپرس ۳۴.
 *
 * حساب هم‌ایمیل این‌جا نمی‌آید: همیشه خودکار یکی می‌شود.
 */
final class AccountDecisions
{
    /** پیشوند هدف ادغام در Rocket */
    public const ROCKET = 'R';

    /** پیشوند هدف ادغام در وردپرس */
    public const WORDPRESS = 'W';

    /**
     * @param  array<int, true>  $skippedRocket  شناسه‌های Rocket کنارگذاشته
     * @param  array<int, array{0: string, 1: int}>  $rocketMerges  شناسه‌ی Rocket ⇐ [مبدأ هدف، شناسه‌ی هدف]
     * @param  array<int, array{0: string, 1: int}>  $wordpressMerges  شناسه‌ی وردپرس ⇐ [مبدأ هدف، شناسه‌ی هدف]
     */
    public function __construct(
        public readonly array $skippedRocket = [],
        public readonly array $rocketMerges = [],
        public readonly array $wordpressMerges = [],
    ) {}

    /**
     * خواندن دو فایل (هر کدام اختیاری).
     *
     * @param  string|null  $skipFile
     * @param  string|null  $decisionsFile
     * @return self
     *
     * @throws InvalidArgumentException
     */
    public static function fromFiles(?string $skipFile, ?string $decisionsFile): self
    {
        $skipped = [];
        foreach (CsvRows::read($skipFile, ['rocket_id']) as $row) {
            $id = (int) $row['rocket_id'];
            if ($id > 0) {
                $skipped[$id] = true;
            }
        }

        $rocket = [];
        $wordpress = [];
        foreach (CsvRows::read($decisionsFile, ['rocket_id', 'wp_id', 'decision', 'merge_into']) as $line => $row) {
            $decision = strtolower(trim($row['decision']));
            if (in_array($decision, ['primary', 'separate'], true)) {
                continue;
            }
            if ($decision !== 'merge') {
                throw new InvalidArgumentException("تصمیم ناشناخته «{$decision}» در خط {$line} فایل تصمیم‌ها.");
            }

            $target = self::target($row['merge_into'], $line);
            if ((int) $row['rocket_id'] > 0) {
                $rocket[(int) $row['rocket_id']] = $target;
            }
            if ((int) $row['wp_id'] > 0) {
                $wordpress[(int) $row['wp_id']] = $target;
            }
        }

        foreach ($rocket as $id => [$source, $targetId]) {
            if ($source === self::ROCKET && isset($skipped[$targetId])) {
                throw new InvalidArgumentException("حساب Rocket {$id} در حسابی ادغام می‌شود که کنار گذاشته شده ({$targetId}).");
            }
        }

        return new self($skipped, $rocket, $wordpress);
    }

    /**
     * هدف ادغام از متن `R-12` یا `W-34`.
     *
     * @param  string  $value
     * @param  int  $line
     * @return array{0: string, 1: int}
     *
     * @throws InvalidArgumentException
     */
    private static function target(string $value, int $line): array
    {
        if (preg_match('/^\s*([RW])-(\d+)\s*$/i', $value, $m) !== 1) {
            throw new InvalidArgumentException("merge_into خط {$line} باید R-شناسه یا W-شناسه باشد.");
        }

        return [strtoupper($m[1]), (int) $m[2]];
    }
}
