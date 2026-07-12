<?php

namespace Modules\Aggregator\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Modules\Aggregator\Jobs\CsvBulkImportJob;
use Modules\Aggregator\Models\AggCsvImportBatch;
use Modules\Aggregator\Models\AggSite;
use Modules\Aggregator\Models\AggSyncLog;
use Modules\Aggregator\Services\CsvImportService;
use RuntimeException;
use Throwable;

/**
 * فاز ۴، بخش ۲.C — آپلود CSV → preview (بدون نوشتن چیزی) → تأیید ادمین → commit
 * (سینک برای فایل‌های کوچک، صف برای فایل‌های بزرگ‌تر از آستانه).
 */
class CsvImportController extends Controller
{
    public function __construct(private readonly CsvImportService $csvImportService)
    {
    }

    public function create(): View
    {
        return view('aggregator::admin.csv-import.create', [
            'site'    => $this->primaryStore(),
            'columns' => CsvImportService::EXPECTED_COLUMNS,
        ]);
    }

    /** دانلود نمونه CSV با ستون‌های دقیق مورد انتظار */
    public function sample(): Response
    {
        $header = implode(',', CsvImportService::EXPECTED_COLUMNS);
        $example = implode(',', [
            'کفش ورزشی نمونه',
            'توضیح کوتاه محصول',
            '590000',
            '25',
            'instock',
            'https://example.com/image.jpg',
            '',
            'SKU-0001',
            '',
        ]);

        return response("{$header}\n{$example}\n", 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="sample-products.csv"',
        ]);
    }

    public function preview(Request $request): RedirectResponse
    {
        $site = $this->primaryStore();

        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        $file = $request->file('csv_file');
        $storedPath = $file->storeAs('aggregator/csv-imports', uniqid('csv_', true) . '.csv', 'local');

        try {
            $analysis = $this->csvImportService->analyze($site, Storage::disk('local')->path($storedPath));
        } catch (RuntimeException $e) {
            Storage::disk('local')->delete($storedPath);

            return back()->withErrors(['csv_file' => $e->getMessage()]);
        }

        $batch = AggCsvImportBatch::create([
            'agg_site_id'         => $site->id,
            'uploaded_by_user_id' => $request->user()->id,
            'original_filename'   => $file->getClientOriginalName(),
            'stored_path'         => $storedPath,
            'status'              => 'pending_preview',
            'total_rows'          => $analysis['total'],
            'valid_rows'          => $analysis['total'] - count($analysis['errors']),
            'invalid_rows'        => count($analysis['errors']),
            'errors_json'         => $analysis['errors'],
        ]);

        return redirect()->route('admin.aggregator.primary-store.csv-import.preview.show', $batch);
    }

    public function previewShow(AggCsvImportBatch $batch): View
    {
        $this->ensureBelongsToPrimaryStore($batch);
        abort_unless($batch->status === 'pending_preview', 404);

        $analysis = $this->csvImportService->analyze($batch->site, Storage::disk('local')->path($batch->stored_path));

        return view('aggregator::admin.csv-import.preview', [
            'batch'       => $batch,
            'createCount' => $analysis['create_count'],
            'updateCount' => $analysis['update_count'],
            'threshold'   => (int) config('aggregator.csv_import_row_threshold', 500),
        ]);
    }

    public function commit(AggCsvImportBatch $batch): RedirectResponse
    {
        $this->ensureBelongsToPrimaryStore($batch);
        abort_unless($batch->status === 'pending_preview', 404);

        $threshold = (int) config('aggregator.csv_import_row_threshold', 500);

        if ($batch->valid_rows > $threshold) {
            $batch->update(['status' => 'processing']);
            CsvBulkImportJob::dispatch($batch->id);

            return redirect()
                ->route('admin.aggregator.primary-store.csv-import.status', $batch)
                ->with('success', 'فایل بزرگ است — وارد کردن محصولات در پس‌زمینه (صف) انجام می‌شود.');
        }

        try {
            $this->csvImportService->commit($batch);
        } catch (Throwable $e) {
            $batch->forceFill(['status' => 'failed', 'failure_message' => $e->getMessage()])->save();

            AggSyncLog::record(
                siteId: $batch->agg_site_id,
                eventType: 'csv_bulk_import',
                status: 'failed',
                errorMessage: $e->getMessage(),
            );

            return redirect()
                ->route('admin.aggregator.primary-store.csv-import.status', $batch)
                ->with('error', 'وارد کردن محصولات با خطا مواجه شد.');
        }

        return redirect()
            ->route('admin.aggregator.primary-store.csv-import.status', $batch)
            ->with('success', 'محصولات با موفقیت وارد شدند.');
    }

    public function status(AggCsvImportBatch $batch): View
    {
        $this->ensureBelongsToPrimaryStore($batch);

        return view('aggregator::admin.csv-import.status', ['batch' => $batch]);
    }

    private function primaryStore(): AggSite
    {
        return AggSite::where('is_primary_store', true)->firstOrFail();
    }

    private function ensureBelongsToPrimaryStore(AggCsvImportBatch $batch): void
    {
        abort_unless($batch->agg_site_id === $this->primaryStore()->id, 404);
    }
}
