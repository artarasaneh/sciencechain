<?php

namespace Modules\Shop\Services;

use Modules\Shop\Models\Order;
use Modules\Shop\Models\OrderItem;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductReview;
use Modules\Shop\Models\ReviewVote;

class ReviewService
{
    /**
     * آیا کاربر می‌تواند برای این محصول نظر بدهد؟
     * فقط خریداران تأیید‌شده مجاز هستند
     */
    public function canReview(int $userId, int $productId): bool
    {
        // بررسی خرید قبلی
        $hasPurchased = OrderItem::whereHas('order', fn ($q) =>
            $q->where('user_id', $userId)
              ->whereIn('status', [Order::STATUS_DELIVERED, Order::STATUS_COMPLETED])
        )->where('product_id', $productId)->exists();

        if (! $hasPurchased) {
            return false;
        }

        // بررسی نظر تکراری
        return ! ProductReview::where('user_id', $userId)
            ->where('product_id', $productId)
            ->exists();
    }

    /**
     * ثبت نظر جدید
     *
     * @param array{rating:int, title?:string, body:string, pros?:array, cons?:array} $data
     * @throws \RuntimeException
     */
    public function create(int $userId, int $productId, array $data): ProductReview
    {
        if (! $this->canReview($userId, $productId)) {
            throw new \RuntimeException(
                'شما قبلاً برای این محصول نظر ثبت کرده‌اید یا آن را خریداری نکرده‌اید.'
            );
        }

        // پیدا کردن سفارش مرتبط
        $orderId = OrderItem::whereHas('order', fn ($q) =>
            $q->where('user_id', $userId)
              ->whereIn('status', [Order::STATUS_DELIVERED, Order::STATUS_COMPLETED])
        )->where('product_id', $productId)
         ->orderByDesc('id')
         ->value('order_id');

        return ProductReview::create([
            'product_id'           => $productId,
            'user_id'              => $userId,
            'order_id'             => $orderId,
            'rating'               => $data['rating'],
            'title'                => $data['title'] ?? null,
            'body'                 => $data['body'],
            'pros'                 => $data['pros'] ?? null,
            'cons'                 => $data['cons'] ?? null,
            'status'               => ProductReview::STATUS_PENDING,
            'is_verified_purchase' => true,
        ]);
    }

    /**
     * تأیید نظر توسط ادمین
     */
    public function approve(ProductReview $review): void
    {
        $review->update(['status' => ProductReview::STATUS_APPROVED]);
        $this->updateProductRating($review->product_id);
    }

    /**
     * رد نظر توسط ادمین
     */
    public function reject(ProductReview $review): void
    {
        $review->update(['status' => ProductReview::STATUS_REJECTED]);
    }

    /**
     * ثبت رأی مفید/غیرمفید
     */
    public function vote(int $reviewId, int $userId, string $vote): void
    {
        ReviewVote::updateOrCreate(
            ['review_id' => $reviewId, 'user_id' => $userId],
            ['vote' => $vote],
        );

        $helpful = ReviewVote::where('review_id', $reviewId)
            ->where('vote', 'helpful')
            ->count();

        ProductReview::where('id', $reviewId)->update(['helpful_count' => $helpful]);
    }

    /**
     * به‌روزرسانی میانگین امتیاز محصول (در ProductMeta)
     */
    private function updateProductRating(int $productId): void
    {
        $avg = ProductReview::where('product_id', $productId)
            ->approved()
            ->avg('rating');

        $count = ProductReview::where('product_id', $productId)
            ->approved()
            ->count();

        // ذخیره در product_metas اگر وجود داشت
        \Modules\Shop\Models\ProductMeta::updateOrCreate(
            ['product_id' => $productId],
            ['rating_avg' => round((float) $avg, 1), 'review_count' => $count],
        );
    }
}
