<?php

namespace Modules\ShopAnalytics\Exports;

use Carbon\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * خروجی CSV با BOM برای سازگاری با Excel
 * اگر maatwebsite/excel نصب باشد می‌توان این کلاس را با Exportable جایگزین کرد.
 */
class SalesCsvExport
{
    public function __construct(
        private readonly array $data,
        private readonly Carbon $from,
        private readonly Carbon $to,
    ) {}

    public function download(): StreamedResponse
    {
        $filename = 'sales-report-' . $this->from->format('Ymd') . '-' . $this->to->format('Ymd') . '.csv';

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');

            // BOM برای Excel
            fwrite($out, "\xEF\xBB\xBF");

            // سرستون
            fputcsv($out, ['دوره', 'درآمد (تومان)', 'تعداد سفارش', 'میانگین سبد']);

            foreach ($this->data['data'] as $row) {
                fputcsv($out, [
                    $row->period,
                    number_format($row->revenue),
                    $row->orders_count,
                    number_format($row->avg_value),
                ]);
            }

            // ردیف جمع
            fputcsv($out, [
                'جمع کل',
                number_format($this->data['totals']['revenue']),
                $this->data['totals']['orders'],
                number_format($this->data['totals']['avg_value']),
            ]);

            fclose($out);
        }, $filename, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
