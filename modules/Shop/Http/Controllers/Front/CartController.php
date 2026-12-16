<?php

namespace Modules\Shop\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Shop\Services\CartService;
use Modules\Shop\Services\CouponService;

class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly CouponService $couponService,
    ) {}

    /** @return View */
    public function index(): View
    {
        $cart    = $this->cartService->getCart();
        $summary = $this->cartService->summary();

        return view('shop::front.cart.index', compact('cart', 'summary'));
    }

    /**
     * افزودن محصول به سبد
     *
     * @return RedirectResponse|JsonResponse
     */
    public function add(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'product_id'   => ['required', 'exists:products,id'],
            'quantity'     => ['required', 'integer', 'min:1', 'max:100'],
            'variation_id' => ['nullable', 'exists:product_variations,id'],
        ]);

        try {
            $this->cartService->add(
                (int) $request->product_id,
                (int) $request->quantity,
                $request->integer('variation_id') ?: null,
            );

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'محصول به سبد اضافه شد.',
                    'count'   => $this->cartService->count(),
                ]);
            }

            return back()->with('success', 'محصول به سبد خرید اضافه شد.');

        } catch (\RuntimeException $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * به‌روزرسانی تعداد آیتم
     *
     * @return RedirectResponse|JsonResponse
     */
    public function update(Request $request, int $itemId): RedirectResponse|JsonResponse
    {
        $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:100']]);

        try {
            $this->cartService->updateQuantity($itemId, (int) $request->quantity);

            if ($request->wantsJson()) {
                $summary = $this->cartService->summary();
                return response()->json(['success' => true, 'summary' => $summary]);
            }
        } catch (\RuntimeException $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('shop.cart.index');
    }

    /**
     * حذف آیتم از سبد
     *
     * @return RedirectResponse|JsonResponse
     */
    public function remove(int $itemId): RedirectResponse|JsonResponse
    {
        $this->cartService->remove($itemId);

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'count'   => $this->cartService->count(),
                'summary' => $this->cartService->summary(),
            ]);
        }

        return back()->with('success', 'آیتم از سبد حذف شد.');
    }

    /**
     * خالی کردن سبد
     *
     * @return RedirectResponse
     */
    public function clear(): RedirectResponse
    {
        $this->cartService->clear();

        return redirect()->route('shop.cart.index')->with('success', 'سبد خرید خالی شد.');
    }

    /**
     * اعمال کد تخفیف
     *
     * @return RedirectResponse|JsonResponse
     */
    public function applyCoupon(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:50']]);

        try {
            $cart   = $this->cartService->getCart();
            $coupon = $this->couponService->validate($request->code, $cart);
            $cart->update(['coupon_id' => $coupon->id]);

            $message = match ($coupon->type) {
                'percent'      => "کد تخفیف اعمال شد — {$coupon->value}٪ تخفیف",
                'fixed'        => "کد تخفیف اعمال شد — " . \App\Support\Price::number($coupon->value) . " تومان تخفیف",
                'free_shipping' => 'ارسال رایگان اعمال شد.',
                default        => 'کد تخفیف اعمال شد.',
            };

            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'message' => $message, 'summary' => $this->cartService->summary()]);
            }

            return back()->with('success', $message);

        } catch (\RuntimeException $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * حذف کوپن
     *
     * @return RedirectResponse
     */
    public function removeCoupon(): RedirectResponse
    {
        $this->cartService->removeCoupon();

        return back()->with('success', 'کد تخفیف حذف شد.');
    }

    /**
     * API: اطلاعات سبد برای mini-cart در header
     *
     * @return JsonResponse
     */
    public function mini(): JsonResponse
    {
        $cart = $this->cartService->getCart();

        return response()->json([
            'count'    => $cart->totalQuantity(),
            'subtotal' => $cart->subtotal(),
            'items'    => $cart->items->take(3)->map(fn ($item) => [
                'id'        => $item->id,
                'title'     => $item->product->title,
                'image'     => $item->product->main_image_url,
                'quantity'  => $item->quantity,
                'price'     => $item->price,
                'line_total'=> $item->line_total,
            ]),
        ]);
    }
}
