<?php

namespace Modules\Academy\Import;

/**
 * شمارش‌های یک اجرای واردکننده — ۲۰۲۶-۱۲-۰۷.
 *
 * خروجی واردکننده عمداً فقط عدد است: داده‌ی مبدأ اطلاعات شخصی واقعی دارد (نام، ایمیل،
 * موبایل) و نباید در ترمینال، لاگ CI یا گزارشی که جایی چسبانده می‌شود بیاید. هر جا لازم است
 * چیزی را نشان دهی، شمارش و شناسه‌ی ردیف مبدأ کافی است.
 */
final class ImportReport
{
    /** @var array<string, array<string, int>> بخش ⇐ (شمارنده ⇐ عدد) */
    private array $counts = [];

    /** @var list<string> یادداشت‌های بی‌نام (بدون داده‌ی شخصی) */
    private array $notes = [];

    /**
     * یکی (یا بیشتر) به شمارنده‌ی یک بخش اضافه می‌کند.
     *
     * @param  string  $section  مثلاً «دوره»
     * @param  string  $counter  مثلاً «ساخته شد»
     * @param  int  $by
     * @return void
     */
    public function add(string $section, string $counter, int $by = 1): void
    {
        $this->counts[$section][$counter] = ($this->counts[$section][$counter] ?? 0) + $by;
    }

    /**
     * مقدار یک شمارنده (برای تست و خلاصه).
     *
     * @param  string  $section
     * @param  string  $counter
     * @return int
     */
    public function get(string $section, string $counter): int
    {
        return $this->counts[$section][$counter] ?? 0;
    }

    /**
     * یادداشت بی‌نام؛ هرگز نام، ایمیل یا موبایل در آن نگذار.
     *
     * @param  string  $note
     * @return void
     */
    public function note(string $note): void
    {
        if (! in_array($note, $this->notes, true)) {
            $this->notes[] = $note;
        }
    }

    /**
     * ردیف‌های جدول خروجی: [بخش، شمارنده، عدد].
     *
     * @return list<array{0: string, 1: string, 2: int}>
     */
    public function rows(): array
    {
        $rows = [];
        foreach ($this->counts as $section => $counters) {
            foreach ($counters as $counter => $value) {
                $rows[] = [$section, $counter, $value];
            }
        }

        return $rows;
    }

    /**
     * یادداشت‌ها به ترتیب ثبت.
     *
     * @return list<string>
     */
    public function notes(): array
    {
        return $this->notes;
    }
}
