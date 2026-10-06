<?php

namespace Modules\Aggregator\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Aggregator\Models\AggSite;
use RuntimeException;

/**
 * ثبت سایت جدید و چرخش کلید مخفی — منطق مربوط به فروشنده (seller) و
 * (فاز ۳) ساخت سایت‌های manual مدیریت‌شده توسط ادمین.
 */
class AggregatorSiteService
{
    public function __construct(private readonly HmacSignatureService $hmac)
    {
    }

    /**
     * ثبت سایت جدید برای یک کاربر. کلید مخفی خام فقط همین یک‌بار برگردانده
     * می‌شود و در دیتابیس هرگز به‌صورت plaintext ذخیره نمی‌گردد.
     *
     * @return array{site: AggSite, secret_key: string}
     */
    public function registerSite(User $user, string $siteName, string $siteUrl): array
    {
        $secretKey = $this->hmac->generateSecretKey();

        $site = AggSite::create([
            'user_id'         => $user->id,
            'site_name'       => $siteName,
            'site_url'        => $siteUrl,
            'site_id'         => $this->hmac->generateSiteId(),
            'secret_key_hash' => $this->hmac->encryptSecretKey($secretKey),
            'status'          => 'pending_connection',
        ]);

        return ['site' => $site, 'secret_key' => $secretKey];
    }

    /**
     * چرخش کلید مخفی — کلید قبلی بلافاصله از رده خارج می‌شود (بدون grace period).
     */
    public function regenerateSecretKey(AggSite $site): string
    {
        $secretKey = $this->hmac->generateSecretKey();

        $site->update([
            'secret_key_hash' => $this->hmac->encryptSecretKey($secretKey),
        ]);

        return $secretKey;
    }

    /**
     * ساخت یک سایت manual (بدون handshake/API، بدون کاربر فروشنده) — فاز ۳.
     * وضعیت مستقیماً active است چون هیچ صف تایید (approval queue) ای برای
     * این نوع سایت معنا ندارد؛ هیچ handshake ای وجود ندارد که نیاز به بررسی
     * ادمین قبل از فعال‌سازی داشته باشد.
     *
     * فقط دقیقاً یک سایت می‌تواند is_primary_store=true داشته باشد — این‌جا
     * به‌صورت صریح enforce می‌شود (نه صرفاً یک قرارداد)؛ اگر از قبل سایت
     * دیگری primary باشد، یک خطا پرتاب می‌شود تا ادمین ابتدا آن را غیرفعال کند.
     */
    public function createManualSite(string $siteName, string $siteUrl, bool $isPrimaryStore = false): AggSite
    {
        return DB::transaction(function () use ($siteName, $siteUrl, $isPrimaryStore) {
            if ($isPrimaryStore) {
                $existingPrimary = AggSite::where('is_primary_store', true)->lockForUpdate()->first();

                if ($existingPrimary) {
                    throw new RuntimeException(
                        "سایت «{$existingPrimary->site_name}» از قبل به‌عنوان فروشگاه اصلی ثبت شده است. "
                        . 'فقط یک سایت می‌تواند فروشگاه اصلی باشد — ابتدا آن را غیرفعال کنید.'
                    );
                }
            }

            return AggSite::create([
                'user_id'          => null,
                'site_name'        => $siteName,
                'site_url'         => $siteUrl,
                'site_id'          => null,
                'secret_key_hash'  => null,
                'connection_type'  => 'manual',
                'is_primary_store' => $isPrimaryStore,
                'status'           => 'active',
            ]);
        });
    }
}
