<?php

namespace Modules\Aggregator\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Aggregator\Contracts\ProductMatchingStrategy;
use Modules\Aggregator\Models\AggCanonicalProduct;
use Modules\Aggregator\Models\AggMergeRequest;
use Modules\Aggregator\Models\AggRawProduct;
use Modules\Aggregator\Models\AggSyncLog;

/**
 * منطق تطبیق محصول بین فروشندگان: first-mover خودکار، پیشنهاد تطبیق، و
 * گردش کار دو-تاییدی merge request (مالک canonical + ادمین).
 */
class MatchingService
{
    public function __construct(private readonly ProductMatchingStrategy $strategy)
    {
    }

    /**
     * برای یک raw product تازه‌ساخته‌شده (بدون canonical_product_id) صدا زده
     * می‌شود. اگر پیشنهاد بالای آستانه پیدا شود، محصول بدون لینک باقی می‌ماند
     * (فروشنده بعداً خودش تصمیم می‌گیرد)؛ در غیر این صورت خودش canonical
     * جدید می‌شود (first-mover).
     *
     * توجه: این تنها نقطه‌ی ساخت خودکار canonical product است، و فقط وقتی صدا
     * زده می‌شود که هیچ تطبیقی بالای آستانه پیدا نشده باشد — پس نمی‌شود همزمان
     * یک merge request در حال بررسی برای همین canonical (تازه‌ساز) وجود داشته
     * باشد؛ این عدم تداخل را در رفکتور بعدی حفظ کن.
     */
    public function processNewProduct(AggRawProduct $product): void
    {
        if ($product->canonical_product_id !== null) {
            return;
        }

        $threshold = (int) config('aggregator.matching_confidence_threshold', 60);
        $top       = $this->strategy->suggest($product)->first();

        if ($top && $top['confidence'] >= $threshold) {
            return;
        }

        $canonical = AggCanonicalProduct::create([
            'title'                    => $product->title,
            'representative_image_url' => $product->image_url,
            'created_by_agg_site_id'   => $product->agg_site_id,
        ]);

        $product->linkToCanonical($canonical->id);

        AggSyncLog::record($product->agg_site_id, 'canonical_created', 'success');
    }

    /**
     * پیشنهادهای تطبیق بالای آستانه برای نمایش در پنل فروشنده.
     *
     * @return Collection<int, array{canonical: AggCanonicalProduct, confidence: int}>
     */
    public function suggestionsFor(AggRawProduct $product): Collection
    {
        if ($product->canonical_product_id !== null) {
            return collect();
        }

        $threshold = (int) config('aggregator.matching_confidence_threshold', 60);

        return $this->strategy->suggest($product)
            ->filter(fn (array $s) => $s['confidence'] >= $threshold)
            ->values();
    }

    /** جستجوی دستی canonical product برای درخواست اتصال، صرف‌نظر از آستانه */
    public function search(string $query): Collection
    {
        return AggCanonicalProduct::where('title', 'like', '%' . $query . '%')
            ->orderBy('title')
            ->limit(20)
            ->get();
    }

    public function requestMerge(
        AggRawProduct $product,
        AggCanonicalProduct $canonical,
        User $requester,
        ?int $confidence = null,
    ): AggMergeRequest {
        $mergeRequest = AggMergeRequest::create([
            'agg_raw_product_id'       => $product->id,
            'agg_canonical_product_id' => $canonical->id,
            'requested_by_user_id'     => $requester->id,
            'confidence_score'         => $confidence,
            'status'                   => 'pending_owner_approval',
        ]);

        AggSyncLog::record($product->agg_site_id, 'merge_requested', 'success');

        return $mergeRequest;
    }

    public function ownerApprove(AggMergeRequest $mergeRequest, User $owner): void
    {
        $mergeRequest->update([
            'status'                   => 'pending_admin_approval',
            'owner_decided_at'         => now(),
            'owner_decided_by_user_id' => $owner->id,
        ]);

        AggSyncLog::record($mergeRequest->rawProduct->agg_site_id, 'merge_owner_approved', 'success');
    }

    public function ownerReject(AggMergeRequest $mergeRequest, User $owner): void
    {
        $mergeRequest->update([
            'status'                   => 'rejected',
            'owner_decided_at'         => now(),
            'owner_decided_by_user_id' => $owner->id,
        ]);

        AggSyncLog::record($mergeRequest->rawProduct->agg_site_id, 'merge_owner_rejected', 'success');
    }

    public function adminApprove(AggMergeRequest $mergeRequest, User $admin): void
    {
        DB::transaction(function () use ($mergeRequest, $admin) {
            $mergeRequest->rawProduct->linkToCanonical($mergeRequest->agg_canonical_product_id);

            $mergeRequest->update([
                'status'                   => 'approved',
                'admin_decided_at'         => now(),
                'admin_decided_by_user_id' => $admin->id,
            ]);
        });

        AggSyncLog::record($mergeRequest->rawProduct->agg_site_id, 'merge_admin_approved', 'success');
    }

    public function adminReject(AggMergeRequest $mergeRequest, User $admin, string $reason): void
    {
        $mergeRequest->update([
            'status'                   => 'rejected',
            'admin_decided_at'         => now(),
            'admin_decided_by_user_id' => $admin->id,
            'rejection_reason'         => $reason,
        ]);

        AggSyncLog::record($mergeRequest->rawProduct->agg_site_id, 'merge_admin_rejected', 'success');
    }

    /** لغو یک اتصال تایید‌شده — canonical product خودش حذف نمی‌شود */
    public function unlink(AggMergeRequest $mergeRequest): void
    {
        $mergeRequest->rawProduct->unlinkCanonical();

        AggSyncLog::record($mergeRequest->rawProduct->agg_site_id, 'merge_unlinked', 'success');
    }
}
