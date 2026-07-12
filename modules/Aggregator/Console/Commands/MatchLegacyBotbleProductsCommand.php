<?php

namespace Modules\Aggregator\Console\Commands;

use Illuminate\Console\Command;
use Modules\Aggregator\Models\AggRawProduct;
use Modules\Aggregator\Models\AggSite;
use Modules\Aggregator\Services\MatchingService;

/**
 * فاز ۵، Safeguard 3 — این دستور جدا و مستقل است و باید فقط روی production
 * اجرا شود، بعد از این‌که site owner فایل SQL خروجی (aggregator:export-legacy-botble-sql)
 * را با موفقیت از طریق phpMyAdmin وارد کرد. هرگز بخشی از import محلی نیست
 * چون محیط محلی دید واقعی به داده‌های فروشندگان دیگر روی production ندارد —
 * پایپ‌لاین تطبیق (MatchingService::processNewProduct) فقط می‌تواند با دید
 * کامل به داده‌های production درست کار کند.
 *
 * فقط ردیف‌های همین سایت (فروشگاه اصلی) که هنوز canonical_product_id ندارند
 * پردازش می‌شوند — safe برای اجرای مکرر (idempotent؛ ردیف‌های قبلاً
 * پردازش‌شده چون canonical_product_id دارند، دوباره لمس نمی‌شوند).
 */
class MatchLegacyBotbleProductsCommand extends Command
{
    protected $signature = 'aggregator:match-legacy-botble-products';

    protected $description = 'اجرای پایپ‌لاین تطبیق (فاز ۲) روی ردیف‌های هنوز-تطبیق‌نشده‌ی فروشگاه اصلی — فقط روی production، بعد از وارد کردن SQL خروجی فاز ۵';

    public function handle(MatchingService $matchingService): int
    {
        $site = AggSite::where('is_primary_store', true)->first();

        if (! $site) {
            $this->error('سایت فروشگاه اصلی پیدا نشد.');

            return self::FAILURE;
        }

        $unmatched = AggRawProduct::where('agg_site_id', $site->id)
            ->whereNull('canonical_product_id')
            ->get();

        if ($unmatched->isEmpty()) {
            $this->info('هیچ ردیف تطبیق‌نشده‌ای برای فروشگاه اصلی پیدا نشد.');

            return self::SUCCESS;
        }

        $this->info("{$unmatched->count()} ردیف تطبیق‌نشده پیدا شد — در حال پردازش...");

        $becameCanonical = 0;
        $leftUnlinked    = 0;

        foreach ($unmatched as $product) {
            $matchingService->processNewProduct($product);

            $product->refresh();

            if ($product->canonical_product_id !== null) {
                $becameCanonical++;
            } else {
                $leftUnlinked++;
            }
        }

        $this->table(['نتیجه', 'تعداد'], [
            ['canonical جدید ساخته شد (first-mover)', $becameCanonical],
            ['بدون لینک ماند (پیشنهاد تطبیق بالای آستانه موجود است)', $leftUnlinked],
        ]);

        return self::SUCCESS;
    }
}
