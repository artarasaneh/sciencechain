<?php

namespace Modules\Aggregator\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Aggregator\Models\AggSite;
use Modules\Aggregator\Models\AggSyncLog;
use Modules\Aggregator\Services\HmacSignatureService;
use Symfony\Component\HttpFoundation\Response;

/**
 * تایید HMAC روی هر درخواست ورودی از TouchVers (handshake، bulk import pull، incremental push).
 * در صورت نامعتبر بودن site_id یا امضا، همیشه 401 عمومی برمی‌گرداند — بدون
 * فاش کردن این‌که کدام‌یک اشتباه بوده است.
 */
class VerifyAggregatorSignature
{
    public function __construct(private readonly HmacSignatureService $hmac)
    {
    }

    public function handle(Request $request, Closure $next, string $eventType): Response
    {
        $siteIdHeader  = $request->header('X-Site-Id');
        $signature     = $request->header('X-Signature');
        $pluginVersion = $request->header('X-Plugin-Version');
        $rawBody       = (string) $request->getContent();

        $site = $siteIdHeader ? AggSite::where('site_id', $siteIdHeader)->first() : null;

        if (! $this->isValid($site, $rawBody, $signature)) {
            AggSyncLog::record(
                siteId: $site?->id,
                eventType: $eventType,
                status: 'failed',
                payloadSizeBytes: strlen($rawBody),
                errorMessage: 'invalid site_id or signature',
            );

            return response()->json(['message' => 'Unauthorized'], 401);
        }

        if ($pluginVersion) {
            $site->update(['plugin_version' => $pluginVersion]);
        }

        $request->attributes->set('agg_site', $site);

        return $next($request);
    }

    private function isValid(?AggSite $site, string $rawBody, ?string $signature): bool
    {
        if (! $site) {
            return false;
        }

        // فاز ۳ — سایت‌های manual (فروشگاه اصلی، مدیریت‌شده توسط ادمین) هرگز
        // نباید از این مسیر عبور کنند؛ چون site_id/secret_key_hash برای این
        // سایت‌ها اصلاً وجود ندارد (nullable شده) این حالت عملاً غیرممکن است،
        // اما این بررسی صریح به‌عنوان دفاع در عمق نگه داشته می‌شود، نه صرفاً
        // اتکا به نبود credentials
        if ($site->connection_type === 'manual') {
            return false;
        }

        try {
            $rawSecret = $this->hmac->decryptSecretKey($site->secret_key_hash);
        } catch (\Throwable) {
            return false;
        }

        return $this->hmac->verify($rawBody, $signature, $rawSecret);
    }
}
