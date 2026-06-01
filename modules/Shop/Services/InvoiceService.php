<?php

namespace Modules\Shop\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Modules\Shop\Models\Order;

class InvoiceService
{
    /**
     * دانلود PDF فاکتور
     */
    public function download(Order $order): Response
    {
        $pdf = $this->build($order);

        return $pdf->download("invoice-{$order->order_number}.pdf");
    }

    /**
     * نمایش PDF فاکتور در مرورگر
     */
    public function stream(Order $order): Response
    {
        $pdf = $this->build($order);

        return $pdf->stream("invoice-{$order->order_number}.pdf");
    }

    /**
     * ذخیره PDF فاکتور در storage
     */
    public function save(Order $order, string $path): void
    {
        $this->build($order)->save($path);
    }

    private function build(Order $order): \Barryvdh\DomPDF\PDF
    {
        $order->loadMissing(['items', 'user', 'payment']);

        $shopName    = config('app.name', 'فروشگاه');
        $shopAddress = config('shop.invoice.address', '');
        $shopPhone   = config('shop.invoice.phone', '');
        $shopLogo    = config('shop.invoice.logo', '');

        $pdf = Pdf::loadView('shop::pdf.invoice', compact(
            'order', 'shopName', 'shopAddress', 'shopPhone', 'shopLogo'
        ));

        $pdf->setPaper('A4')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isPhpEnabled', false)
            ->setOption('defaultFont', 'vazir');

        return $pdf;
    }
}
