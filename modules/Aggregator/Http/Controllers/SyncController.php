<?php

namespace Modules\Aggregator\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Aggregator\Models\AggSite;
use Modules\Aggregator\Models\AggSyncLog;
use Modules\Aggregator\Services\ProductSyncService;

/**
 * POST /api/v1/aggregator/sync/products
 * درگاه push افزایشی — TouchVers هر بار که محصول/تنوع/قیمت/موجودی تغییر کند
 * این endpoint را فراخوانی می‌کند (می‌تواند چند تغییر را در یک درخواست batch کند).
 */
class SyncController extends Controller
{
    public function __construct(private readonly ProductSyncService $syncService)
    {
    }

    public function __invoke(Request $request): JsonResponse
    {
        /** @var AggSite $site */
        $site = $request->attributes->get('agg_site');

        $products = $request->json()->all();
        $rawSize  = strlen((string) $request->getContent());

        if (! is_array($products) || array_is_list($products) === false || $products === []) {
            $this->logFailure($site->id, $rawSize, 'body must be a non-empty JSON array of product objects');

            return response()->json(['message' => 'body must be a non-empty JSON array of product objects'], 422);
        }

        foreach ($products as $product) {
            if (! is_array($product) || ! isset($product['external_product_id'])) {
                $this->logFailure($site->id, $rawSize, 'each product requires external_product_id');

                return response()->json(['message' => 'each product requires external_product_id'], 422);
            }

            $action = $product['action'] ?? 'upsert';

            if (! in_array($action, ['upsert', 'delete'], true)) {
                $this->logFailure($site->id, $rawSize, 'action must be upsert or delete');

                return response()->json(['message' => 'action must be upsert or delete'], 422);
            }

            if ($action === 'upsert' && ! isset($product['title'], $product['price'], $product['stock_status'], $product['product_url'])) {
                $this->logFailure($site->id, $rawSize, 'upsert requires title, price, stock_status, product_url');

                return response()->json(['message' => 'upsert requires title, price, stock_status, product_url'], 422);
            }
        }

        foreach ($products as $product) {
            $this->syncService->apply($site, $product);
        }

        $site->update(['last_synced_at' => now()]);

        AggSyncLog::record(
            siteId: $site->id,
            eventType: 'incremental_sync',
            status: 'success',
            payloadSizeBytes: $rawSize,
        );

        return response()->json(['message' => 'synced', 'count' => count($products)]);
    }

    private function logFailure(int $siteId, int $payloadSize, string $reason): void
    {
        AggSyncLog::record(
            siteId: $siteId,
            eventType: 'incremental_sync',
            status: 'failed',
            payloadSizeBytes: $payloadSize,
            errorMessage: $reason,
        );
    }
}
