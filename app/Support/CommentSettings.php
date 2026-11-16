<?php

namespace App\Support;

use App\Models\Setting;

/**
 * تنظیمات دیدگاه‌ها (تنظیمات ‹ عمومی) — منبع واحد — ۲۰۲۶-۱۱-۱۶.
 *
 * ── 🐛 چرا ساخته شد ─────────────────────────────────────────────────────────
 * دو تیک «اجازه ارسال دیدگاه» و «نیاز به تأیید دیدگاه» از قبل در صفحه‌ی تنظیمات
 * ادمین بودند و ذخیره هم می‌شدند، ولی **هیچ کدی آن‌ها را نمی‌خواند** — یعنی مدیر
 * سایت تیک را برمی‌داشت و هیچ اتفاقی نمی‌افتاد. (تأیید با grep روی کل پروژه:
 * تنها ارجاع‌ها در `Admin\SettingController` برای اعتبارسنجی، در ویوی تنظیمات،
 * و در `SettingSeeder` بود.) این کلاس همان دو تیک را واقعی می‌کند.
 *
 * رفتار قبلی به‌عنوان پیش‌فرض حفظ شده: دیدگاه مجاز است و نیاز به تأیید دارد —
 * پس سایتی که این کلیدها را در دیتابیس ندارد، دقیقاً مثل قبل کار می‌کند.
 *
 * مصرف‌کننده‌ها: Front\CommentController،
 * modules/ArtMentor/Resources/views/widgets/comments.blade.php،
 * resources/themes/bootstrap-classic/views/frontend/posts/show.blade.php
 */
class CommentSettings
{
    /**
     * کلید اصلی: آیا ارسال دیدگاه در کل سایت باز است؟
     *
     * خاموش ⇒ هیچ فرمی رندر نمی‌شود و کنترلر هم ارسال را رد می‌کند. دیدگاه‌های
     * تأییدشده‌ی قبلی همچنان نمایش داده می‌شوند (بستن فرم ≠ پنهان کردن تاریخچه).
     */
    public static function allowed(): bool
    {
        return filter_var(Setting::get('allow_comments', true), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * دیدگاه تازه باید منتظر تأیید مدیر بماند؟
     *
     * روشن (پیش‌فرض) ⇒ `pending`؛ خاموش ⇒ مستقیم `approved`.
     *
     * ⚠️ 🐛 دو کلید هم‌معنا در پروژه وجود داشت: `SettingSeeder` مقدار
     * `comment_moderation` می‌نوشت ولی صفحه‌ی تنظیمات ادمین `require_comment_approval`
     * ذخیره می‌کرد — و هیچ‌کدام خوانده نمی‌شد. کلید رسمی همان چیزی است که UI
     * می‌نویسد؛ `comment_moderation` فقط به‌عنوان fallback برای سایت‌هایی خوانده
     * می‌شود که با سیدر قدیمی بالا آمده‌اند و مدیرشان هرگز این صفحه را ذخیره نکرده.
     */
    public static function needsApproval(): bool
    {
        $v = Setting::get('require_comment_approval', null)
            ?? Setting::get('comment_moderation', true);

        return filter_var($v, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * وضعیت اولیه‌ی یک دیدگاه تازه.
     */
    public static function initialStatus(): string
    {
        return self::needsApproval() ? 'pending' : 'approved';
    }
}
