<?php

namespace Modules\Academy\Support;

use App\Models\User;
use Modules\Academy\Models\CourseLesson;
use Modules\Academy\Services\EnrollmentService;

/**
 * آدرسی که برای پخش یا دانلود فایل جلسه به مرورگر داده می‌شود.
 *
 * فایل‌ها می‌توانند روی هاست دیگری بمانند (مثلاً هاست دانلود جدا). اگر امضا روشن باشد و دامنه‌ی
 * فایل جزو دامنه‌های امضاشونده باشد، به آدرس `e` (انقضا) و `s` (امضا) اضافه می‌شود و دروازه‌ی
 * همان هاست بدون این دو جواب نمی‌دهد. پس آدرس خام هیچ‌وقت در صفحه‌ی کسی که دسترسی ندارد
 * چاپ نمی‌شود، و آدرس امضاشده هم بعد از مدتی از کار می‌افتد.
 *
 * محدودیت واقعی: در مدت اعتبار، هر کس آدرس امضاشده را داشته باشد می‌تواند دانلود کند. جلوی
 * ضبط صفحه یا دانلود با ابزار را هیچ روشی کامل نمی‌گیرد؛ این فقط پخش‌کردن لینک ثابت را می‌بندد.
 */
class LessonMediaUrl
{
    /**
     * @param  AcademySettings  $settings
     * @param  EnrollmentService  $enrollments
     */
    public function __construct(
        private readonly AcademySettings $settings,
        private readonly EnrollmentService $enrollments,
    ) {}

    /**
     * آدرس قابل‌پخش جلسه برای این کاربر، یا null اگر نباید ببیند یا جلسه فایلی ندارد.
     *
     * @param  CourseLesson  $lesson
     * @param  User|null  $user
     * @return string|null
     */
    public function for(CourseLesson $lesson, ?User $user): ?string
    {
        if (! $this->enrollments->canViewLesson($user, $lesson)) {
            return null;
        }

        if ($lesson->type === CourseLesson::TYPE_VIDEO && CourseMedia::isUploaded($lesson->media)) {
            return route('academy.media.lesson', $lesson);
        }

        $url = $lesson->storedMediaUrl();

        return $url === null ? null : $this->sign($url);
    }

    /**
     * امضای یک آدرس، اگر امضا روشن است و دامنه‌اش جزو فهرست است؛ وگرنه همان آدرس.
     *
     * @param  string  $url
     * @param  int|null  $now  برای تست
     * @return string
     */
    public function sign(string $url, ?int $now = null): string
    {
        if (! $this->settings->signingEnabled()) {
            return $url;
        }

        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($host === '' || ! in_array($host, $this->settings->signedHosts(), true)) {
            return $url;
        }

        $path = (string) ($parts['path'] ?? '/');
        $expires = ($now ?? time()) + $this->settings->ttlSeconds();
        $signature = MediaSignature::sign($path, $expires, $this->settings->signingSecret());

        // پارامترهای قبلی آدرس دست نمی‌خورند؛ امضا فقط به مسیر بسته است
        $glue = isset($parts['query']) && $parts['query'] !== '' ? '&' : '?';
        $fragment = isset($parts['fragment']) ? '#' . $parts['fragment'] : '';
        $base = $fragment === '' ? $url : substr($url, 0, -strlen($fragment));

        return $base . $glue . 'e=' . $expires . '&s=' . $signature . $fragment;
    }
}
