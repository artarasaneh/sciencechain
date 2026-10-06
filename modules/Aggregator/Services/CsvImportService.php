<?php

namespace Modules\Aggregator\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Modules\Aggregator\Models\AggCategory;
use Modules\Aggregator\Models\AggCsvImportBatch;
use Modules\Aggregator\Models\AggRawProduct;
use Modules\Aggregator\Models\AggSite;
use Modules\Aggregator\Models\AggSyncLog;
use RuntimeException;

/**
 * فاز ۴، بخش ۲.C — پارس/اعتبارسنجی CSV محصولات فروشگاه اصلی + اعمال نهایی.
 * کلید یکتای idempotency، طبق تصمیم ثبت‌شده در PROGRESS.md، ستون `sku` است
 * (نه external_product_id — که در فاز ۳ صرفاً یک شمارنده داخلی است، نه
 * شناسه‌ای که بشود در یک فایل CSV دوباره واردش کرد).
 *
 * commit همیشه از طریق ProductSyncService::apply() می‌نویسد — همان مسیر
 * upsert که sync API و CRUD دستی ادمین استفاده می‌کنند — تا محصولات
 * CSV هم دقیقاً از همان pipeline تطبیق (matching) عبور کنند.
 */
class CsvImportService
{
    /** @var list<string> */
    public const EXPECTED_COLUMNS = [
        'title', 'description', 'price', 'stock_quantity', 'stock_status', 'image_url', 'product_url', 'sku', 'category',
    ];

    /** @var list<string> */
    private const REQUIRED_COLUMNS = ['title', 'price', 'stock_status', 'sku'];

    public function __construct(private readonly ProductSyncService $productSyncService)
    {
    }

    /**
     * پارس + اعتبارسنجی بدون نوشتن چیزی — برای صفحه preview.
     *
     * @return array{total: int, errors: list<array{row: int, message: string}>, create_count: int, update_count: int}
     */
    public function analyze(AggSite $site, string $absolutePath): array
    {
        $rows = $this->readRows($absolutePath);

        $errors      = [];
        $createCount = 0;
        $updateCount = 0;

        $existingSkus = AggRawProduct::withTrashed()
            ->where('agg_site_id', $site->id)
            ->whereNotNull('sku')
            ->pluck('id', 'sku');

        [$categoriesById, $categoriesByName] = $this->categoryLookups();

        foreach ($rows as [$rowNumber, $data]) {
            $rowErrors = $this->validateRow($data, $categoriesById, $categoriesByName);

            if ($rowErrors !== []) {
                $errors[] = ['row' => $rowNumber, 'message' => implode('، ', $rowErrors)];

                continue;
            }

            if ($existingSkus->has($data['sku'])) {
                $updateCount++;
            } else {
                $createCount++;
            }
        }

        return [
            'total'        => count($rows),
            'errors'       => $errors,
            'create_count' => $createCount,
            'update_count' => $updateCount,
        ];
    }

    /**
     * اعمال واقعی — دوباره همان فایل preview را می‌خواند (تضمین این‌که فقط همان
     * ردیف‌هایی که ادمین در preview دید commit می‌شوند) و هر ردیف معتبر را
     * upsert می‌کند. ردیف‌های نامعتبر همچنان skip می‌شوند، نه این‌که کل فایل
     * fail کند.
     */
    public function commit(AggCsvImportBatch $batch): void
    {
        $site = $batch->site;
        $rows = $this->readRows(Storage::disk('local')->path($batch->stored_path));

        $nextExternalId = (int) (AggRawProduct::withTrashed()
            ->where('agg_site_id', $site->id)
            ->max('external_product_id') ?? 0) + 1;

        $createdCount = 0;
        $updatedCount = 0;
        $errors       = [];

        [$categoriesById, $categoriesByName] = $this->categoryLookups();

        foreach ($rows as [$rowNumber, $data]) {
            $rowErrors = $this->validateRow($data, $categoriesById, $categoriesByName);

            if ($rowErrors !== []) {
                $errors[] = ['row' => $rowNumber, 'message' => implode('، ', $rowErrors)];

                continue;
            }

            $existing = AggRawProduct::withTrashed()
                ->where('agg_site_id', $site->id)
                ->where('sku', $data['sku'])
                ->first();

            $externalProductId = $existing?->external_product_id ?? $nextExternalId;

            $row = $this->productSyncService->apply($site, [
                'external_product_id' => $externalProductId,
                'title'                => $data['title'],
                'description'          => $data['description'] !== '' ? $data['description'] : null,
                'price'                => $data['price'],
                'stock_quantity'       => $data['stock_quantity'] !== '' ? (int) $data['stock_quantity'] : null,
                'stock_status'         => $data['stock_status'],
                'sku'                  => $data['sku'],
                'image_url'            => $data['image_url'] !== '' ? $data['image_url'] : null,
                'product_url'          => $data['product_url'] !== '' ? $data['product_url'] : '',
                'action'               => 'upsert',
            ]);

            // اگر لینک صفحه محصول خالی گذاشته شده، بعد از تولید slug خودمرجع پر شود
            // (دقیقاً همان رفتار CRUD دستی ادمین — ManualProductController)
            if ($row && blank($row->product_url)) {
                $row->forceFill(['product_url' => url('/products/' . $row->slug)])->save();
            }

            // ستون category اختیاری است — فقط وقتی مقدار دارد دسته را ست/جایگزین کن؛
            // خالی یعنی «دست‌نخورده بماند»، نه «پاک شود» (سازگار با تخصیص دستی ادمین)
            if ($row && ! blank($data['category'] ?? null)) {
                $categoryId = $this->resolveCategoryId($data['category'], $categoriesById, $categoriesByName);
                $row->categories()->sync([$categoryId]);
            }

            if ($existing) {
                $updatedCount++;
            } else {
                $createdCount++;
                $nextExternalId++;
            }
        }

        $batch->forceFill([
            'status'        => 'completed',
            'created_count'  => $createdCount,
            'updated_count'  => $updatedCount,
            'skipped_count'  => count($errors),
            'errors_json'    => $errors,
        ])->save();

        AggSyncLog::record(
            siteId: $site->id,
            eventType: 'csv_bulk_import',
            status: 'success',
            payloadSizeBytes: count($rows),
        );

        Storage::disk('local')->delete($batch->stored_path);
    }

    /**
     * @return list<array{0: int, 1: array<string, string>}> [rowNumber, rowData][]
     */
    private function readRows(string $absolutePath): array
    {
        $handle = fopen($absolutePath, 'rb');

        if ($handle === false) {
            throw new RuntimeException('فایل CSV قابل خواندن نیست.');
        }

        $header = fgetcsv($handle);

        if ($header === false) {
            fclose($handle);

            return [];
        }

        $header = array_map(static fn ($h) => trim((string) $h), $header);
        $missing = array_diff(self::REQUIRED_COLUMNS, $header);

        if ($missing !== []) {
            fclose($handle);

            throw new RuntimeException('ستون‌های الزامی در فایل CSV یافت نشد: ' . implode('، ', $missing));
        }

        $rows      = [];
        $rowNumber = 1; // ردیف ۱ = هدر — شماره‌گذاری خطاها با همین منطق و مطابق آن‌چه در یک صفحه‌گسترده دیده می‌شود انجام می‌شود

        while (($line = fgetcsv($handle)) !== false) {
            $rowNumber++;

            if ($line === [null]) {
                continue; // خط خالی انتهای فایل
            }

            $data = [];

            foreach ($header as $i => $column) {
                $data[$column] = isset($line[$i]) ? trim((string) $line[$i]) : '';
            }

            $rows[] = [$rowNumber, $data];
        }

        fclose($handle);

        return $rows;
    }

    /**
     * @return array{0: Collection<int, string>, 1: Collection<string, int>}
     */
    private function categoryLookups(): array
    {
        $categories = AggCategory::all(['id', 'name']);

        return [
            $categories->pluck('name', 'id'),
            $categories->pluck('id', 'name'),
        ];
    }

    /**
     * @param Collection<int, string> $categoriesById
     * @param Collection<string, int> $categoriesByName
     */
    private function resolveCategoryId(string $value, Collection $categoriesById, Collection $categoriesByName): ?int
    {
        if (ctype_digit($value)) {
            return $categoriesById->has((int) $value) ? (int) $value : null;
        }

        return $categoriesByName->get($value);
    }

    /**
     * @param array<string, string> $data
     * @param Collection<int, string> $categoriesById
     * @param Collection<string, int> $categoriesByName
     * @return list<string>
     */
    private function validateRow(array $data, Collection $categoriesById, Collection $categoriesByName): array
    {
        $errors = [];

        if (blank($data['title'] ?? null)) {
            $errors[] = 'عنوان الزامی است';
        }

        if (blank($data['sku'] ?? null)) {
            $errors[] = 'sku (کلید یکتا برای import) الزامی است';
        }

        if (blank($data['price'] ?? null) || ! is_numeric($data['price'])) {
            $errors[] = 'price باید عددی باشد';
        }

        if (! in_array($data['stock_status'] ?? null, ['instock', 'outofstock'], true)) {
            $errors[] = 'stock_status باید instock یا outofstock باشد';
        }

        if (! blank($data['stock_quantity'] ?? null) && ! ctype_digit((string) $data['stock_quantity'])) {
            $errors[] = 'stock_quantity باید عدد صحیح باشد';
        }

        if (! blank($data['image_url'] ?? null) && filter_var($data['image_url'], FILTER_VALIDATE_URL) === false) {
            $errors[] = 'image_url معتبر نیست';
        }

        if (! blank($data['product_url'] ?? null) && filter_var($data['product_url'], FILTER_VALIDATE_URL) === false) {
            $errors[] = 'product_url معتبر نیست';
        }

        if (! blank($data['category'] ?? null) && $this->resolveCategoryId($data['category'], $categoriesById, $categoriesByName) === null) {
            $errors[] = "دسته‌بندی «{$data['category']}» پیدا نشد (نام دقیق یا id عددی وارد کنید)";
        }

        return $errors;
    }
}
