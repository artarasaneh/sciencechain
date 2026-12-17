<?php

namespace Modules\Academy\Services;

use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseEnrollment;
use Modules\Academy\Models\CourseLesson;

/**
 * تنها جایی که دسترسی به دوره ساخته، تمدید یا لغو می‌شود.
 *
 * همه‌ی متدها تکرارپذیرند: فراخوانی دوباره با همان ورودی (رویداد تکراری فروشگاه، اجرای دوباره‌ی
 * واردکننده) اثر اضافه‌ای ندارد.
 */
class EnrollmentService
{
    /**
     * ثبت‌نام، تمدید یا فعال‌سازی دوباره.
     *
     * قواعد:
     * - ردیفی نیست ⇒ ساخته می‌شود؛ انقضا = اکنون + مهلت دوره (بدون مهلت = مادام‌العمر).
     * - ردیف فعال هست:
     *   - خرید با همان سفارش ⇒ بدون تغییر (رویداد تکراری).
     *   - خرید با سفارشی تازه ⇒ تمدید از انقضای فعلی، تا روزهای باقی‌مانده نسوزد.
     *   - رایگان، دستی یا مهاجرت ⇒ بدون تغییر؛ دسترسی موجود کوتاه نمی‌شود.
     * - ردیف لغوشده یا منقضی هست ⇒ با انقضای تازه از اکنون دوباره فعال می‌شود؛ جز وقتی که همان
     *   سفارشی که لغو شده دوباره می‌رسد (رویداد دیرِ سفارشِ مسترد شده دسترسی را برنمی‌گرداند).
     *
     * @param  User|int  $user
     * @param  Course  $course
     * @param  string  $source  یکی از CourseEnrollment::SOURCE_*
     * @param  array{order_id?: int|null, academy_order_id?: int|null, amount_paid?: int, started_at?: \DateTimeInterface|null, expires_at?: \DateTimeInterface|null, legacy_sale_id?: int|null}  $attrs
     *         started_at و expires_at فقط برای ردیف تازه به‌کار می‌روند (ورود داده‌ی قدیمی).
     * @return CourseEnrollment
     */
    public function enroll(User|int $user, Course $course, string $source, array $attrs = []): CourseEnrollment
    {
        $userId = $user instanceof User ? (int) $user->getKey() : $user;

        return DB::transaction(function () use ($userId, $course, $source, $attrs) {
            $now = now();
            $orderId = isset($attrs['order_id']) ? (int) $attrs['order_id'] : null;
            $amount = (int) ($attrs['amount_paid'] ?? 0);
            $academyOrderId = $attrs['academy_order_id'] ?? null;

            /** @var CourseEnrollment|null $existing */
            $existing = CourseEnrollment::query()
                ->where('user_id', $userId)
                ->where('course_id', $course->id)
                ->lockForUpdate()
                ->first();

            if ($existing === null) {
                $startedAt = isset($attrs['started_at']) ? Carbon::instance($attrs['started_at']) : $now;

                return CourseEnrollment::create([
                    'user_id'        => $userId,
                    'course_id'      => $course->id,
                    'source'         => $source,
                    'order_id'       => $orderId,
                    'academy_order_id' => $academyOrderId,
                    'amount_paid'    => $amount,
                    'started_at'     => $startedAt,
                    'expires_at'     => array_key_exists('expires_at', $attrs)
                        ? ($attrs['expires_at'] === null ? null : Carbon::instance($attrs['expires_at']))
                        : $this->expiryFrom($startedAt, $course),
                    'legacy_sale_id' => $attrs['legacy_sale_id'] ?? null,
                ]);
            }

            $isPurchase = $source === CourseEnrollment::SOURCE_PURCHASE && ($orderId !== null || $academyOrderId !== null);
            $sameOrder = $academyOrderId !== null
                ? $existing->academy_order_id === $academyOrderId
                : $existing->order_id === $orderId;

            if ($existing->isActive($now)) {
                if (! $isPurchase || $sameOrder) {
                    return $existing;
                }
                // خرید تازه وقتی هنوز دسترسی دارد: تمدید از انقضای فعلی (مادام‌العمر همان می‌ماند)
                $existing->fill([
                    'source'      => CourseEnrollment::SOURCE_PURCHASE,
                    'order_id'    => $orderId,
                    'academy_order_id' => $academyOrderId,
                    'amount_paid' => $existing->amount_paid + $amount,
                    'expires_at'  => $existing->expires_at === null
                        ? null
                        : $this->expiryFrom($existing->expires_at->max($now), $course),
                ])->save();

                return $existing;
            }

            // لغوشده یا منقضی. سفارشی که خودش لغو/مسترد شده دسترسی را برنمی‌گرداند.
            if ($isPurchase && $existing->revoked_at !== null && $sameOrder) {
                return $existing;
            }

            $existing->fill([
                'source'        => $source,
                'order_id'      => $isPurchase ? $orderId : $existing->order_id,
                'academy_order_id' => $isPurchase ? $academyOrderId : $existing->academy_order_id,
                'amount_paid'   => $existing->amount_paid + $amount,
                'started_at'    => $now,
                'expires_at'    => $this->expiryFrom($now, $course),
                'revoked_at'    => null,
                'revoke_reason' => null,
            ])->save();

            return $existing;
        });
    }

    /**
     * ثبت‌نام یک‌کلیکی در دوره‌ی رایگان.
     *
     * @param  User  $user
     * @param  Course  $course
     * @return CourseEnrollment
     *
     * @throws DomainException اگر دوره رایگان یا منتشرشده نباشد
     */
    public function enrollFree(User $user, Course $course): CourseEnrollment
    {
        if (! $course->is_free || ! $course->isPublished()) {
            throw new DomainException('این دوره رایگان نیست یا منتشر نشده است.');
        }

        return $this->enroll($user, $course, CourseEnrollment::SOURCE_FREE);
    }

    /**
     * لغو دسترسی (ردیف پاک نمی‌شود تا تاریخچه بماند).
     *
     * @param  CourseEnrollment  $enrollment
     * @param  string  $reason
     * @return CourseEnrollment
     */
    public function revoke(CourseEnrollment $enrollment, string $reason): CourseEnrollment
    {
        if ($enrollment->revoked_at === null) {
            $enrollment->update(['revoked_at' => now(), 'revoke_reason' => $reason]);
        }

        return $enrollment;
    }

    /**
     * لغو همه‌ی دسترسی‌هایی که یک سفارش فروشگاه داده است (لغو سفارش، استرداد).
     *
     * @param  int  $orderId
     * @param  string  $reason
     * @return int تعداد ثبت‌نام‌های لغوشده
     */
    public function revokeForOrder(int $orderId, string $reason): int
    {
        return CourseEnrollment::query()
            ->where('order_id', $orderId)
            ->where('source', CourseEnrollment::SOURCE_PURCHASE)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now(), 'revoke_reason' => $reason, 'updated_at' => now()]);
    }

    /**
     * لغو دسترسی دوره‌ای که یک قلم سفارش داده است (مرجوعیِ همان قلم) — ۲۰۲۶-۱۲-۰۸.
     *
     * فقط ثبت‌نام «خرید» همان سفارش برای دوره‌ای که محصولش همین است؛ بقیه‌ی دوره‌های سفارش دست نمی‌خورند.
     *
     * @param  int  $orderId
     * @param  int  $productId  محصول قلم مرجوع‌شده
     * @param  string  $reason
     * @return int تعداد ثبت‌نام‌های لغوشده
     */
    public function revokeForOrderProduct(int $orderId, int $productId, string $reason): int
    {
        return CourseEnrollment::query()
            ->where('order_id', $orderId)
            ->where('source', CourseEnrollment::SOURCE_PURCHASE)
            ->whereNull('revoked_at')
            ->whereIn('course_id', Course::query()->where('product_id', $productId)->select('id'))
            ->update(['revoked_at' => now(), 'revoke_reason' => $reason, 'updated_at' => now()]);
    }

    /**
     * ثبت‌نام فعال کاربر در دوره، یا null.
     *
     * @param  User|null  $user
     * @param  Course  $course
     * @return CourseEnrollment|null
     */
    public function activeEnrollment(?User $user, Course $course): ?CourseEnrollment
    {
        if ($user === null) {
            return null;
        }

        return CourseEnrollment::query()
            ->where('user_id', $user->getKey())
            ->where('course_id', $course->id)
            ->active()
            ->first();
    }

    /**
     * آیا کاربر الان به دوره دسترسی دارد؟
     *
     * @param  User|null  $user
     * @param  Course  $course
     * @return bool
     */
    public function hasAccess(?User $user, Course $course): bool
    {
        return $this->activeEnrollment($user, $course) !== null;
    }

    /**
     * آیا این کاربر (یا مهمان) می‌تواند این جلسه را ببیند؟
     *
     * جلسه‌ی پیش‌نمایش برای همه باز است؛ بقیه فقط با ثبت‌نام فعال. جلسه یا دوره‌ی منتشرنشده
     * برای هیچ‌کس (پیش‌نمایش مدیر کار کنترلر است، نه این سرویس).
     *
     * @param  User|null  $user
     * @param  CourseLesson  $lesson
     * @return bool
     */
    public function canViewLesson(?User $user, CourseLesson $lesson): bool
    {
        $course = $lesson->course;
        if ($course === null || ! $course->isPublished() || $lesson->status !== CourseLesson::STATUS_PUBLISHED) {
            return false;
        }

        return $lesson->is_preview || $this->hasAccess($user, $course);
    }

    /**
     * انقضای دسترسی از یک لحظه‌ی شروع، طبق مهلت دوره.
     *
     * @param  Carbon  $from
     * @param  Course  $course
     * @return Carbon|null null یعنی مادام‌العمر
     */
    private function expiryFrom(Carbon $from, Course $course): ?Carbon
    {
        return $course->access_days ? $from->copy()->addDays($course->access_days) : null;
    }
}
