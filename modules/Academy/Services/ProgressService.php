<?php

namespace Modules\Academy\Services;

use App\Models\User;
use Modules\Academy\Models\CourseEnrollment;
use Modules\Academy\Models\CourseLesson;
use Modules\Academy\Models\LessonProgress;

/**
 * پیشرفت یادگیری: جای پخش هر جلسه، تکمیل جلسه و درصد پیشرفت دوره.
 */
class ProgressService
{
    /**
     * علامت «تکمیل شد» برای یک جلسه. زمان اولین تکمیل حفظ می‌شود.
     *
     * @param  User|int  $user
     * @param  CourseLesson  $lesson
     * @return LessonProgress
     */
    public function markComplete(User|int $user, CourseLesson $lesson): LessonProgress
    {
        $userId = $user instanceof User ? (int) $user->getKey() : $user;

        $progress = LessonProgress::query()->firstOrNew(['user_id' => $userId, 'lesson_id' => $lesson->id]);
        $progress->course_id = $lesson->course_id;
        $progress->completed_at ??= now();
        $progress->save();

        $this->recalculate($userId, $lesson->course_id, $lesson->id);

        return $progress;
    }

    /**
     * ذخیره‌ی جای پخش، برای «ادامه از همان‌جا».
     *
     * @param  User|int  $user
     * @param  CourseLesson  $lesson
     * @param  int  $seconds
     * @return LessonProgress
     */
    public function savePosition(User|int $user, CourseLesson $lesson, int $seconds): LessonProgress
    {
        $userId = $user instanceof User ? (int) $user->getKey() : $user;

        $progress = LessonProgress::query()->firstOrNew(['user_id' => $userId, 'lesson_id' => $lesson->id]);
        $progress->course_id = $lesson->course_id;
        $progress->position_seconds = max(0, $seconds);
        $progress->save();

        CourseEnrollment::query()
            ->where('user_id', $userId)
            ->where('course_id', $lesson->course_id)
            ->update(['last_lesson_id' => $lesson->id]);

        return $progress;
    }

    /**
     * محاسبه‌ی دوباره‌ی درصد پیشرفت روی جلسه‌های منتشرشده‌ی فعلی دوره.
     *
     * `completed_at` ثبت‌نام فقط بار اول که به ۱۰۰٪ می‌رسد پر می‌شود و با اضافه‌شدن جلسه‌ی
     * تازه پاک نمی‌شود (ممکن است گواهی بر اساسش صادر شده باشد).
     *
     * @param  int  $userId
     * @param  int  $courseId
     * @param  int|null  $lastLessonId
     * @return CourseEnrollment|null null اگر کاربر در این دوره ثبت‌نام ندارد
     */
    public function recalculate(int $userId, int $courseId, ?int $lastLessonId = null): ?CourseEnrollment
    {
        /** @var CourseEnrollment|null $enrollment */
        $enrollment = CourseEnrollment::query()
            ->where('user_id', $userId)
            ->where('course_id', $courseId)
            ->first();
        if ($enrollment === null) {
            return null;
        }

        $publishedIds = CourseLesson::query()
            ->where('course_id', $courseId)
            ->published()
            ->pluck('id');

        $total = $publishedIds->count();
        $done = $total === 0 ? 0 : LessonProgress::query()
            ->where('user_id', $userId)
            ->whereIn('lesson_id', $publishedIds)
            ->whereNotNull('completed_at')
            ->count();

        $percent = $total === 0 ? 0 : intdiv($done * 100, $total);

        $enrollment->progress_percent = $percent;
        if ($lastLessonId !== null) {
            $enrollment->last_lesson_id = $lastLessonId;
        }
        if ($percent === 100 && $enrollment->completed_at === null) {
            $enrollment->completed_at = now();
        }
        $enrollment->save();

        return $enrollment;
    }
}
