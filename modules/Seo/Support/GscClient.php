<?php

namespace Modules\Seo\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * اتصال به Search Console API با «حساب سرویس» گوگل (ماژول سئو ‹ وضعیت ایندکس، ۲۰۲۶-۱۱-۱۵).
 *
 * چرا حساب سرویس و نه OAuth؟ روی هاست اشتراکی (بدون SSH، بدون دامنه‌ی تأییدشده‌ی consent screen) جریان OAuth
 * دردسر دارد و refresh token منقضی می‌شود. با حساب سرویس فقط یک فایل JSON آپلود می‌شود و همان ایمیل در
 * «سرچ کنسول ‹ تنظیمات ‹ کاربران و مجوزها» به‌عنوان کاربر اضافه می‌شود.
 *
 * بدون هیچ پکیج جدید: JWT با openssl امضا می‌شود (RS256) و درخواست‌ها با HTTP client خود لاراول می‌روند.
 *
 * ⚠️ این کلاس فقط **می‌خواند** (scope: webmasters.readonly). «درخواست ایندکس» عمداً اینجا نیست:
 * Indexing API گوگل رسماً فقط JobPosting و BroadcastEvent را می‌پذیرد و برای نوشته/برگه API رسمی وجود ندارد.
 */
class GscClient
{
    /** سقف روزانه‌ی URL Inspection برای هر property (محدودیت رسمی گوگل). */
    public const DAILY_QUOTA = 2000;

    /** کلید تنظیمات: JSON حساب سرویس (رمزگذاری‌شده). */
    private const KEY_CREDENTIALS = 'seo_gsc_credentials';

    /** کلید تنظیمات: شناسه‌ی property (مثل sc-domain:example.com یا https://example.com/). */
    private const KEY_SITE = 'seo_gsc_site_url';

    /**
     * ذخیره‌ی تنظیمات اتصال (JSON رمزگذاری می‌شود؛ خالی = پاک‌کردن اتصال).
     *
     * @param  string  $json
     * @param  string  $siteUrl
     * @return void
     */
    public static function saveCredentials(string $json, string $siteUrl): void
    {
        $json = trim($json);
        Setting::set(self::KEY_CREDENTIALS, $json === '' ? '' : Crypt::encryptString($json));
        Setting::set(self::KEY_SITE, trim($siteUrl));
        Cache::forget(self::tokenCacheKey());
    }

    /**
     * JSON حساب سرویس (رمزگشایی‌شده) یا null.
     *
     * @return ?array<string, mixed>
     */
    public static function credentials(): ?array
    {
        $raw = (string) Setting::get(self::KEY_CREDENTIALS, '');
        if ($raw === '') {
            return null;
        }
        try {
            $data = json_decode(Crypt::decryptString($raw), true);
        } catch (\Throwable) {
            return null; // APP_KEY عوض شده یا مقدار خراب است
        }

        return is_array($data) && isset($data['client_email'], $data['private_key']) ? $data : null;
    }

    /**
     * شناسه‌ی property در سرچ کنسول.
     */
    public static function siteUrl(): string
    {
        return (string) Setting::get(self::KEY_SITE, '');
    }

    /**
     * ایمیل حساب سرویس (برای نمایش در تنظیمات: همین را باید در سرچ کنسول اضافه کرد).
     */
    public static function serviceAccountEmail(): ?string
    {
        return self::credentials()['client_email'] ?? null;
    }

    /**
     * آیا اتصال کامل تنظیم شده است؟
     */
    public static function configured(): bool
    {
        return self::credentials() !== null && self::siteUrl() !== '';
    }

    /**
     * مصرف امروز از سهمیه‌ی روزانه.
     */
    public static function usedToday(): int
    {
        return (int) Cache::get(self::quotaCacheKey(), 0);
    }

    /**
     * باقی‌مانده‌ی سهمیه‌ی امروز.
     */
    public static function remainingToday(): int
    {
        return max(0, self::DAILY_QUOTA - self::usedToday());
    }

    /**
     * بررسی یک آدرس. خروجی نرمال‌شده؛ در خطا کلید «error» پر است.
     *
     * @param  string  $url
     * @return array<string, mixed>
     */
    public static function inspect(string $url): array
    {
        if (! self::configured()) {
            return ['error' => 'اتصال به سرچ کنسول تنظیم نشده است.'];
        }
        if (self::remainingToday() <= 0) {
            return ['error' => 'سهمیه‌ی روزانه‌ی سرچ کنسول (۲۰۰۰ آدرس) تمام شد؛ فردا ادامه دهید.'];
        }

        try {
            $token = self::accessToken();
        } catch (\Throwable $e) {
            return ['error' => 'خطای احراز هویت: ' . mb_substr($e->getMessage(), 0, 300)];
        }

        $response = Http::withToken($token)->timeout(30)->acceptJson()
            ->post('https://searchconsole.googleapis.com/v1/urlInspection/index:inspect', [
                'inspectionUrl' => $url,
                'siteUrl'       => self::siteUrl(),
                'languageCode'  => 'fa',
            ]);

        Cache::put(self::quotaCacheKey(), self::usedToday() + 1, now()->endOfDay());

        if (! $response->successful()) {
            $message = (string) ($response->json('error.message') ?? $response->body());
            if ($response->status() === 403) {
                $message = 'دسترسی رد شد (۴۰۳): ایمیل حساب سرویس را در «سرچ کنسول ‹ تنظیمات ‹ کاربران و مجوزها» اضافه کنید و مطمئن شوید شناسه‌ی property دقیقاً درست است. ' . $message;
            }

            return ['error' => mb_substr($message, 0, 500)];
        }

        return self::normalize((array) $response->json('inspectionResult.indexStatusResult', []));
    }

    /**
     * تبدیل پاسخ گوگل به ستون‌های جدول + تعیین دسته.
     *
     * @param  array<string, mixed>  $r
     * @return array<string, mixed>
     */
    public static function normalize(array $r): array
    {
        $coverage = (string) ($r['coverageState'] ?? '');
        $verdict  = (string) ($r['verdict'] ?? '');
        $indexing = (string) ($r['indexingState'] ?? '');

        return [
            'verdict'          => $verdict ?: null,
            'coverage_state'   => $coverage ?: null,
            'robots_state'     => ($r['robotsTxtState'] ?? null) ?: null,
            'indexing_state'   => $indexing ?: null,
            'page_fetch_state' => ($r['pageFetchState'] ?? null) ?: null,
            'google_canonical' => ($r['googleCanonical'] ?? null) ?: null,
            'user_canonical'   => ($r['userCanonical'] ?? null) ?: null,
            'last_crawl_at'    => ! empty($r['lastCrawlTime']) ? \Illuminate\Support\Carbon::parse($r['lastCrawlTime']) : null,
            'bucket'           => self::bucket($verdict, $coverage, $indexing),
            'error'            => null,
        ];
    }

    /**
     * دسته‌بندی وضعیت. ترتیب شرط‌ها مهم است: «نوایندکس» قبل از «ایندکس‌شده» چک می‌شود چون گوگل گاهی
     * برای صفحه‌ی نوایندکسِ هنوز حذف‌نشده verdict=PASS می‌دهد.
     *
     * @param  string  $verdict
     * @param  string  $coverage
     * @param  string  $indexing
     * @return string
     */
    public static function bucket(string $verdict, string $coverage, string $indexing): string
    {
        $c = mb_strtolower($coverage);

        return match (true) {
            $indexing !== '' && $indexing !== 'INDEXING_ALLOWED' => 'excluded',
            str_contains($c, 'noindex'), str_contains($c, 'robots')  => 'excluded',
            str_contains($c, 'discovered')                           => 'discovered_not_indexed',
            str_contains($c, 'crawled')                              => 'crawled_not_indexed',
            str_contains($c, 'duplicate'), str_contains($c, 'alternate'), str_contains($c, 'canonical') => 'duplicate',
            $verdict === 'PASS'                                      => 'indexed',
            str_contains($c, 'not found'), str_contains($c, '404'), str_contains($c, 'error') => 'error',
            $coverage === ''                                         => 'unknown',
            default                                                  => 'crawled_not_indexed',
        };
    }

    /**
     * توکن دسترسی (کش ۵۵ دقیقه‌ای — اعتبار واقعی ۶۰ دقیقه است).
     *
     * @return string
     */
    private static function accessToken(): string
    {
        return Cache::remember(self::tokenCacheKey(), now()->addMinutes(55), function () {
            $c = self::credentials();
            if ($c === null) {
                throw new \RuntimeException('فایل حساب سرویس خوانده نشد.');
            }

            $now = time();
            $jwt = self::signJwt([
                'iss'   => $c['client_email'],
                'scope' => 'https://www.googleapis.com/auth/webmasters.readonly',
                'aud'   => $c['token_uri'] ?? 'https://oauth2.googleapis.com/token',
                'iat'   => $now,
                'exp'   => $now + 3600,
            ], (string) $c['private_key']);

            $res = Http::asForm()->timeout(20)->post($c['token_uri'] ?? 'https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => $jwt,
            ]);

            $token = (string) $res->json('access_token', '');
            if ($token === '') {
                throw new \RuntimeException((string) ($res->json('error_description') ?? $res->body()));
            }

            return $token;
        });
    }

    /**
     * ساخت JWT امضاشده با RS256 (بدون پکیج جانبی — openssl خود PHP).
     *
     * @param  array<string, mixed>  $claims
     * @param  string  $privateKey
     * @return string
     */
    private static function signJwt(array $claims, string $privateKey): string
    {
        $segments = [
            self::base64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT'], JSON_UNESCAPED_SLASHES)),
            self::base64Url(json_encode($claims, JSON_UNESCAPED_SLASHES)),
        ];
        $input = implode('.', $segments);

        $key = openssl_pkey_get_private($privateKey);
        if ($key === false) {
            throw new \RuntimeException('کلید خصوصی فایل حساب سرویس معتبر نیست.');
        }
        if (! openssl_sign($input, $signature, $key, OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('امضای JWT ناموفق بود.');
        }

        return $input . '.' . self::base64Url($signature);
    }

    /**
     * base64url بدون «=».
     */
    private static function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    /**
     * کلید کش توکن (وابسته به ایمیل حساب سرویس تا با عوض‌شدن فایل، توکن قبلی استفاده نشود).
     */
    private static function tokenCacheKey(): string
    {
        return 'seo_gsc_token_' . sha1((string) Setting::get(self::KEY_CREDENTIALS, ''));
    }

    /**
     * کلید شمارنده‌ی سهمیه‌ی امروز.
     */
    private static function quotaCacheKey(): string
    {
        return 'seo_gsc_quota_' . now()->toDateString();
    }
}
