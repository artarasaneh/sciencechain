<?php

namespace Modules\Shop\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Modules\Shop\Models\Payment;
use Modules\Shop\Payments\OfflineReceipts;
use Modules\Shop\Services\OfflinePaymentReviewService;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * پرداخت کارت‌به‌کارت در پنل ادمین (middleware گروه `admin`): دیدن فیش،
 * تأیید یا رد آن.
 */
class OfflinePaymentController extends Controller
{
    public function __construct(private readonly OfflinePaymentReviewService $review) {}

    /**
     * فیش واریز — از دیسک خصوصی و از طریق PHP پخش می‌شود؛ آدرس مستقیمی روی وب ندارد.
     */
    public function receipt(Payment $payment): StreamedResponse
    {
        $receipt = OfflineReceipts::locate($payment);
        abort_if($receipt === null, 404);

        $disk = Storage::disk($receipt['disk']);
        $ext  = pathinfo($receipt['path'], PATHINFO_EXTENSION);
        $name = 'receipt-' . $payment->payment_ref . ($ext !== '' ? '.' . $ext : '');

        // تصویر در مرورگر باز شود؛ هر چیز دیگر (PDF) دانلود. PDF با CSP
        // sandbox در Chrome اصلاً نمایش داده نمی‌شود، پس inline کردنش فایده ندارد.
        $isImage = str_starts_with((string) $disk->mimeType($receipt['path']), 'image/');

        return $disk->response($receipt['path'], $name, [
            'X-Content-Type-Options'  => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox",
            'Cache-Control'           => 'private, no-store',
            'Referrer-Policy'         => 'no-referrer',
        ], $isImage ? 'inline' : 'attachment');
    }

    public function approve(Request $request, Payment $payment): RedirectResponse
    {
        try {
            $this->review->approve($payment, $request->user()?->id);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'فیش تأیید شد؛ سفارش پرداخت‌شده و دانلود برای مشتری باز است.');
    }

    public function reject(Request $request, Payment $payment): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => 'دلیل رد فیش را بنویسید؛ برای مشتری ایمیل می‌شود.',
        ]);

        try {
            $this->review->reject($payment, $data['reason'], $request->user()?->id);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'فیش رد شد و سفارش لغو شد.');
    }
}
