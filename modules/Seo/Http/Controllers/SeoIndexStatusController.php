<?php

namespace Modules\Seo\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Seo\Models\SeoIndexStatus;
use Modules\Seo\Support\GscClient;
use Modules\Seo\Support\IndexStatusService;

/**
 * «سئو ‹ وضعیت ایندکس» (ماژول سئو، ۲۰۲۶-۱۱-۱۵): کدام نوشته/برگه در گوگل ایندکس نشده و **چرا**.
 *
 * عمداً دکمه‌ی «ایندکس فوری» ندارد: Indexing API گوگل رسماً فقط JobPosting و BroadcastEvent را می‌پذیرد و برای
 * نوشته/برگه هیچ API رسمی «درخواست ایندکس» وجود ندارد. به‌جایش هر ردیف پیوند مستقیم به ابزار بازرسی سرچ کنسول
 * دارد تا کاربر همان‌جا دکمه‌ی رسمی گوگل را بزند.
 */
class SeoIndexStatusController extends Controller
{
    /**
     * گزارش: کارت‌های شمارش + جدول فیلترشونده.
     *
     * @param  Request  $request
     * @return View
     */
    public function index(Request $request): View
    {
        $bucket = $request->query('bucket');
        $bucket = array_key_exists((string) $bucket, SeoIndexStatus::BUCKETS) ? (string) $bucket : null;
        $q      = trim((string) $request->query('q', ''));

        $rows = SeoIndexStatus::query()
            ->when($bucket !== null, fn ($w) => $w->where('bucket', $bucket))
            ->when($q !== '', fn ($w) => $w->where('url', 'like', '%' . $q . '%'))
            // مهم‌ترین دسته‌ها اول (CASE به‌جای FIELD چون تست‌ها روی sqlite اجرا می‌شوند)
            ->orderByRaw('CASE bucket ' . implode(' ', array_map(
                fn ($b, $i) => "WHEN '" . $b . "' THEN " . $i,
                $order = ['crawled_not_indexed', 'discovered_not_indexed', 'duplicate', 'error', 'unknown', 'excluded', 'indexed'],
                array_keys($order)
            )) . ' ELSE 99 END')
            ->orderBy('url')
            ->paginate(50)->withQueryString();

        return view('seo::index-status', [
            'rows'      => $rows,
            'counts'    => IndexStatusService::counts(),
            'bucket'    => $bucket,
            'q'         => $q,
            'configured' => GscClient::configured(),
            'siteUrl'   => GscClient::siteUrl(),
            'remaining' => IndexStatusService::remaining(),
            'quotaLeft' => GscClient::remainingToday(),
            'total'     => SeoIndexStatus::count(),
        ]);
    }

    /**
     * هم‌گام‌سازی فهرست آدرس‌ها با محتوای فعلی سایت (بدون تماس با گوگل).
     *
     * @return RedirectResponse
     */
    public function sync(): RedirectResponse
    {
        $r = IndexStatusService::sync();

        return back()->with('success', 'فهرست آدرس‌ها به‌روز شد: ' . \Modules\Seo\Support\SeoAnalyzer::fa($r['total']) . ' آدرس (' .
            \Modules\Seo\Support\SeoAnalyzer::fa($r['added']) . ' تازه، ' . \Modules\Seo\Support\SeoAnalyzer::fa($r['removed']) . ' حذف‌شده).');
    }

    /**
     * یک دسته‌ی کوچک را از سرچ کنسول بررسی می‌کند (صفحه با Alpine این را پشت‌سرهم صدا می‌زند تا تمام شود).
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function scan(Request $request): JsonResponse
    {
        if (! GscClient::configured()) {
            return response()->json(['done' => true, 'error' => 'اتصال به سرچ کنسول تنظیم نشده است.'], 422);
        }
        $result = IndexStatusService::scanBatch((int) $request->input('size', IndexStatusService::BATCH));

        return response()->json($result + [
            'done'      => $result['remaining'] === 0 || $result['checked'] === 0,
            'quotaLeft' => GscClient::remainingToday(),
        ]);
    }

    /**
     * ذخیره‌ی تنظیمات اتصال (فایل JSON حساب سرویس + شناسه‌ی property).
     *
     * @param  Request  $request
     * @return RedirectResponse
     */
    public function connect(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'site_url'    => ['required', 'string', 'max:300'],
            'credentials' => ['nullable', 'string', 'max:20000'],
            'file'        => ['nullable', 'file', 'max:64'],
        ], [
            'site_url.required' => 'شناسه‌ی property سرچ کنسول را وارد کنید.',
        ]);

        $json = trim((string) ($data['credentials'] ?? ''));
        if ($request->hasFile('file')) {
            $json = (string) file_get_contents($request->file('file')->getRealPath());
        }
        // خالی ⇒ فایل قبلی دست‌نخورده می‌ماند (کاربر فقط شناسه‌ی property را عوض کرده)
        if ($json === '' && GscClient::credentials() === null) {
            return back()->withErrors(['credentials' => 'فایل JSON حساب سرویس را آپلود یا محتوایش را وارد کنید.']);
        }
        if ($json !== '') {
            $parsed = json_decode($json, true);
            if (! is_array($parsed) || ! isset($parsed['client_email'], $parsed['private_key'])) {
                return back()->withErrors(['credentials' => 'این فایل JSON حساب سرویس گوگل نیست (client_email و private_key ندارد).']);
            }
        }

        $site = trim($data['site_url']);
        if (! str_starts_with($site, 'sc-domain:') && ! preg_match('#^https?://#i', $site)) {
            return back()->withErrors(['site_url' => 'شناسه باید «sc-domain:example.com» یا آدرس کامل «https://example.com/» باشد.']);
        }

        GscClient::saveCredentials($json !== '' ? $json : json_encode(GscClient::credentials()), $site);

        return back()->with('success', 'اتصال ذخیره شد. ایمیل حساب سرویس را در «سرچ کنسول ‹ تنظیمات ‹ کاربران و مجوزها» اضافه کنید.');
    }

    /**
     * بررسی دوباره‌ی یک آدرس (دکمه‌ی هر ردیف).
     *
     * @param  SeoIndexStatus  $status
     * @return RedirectResponse
     */
    public function recheck(SeoIndexStatus $status): RedirectResponse
    {
        $result = GscClient::inspect($status->url);
        if (isset($result['error'])) {
            $status->update(['bucket' => 'error', 'error' => $result['error'], 'checked_at' => now()]);

            return back()->with('error', $result['error']);
        }
        $status->update($result + ['checked_at' => now()]);

        return back()->with('success', 'وضعیت به‌روز شد: ' . $status->bucketLabel() . '.');
    }

    /**
     * خروجی CSV از ردیف‌های فیلترشده (برای کار روی لیست بیرون از پنل).
     *
     * @param  Request  $request
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function export(Request $request)
    {
        $request->validate(['bucket' => ['nullable', Rule::in(array_keys(SeoIndexStatus::BUCKETS))]]);
        $bucket = $request->query('bucket');

        return response()->streamDownload(function () use ($bucket) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM تا اکسل فارسی درست بخواند
            fputcsv($out, ['url', 'bucket', 'coverage_state', 'last_crawl', 'checked_at', 'error']);
            SeoIndexStatus::query()->when($bucket, fn ($w) => $w->where('bucket', $bucket))->orderBy('url')
                ->chunk(500, function ($rows) use ($out) {
                    foreach ($rows as $r) {
                        fputcsv($out, [$r->url, $r->bucketLabel(), $r->coverage_state, optional($r->last_crawl_at)->toDateString(),
                            optional($r->checked_at)->toDateTimeString(), $r->error]);
                    }
                });
            fclose($out);
        }, 'index-status-' . now()->toDateString() . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
