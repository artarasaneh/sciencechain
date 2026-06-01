<?php

namespace Modules\Shop\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Shop\Models\ReturnRequest;
use Modules\Shop\Services\ReturnService;

class ReturnRequestController extends Controller
{
    public function __construct(private readonly ReturnService $returnService) {}

    /** لیست درخواست‌های مرجوعی */
    public function index(Request $request): View
    {
        $query = ReturnRequest::with(['user', 'order', 'orderItem'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $returns = $query->paginate(25)->withQueryString();

        return view('shop::admin.returns.index', compact('returns'));
    }

    /** جزئیات درخواست */
    public function show(ReturnRequest $returnRequest): View
    {
        $returnRequest->loadMissing(['user', 'order', 'orderItem.product']);

        return view('shop::admin.returns.show', compact('returnRequest'));
    }

    /** تأیید درخواست */
    public function approve(Request $request, ReturnRequest $returnRequest): RedirectResponse
    {
        $this->returnService->approve($returnRequest, $request->admin_note);

        return back()->with('success', 'درخواست مرجوعی تأیید شد.');
    }

    /** رد درخواست */
    public function reject(Request $request, ReturnRequest $returnRequest): RedirectResponse
    {
        $request->validate(['admin_note' => ['required', 'string', 'max:500']]);

        $this->returnService->reject($returnRequest, $request->admin_note);

        return back()->with('success', 'درخواست رد شد.');
    }

    /** دریافت کالا */
    public function markReceived(ReturnRequest $returnRequest): RedirectResponse
    {
        $this->returnService->markReceived($returnRequest);

        return back()->with('success', 'وضعیت به «کالا دریافت شد» تغییر یافت.');
    }

    /** پردازش استرداد وجه */
    public function processRefund(Request $request, ReturnRequest $returnRequest): RedirectResponse
    {
        $data = $request->validate([
            'refund_amount' => ['required', 'integer', 'min:1'],
            'refund_method' => ['required', 'in:wallet,bank,original_method'],
        ]);

        try {
            $this->returnService->processRefund(
                $returnRequest,
                $data['refund_amount'],
                $data['refund_method'],
            );
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'استرداد وجه انجام شد.');
    }
}
