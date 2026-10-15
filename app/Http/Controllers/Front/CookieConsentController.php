<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\CookieConsentLog;
use App\Support\CookieConsent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * ثبت ناشناس انتخاب رضایت کوکی بازدیدکننده (App\Support\CookieConsent).
 */
class CookieConsentController extends Controller
{
    /**
     * ذخیره‌ی یک انتخاب (پذیرش همه / رد همه / انتخاب دسته‌ها).
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'consent_id' => ['required', 'string', 'regex:/^[A-Za-z0-9-]{8,64}$/'],
            'categories' => ['present', 'array', 'max:' . count(CookieConsent::CATEGORIES)],
            'categories.*' => ['string', Rule::in(CookieConsent::CATEGORIES)],
            'action' => ['required', Rule::in(['accept', 'reject', 'save'])],
        ]);

        CookieConsentLog::create([
            'consent_id' => $data['consent_id'],
            'categories' => array_values(array_unique($data['categories'])),
            'action' => $data['action'],
            'version' => (int) \App\Models\Setting::get('bootstrap_theme_cookie_version', 1),
            // IP خام ذخیره نمی‌شود — فقط hash با کلید برنامه (برای تشخیص تکرار، نه شناسایی)
            'ip_hash' => $request->ip() ? hash_hmac('sha256', (string) $request->ip(), (string) config('app.key')) : null,
        ]);

        // پاک‌سازی تصادفی ردیف‌های منقضی (این پروژه scheduler ندارد؛ مثل قرعه‌ی پاک‌سازی سشن لاراول)
        if (random_int(1, 50) === 1) {
            CookieConsentLog::where('created_at', '<', now()->subDays(CookieConsent::days()))->delete();
        }

        return response()->json(['success' => true]);
    }
}
