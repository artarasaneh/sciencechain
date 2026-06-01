<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    /**
     * ایجاد دسته‌بندی‌ها و محصولات نمونه فارسی برای فروشگاه
     */
    public function run(): void
    {
        // -----------------------------------------------------------------------
        // ساخت سه دسته‌بندی اصلی
        // -----------------------------------------------------------------------

        $catElectronics = ProductCategory::create([
            'name'        => 'لوازم الکترونیکی',
            'slug'        => 'electronics',
            'description' => 'انواع گجت، موبایل و لوازم الکترونیکی',
        ]);

        $catHome = ProductCategory::create([
            'name'        => 'لوازم خانگی',
            'slug'        => 'home-appliances',
            'description' => 'یخچال، ماشین لباسشویی، جاروبرقی و سایر لوازم خانگی',
        ]);

        $catSmall = ProductCategory::create([
            'name'        => 'لوازم خانگی کوچک',
            'slug'        => 'small-appliances',
            'description' => 'چای‌ساز، توستر، مایکروویو و لوازم کوچک آشپزخانه',
            'parent_id'   => $catHome->id,
        ]);

        // -----------------------------------------------------------------------
        // ساخت ۱۲ محصول نمونه
        // -----------------------------------------------------------------------

        $products = [
            // --- دسته الکترونیک ---
            [
                'name'          => 'گوشی هوشمند سامسونگ گلکسی A54',
                'slug'          => 'samsung-galaxy-a54',
                'sku'           => 'SAM-A54-' . Str::random(4),
                'description'   => 'گوشی هوشمند سامسونگ با نمایشگر ۶.۴ اینچ Super AMOLED و دوربین ۵۰ مگاپیکسل',
                'price'         => 8500000,
                'sale_price'    => 7200000,
                'image'         => 'product-1-245x245.jpg',
                'category_id'   => $catElectronics->id,
                'badge'         => 'sale',
                'rating'        => 4.5,
                'reviews_count' => 38,
                'stock'         => 25,
                'is_active'     => true,
            ],
            [
                'name'          => 'لپ‌تاپ ایسوس VivoBook 15',
                'slug'          => 'asus-vivobook-15',
                'sku'           => 'ASUS-VB15-' . Str::random(4),
                'description'   => 'لپ‌تاپ ایسوس با پردازنده Intel Core i5 نسل ۱۲ و رم ۸ گیگابایت',
                'price'         => 22000000,
                'sale_price'    => null,
                'image'         => 'product-2-245x245.jpg',
                'category_id'   => $catElectronics->id,
                'badge'         => 'new',
                'rating'        => 4.2,
                'reviews_count' => 17,
                'stock'         => 10,
                'is_active'     => true,
            ],
            [
                'name'          => 'هدفون بی‌سیم سونی WH-1000XM5',
                'slug'          => 'sony-wh-1000xm5',
                'sku'           => 'SONY-WH5-' . Str::random(4),
                'description'   => 'هدفون نوایز‌کنسلینگ سونی با باتری ۳۰ ساعته و صدای Hi-Res',
                'price'         => 6800000,
                'sale_price'    => 5900000,
                'image'         => 'product-3-245x245.jpg',
                'category_id'   => $catElectronics->id,
                'badge'         => 'hot',
                'rating'        => 4.8,
                'reviews_count' => 52,
                'stock'         => 18,
                'is_active'     => true,
            ],
            [
                'name'          => 'تبلت شیائومی پد ۶',
                'slug'          => 'xiaomi-pad-6',
                'sku'           => 'XMI-PAD6-' . Str::random(4),
                'description'   => 'تبلت شیائومی با نمایشگر ۱۱ اینچ ۱۴۴ هرتز و پردازنده Snapdragon 870',
                'price'         => 9500000,
                'sale_price'    => null,
                'image'         => 'product-4-245x245.jpg',
                'category_id'   => $catElectronics->id,
                'badge'         => 'new',
                'rating'        => 4.0,
                'reviews_count' => 12,
                'stock'         => 8,
                'is_active'     => true,
            ],
            // --- دسته لوازم خانگی ---
            [
                'name'          => 'یخچال فریزر بوش مدل KGN56',
                'slug'          => 'bosch-kgn56-refrigerator',
                'sku'           => 'BSH-KGN56-' . Str::random(4),
                'description'   => 'یخچال فریزر دو درب بوش با حجم ۵۰۸ لیتر و سیستم No Frost',
                'price'         => 38000000,
                'sale_price'    => 34500000,
                'image'         => 'product-5-245x245.jpg',
                'category_id'   => $catHome->id,
                'badge'         => 'sale',
                'rating'        => 4.6,
                'reviews_count' => 29,
                'stock'         => 5,
                'is_active'     => true,
            ],
            [
                'name'          => 'ماشین لباسشویی ال‌جی 9 کیلویی',
                'slug'          => 'lg-washing-machine-9kg',
                'sku'           => 'LG-WM9-' . Str::random(4),
                'description'   => 'ماشین لباسشویی ال‌جی با ظرفیت ۹ کیلوگرم، موتور DD و تکنولوژی Steam',
                'price'         => 27000000,
                'sale_price'    => null,
                'image'         => 'product-6-245x245.jpg',
                'category_id'   => $catHome->id,
                'badge'         => null,
                'rating'        => 4.3,
                'reviews_count' => 41,
                'stock'         => 7,
                'is_active'     => true,
            ],
            [
                'name'          => 'جاروبرقی دایسون V15 Detect',
                'slug'          => 'dyson-v15-detect',
                'sku'           => 'DYS-V15-' . Str::random(4),
                'description'   => 'جاروبرقی بی‌سیم دایسون با سنسور لیزر و موتور ۲۳۰ هوا وات',
                'price'         => 18500000,
                'sale_price'    => 16000000,
                'image'         => 'product-1-245x245.jpg',
                'category_id'   => $catHome->id,
                'badge'         => 'hot',
                'rating'        => 4.7,
                'reviews_count' => 63,
                'stock'         => 12,
                'is_active'     => true,
            ],
            [
                'name'          => 'تلویزیون هوشمند LG OLED 55 اینچ',
                'slug'          => 'lg-oled-55-smart-tv',
                'sku'           => 'LG-OLED55-' . Str::random(4),
                'description'   => 'تلویزیون OLED ال‌جی ۵۵ اینچ با کیفیت ۴K و سیستم عامل WebOS 23',
                'price'         => 55000000,
                'sale_price'    => 49000000,
                'image'         => 'product-2-245x245.jpg',
                'category_id'   => $catHome->id,
                'badge'         => 'sale',
                'rating'        => 4.9,
                'reviews_count' => 87,
                'stock'         => 4,
                'is_active'     => true,
            ],
            // --- دسته لوازم کوچک ---
            [
                'name'          => 'چای‌ساز فیلیپس مدل HD7462',
                'slug'          => 'philips-hd7462-tea-maker',
                'sku'           => 'PHL-HD7462-' . Str::random(4),
                'description'   => 'چای‌ساز فیلیپس با قوری ۱.۲ لیتری، صفحه نمایش دیجیتال و دمای قابل تنظیم',
                'price'         => 1850000,
                'sale_price'    => null,
                'image'         => 'product-3-245x245.jpg',
                'category_id'   => $catSmall->id,
                'badge'         => 'new',
                'rating'        => 3.8,
                'reviews_count' => 22,
                'stock'         => 30,
                'is_active'     => true,
            ],
            [
                'name'          => 'مایکروویو سامسونگ ۲۳ لیتری',
                'slug'          => 'samsung-microwave-23l',
                'sku'           => 'SAM-MW23-' . Str::random(4),
                'description'   => 'مایکروویو سامسونگ ۲۳ لیتری با توان ۸۰۰ وات و صفحه کنترل دیجیتال',
                'price'         => 4200000,
                'sale_price'    => 3800000,
                'image'         => 'product-4-245x245.jpg',
                'category_id'   => $catSmall->id,
                'badge'         => 'sale',
                'rating'        => 4.1,
                'reviews_count' => 19,
                'stock'         => 15,
                'is_active'     => true,
            ],
            [
                'name'          => 'غذاساز بوش MultiTalent 8',
                'slug'          => 'bosch-multitalent-8',
                'sku'           => 'BSH-MT8-' . Str::random(4),
                'description'   => 'غذاساز چندکاره بوش با کاسه ۳.۹ لیتری، ۱۰۰۰ وات و ۱۴ برنامه آشپزی',
                'price'         => 6500000,
                'sale_price'    => null,
                'image'         => 'product-5-245x245.jpg',
                'category_id'   => $catSmall->id,
                'badge'         => null,
                'rating'        => 4.4,
                'reviews_count' => 33,
                'stock'         => 9,
                'is_active'     => true,
            ],
            [
                'name'          => 'اسپرسوساز دلونگی Dedica EC685',
                'slug'          => 'delonghi-dedica-ec685',
                'sku'           => 'DLG-EC685-' . Str::random(4),
                'description'   => 'اسپرسوساز دلونگی ۱۳۰۰ وات با پانل برنامه‌ریزی و خروجی بخار مناسب لاته',
                'price'         => 12000000,
                'sale_price'    => 10500000,
                'image'         => 'product-6-245x245.jpg',
                'category_id'   => $catSmall->id,
                'badge'         => 'hot',
                'rating'        => 4.6,
                'reviews_count' => 45,
                'stock'         => 6,
                'is_active'     => true,
            ],
        ];

        foreach ($products as $productData) {
            Product::create($productData);
        }
    }
}
