<?php

namespace Modules\Academy\Support;

use App\Models\Setting;

/**
 * تنظیمات ماژول آموزش، همه در جدول settings هسته (قابل تغییر از پنل — RULES.md ۴.۱۱).
 *
 * کلیدهای امضای لینک فایل جلسه:
 * - `academy_media_sign_enabled`: روشن/خاموش. پیش‌فرض خاموش؛ باید همان روزی روشن شود که
 *   دروازه روی هاست فایل‌ها نصب می‌شود، نه زودتر و نه دیرتر.
 * - `academy_media_sign_hosts`: دامنه‌های هاست فایل (با ویرگول یا خط جدید جدا).
 * - `academy_media_sign_secret`: کلید مشترک با دروازه.
 * - `academy_media_sign_ttl`: اعتبار هر لینک به دقیقه.
 *
 * صفحه‌ی فهرست دوره‌ها: `academy_catalog_title` و `academy_catalog_description`. پایه‌ی آدرس‌ها در
 * AcademyPermalinks و تعداد هر صفحه در CourseCatalog است.
 */
class AcademySettings
{
    public const COMMENTS_KEY = 'academy_course_comments_enabled';

    public static function commentsEnabled(): bool
    {
        return filter_var(Setting::get(self::COMMENTS_KEY, true), FILTER_VALIDATE_BOOLEAN);
    }

    /** اعتبار پیش‌فرض لینک: ۶ ساعت، تا وسط تماشای یک جلسه‌ی طولانی جلو/عقب زدن نشکند. */
    public const DEFAULT_TTL_MINUTES = 360;

    /**
     * آیا امضای لینک روشن و کامل است (کلید دارد)؟
     *
     * @return bool
     */
    public function signingEnabled(): bool
    {
        return (bool) Setting::get('academy_media_sign_enabled', false) && $this->signingSecret() !== '';
    }

    /**
     * کلید مشترک امضا.
     *
     * @return string
     */
    public function signingSecret(): string
    {
        return trim((string) Setting::get('academy_media_sign_secret', ''));
    }

    /**
     * دامنه‌هایی که لینکشان امضا می‌شود (حروف کوچک).
     *
     * @return array<int, string>
     */
    public function signedHosts(): array
    {
        $raw = (string) Setting::get('academy_media_sign_hosts', '');
        $hosts = preg_split('/[\s,]+/', strtolower($raw)) ?: [];

        return array_values(array_filter(array_map('trim', $hosts), fn (string $h) => $h !== ''));
    }

    /**
     * اعتبار هر لینک به ثانیه.
     *
     * @return int
     */
    public function ttlSeconds(): int
    {
        $minutes = (int) Setting::get('academy_media_sign_ttl', self::DEFAULT_TTL_MINUTES);

        return max(1, $minutes > 0 ? $minutes : self::DEFAULT_TTL_MINUTES) * 60;
    }

    /**
     * عنوان صفحه‌ی فهرست دوره‌ها (`academy_catalog_title`): در h1، راهنمای مسیر و <title>.
     *
     * @return string
     */
    public function catalogTitle(): string
    {
        $title = trim((string) Setting::get('academy_catalog_title', ''));

        return $title !== '' ? $title : 'دوره‌های آموزشی';
    }

    /**
     * توضیح متای صفحه‌ی فهرست دوره‌ها (`academy_catalog_description`)؛ '' یعنی توضیح سراسری سایت.
     *
     * @return string
     */
    public function catalogDescription(): string
    {
        return trim((string) Setting::get('academy_catalog_description', ''));
    }
}
