<?php

namespace Modules\BalePay\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Modules\BalePay\Services\BaleUpdateHandler;
use Throwable;

/**
 * وب‌هوک بازوی بله: `POST /webhooks/bale/{secret}`.
 *
 * رازِ مسیر با `hash_equals` سنجیده می‌شود (نه `===`) تا به حمله‌ی زمانی حساس
 * نباشد، و در صورت عدم تطابق **۴۰۴** برمی‌گردد نه ۴۰۳ — وجودِ وب‌هوک هم نباید
 * از روی کد پاسخ قابل حدس باشد.
 */
class BaleWebhookController extends Controller
{
    /**
     * آپدیت هم‌زمان پردازش می‌شود، چون `pre_checkout_query` باید ظرف ۱۰ ثانیه
     * پاسخ بگیرد و صف این تضمین را نمی‌دهد.
     */
    public function __invoke(Request $request, string $secret, BaleUpdateHandler $handler): JsonResponse
    {
        $expected = (string) config('bale-pay.webhook_secret');
        abort_unless($expected !== '' && hash_equals($expected, $secret), 404);

        try {
            $handler->handle($request->json()->all());
        } catch (Throwable $e) {
            // ۲۰۰ برمی‌گردانیم تا بله آپدیت را بی‌پایان تکرار نکند؛ خطا در لاگ می‌ماند
            Log::error('بله: پردازش آپدیت ناموفق', ['error' => $e->getMessage()]);
        }

        return response()->json(['ok' => true]);
    }
}
