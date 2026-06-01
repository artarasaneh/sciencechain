<?php

namespace Modules\ShopAnalytics\Exports;

use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Response;

/** خروجی PDF گزارش فروش با استفاده از barryvdh/laravel-dompdf */
class SalesPdfExport
{
    public function __construct(
        private readonly array $data,
        private readonly Carbon $from,
        private readonly Carbon $to,
    ) {}

    public function download(): Response
    {
        $filename = 'sales-report-' . $this->from->format('Ymd') . '-' . $this->to->format('Ymd') . '.pdf';

        $pdf = Pdf::loadView('shop-analytics::admin.exports.sales-pdf', [
            'data' => $this->data,
            'from' => $this->from,
            'to'   => $this->to,
        ])->setPaper('a4');

        return $pdf->download($filename);
    }
}
