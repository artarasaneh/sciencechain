<?php

namespace Modules\Academy\Import;

use InvalidArgumentException;

/**
 * خواندن فایل‌های CSV کوچکی که مدیر به واردکننده می‌دهد (تصمیم حساب‌ها، نگاشت محصول) — ۲۰۲۶-۱۲-۰۷.
 *
 * سرستون‌ها بی‌حساس به بزرگی حروف خوانده می‌شوند و BOM اکسل نادیده گرفته می‌شود. ستون اضافه
 * اشکالی ندارد؛ ستون لازمِ غایب پیش از هر نوشتنی خطا می‌دهد.
 */
final class CsvRows
{
    /**
     * ردیف‌های فایل با سرستون‌های لازم؛ فایل خالی یا داده‌نشده ⇐ آرایه‌ی خالی.
     *
     * @param  string|null  $file
     * @param  list<string>  $required
     * @return array<int, array<string, string>> شماره‌ی خط ⇐ ردیف
     *
     * @throws InvalidArgumentException
     */
    public static function read(?string $file, array $required): array
    {
        $file = trim((string) $file);
        if ($file === '') {
            return [];
        }
        if (! is_file($file) || ! is_readable($file)) {
            throw new InvalidArgumentException("فایل «{$file}» خواندنی نیست.");
        }

        $handle = fopen($file, 'rb');
        $header = fgetcsv($handle, null, ',', '"', '');
        if (! is_array($header)) {
            fclose($handle);
            throw new InvalidArgumentException("فایل «{$file}» خالی است.");
        }

        $header = array_map(fn ($h): string => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h) ?? '')), $header);
        $missing = array_diff($required, $header);
        if ($missing !== []) {
            fclose($handle);
            throw new InvalidArgumentException('ستون‌های ' . implode('، ', $missing) . " در «{$file}» نیست.");
        }

        $rows = [];
        $line = 1;
        while (($values = fgetcsv($handle, null, ',', '"', '')) !== false) {
            $line++;
            if ($values === [null]) {
                continue;
            }
            $values = array_slice(array_pad(array_map(fn ($v): string => (string) $v, $values), count($header), ''), 0, count($header));
            $rows[$line] = array_combine($header, $values);
        }
        fclose($handle);

        return $rows;
    }
}
