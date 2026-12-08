<?php

namespace Modules\Academy\Support;

use App\Models\Setting;
use App\Support\Permalinks;
use Throwable;

/**
 * پایه‌ی آدرس صفحه‌های سایت ماژول آموزش، از جدول settings (مثل «پیوندهای یکتا»ی هسته).
 *
 * - `academy_catalog_base`: فهرست همه‌ی دوره‌ها، پیش‌فرض `courses` ⇒ /courses
 * - `academy_course_base`: صفحه‌ی هر دوره، پیش‌فرض `course` ⇒ /course/{slug}
 * - `academy_category_base`: دسته‌ی دوره، پیش‌فرض `course-category` ⇒ /course-category/{slug}
 *
 * سایتی که از Rocket LMS آمده این سه را `classes`، `course` و `categories` می‌گذارد تا هیچ آدرس
 * ایندکس‌شده‌ای عوض نشود. مسیرها هنگام بوت ثبت می‌شوند، پس اگر سایت `route:cache` دارد بعد از
 * تغییر پایه `route:clear` لازم است.
 */
final class AcademyPermalinks
{
    public const KEY_CATALOG  = 'academy_catalog_base';
    public const KEY_COURSE   = 'academy_course_base';
    public const KEY_CATEGORY = 'academy_category_base';

    /** @var array<string, string> */
    public const DEFAULTS = [
        self::KEY_CATALOG  => 'courses',
        self::KEY_COURSE   => 'course',
        self::KEY_CATEGORY => 'course-category',
    ];

    /**
     * پایه‌ی فهرست دوره‌ها.
     *
     * @return string
     */
    public static function catalogBase(): string
    {
        return self::read(self::KEY_CATALOG);
    }

    /**
     * پایه‌ی صفحه‌ی دوره.
     *
     * @return string
     */
    public static function courseBase(): string
    {
        return self::read(self::KEY_COURSE);
    }

    /**
     * پایه‌ی دسته‌ی دوره. هم‌نام با پایه‌ی دوره نمی‌شود، چون هر دو الگوی `/{پایه}/{slug}` دارند و
     * یکی دیگری را می‌پوشاند.
     *
     * @return string
     */
    public static function categoryBase(): string
    {
        $base = self::read(self::KEY_CATEGORY);
        if ($base !== self::courseBase()) {
            return $base;
        }

        $fallback = self::DEFAULTS[self::KEY_CATEGORY];

        return $fallback !== $base ? $fallback : $base . '-category';
    }

    /**
     * خواندن امن یک پایه. هنگام ثبت مسیرها (پیش از هر درخواست) صدا زده می‌شود؛ اگر جدول settings
     * هنوز نیست (نصب تازه) یا مقدار نامعتبر است، پیش‌فرض برمی‌گردد تا مسیرها هرگز خراب نشوند.
     *
     * @param  string  $key
     * @return string
     */
    private static function read(string $key): string
    {
        $default = self::DEFAULTS[$key];

        try {
            $value = Setting::get($key, $default);
        } catch (Throwable) {
            return $default;
        }

        $value = is_string($value) ? trim($value, " \t\n\r\0\x0B/") : '';

        return $value !== '' && preg_match(Permalinks::BASE_REGEX, $value) ? $value : $default;
    }
}
