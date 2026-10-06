<?php

namespace Modules\Aggregator\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Modules\Aggregator\Models\AggSite;
use Modules\Aggregator\Models\AggSyncLog;
use Modules\Aggregator\Services\HmacSignatureService;
use Modules\Aggregator\Services\ProductSyncService;

/**
 * Pull اولیه کاتالوگ کامل فروشنده از TouchVers، صفحه‌به‌صفحه (پیش‌فرض ۵۰ تایی).
 * پس از handshake موفق روی صف اجرا می‌شود — هرگز synchronous در request handshake نیست.
 */
class BulkImportProductsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries;

    public function __construct(public readonly int $siteId)
    {
        $this->tries = (int) config('aggregator.bulk_import_max_tries', 3);
    }

    public function handle(HmacSignatureService $hmac, ProductSyncService $syncService): void
    {
        $site = AggSite::find($this->siteId);

        if (! $site) {
            return;
        }

        $secretKey = $hmac->decryptSecretKey($site->secret_key_hash);
        $perPage   = (int) config('aggregator.bulk_import_per_page', 50);
        $endpoint  = rtrim($site->site_url, '/') . '/wp-json/touchvers/v1/products';

        $page       = 1;
        $totalPages = 1;
        $imported   = 0;

        try {
            do {
                $query     = "page={$page}&per_page={$perPage}";
                $signature = $hmac->sign($query, $secretKey);

                $response = Http::withHeaders([
                    'X-Site-Id'    => $site->site_id,
                    'X-Signature'  => $signature,
                ])->get($endpoint, [
                    'page'     => $page,
                    'per_page' => $perPage,
                ]);

                $response->throw();

                $data       = $response->json();
                $products   = $data['products'] ?? [];
                $totalPages = (int) ($data['total_pages'] ?? 1);

                foreach ($products as $product) {
                    $syncService->apply($site, $product);
                    $imported++;
                }

                $page++;
            } while ($page <= $totalPages);

            AggSyncLog::record(
                siteId: $site->id,
                eventType: 'bulk_import',
                status: 'success',
                payloadSizeBytes: $imported,
            );
        } catch (\Throwable $e) {
            AggSyncLog::record(
                siteId: $site->id,
                eventType: 'bulk_import',
                status: 'failed',
                errorMessage: $e->getMessage(),
            );

            throw $e;
        }
    }
}
