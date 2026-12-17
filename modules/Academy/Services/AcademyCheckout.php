<?php

namespace Modules\Academy\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Academy\Models\AcademyOrder;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseEnrollment;
use Modules\Academy\Support\CoursePrice;
use Throwable;

class AcademyCheckout
{
    /** اطلاعات حساب برای پرداخت مستقیم به آکادمی. */
    public static function configured(): bool
    {
        return filled(config('academy-commerce.bank_card')) || filled(config('academy-commerce.bank_sheba'));
    }

    /** سفارش در انتظار کاربر را برای همان دوره نگه می‌دارد. */
    public function begin(User $user, Course $course): AcademyOrder
    {
        return DB::transaction(function () use ($user, $course): AcademyOrder {
            User::query()->lockForUpdate()->findOrFail($user->id);
            $course = Course::query()->lockForUpdate()->findOrFail($course->id);
            abort_unless(self::configured() && $course->isPublished() && $course->isPurchasable(), 404);

            return AcademyOrder::query()->where('user_id', $user->id)->where('course_id', $course->id)
                ->whereIn('status', ['pending', 'review'])->latest('id')->first()
                ?? AcademyOrder::query()->create([
                    'reference' => (string) Str::uuid(), 'course_id' => $course->id,
                    'user_id' => $user->id, 'amount' => $course->price,
                    'currency' => CoursePrice::currency(), 'status' => 'pending',
                ]);
        });
    }

    /** رسید در فضای خصوصی ذخیره می‌شود و وضعیت به انتظار بررسی می‌رود. */
    public function submit(AcademyOrder $order, UploadedFile $receipt): void
    {
        $path = $receipt->store('academy/receipts', 'local');
        abort_if(! $path, 500);
        try {
            DB::transaction(function () use ($order, $path): void {
                $locked = AcademyOrder::query()->lockForUpdate()->findOrFail($order->id);
                abort_unless($locked->status === 'pending', 409);
                $locked->update(['receipt' => $path, 'status' => 'review']);
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
    }

    /** ثبت پرداخت و دسترسی در یک تراکنش، با امکان تکرار درخواست تأیید. */
    public function approve(AcademyOrder $order, User $reviewer): void
    {
        DB::transaction(function () use ($order, $reviewer): void {
            $locked = AcademyOrder::query()->lockForUpdate()->findOrFail($order->id);
            if ($locked->status === 'paid') {
                return;
            }
            abort_unless($locked->status === 'review' && $locked->receipt && $locked->user_id, 409);

            app(EnrollmentService::class)->enroll($locked->user_id, $locked->course, CourseEnrollment::SOURCE_PURCHASE, [
                'academy_order_id' => $locked->id,
                'amount_paid' => $locked->amount,
            ]);
            $locked->update(['status' => 'paid', 'paid_at' => now(), 'reviewed_by' => $reviewer->id]);
        });
    }
}
