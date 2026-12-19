<?php

namespace Modules\BalePay\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\BalePay\Gateways\BaleGateway;
use Modules\Shop\Models\Payment;
use Modules\Shop\Support\Currency;

/**
 * صفحه‌ی «پرداخت با کیف پول بله».
 *
 * برخلاف درگاه‌های معمول، مشتری به درگاه بیرونی نمی‌رود: این صفحه لینک بازو و
 * یک کد ۶ رقمی می‌دهد و پرداخت داخل خودِ بله انجام می‌شود.
 */
class BalePayController extends Controller
{
    public function show(Request $request, string $payment_ref): View
    {
        abort_unless(module_active('shop'), 404);

        $payment = Payment::where('payment_ref', $payment_ref)
            ->where('gateway', 'bale')
            ->firstOrFail();

        // فقط صاحب سفارش (یا مهمانی که همین لحظه ساختش) این صفحه را می‌بیند
        abort_if($payment->user_id !== null && $payment->user_id !== $request->user()?->id, 404);

        return view('bale-pay::pay', [
            'payment'  => $payment,
            'deepLink' => BaleGateway::deepLink($payment),
            'code'     => BaleGateway::code($payment),
            'unit'     => Currency::label(),
        ]);
    }
}
