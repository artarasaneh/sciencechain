<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/**
 * «فروشگاه ‹ تنظیمات برای هر نوشته» — آپلود واقعی تصویر «کارت‌های ایمن» (نشان‌های اعتماد)،
 * به‌جای data-URI قدیمی با سقف ~۴۵KB (آیتم باز CLAUDE.md: «آپلود data-URI هنوز در این
 * فیلدها»). عیناً الگوی App\Support\SiteIdentity::storeIcon()/App\Support\HeaderLogo.
 */
class ShopSingle
{
    public static function storeTrustBadgesImage(UploadedFile $file): string
    {
        return BrandingImageUpload::store($file, 'shop_single_trust_badges_', 1200, 'تصویر کارت‌های ایمن');
    }
}
