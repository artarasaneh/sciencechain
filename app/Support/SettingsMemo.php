<?php

namespace App\Support;

use App\Models\Setting;

/**
 * حافظه‌ی درخواست‌محورِ جدول `settings` برای Setting::get().
 *
 * مشکل (اندازه‌گیری ۲۰۲۶-۱۰-۰۶): Setting::get() برای هر فراخوانی یک کوئری جدا
 * می‌زد — صفحه‌ی اصلی تم bootstrap-classic: ۶۳۴ کوئری تنظیمات (۶۰۳ کلید متفاوت)
 * از ۶۵۵ کوئری کل. حالا اولین get() همه‌ی ردیف‌ها رو با یک کوئری (key/value/type)
 * می‌خونه و بقیه از حافظه.
 *
 * درستی:
 * - هر نوشتن از راه مدل (Setting::set → updateOrCreate، save، delete) با رویداد
 *   saved/deleted مدل این حافظه رو خالی می‌کنه ⇒ خوندنِ بعد از نوشتن در همون
 *   درخواست مقدار تازه رو می‌بینه. (نوشتن bulk با query builder —
 *   Setting::where(...)->delete() — رویداد نداره؛ در کد برنامه استفاده نشده.)
 * - به‌صورت `scoped` در کانتینر ثبت شده (AppServiceProvider) ⇒ لاراول بین هر
 *   درخواست Octane و هر job صف (Redis queue) خالیش می‌کنه — worker‌های طولانی‌مدت
 *   هرگز مقدار کهنه نمی‌بینن.
 */
class SettingsMemo
{
    /** @var array<string, array{0: ?string, 1: string}>|null key => [value, type] */
    private ?array $rows = null;

    /**
     * ردیف خام یک کلید ([value, type]) یا null وقتی وجود نداره.
     *
     * @return array{0: ?string, 1: string}|null
     */
    public function row(string $key): ?array
    {
        if ($this->rows === null) {
            // 🐛 قبلاً `$this->rows = []` پیش از کوئری بود ⇒ اگر کوئری خطا می‌داد (جدول هنوز ساخته نشده، مثلاً
            // قبل از migrate در همان پروسه) و صداکننده خطا را می‌گرفت، حافظه برای همیشه «خالی» می‌ماند و
            // همه‌ی get()ها پیش‌فرض برمی‌گرداندند. حالا فقط بعد از کوئری موفق پر می‌شود.
            $rows = [];
            foreach (Setting::query()->get(['key', 'value', 'type']) as $s) {
                $rows[$s->key] = [$s->value, (string) $s->type];
            }
            $this->rows = $rows;
        }

        return $this->rows[$key] ?? null;
    }

    /**
     * خالی کردن حافظه (بعد از هر نوشتن).
     */
    public function flush(): void
    {
        $this->rows = null;
    }
}
