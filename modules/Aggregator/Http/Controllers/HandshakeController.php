<?php

namespace Modules\Aggregator\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Aggregator\Jobs\BulkImportProductsJob;
use Modules\Aggregator\Models\AggSite;
use Modules\Aggregator\Models\AggSyncLog;

/**
 * POST /api/v1/aggregator/handshake
 * فقط یک‌بار توسط TouchVers فراخوانی می‌شود تا نصب و پیکربندی پلاگین تایید شود.
 * تایید امضا قبلاً توسط middleware انجام شده — site_id معتبر در $request->agg_site است.
 */
class HandshakeController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        /** @var AggSite $site */
        $site = $request->attributes->get('agg_site');

        $request->validate([
            'site_url'   => 'required|url',
            'wc_version' => 'nullable|string|max:50',
            'wp_version' => 'nullable|string|max:50',
        ]);

        $site->update(['status' => 'connected_pending_review']);

        AggSyncLog::record(
            siteId: $site->id,
            eventType: 'handshake',
            status: 'success',
            payloadSizeBytes: strlen((string) $request->getContent()),
        );

        BulkImportProductsJob::dispatch($site->id);

        return response()->json([
            'message' => 'handshake confirmed',
            'status'  => $site->status,
        ]);
    }
}
