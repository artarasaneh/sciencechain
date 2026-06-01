<?php

namespace Modules\Shop\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Shop\Models\OrderItem;
use Modules\Shop\Models\ReturnRequest;
use Modules\Shop\Services\ReturnService;

class ReturnRequestController extends Controller
{
    public function __construct(private readonly ReturnService $returnService) {}

    /** لیست درخواست‌های مرجوعی */
    public function index(): View
    {
        $returns = ReturnRequest::where('user_id', auth()->id())
            ->with(['order', 'orderItem'])
            ->latest()
            ->paginate(10);

        return view('shop::front.account.returns.index', compact('returns'));
    }

    /** فرم ثبت درخواست مرجوعی */
    public function create(Request $request): View
    {
        $item = OrderItem::with(['order', 'product'])
            ->findOrFail($request->order_item_id);

        abort_if($item->order->user_id !== auth()->id(), 403);

        return view('shop::front.account.returns.create', compact('item'));
    }

    /** ذخیره درخواست */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'order_item_id' => ['required', 'exists:order_items,id'],
            'reason'        => ['required', 'in:defective,wrong_item,not_as_described,changed_mind,other'],
            'description'   => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->returnService->create(auth()->id(), $data['order_item_id'], $data);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('shop.account.returns')
            ->with('success', 'درخواست مرجوعی ثبت شد. پس از بررسی با شما تماس گرفته می‌شود.');
    }

    /** جزئیات درخواست */
    public function show(ReturnRequest $returnRequest): View
    {
        abort_if($returnRequest->user_id !== auth()->id(), 403);
        $returnRequest->loadMissing(['order', 'orderItem.product']);

        return view('shop::front.account.returns.show', compact('returnRequest'));
    }
}
