<?php

namespace Modules\Aggregator\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Modules\Aggregator\Models\AggSite;

/**
 * GET /api/v1/aggregator/sites/{site_id}/import-status (internal/admin use)
 * پیشرفت import برای صفحه تایید ادمین — session auth (نه HMAC)، چون مصرف‌کننده مرورگر ادمین است نه TouchVers.
 */
class ImportStatusController extends Controller
{
    public function __invoke(string $siteId): JsonResponse
    {
        $site = AggSite::where('site_id', $siteId)->firstOrFail();

        $importedCount  = $site->rawProducts()->count();
        $sampleProducts = $site->rawProducts()
            ->latest()
            ->limit(10)
            ->get([
                'id',
                'external_product_id',
                'external_parent_id',
                'title',
                'price',
                'image_url',
                'is_variation',
                'sku',
            ]);

        return response()->json([
            'site_id'         => $site->site_id,
            'status'          => $site->status,
            'plugin_version'  => $site->plugin_version,
            'last_synced_at'  => $site->last_synced_at,
            'imported_count'  => $importedCount,
            'sample_products' => $sampleProducts,
        ]);
    }
}
