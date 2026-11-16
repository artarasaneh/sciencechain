<?php

namespace Modules\ArtMentor\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Support\SpamGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Modules\ArtMentor\Mail\FormSubmissionMail;

/**
 * کنترلر دریافت و ارسال فرم‌های builder
 */
class FormSubmitController extends Controller
{
    /**
     * دریافت POST فرم و ارسال به ایمیل تعریف‌شده در widget
     */
    public function submit(Request $request): JsonResponse
    {
        // ضد اسپم (۲۰۲۶-۱۱-۱۶): این مسیر کاملاً عمومی است و تا امروز هیچ محافظی
        // نداشت — در عمل بازترین فرم سایت. پاسخ عمداً شبیه موفقیت است تا ربات
        // نفهمد گرفته شده و دوباره تلاش نکند. (App\Support\SpamGuard)
        if (SpamGuard::tripped($request) || ! SpamGuard::captchaPassed($request)) {
            return response()->json([
                'success' => true,
                'message' => 'پیام شما با موفقیت ارسال شد.',
            ]);
        }

        // فیلدهای سیستمی را جدا کن
        $widgetId = $request->input('_widget_id', '');
        $toEmail  = $request->input('_to_email', '');
        $subject  = $request->input('_subject', 'پیام جدید از فرم تماس');

        // اگر ایمیل مقصد خالی بود، از تنظیمات .env استفاده کن
        if (empty($toEmail)) {
            $toEmail = config('mail.from.address', env('MAIL_FROM_ADDRESS', ''));
        }

        // اعتبارسنجی ساده: آدرس ایمیل باید معتبر باشد
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return response()->json([
                'success' => false,
                'message' => 'آدرس ایمیل دریافت‌کننده نامعتبر است.',
            ], 422);
        }

        // همه فیلدهای غیر سیستمی را جمع‌آوری کن
        $fields = collect($request->except([
            '_widget_id', '_to_email', '_subject', '_token',
            SpamGuard::HONEYPOT, SpamGuard::TIMESTAMP, 'captcha_id', 'captcha_answer',
        ]))
            ->filter(fn ($v) => $v !== null && $v !== '')
            ->toArray();

        if (empty($fields)) {
            return response()->json([
                'success' => false,
                'message' => 'فرم خالی است.',
            ], 422);
        }

        // ارسال ایمیل
        try {
            Mail::to($toEmail)->send(new FormSubmissionMail($subject, $fields));
        } catch (\Throwable $e) {
            \Log::error('FormSubmitController: ارسال ایمیل ناموفق — ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'خطا در ارسال ایمیل. لطفاً دوباره تلاش کنید.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'پیام شما با موفقیت ارسال شد.',
        ]);
    }
}
