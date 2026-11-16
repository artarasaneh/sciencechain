<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use App\Support\SpamGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    /**
     * ثبت ایمیل در خبرنامه — فقط جمع‌آوری ایمیل، بدون ارسال ایمیل خوش‌آمدگویی
     */
    public function subscribe(Request $request): JsonResponse
    {
        // ضد اسپم: ربات‌های جمع‌کننده‌ی ایمیل هدف رایج این فرم‌اند.
        // پاسخ عمداً شبیه موفقیت است تا ربات نفهمد گرفته شده (و دوباره تلاش نکند).
        if (SpamGuard::tripped($request) || ! SpamGuard::captchaPassed($request)) {
            return response()->json(['success' => true, 'message' => 'با موفقیت در خبرنامه عضو شدید.']);
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ], [
            'email.required' => 'وارد کردن ایمیل الزامی است.',
            'email.email'    => 'ایمیل واردشده معتبر نیست.',
            'email.max'      => 'ایمیل واردشده خیلی طولانی است.',
        ]);

        $existing = NewsletterSubscriber::where('email', $validated['email'])->first();

        if ($existing) {
            return response()->json([
                'success' => true,
                'message' => 'شما قبلاً در خبرنامه عضو شده‌اید.',
            ]);
        }

        NewsletterSubscriber::create([
            'email'      => $validated['email'],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'با موفقیت در خبرنامه عضو شدید.',
        ]);
    }
}
