<?php

namespace Modules\Academy\Import;

use Illuminate\Support\Carbon;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseEnrollment;
use Modules\Academy\Models\CourseLesson;
use Modules\Academy\Models\LessonProgress;
use Modules\Academy\Services\ProgressService;
use Modules\Shop\Models\Order;

/**
 * ثبت‌نام از چند مبدأ قدیمی، بی‌وابستگی به ترتیب اجرا — ۲۰۲۶-۱۲-۰۷.
 *
 * هر (کاربر، دوره) فقط یک ثبت‌نام دارد، ولی ممکن است هم سفارش ووکامرس و هم ردیف فروش Rocket
 * برایش باشد. هر مبدأ یک «ادعا» می‌دهد و ادغام ادعاها قطعی است، پس اجرای دوباره یا ترتیب دیگرِ
 * دستورها همان نتیجه را می‌دهد:
 *
 * - منبع، سفارش و مبلغ از ادعای قوی‌تر: خرید پولی > رایگان > دستی/مهاجرت؛ هم‌رده ⇐ ادعای با
 *   سفارش، و میان دو سفارش ⇐ سفارش زودتر. مبلغ‌ها جمع زده نمی‌شوند (با هر اجرا بزرگ‌تر می‌شدند).
 * - شروع: زودترین تاریخ میان ادعاهای خرید و رایگان؛ تاریخ ادعای دستی فقط وقتی چیز دیگری نیست،
 *   چون تاریخ ردیف دستی گاهی تاریخ ورود دسته‌جمعی است، نه خرید.
 * - انقضا: مادام‌العمر اگر یکی از ادعاها مادام‌العمر است، وگرنه دیرترین.
 * - ردیفی که در سایت تازه لغو شده دست نمی‌خورد: واردکننده دسترسی را برنمی‌گرداند.
 *
 * رویدادی فرستاده نمی‌شود (ایمیل یا شنونده‌ای برای داده‌ی تاریخی اجرا نمی‌شود).
 */
final class EnrollmentClaims
{
    /**
     * @param  ImportReport  $report
     * @param  string  $section  نام بخش در گزارش
     */
    public function __construct(
        private readonly ImportReport $report,
        private readonly string $section = 'ثبت‌نام',
    ) {}

    /**
     * اعمال یک ادعا.
     *
     * @param  int  $userId
     * @param  Course  $course
     * @param  array{source: string, order_id?: int|null, amount_paid?: int, started_at?: Carbon|null, expires_at?: Carbon|null, legacy_sale_id?: int|null}  $claim
     *         نبودن یا null بودن expires_at یعنی مادام‌العمر
     * @return CourseEnrollment
     */
    public function apply(int $userId, Course $course, array $claim): CourseEnrollment
    {
        $source = $claim['source'];
        $orderId = $claim['order_id'] ?? null;
        $amount = (int) ($claim['amount_paid'] ?? 0);
        $startedAt = $claim['started_at'] ?? null;
        $expiresAt = $claim['expires_at'] ?? null;

        /** @var CourseEnrollment|null $existing */
        $existing = CourseEnrollment::query()->where('user_id', $userId)->where('course_id', $course->id)->first();
        $saleId = $this->freeSaleId($claim['legacy_sale_id'] ?? null, $existing?->id);

        if ($existing === null) {
            $this->report->add($this->section, 'ساخته شد');

            $enrollment = CourseEnrollment::create([
                'user_id'        => $userId,
                'course_id'      => $course->id,
                'source'         => $source,
                'order_id'       => $orderId,
                'amount_paid'    => $amount,
                'started_at'     => $startedAt,
                'expires_at'     => $expiresAt,
                'legacy_sale_id' => $saleId,
            ]);
            self::syncProgress($userId, (int) $course->id);

            return $enrollment;
        }

        if ($existing->revoked_at !== null) {
            $this->report->add($this->section, 'لغوشده در سایت تازه (دست نخورد)');

            return $existing;
        }

        $rank = self::rank($source, $amount);
        $existingRank = self::rank((string) $existing->source, (int) $existing->amount_paid);

        // منبع، سفارش و مبلغ: رده‌ی بالاتر، بعد «با سفارش» بر «بی‌سفارش»، بعد سفارش زودتر
        $better = [$rank, $orderId !== null ? 1 : 0] <=> [$existingRank, $existing->order_id !== null ? 1 : 0];
        if ($better === 0 && $orderId !== null && $orderId !== $existing->order_id) {
            $better = $this->earlierOrder($orderId, (int) $existing->order_id);
        }
        if ($better > 0) {
            $existing->fill(['source' => $source, 'order_id' => $orderId, 'amount_paid' => $amount]);
        }

        // تاریخ شروع: زودترین تاریخ از میان ادعاهای واقعی (خرید یا رایگان)؛ تاریخ ردیف دستی فقط وقتی
        // چیز دیگری نیست، چون گاهی تاریخ ورود دسته‌جمعی است، نه خرید
        if ($startedAt !== null) {
            $tier = $rank >= 2 ? 1 : 0;
            $existingTier = $existingRank >= 2 ? 1 : 0;
            if ($existing->started_at === null || $tier > $existingTier || ($tier === $existingTier && $startedAt->lt($existing->started_at))) {
                $existing->started_at = $startedAt;
            }
        }
        if ($existing->expires_at !== null) {
            $existing->expires_at = $expiresAt === null ? null : $existing->expires_at->max($expiresAt);
        }
        if ($existing->legacy_sale_id === null && $saleId !== null) {
            $existing->legacy_sale_id = $saleId;
        }

        $dirty = $existing->isDirty();
        if ($dirty) {
            $existing->save();
        }
        $this->report->add($this->section, $dirty ? 'با مبدأ دیگر یکی شد' : 'بدون تغییر');

        return $existing;
    }

    /**
     * پیشرفت ثبت‌نام از جلسه‌های تمام‌شده‌ای که از قبل وارد شده‌اند، تا ترتیب بخش‌ها مهم نباشد.
     * تاریخ پایان دوره تاریخ آخرین جلسه‌ی منتشرشده است، نه لحظه‌ی ورود؛ جلسه‌ی پیش‌نویس (مثلاً
     * لینک «#» در Rocket) در درصد حساب نمی‌شود، پس تاریخ و «آخرین جلسه» هم از آن نمی‌آید.
     *
     * @param  int  $userId
     * @param  int  $courseId
     * @return void
     */
    public static function syncProgress(int $userId, int $courseId): void
    {
        /** @var LessonProgress|null $last */
        $last = LessonProgress::query()->where('user_id', $userId)->where('course_id', $courseId)
            ->whereIn('lesson_id', CourseLesson::query()->where('course_id', $courseId)->published()->select('id'))
            ->whereNotNull('completed_at')->orderByDesc('completed_at')->orderByDesc('id')->first();
        if ($last === null) {
            return;
        }

        $enrollment = app(ProgressService::class)->recalculate($userId, $courseId, (int) $last->lesson_id);
        if ($enrollment !== null && $enrollment->progress_percent === 100 && $enrollment->wasChanged('completed_at')) {
            $enrollment->forceFill(['completed_at' => $last->completed_at])->save();
        }
    }

    /**
     * سفارش ادعا از سفارش فعلی ثبت‌نام زودتر است؟ (تاریخ ثبت، بعد شماره‌ی سفارش، تا نتیجه به ترتیب
     * اجرا بستگی نداشته باشد)
     *
     * @param  int  $claimOrderId
     * @param  int  $existingOrderId
     * @return int  ۱ اگر سفارش ادعا زودتر است، وگرنه ۰
     */
    private function earlierOrder(int $claimOrderId, int $existingOrderId): int
    {
        $orders = Order::query()->whereKey([$claimOrderId, $existingOrderId])->get(['id', 'order_number', 'created_at'])->keyBy('id');
        $claim = $orders->get($claimOrderId);
        $existing = $orders->get($existingOrderId);
        if ($claim === null || $existing === null) {
            return $existing === null && $claim !== null ? 1 : 0;
        }

        return [$claim->created_at?->getTimestamp() ?? PHP_INT_MAX, $claim->order_number]
            < [$existing->created_at?->getTimestamp() ?? PHP_INT_MAX, $existing->order_number] ? 1 : 0;
    }

    /**
     * رده‌ی یک منبع: خرید پولی ۳، خرید صفر یا رایگان ۲، دستی و مهاجرت ۱.
     *
     * @param  string  $source
     * @param  int  $amount
     * @return int
     */
    public static function rank(string $source, int $amount): int
    {
        return match ($source) {
            CourseEnrollment::SOURCE_PURCHASE => $amount > 0 ? 3 : 2,
            CourseEnrollment::SOURCE_FREE     => 2,
            default                           => 1,
        };
    }

    /**
     * شناسه‌ی فروش قدیمی اگر هنوز به ردیف دیگری نخورده (ستون یکتاست).
     *
     * @param  int|null  $saleId
     * @param  int|null  $ownId  ثبت‌نامی که همین ادعا به آن می‌رسد
     * @return int|null
     */
    private function freeSaleId(?int $saleId, ?int $ownId): ?int
    {
        if ($saleId === null) {
            return null;
        }
        $taken = CourseEnrollment::query()->where('legacy_sale_id', $saleId)
            ->when($ownId !== null, fn ($q) => $q->whereKeyNot($ownId))->exists();
        if ($taken) {
            $this->report->add($this->section, 'فروش قدیمی از قبل به ثبت‌نام دیگری خورده');

            return null;
        }

        return $saleId;
    }
}
