<?php

namespace Modules\Shop\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Shop\Models\ProductReview;
use Modules\Shop\Services\ReviewService;

class ReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviewService) {}

    /** لیست نظرات با فیلتر وضعیت */
    public function index(Request $request): View
    {
        $query = ProductReview::with(['product', 'user'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $reviews = $query->paginate(25)->withQueryString();

        return view('shop::admin.reviews.index', compact('reviews'));
    }

    /** جزئیات نظر */
    public function show(ProductReview $review): View
    {
        $review->loadMissing(['product', 'user', 'order']);

        return view('shop::admin.reviews.show', compact('review'));
    }

    /** تأیید نظر */
    public function approve(ProductReview $review): RedirectResponse
    {
        $this->reviewService->approve($review);

        return back()->with('success', 'نظر تأیید شد.');
    }

    /** رد نظر */
    public function reject(ProductReview $review): RedirectResponse
    {
        $this->reviewService->reject($review);

        return back()->with('success', 'نظر رد شد.');
    }

    /** حذف نظر */
    public function destroy(ProductReview $review): RedirectResponse
    {
        $review->delete();

        return redirect()->route('admin.shop.reviews.index')
            ->with('success', 'نظر حذف شد.');
    }
}
