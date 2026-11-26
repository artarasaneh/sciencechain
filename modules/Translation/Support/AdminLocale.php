<?php

namespace Modules\Translation\Support;

use Illuminate\Support\Facades\App;

/**
 * زبان **پنل مدیریت** — کاملاً جدا از زبان محتوای سایت.
 *
 * انتخاب هر مدیر در session خودش ذخیره می‌شود و روی `app()->setLocale()` درخواست‌های
 * `/admin/...` اعمال می‌شود؛ یعنی رشته‌های `__()`، پیام‌های اعتبارسنجی لاراول و قالب‌های
 * تاریخ/عدد زبان انتخابی را می‌گیرند.
 *
 * ⚠️ محدودیت واقعی (قانون «هانست گپ» RULES.md ۴.۵): بخش بزرگی از متن‌های پنل این پروژه
 * مستقیم و فارسی داخل فایل‌های Blade نوشته شده، نه با `__()`. این کلاس مکانیزم را فراهم
 * می‌کند، ولی تا وقتی آن متن‌ها به `__()` منتقل نشوند، عوض‌کردن زبان پنل همه‌ی رابط را
 * ترجمه نمی‌کند — فقط رشته‌هایی که واقعاً ترجمه‌پذیرند. این محدودیت در README ماژول هم
 * صریح نوشته شده و عمداً با یک ترجمه‌ی ماشینیِ قالبی پوشانده نشده.
 */
class AdminLocale
{
    /** کلید session. */
    public const SESSION_KEY = 'translation_admin_locale';

    /**
     * زبان پنل برای همین کاربر (پیش‌فرض: زبان پیش‌فرض سایت).
     *
     * @return string
     */
    public static function current(): string
    {
        $stored = null;
        try {
            $stored = session(self::SESSION_KEY);
        } catch (\Throwable) {
            // بدون session (کنسول)
        }

        if (is_string($stored) && $stored !== '' && Locales::byCode($stored) !== null) {
            return $stored;
        }

        return Locales::defaultCode();
    }

    /**
     * ذخیره‌ی زبان پنل.
     *
     * @param  string  $code
     * @return void
     */
    public static function put(string $code): void
    {
        if (Locales::byCode($code) === null) {
            return;
        }

        session([self::SESSION_KEY => $code]);
    }

    /**
     * اعمال زبان پنل روی درخواست جاری.
     *
     * @return void
     */
    public static function apply(): void
    {
        App::setLocale(self::current());
    }
}
