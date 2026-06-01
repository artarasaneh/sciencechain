<?php

namespace Modules\ShopAnalytics\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\ShopAnalytics\Mail\WeeklyReportMail;
use Modules\ShopAnalytics\Services\ReportService;

/** ارسال گزارش هفتگی به ادمین از طریق ایمیل */
class WeeklyReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 2;
    public int $timeout = 60;

    public function handle(ReportService $report): void
    {
        $to   = now()->subDay()->endOfDay();
        $from = $to->copy()->subWeek()->startOfDay();

        $data = [
            'sales'    => $report->getSalesReport($from, $to, 'day'),
            'kpis'     => $report->getDashboardKpis(),
            'top'      => $report->getTopProducts($from, $to, 'revenue', 5),
            'from'     => $from,
            'to'       => $to,
        ];

        $email = config('shop-analytics.weekly_report_email');

        if (! $email) {
            Log::warning('WeeklyReportJob: آدرس ایمیل ادمین (ANALYTICS_WEEKLY_REPORT_EMAIL) تنظیم نشده است.');

            return;
        }

        Mail::to($email)->send(new WeeklyReportMail($data));

        Log::info("WeeklyReportJob: گزارش هفتگی به {$email} ارسال شد.");
    }
}
