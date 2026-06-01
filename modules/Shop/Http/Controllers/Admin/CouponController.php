<?php

namespace Modules\Shop\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Shop\Models\Coupon;

class CouponController extends Controller
{
    /** @return View */
    public function index(): View
    {
        $coupons = Coupon::latest()->paginate(20);

        return view('shop::admin.coupons.index', compact('coupons'));
    }

    /** @return View */
    public function create(): View
    {
        return view('shop::admin.coupons.create');
    }

    /** @return RedirectResponse */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        Coupon::create($data);

        return redirect()->route('admin.shop.coupons.index')
            ->with('success', 'کد تخفیف ایجاد شد.');
    }

    /** @return View */
    public function edit(Coupon $coupon): View
    {
        return view('shop::admin.coupons.edit', compact('coupon'));
    }

    /** @return RedirectResponse */
    public function update(Request $request, Coupon $coupon): RedirectResponse
    {
        $data = $this->validated($request, $coupon->id);

        $coupon->update($data);

        return redirect()->route('admin.shop.coupons.index')
            ->with('success', 'کد تخفیف به‌روز شد.');
    }

    /** @return RedirectResponse */
    public function destroy(Coupon $coupon): RedirectResponse
    {
        $coupon->delete();

        return redirect()->route('admin.shop.coupons.index')
            ->with('success', 'کد تخفیف حذف شد.');
    }

    /**
     * اعتبارسنجی مشترک store و update
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'code'                => ['required', 'string', 'max:50', "unique:coupons,code,{$ignoreId}"],
            'title'               => ['required', 'string', 'max:100'],
            'type'                => ['required', 'in:percent,fixed,free_shipping'],
            'value'               => ['required', 'integer', 'min:0'],
            'min_order_amount'    => ['nullable', 'integer', 'min:0'],
            'max_discount_amount' => ['nullable', 'integer', 'min:0'],
            'max_uses'            => ['nullable', 'integer', 'min:1'],
            'max_uses_per_user'   => ['nullable', 'integer', 'min:1'],
            'starts_at'           => ['nullable', 'date'],
            'expires_at'          => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active'           => ['boolean'],
        ]);

        $data['code']      = strtoupper($data['code']);
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
