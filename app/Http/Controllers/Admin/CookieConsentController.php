<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CookieConsentLog;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * «گزارش رضایت کوکی» — فهرست فقط‌خواندنی ثبت‌های ناشناس رضایت + خروجی CSV (App\Support\CookieConsent).
 */
class CookieConsentController extends Controller
{
    /**
     * فهرست صفحه‌بندی‌شده + خلاصه‌ی شمارش هر نوع انتخاب.
     */
    public function index(): View
    {
        $logs = CookieConsentLog::latest('id')->paginate(30);
        $summary = CookieConsentLog::selectRaw('action, count(*) as total')->groupBy('action')->pluck('total', 'action');

        return view('admin.cookie-consents.index', compact('logs', 'summary'));
    }

    /**
     * خروجی CSV همه‌ی ثبت‌ها (UTF-8 با BOM تا اکسل فارسی را درست نشان دهد).
     */
    public function export(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['id', 'consent_id', 'action', 'categories', 'version', 'ip_hash', 'created_at']);
            CookieConsentLog::orderBy('id')->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $r) {
                    fputcsv($out, [$r->id, $r->consent_id, $r->action, implode('|', $r->categories ?? []), $r->version, $r->ip_hash, optional($r->created_at)->toDateTimeString()]);
                }
            });
            fclose($out);
        }, 'cookie-consents-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
