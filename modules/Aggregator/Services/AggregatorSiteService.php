<?php

namespace Modules\Aggregator\Services;

use App\Models\User;
use Modules\Aggregator\Models\AggSite;

/**
 * ثبت سایت جدید و چرخش کلید مخفی — منطق مربوط به فروشنده (seller).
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
}
