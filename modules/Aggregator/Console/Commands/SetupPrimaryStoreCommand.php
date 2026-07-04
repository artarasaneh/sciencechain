<?php

namespace Modules\Aggregator\Console\Commands;

use Illuminate\Console\Command;
use Modules\Aggregator\Models\AggRawProduct;
use Modules\Aggregator\Models\AggSite;
use Modules\Aggregator\Services\AggregatorSiteService;

/**
 * فاز ۳، بخش ۲.C — «داده‌فیکس» یک‌باره برای حالت (a): /products از قبل توسط
 * همین ماژول Aggregator سرو می‌شود، پس محصولات موجود touchvitrin.com از قبل
 * ردیف‌های agg_raw_products هستند (یا خواهند بود) — نیازی به import مجدد
 * نیست، فقط باید:
 *   ۱) سایت «TouchVitrine» را به‌عنوان فروشگاه اصلی (manual, is_primary_store)
 *      بسازد (اگر از قبل نساخته)، و
 *   ۲) در صورت مشخص‌شدن --from-site، مالکیت (agg_site_id) محصولاتی که از
 *      قبل زیر یک سایت دیگر ثبت شده‌اند را به این سایت منتقل کند —
 *      بدون تغییر product_url/slug/title/description، چون همین حفظ URL
 *      دقیق همان چیزی است که این فاز صراحتاً می‌خواهد.
 *
 * محیط توسعه فعلی صفر ردیف agg_raw_products دارد (بررسی‌شده، بخش ۰ گزارش
 * حسابرسی)، پس معیار «کدام ردیف‌های موجود منطقاً متعلق به فروشگاه اصلی
 * هستند» را نمی‌توان بدون داده واقعی حدس زد — به‌جای فرضیه‌سازی، این دستور
 * صراحتاً و فقط از طریق --from-site (که ادمین با دید به داده واقعی روی
 * سرور تعیین می‌کند) منتقل می‌کند؛ بدون این گزینه هیچ ردیفی جابه‌جا نمی‌شود.
 */
class SetupPrimaryStoreCommand extends Command
{
    protected $signature = 'aggregator:setup-primary-store
                            {--name=TouchVitrine : نام سایت فروشگاه اصلی}
                            {--url= : آدرس سایت (پیش‌فرض: APP_URL)}
                            {--from-site= : شناسه (id) یک agg_sites موجود که محصولاتش باید به فروشگاه اصلی منتقل شوند}';

    protected $description = 'ساخت سایت «فروشگاه اصلی» (manual, is_primary_store) و انتقال مالکیت محصولات موجود در صورت نیاز — یک‌بار قابل اجرا، ایمن برای اجرای مجدد';

    public function handle(AggregatorSiteService $siteService): int
    {
        $primaryStore = AggSite::where('is_primary_store', true)->first();

        if ($primaryStore) {
            $this->info("سایت فروشگاه اصلی از قبل موجود است: «{$primaryStore->site_name}» (id={$primaryStore->id}) — دوباره ساخته نمی‌شود.");
        } else {
            $primaryStore = $siteService->createManualSite(
                siteName: (string) $this->option('name'),
                siteUrl: (string) ($this->option('url') ?: config('app.url')),
                isPrimaryStore: true,
            );
            $this->info("سایت فروشگاه اصلی ساخته شد: «{$primaryStore->site_name}» (id={$primaryStore->id}).");
        }

        $fromSiteId = $this->option('from-site');

        if (! $fromSiteId) {
            $this->line('گزینه --from-site داده نشده — هیچ محصولی منتقل نشد.');

            return self::SUCCESS;
        }

        $fromSite = AggSite::find($fromSiteId);

        if (! $fromSite) {
            $this->error("سایتی با id={$fromSiteId} پیدا نشد.");

            return self::FAILURE;
        }

        if ($fromSite->id === $primaryStore->id) {
            $this->error('سایت مبدأ نمی‌تواند همان سایت فروشگاه اصلی باشد.');

            return self::FAILURE;
        }

        $movedCount = AggRawProduct::where('agg_site_id', $fromSite->id)->count();

        AggRawProduct::where('agg_site_id', $fromSite->id)->update(['agg_site_id' => $primaryStore->id]);

        $this->info("{$movedCount} محصول از «{$fromSite->site_name}» (id={$fromSite->id}) به فروشگاه اصلی منتقل شد.");
        $this->comment('توجه: product_url/slug/title/description این محصولات دست‌نخورده باقی ماندند — فقط مالکیت (agg_site_id) تغییر کرد.');

        return self::SUCCESS;
    }
}
