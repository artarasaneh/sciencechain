<?php

namespace Modules\Shop\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Modules\Shop\Models\Product;
use Modules\Shop\Services\BarcodeService;

class BarcodeController extends Controller
{
    public function __construct(private readonly BarcodeService $barcodeService) {}

    /** نمایش صفحه بارکد محصول */
    public function show(Product $product): \Illuminate\View\View
    {
        $data = $this->barcodeService->generateForProduct($product);

        return view('shop::admin.products.barcode', compact('product', 'data'));
    }

    /** دانلود SVG بارکد */
    public function downloadBarcode(Product $product): Response
    {
        $code = $product->barcode ?: $product->sku ?: (string) $product->id;
        $svg  = $this->barcodeService->generateBarcode($code);

        return response($svg, 200, [
            'Content-Type'        => 'image/svg+xml',
            'Content-Disposition' => "attachment; filename=\"barcode-{$product->id}.svg\"",
        ]);
    }

    /** دانلود SVG کیوآرکد */
    public function downloadQr(Product $product): Response
    {
        $url = route('shop.product.show', $product->slug);
        $svg = $this->barcodeService->generateQrCode($url);

        return response($svg, 200, [
            'Content-Type'        => 'image/svg+xml',
            'Content-Disposition' => "attachment; filename=\"qr-{$product->id}.svg\"",
        ]);
    }
}
