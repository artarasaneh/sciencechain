<?php

namespace Modules\Shop\Services;

use Modules\Shop\Models\Product;

class BarcodeService
{
    /**
     * تولید SVG بارکد Code-128 برای یک رشته
     *
     * از کتابخانه picqer/php-barcode-generator استفاده می‌کند.
     * نصب: composer require picqer/php-barcode-generator
     */
    public function generateBarcode(string $code, string $type = 'C128'): string
    {
        if (class_exists(\Picqer\Barcode\BarcodeGeneratorSVG::class)) {
            $generator = new \Picqer\Barcode\BarcodeGeneratorSVG();
            return $generator->getBarcode($code, $generator::TYPE_CODE_128, 2, 60);
        }

        // Fallback: بارکد SVG ساده دست‌ساز
        return $this->fallbackSvgBarcode($code);
    }

    /**
     * تولید QR Code به صورت SVG
     *
     * از کتابخانه bacon/bacon-qr-code استفاده می‌کند.
     * نصب: composer require bacon/bacon-qr-code
     */
    public function generateQrCode(string $content): string
    {
        if (class_exists(\BaconQrCode\Renderer\ImageRenderer::class)) {
            $renderer = new \BaconQrCode\Renderer\ImageRenderer(
                new \BaconQrCode\Renderer\RendererStyle\RendererStyle(200),
                new \BaconQrCode\Renderer\Image\SvgImageBackEnd()
            );
            $writer = new \BaconQrCode\Writer($renderer);

            return $writer->writeString($content);
        }

        // Fallback: URL عمومی QR از گوگل
        $encoded = urlencode($content);
        return "<img src=\"https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl={$encoded}\" alt=\"QR Code\">";
    }

    /**
     * تولید بارکد و QR برای محصول
     *
     * @return array{barcode_svg: string, qr_svg: string, code: string}
     */
    public function generateForProduct(Product $product): array
    {
        $code = $product->barcode ?: $product->sku ?: (string) $product->id;

        return [
            'code'        => $code,
            'barcode_svg' => $this->generateBarcode($code),
            'qr_svg'      => $this->generateQrCode(
                route('shop.product.show', $product->slug)
            ),
        ];
    }

    /**
     * SVG بارکد ساده بدون کتابخانه خارجی
     * خطوط عمودی نماد بارکد — برای نمایش اولیه کافی است
     */
    private function fallbackSvgBarcode(string $code): string
    {
        $bars  = '';
        $x     = 10;
        $chars = array_map('ord', str_split($code));

        foreach ($chars as $char) {
            $width = ($char % 3) + 1;
            $bars .= "<rect x=\"{$x}\" y=\"10\" width=\"{$width}\" height=\"60\" fill=\"black\"/>";
            $x    += $width + 2;
        }

        $totalWidth = $x + 10;

        return <<<SVG
        <svg xmlns="http://www.w3.org/2000/svg" width="{$totalWidth}" height="90" viewBox="0 0 {$totalWidth} 90">
            {$bars}
            <text x="{$totalWidth}" y="85" text-anchor="middle" font-size="10" font-family="monospace">{$code}</text>
        </svg>
        SVG;
    }
}
