<?php

namespace Modules\Shop\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Shop\Models\OrderItem;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductReview;
use Modules\Shop\Services\ReviewService;

class ReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviewService) {}

    /** نظرات کاربر + لیست محصولاتی که می‌تواند نظر بدهد */
    public function index(): View
    {
        $userId = auth()->id();

        $myReviews = ProductReview::where('user_id', $userId)
            ->with('product')
            ->latest()
            ->paginate(10);

        // محصولاتی که خریده اما نظر نداده
        $pendingItems = OrderItem::whereHas('order', fn ($q) =>
            $q->where('user_id', $userId)
              ->whereIn('status', ['delivered', 'completed'])
        )->whereDoesntHave('product', fn ($q) =>
            $q->whereHas('reviews', fn ($r) =>
                $r->where('user_id', $userId)
            )
        )->with('product.mainImage')
         ->get()
         ->unique('product_id')
         ->take(10);

        return view('shop::front.account.reviews', compact('myReviews', 'pendingItems'));
    }

    /** فرم ثبت نظر برای یک محصول */
    public function create(Product $product): View|RedirectResponse
    {
        if (! $this->reviewService->canReview(auth()->id(), $product->id)) {
            return back()->with('error', 'امکان ثبت نظر برای این محصول وجود ندارد.');
        }

        return view('shop::front.account.review-create', compact('product'));
    }

    /** ذخیره نظر */
    public function store(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title'  => ['nullable', 'string', 'max:150'],
            'body'   => ['required', 'string', 'min:10', 'max:2000'],
            'pros'   => ['nullable', 'array', 'max:5'],
            'pros.*' => ['string', 'max:100'],
            'cons'   => ['nullable', 'array', 'max:5'],
            'cons.*' => ['string', 'max:100'],
        ]);

        try {
            $this->reviewService->create(auth()->id(), $product->id, $data);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('shop.account.reviews')
            ->with('success', 'نظر شما ثبت شد و پس از تأیید نمایش داده می‌شود.');
    }

    /** رأی مفید/غیرمفید */
    public function vote(Request $request, ProductReview $review): JsonResponse
    {
        $request->validate(['vote' => ['required', 'in:helpful,not_helpful']]);

        $this->reviewService->vote($review->id, auth()->id(), $request->vote);

        return response()->json(['helpful_count' => $review->fresh()->helpful_count]);
    }
}
