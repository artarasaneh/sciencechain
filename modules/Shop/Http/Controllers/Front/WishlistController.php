<?php

namespace Modules\Shop\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Shop\Models\Wishlist;
use Modules\Shop\Services\CartService;

class WishlistController extends Controller
{
    public function __construct(private readonly CartService $cartService) {}

    /** لیست علاقه‌مندی‌ها */
    public function index(): View
    {
        $items = Wishlist::where('user_id', auth()->id())
            ->with(['product.mainImage', 'variation'])
            ->orderByDesc('added_at')
            ->paginate(12);

        return view('shop::front.account.wishlist', compact('items'));
    }

    /** افزودن/حذف از علاقه‌مندی (toggle) */
    public function toggle(int $productId): JsonResponse|RedirectResponse
    {
        $userId = auth()->id();
        $exists = Wishlist::where('user_id', $userId)
            ->where('product_id', $productId)
            ->first();

        if ($exists) {
            $exists->delete();
            $inWishlist = false;
        } else {
            Wishlist::create([
                'user_id'    => $userId,
                'product_id' => $productId,
                'added_at'   => now(),
            ]);
            $inWishlist = true;
        }

        if (request()->expectsJson()) {
            return response()->json(['in_wishlist' => $inWishlist]);
        }

        return back()->with('success', $inWishlist ? 'به علاقه‌مندی‌ها اضافه شد.' : 'از علاقه‌مندی‌ها حذف شد.');
    }

    /** حذف از علاقه‌مندی */
    public function destroy(Wishlist $wishlist): RedirectResponse
    {
        abort_if($wishlist->user_id !== auth()->id(), 403);
        $wishlist->delete();

        return back()->with('success', 'از علاقه‌مندی‌ها حذف شد.');
    }

    /** انتقال به سبد خرید */
    public function moveToCart(Wishlist $wishlist): RedirectResponse
    {
        abort_if($wishlist->user_id !== auth()->id(), 403);

        try {
            $this->cartService->add(
                productId:   $wishlist->product_id,
                quantity:    1,
                variationId: $wishlist->variation_id,
            );

            $wishlist->delete();

            return redirect()->route('shop.cart.index')
                ->with('success', 'محصول به سبد خرید منتقل شد.');
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
