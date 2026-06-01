<?php

namespace Modules\Shop\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\OrderItem;
use Modules\Shop\Models\OrderNote;
use Modules\Shop\Models\OrderStatusHistory;
use Modules\Shop\Models\Payment;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ProductCategory;
use Modules\Shop\Models\ProductVariation;

class ShopDemoSeeder extends Seeder
{
    private int $userId = 1;

    public function run(): void
    {
        $this->command?->info('🌱 ساخت داده تستی فروشگاه...');

        $categories = $this->seedCategories();
        $products   = $this->seedProducts($categories);
        $this->seedOrders($products);

        $this->command?->info('✅ داده تستی با موفقیت ساخته شد.');
    }

    // ─── دسته‌بندی‌ها ─────────────────────────────────────────────────────────

    private function seedCategories(): array
    {
        $this->command?->info('  → ساخت دسته‌بندی‌ها...');

        $defs = [
            ['name' => 'پوشاک',        'slug' => 'clothing',     'icon' => '👗', 'children' => [
                ['name' => 'مردانه',   'slug' => 'mens'],
                ['name' => 'زنانه',    'slug' => 'womens'],
                ['name' => 'بچگانه',   'slug' => 'kids'],
            ]],
            ['name' => 'الکترونیک',    'slug' => 'electronics',  'icon' => '💻', 'children' => [
                ['name' => 'موبایل',   'slug' => 'mobile'],
                ['name' => 'لپ‌تاپ',  'slug' => 'laptop'],
            ]],
            ['name' => 'خانه و آشپزخانه','slug' => 'home-kitchen','icon' => '🏠', 'children' => []],
            ['name' => 'ورزش',         'slug' => 'sports',       'icon' => '⚽', 'children' => []],
            ['name' => 'آرایشی',       'slug' => 'makeup',       'icon' => '💄', 'children' => []],
        ];

        $result = [];
        $order  = 1;

        foreach ($defs as $def) {
            $parent = ProductCategory::firstOrCreate(
                ['slug' => $def['slug']],
                [
                    'parent_id'    => null,
                    'name'         => $def['name'],
                    'description'  => "دسته‌بندی {$def['name']}",
                    'order_column' => $order++,
                    'is_active'    => true,
                ]
            );
            $result[$def['slug']] = $parent;

            foreach ($def['children'] as $child) {
                $c = ProductCategory::firstOrCreate(
                    ['slug' => $child['slug']],
                    [
                        'parent_id'    => $parent->id,
                        'name'         => $child['name'],
                        'order_column' => $order++,
                        'is_active'    => true,
                    ]
                );
                $result[$child['slug']] = $c;
            }
        }

        $this->command?->info('     ' . count($result) . ' دسته‌بندی ساخته شد.');
        return $result;
    }

    // ─── محصولات ─────────────────────────────────────────────────────────────

    private function seedProducts(array $cats): array
    {
        $this->command?->info('  → ساخت محصولات...');

        $defs = [
            [
                'title'       => 'تی‌شرت آستین کوتاه مردانه',
                'slug'        => 'mens-tshirt-basic',
                'category'    => 'mens',
                'price'       => 350000,
                'compare'     => 490000,
                'stock'       => 50,
                'sku'         => 'TSH-M-001',
                'featured'    => true,
                'short_desc'  => 'تی‌شرت ساده با جنس نخ پنبه ۱۰۰٪',
                'variations'  => [
                    ['color' => 'سفید', 'size' => 'S', 'sku' => 'TSH-M-001-WS', 'price' => 350000, 'stock' => 15],
                    ['color' => 'سفید', 'size' => 'M', 'sku' => 'TSH-M-001-WM', 'price' => 350000, 'stock' => 20],
                    ['color' => 'مشکی', 'size' => 'L', 'sku' => 'TSH-M-001-BL', 'price' => 370000, 'stock' => 15],
                ],
            ],
            [
                'title'       => 'کفش ورزشی رانینگ',
                'slug'        => 'running-shoes-pro',
                'category'    => 'sports',
                'price'       => 1850000,
                'compare'     => 2200000,
                'stock'       => 30,
                'sku'         => 'SHO-SP-001',
                'featured'    => true,
                'short_desc'  => 'کفش مخصوص دویدن با رویه مش تنفس‌پذیر',
                'variations'  => [
                    ['size' => '40', 'sku' => 'SHO-SP-001-40', 'price' => 1850000, 'stock' => 8],
                    ['size' => '41', 'sku' => 'SHO-SP-001-41', 'price' => 1850000, 'stock' => 10],
                    ['size' => '42', 'sku' => 'SHO-SP-001-42', 'price' => 1850000, 'stock' => 7],
                    ['size' => '43', 'sku' => 'SHO-SP-001-43', 'price' => 1870000, 'stock' => 5],
                ],
            ],
            [
                'title'       => 'ماوس بی‌سیم لاجیتک M185',
                'slug'        => 'logitech-m185-wireless',
                'category'    => 'electronics',
                'price'       => 580000,
                'compare'     => 720000,
                'stock'       => 25,
                'sku'         => 'ELC-MS-001',
                'featured'    => false,
                'short_desc'  => 'ماوس بی‌سیم با باتری ۱۲ ماهه',
                'variations'  => [],
            ],
            [
                'title'       => 'هدفون بلوتوث Sony WH-1000XM4',
                'slug'        => 'sony-wh1000xm4',
                'category'    => 'electronics',
                'price'       => 8900000,
                'compare'     => 10500000,
                'stock'       => 10,
                'sku'         => 'ELC-HP-001',
                'featured'    => true,
                'short_desc'  => 'هدفون حرفه‌ای با قابلیت حذف نویز فعال',
                'variations'  => [
                    ['color' => 'مشکی',    'sku' => 'ELC-HP-001-BK', 'price' => 8900000, 'stock' => 6],
                    ['color' => 'نقره‌ای', 'sku' => 'ELC-HP-001-SL', 'price' => 9100000, 'stock' => 4],
                ],
            ],
            [
                'title'       => 'ست رژ لب و خط لب MAC',
                'slug'        => 'mac-lipstick-set',
                'category'    => 'makeup',
                'price'       => 420000,
                'compare'     => null,
                'stock'       => 40,
                'sku'         => 'COS-LL-001',
                'featured'    => false,
                'short_desc'  => 'ست رژ لب ماندگار با رنگ‌بندی متنوع',
                'variations'  => [
                    ['color' => 'قرمز کلاسیک',  'sku' => 'COS-LL-001-R', 'price' => 420000, 'stock' => 15],
                    ['color' => 'صورتی روشن',    'sku' => 'COS-LL-001-P', 'price' => 420000, 'stock' => 15],
                    ['color' => 'بادمجانی',      'sku' => 'COS-LL-001-E', 'price' => 440000, 'stock' => 10],
                ],
            ],
            [
                'title'       => 'قابلمه گرانیتی ۲۴ سانتی',
                'slug'        => 'granite-pot-24cm',
                'category'    => 'home-kitchen',
                'price'       => 680000,
                'compare'     => 850000,
                'stock'       => 20,
                'sku'         => 'HK-PT-001',
                'featured'    => false,
                'short_desc'  => 'قابلمه گرانیتی ضدچسب با درب شیشه‌ای',
                'variations'  => [],
            ],
            [
                'title'       => 'لپ‌تاپ ASUS VivoBook 15',
                'slug'        => 'asus-vivobook-15',
                'category'    => 'laptop',
                'price'       => 28500000,
                'compare'     => 31000000,
                'stock'       => 8,
                'sku'         => 'ELC-LT-001',
                'featured'    => true,
                'short_desc'  => 'لپ‌تاپ ۱۵.۶ اینچ با پردازنده Intel Core i5',
                'variations'  => [
                    ['ram' => '8GB',  'storage' => '512GB SSD', 'sku' => 'ELC-LT-001-A', 'price' => 28500000, 'stock' => 5],
                    ['ram' => '16GB', 'storage' => '512GB SSD', 'sku' => 'ELC-LT-001-B', 'price' => 31000000, 'stock' => 3],
                ],
            ],
            [
                'title'       => 'شلوار جین زنانه اسلیم',
                'slug'        => 'womens-slim-jeans',
                'category'    => 'womens',
                'price'       => 890000,
                'compare'     => 1100000,
                'stock'       => 35,
                'sku'         => 'CLT-WJ-001',
                'featured'    => false,
                'short_desc'  => 'شلوار جین زنانه با جنس کشی راحت',
                'variations'  => [
                    ['color' => 'آبی روشن', 'size' => '36', 'sku' => 'CLT-WJ-001-A', 'price' => 890000, 'stock' => 8],
                    ['color' => 'آبی روشن', 'size' => '38', 'sku' => 'CLT-WJ-001-B', 'price' => 890000, 'stock' => 10],
                    ['color' => 'مشکی',     'size' => '40', 'sku' => 'CLT-WJ-001-C', 'price' => 910000, 'stock' => 9],
                    ['color' => 'مشکی',     'size' => '42', 'sku' => 'CLT-WJ-001-D', 'price' => 910000, 'stock' => 8],
                ],
            ],
        ];

        $products = [];

        foreach ($defs as $def) {
            $catId = $cats[$def['category']]?->id ?? $cats['clothing']->id;

            $product = Product::firstOrCreate(
                ['slug' => $def['slug']],
                [
                    'seller_id'         => $this->userId,
                    'title'             => $def['title'],
                    'short_description' => $def['short_desc'],
                    'description'       => "<p>{$def['short_desc']}</p><p>این محصول دارای کیفیت عالی و ضمانت اصالت کالا است.</p>",
                    'price'             => $def['price'],
                    'compare_price'     => $def['compare'],
                    'cost_price'        => (int) ($def['price'] * 0.65),
                    'sku'               => $def['sku'],
                    'stock'             => $def['stock'],
                    'manage_stock'      => true,
                    'stock_status'      => 'in_stock',
                    'is_featured'       => $def['featured'],
                    'status'            => 'published',
                    'published_at'      => now()->subDays(rand(1, 30)),
                ]
            );

            // اتصال به دسته‌بندی
            DB::table('category_product')->insertOrIgnore([
                'product_id'          => $product->id,
                'product_category_id' => $catId,
            ]);

            // تنوع‌ها
            foreach ($def['variations'] as $i => $var) {
                $attributes = array_filter([
                    'رنگ'  => $var['color']   ?? null,
                    'سایز' => $var['size']    ?? null,
                    'رم'   => $var['ram']     ?? null,
                    'حافظه'=> $var['storage'] ?? null,
                ]);

                ProductVariation::firstOrCreate(
                    ['sku' => $var['sku']],
                    [
                        'product_id'    => $product->id,
                        'price'         => $var['price'],
                        'compare_price' => $def['compare'],
                        'stock'         => $var['stock'],
                        'is_default'    => ($i === 0),
                        'attributes'    => $attributes,
                        'is_active'     => true,
                    ]
                );
            }

            $products[] = $product;
        }

        $this->command?->info('     ' . count($products) . ' محصول ساخته شد.');
        return $products;
    }

    // ─── سفارشات ─────────────────────────────────────────────────────────────

    private function seedOrders(array $products): void
    {
        $this->command?->info('  → ساخت سفارشات...');

        $scenarios = [
            ['status' => Order::STATUS_PENDING,    'payment_status' => Order::PAYMENT_UNPAID,   'days_ago' => 1],
            ['status' => Order::STATUS_PROCESSING, 'payment_status' => Order::PAYMENT_PAID,     'days_ago' => 3],
            ['status' => Order::STATUS_SHIPPED,    'payment_status' => Order::PAYMENT_PAID,     'days_ago' => 7,  'tracking' => '1234567890'],
            ['status' => Order::STATUS_DELIVERED,  'payment_status' => Order::PAYMENT_PAID,     'days_ago' => 14],
            ['status' => Order::STATUS_COMPLETED,  'payment_status' => Order::PAYMENT_PAID,     'days_ago' => 21],
            ['status' => Order::STATUS_CANCELLED,  'payment_status' => Order::PAYMENT_UNPAID,   'days_ago' => 5],
            ['status' => Order::STATUS_PROCESSING, 'payment_status' => Order::PAYMENT_PAID,     'days_ago' => 2],
            ['status' => Order::STATUS_SHIPPED,    'payment_status' => Order::PAYMENT_PAID,     'days_ago' => 10, 'tracking' => '9876543210'],
        ];

        foreach ($scenarios as $scenario) {
            $this->createOrder($products, $scenario);
        }

        $this->command?->info('     ' . count($scenarios) . ' سفارش ساخته شد.');
    }

    private function createOrder(array $products, array $scenario): void
    {
        $createdAt = now()->subDays($scenario['days_ago']);

        // انتخاب ۱ تا ۳ محصول تصادفی
        $selectedProducts = collect($products)->random(rand(1, 3));

        $subtotal = 0;
        $items    = [];

        foreach ($selectedProducts as $product) {
            $qty      = rand(1, 3);
            $price    = $product->price;
            $total    = $price * $qty;
            $subtotal += $total;

            $variation = $product->variations()->first();

            $items[] = [
                'product_id'       => $product->id,
                'variation_id'     => $variation?->id,
                'product_snapshot' => [
                    'title' => $product->title,
                    'slug'  => $product->slug,
                    'sku'   => $variation?->sku ?? $product->sku,
                    'price' => $price,
                    'image' => null,
                    'variation' => $variation?->attributes,
                ],
                'quantity'   => $qty,
                'unit_price' => $price,
                'subtotal'   => $total,
                'discount'   => 0,
                'total'      => $total,
            ];
        }

        $shippingCost = $subtotal >= 5000000 ? 0 : 50000;
        $total        = $subtotal + $shippingCost;

        $order = Order::create([
            'order_number'   => 'ORD-' . now()->format('Y') . '-' . strtoupper(Str::random(5)),
            'user_id'        => $this->userId,
            'status'         => $scenario['status'],
            'payment_status' => $scenario['payment_status'],
            'subtotal'       => $subtotal,
            'discount_amount'=> 0,
            'shipping_cost'  => $shippingCost,
            'tax_amount'     => 0,
            'total'          => $total,
            'shipping_address' => [
                'receiver_name' => 'آرتا رسانه',
                'phone'         => '09120000000',
                'province'      => 'تهران',
                'city'          => 'تهران',
                'address'       => 'خیابان ولیعصر، پلاک ۱۲۳',
                'postal_code'   => '1234567890',
            ],
            'shipping_method' => 'standard',
            'tracking_code'   => $scenario['tracking'] ?? null,
            'carrier'         => isset($scenario['tracking']) ? 'پست پیشتاز' : null,
            'shipped_at'      => in_array($scenario['status'], [Order::STATUS_SHIPPED, Order::STATUS_DELIVERED, Order::STATUS_COMPLETED]) ? $createdAt->copy()->addDays(2) : null,
            'delivered_at'    => in_array($scenario['status'], [Order::STATUS_DELIVERED, Order::STATUS_COMPLETED]) ? $createdAt->copy()->addDays(5) : null,
            'completed_at'    => $scenario['status'] === Order::STATUS_COMPLETED ? $createdAt->copy()->addDays(6) : null,
            'created_at'      => $createdAt,
            'updated_at'      => $createdAt,
        ]);

        // آیتم‌ها
        foreach ($items as $item) {
            $item['order_id'] = $order->id;
            OrderItem::create($item);
        }

        // تاریخچه وضعیت
        $this->createStatusHistory($order, $createdAt);

        // پرداخت
        if ($scenario['payment_status'] === Order::PAYMENT_PAID) {
            $payment = Payment::create([
                'order_id'       => $order->id,
                'user_id'        => $this->userId,
                'gateway'        => collect(['zarinpal', 'idpay'])->random(),
                'amount'         => $total,
                'currency'       => 'IRR',
                'status'         => Payment::STATUS_COMPLETED,
                'payment_ref'    => 'PAY-' . strtoupper(Str::random(12)),
                'transaction_id' => 'ZP-' . rand(10000000, 99999999),
                'ref_id'         => (string) rand(100000, 999999),
                'card_number'    => '6274-****-****-' . rand(1000, 9999),
                'initiated_at'   => $createdAt,
                'paid_at'        => $createdAt->copy()->addMinutes(rand(2, 10)),
                'created_at'     => $createdAt,
                'updated_at'     => $createdAt,
            ]);
        }

        // یادداشت ادمین برای سفارشات shipped
        if ($scenario['status'] === Order::STATUS_SHIPPED) {
            OrderNote::create([
                'order_id'   => $order->id,
                'user_id'    => $this->userId,
                'note'       => 'بسته‌بندی شد و تحویل شرکت حمل داده شد.',
                'is_private' => false,
                'created_at' => $createdAt->copy()->addDays(2),
            ]);
        }
    }

    private function createStatusHistory(Order $order, \Carbon\Carbon $createdAt): void
    {
        $path = match ($order->status) {
            Order::STATUS_PROCESSING => [
                [null,                     Order::STATUS_PENDING,    'ثبت سفارش',            0],
                [Order::STATUS_PENDING,    Order::STATUS_PROCESSING, 'پرداخت تأیید شد',      1],
            ],
            Order::STATUS_SHIPPED => [
                [null,                     Order::STATUS_PENDING,    'ثبت سفارش',            0],
                [Order::STATUS_PENDING,    Order::STATUS_PROCESSING, 'پرداخت تأیید شد',      1],
                [Order::STATUS_PROCESSING, Order::STATUS_SHIPPED,    'ارسال به شرکت حمل',    2],
            ],
            Order::STATUS_DELIVERED => [
                [null,                     Order::STATUS_PENDING,    'ثبت سفارش',            0],
                [Order::STATUS_PENDING,    Order::STATUS_PROCESSING, 'پرداخت تأیید شد',      1],
                [Order::STATUS_PROCESSING, Order::STATUS_SHIPPED,    'ارسال به شرکت حمل',    3],
                [Order::STATUS_SHIPPED,    Order::STATUS_DELIVERED,  'تحویل به مشتری',        5],
            ],
            Order::STATUS_COMPLETED => [
                [null,                     Order::STATUS_PENDING,    'ثبت سفارش',            0],
                [Order::STATUS_PENDING,    Order::STATUS_PROCESSING, 'پرداخت تأیید شد',      1],
                [Order::STATUS_PROCESSING, Order::STATUS_SHIPPED,    'ارسال به شرکت حمل',    3],
                [Order::STATUS_SHIPPED,    Order::STATUS_DELIVERED,  'تحویل به مشتری',        5],
                [Order::STATUS_DELIVERED,  Order::STATUS_COMPLETED,  'سفارش تکمیل شد',        6],
            ],
            Order::STATUS_CANCELLED => [
                [null,                     Order::STATUS_PENDING,    'ثبت سفارش',            0],
                [Order::STATUS_PENDING,    Order::STATUS_CANCELLED,  'لغو توسط مشتری',        1],
            ],
            default => [
                [null, Order::STATUS_PENDING, 'ثبت سفارش', 0],
            ],
        };

        foreach ($path as [$from, $to, $comment, $daysOffset]) {
            OrderStatusHistory::create([
                'order_id'             => $order->id,
                'from_status'          => $from,
                'to_status'            => $to,
                'comment'              => $comment,
                'is_customer_notified' => true,
                'changed_by'           => $this->userId,
                'created_at'           => $createdAt->copy()->addDays($daysOffset)->addHours(rand(0, 8)),
            ]);
        }
    }
}
