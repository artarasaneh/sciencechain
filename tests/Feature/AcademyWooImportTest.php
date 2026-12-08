<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use App\Support\LegacyPasswords;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Modules\Academy\Import\EnrollmentClaims;
use Modules\Academy\Import\ImportReport;
use Modules\Academy\Import\LegacyTime;
use Modules\Academy\Import\ShopMoney;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseEnrollment;
use Modules\Academy\Models\LegacyMap;
use Modules\Academy\Models\LegacyRecord;
use Modules\Shop\Events\OrderPlaced;
use Modules\Shop\Events\OrderStatusChanged;
use Modules\Shop\Events\PaymentSucceeded;
use Modules\Shop\Models\Order;
use Modules\Shop\Models\Payment;
use Modules\Shop\Models\Product;
use Spatie\Permission\Models\Role;
use Tests\Support\WooSource;

/**
 * واردکننده‌ی ووکامرس (۲۰۲۶-۱۲-۰۷): کاربران (وصل با ایمیل، فقط-وردپرسی، ادغام)، سفارش‌های تاریخی
 * بی‌صدا با واحد خود سفارش، و ثبت‌نام‌هایی که با مبدأ دیگر یکی می‌شوند.
 */
beforeEach(function () {
    Cache::forget('active_modules');
    foreach ([['shop', 'modules/Shop'], ['academy', 'modules/Academy']] as [$slug, $path]) {
        Module::updateOrCreate(['slug' => $slug], ['name' => $slug, 'status' => 'active', 'path' => $path, 'activated_at' => now()]);
    }
    if (! Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
        app(Kernel::class)->setArtisan(null);
    }
    foreach (glob(base_path('modules/Academy/Database/Migrations/*.php')) as $file) {
        (require $file)->up();
    }
    app(ModuleManager::class)->loadActive();
    Role::findOrCreate('subscriber', 'web');
    config(['shop.currency' => 'IRT', 'app.timezone' => 'Asia/Tehran']);
    WooSource::boot();
});

afterEach(function () {
    foreach (glob(sys_get_temp_dir() . '/woo-*') ?: [] as $path) {
        File::delete($path);
    }
});

/** هش وردپرسی رمز «test12345» */
const WOO_WP_HASH = '$P$9IQRaTwmfeRo7ud9Fh4E2PdI0S3r.L0';

/** دو دوره، یکی پولی با محصول فروشگاه، و محصول‌های ووکامرس همان دوره‌ها. */
function wooCatalog(): array
{
    $paid = Course::create(['title' => 'دوره‌ی پولی', 'slug' => 'paid-course', 'status' => Course::STATUS_PUBLISHED]);
    $product = Product::query()->create(['title' => 'دوره‌ی پولی', 'slug' => 'course-paid-course', 'price' => 500000, 'status' => 'published', 'manage_stock' => false, 'stock_status' => 'in_stock']);
    $paid->forceFill(['product_id' => $product->id])->save();
    $free = Course::create(['title' => 'دوره‌ی فارسی', 'slug' => 'دوره-رایگان', 'status' => Course::STATUS_PUBLISHED]);

    WooSource::product(10, 'paid-course');
    WooSource::product(11, rawurlencode('دوره-رایگان'));
    WooSource::product(12, 'old-name-of-paid');

    return [$paid, $free];
}

function wooFile(string $content): string
{
    $file = sys_get_temp_dir() . '/woo-' . uniqid() . '.csv';
    File::put($file, $content);

    return $file;
}

function wooImport(array $options = []): Illuminate\Testing\PendingCommand
{
    return test()->artisan('academy:import-woocommerce', $options + ['--connection' => WooSource::CONNECTION]);
}

function wooOrder(int $wcId): ?Order
{
    return Order::query()->where('order_number', 'WC-' . $wcId)->first();
}

it('links buyers to existing accounts by email and creates only WordPress-only accounts', function () {
    $existing = User::factory()->create(['name' => 'ali', 'email' => 'ali@example.test', 'password' => Hash::make('site-pass'), 'phone' => null]);
    WooSource::user(1, 'Ali@Example.test', WOO_WP_HASH, ['first_name' => 'علی', 'last_name' => 'نمونه', 'billing_phone' => '+98 912 111 2233']);
    WooSource::user(2, 'only-wp@example.test', WOO_WP_HASH, ['billing_first_name' => 'مریم', 'billing_phone' => '09124445566'], ['user_registered' => '2021-03-01 10:00:00']);
    WooSource::user(3, 'broken.@example.test', WOO_WP_HASH);

    wooImport(['--only' => 'users'])->assertSuccessful();

    $existing->refresh();
    expect(User::query()->count())->toBe(2)
        ->and(LegacyMap::localId('woocommerce', 'user', 1))->toBe($existing->id)
        ->and($existing->name)->toBe('علی نمونه')
        ->and($existing->phone)->toBe('09121112233')
        ->and(Hash::check('site-pass', $existing->password))->toBeTrue();

    $only = User::query()->where('email', 'only-wp@example.test')->first();
    expect($only->name)->toBe('مریم')
        ->and($only->phone)->toBe('09124445566')
        ->and($only->created_at->format('Y-m-d H:i'))->toBe('2021-03-01 13:30')
        ->and($only->hasRole('subscriber'))->toBeTrue()
        ->and(DB::table('users')->where('id', $only->id)->value('password'))->toStartWith(LegacyPasswords::WRAPPED_PREFIX)
        ->and(Auth::attempt(['email' => 'only-wp@example.test', 'password' => 'test12345']))->toBeTrue();

    $kept = LegacyRecord::query()->where('source', 'woocommerce')->where('legacy_id', 3)->first();
    expect($kept->reason)->toBe(LegacyRecord::REASON_SKIPPED)
        ->and($kept->payload)->not->toHaveKey('user_pass')
        ->and($kept->payload)->not->toHaveKey('user_activation_key');
});

it('follows merge decisions and the Rocket merges to the kept account', function () {
    $target = User::factory()->create(['email' => 'kept@example.test', 'phone' => null]);
    LegacyMap::remember('rocketlms', 'user', 50, $target->id, 'x');
    LegacyRecord::keep('rocketlms', 'user', 51, LegacyRecord::REASON_MERGED, ['email' => 'Merged-Away@example.test'], $target->id);

    WooSource::user(1, 'second@example.test', WOO_WP_HASH, ['billing_phone' => '09127778899']);
    WooSource::user(2, 'merged-away@example.test', WOO_WP_HASH);
    $decisions = wooFile("case,rocket_id,wp_id,role,decision,merge_into\n1,,1,student,merge,R-50\n");

    wooImport(['--only' => 'users', '--decisions' => $decisions])->assertSuccessful();

    expect(User::query()->count())->toBe(1)
        ->and(LegacyMap::localId('woocommerce', 'user', 1))->toBe($target->id)
        ->and(LegacyMap::localId('woocommerce', 'user', 2))->toBe($target->id)
        ->and($target->refresh()->phone)->toBe('09127778899')
        ->and(LegacyRecord::query()->where('source', 'woocommerce')->where('legacy_id', 1)->value('merged_into'))->toBe($target->id);
});

it('imports orders silently with their own currency, dates, payments, notes and lifetime enrollments', function () {
    Event::fake([OrderPlaced::class, PaymentSucceeded::class, OrderStatusChanged::class]);
    Mail::fake();
    [$paid, $free] = wooCatalog();
    $buyer = User::factory()->create(['email' => 'buyer@example.test']);
    WooSource::user(1, 'buyer@example.test', WOO_WP_HASH);
    $map = wooFile("product_id,course_slug\n12,paid-course\n");

    // تومانی، با یادداشت خصوصی و یادداشت مشتری
    WooSource::order(100, 'wc-completed', ['_customer_user' => 1, '_order_currency' => 'IRT', '_order_total' => 450000, '_cart_discount' => 50000,
        '_payment_method' => 'WC_ZPal', '_transaction_id' => 'A000123', '_date_paid' => 1651392000, '_date_completed' => 1651392060,
        '_billing_first_name' => 'خریدار', '_billing_last_name' => 'نمونه', '_billing_phone' => '9121112233', '_billing_email' => 'Buyer@example.test'],
        [[10, 'دوره‌ی پولی', 450000]], [], [['وضعیت از در انتظار به تکمیل تغییر کرد.', false], ['<b>ممنون</b> از خرید', true]]);
    // ریالی، تاریخ شمسی در post_date_gmt، محصولی با نامک قدیمی (نگاشت صریح) و قلم محصول حذف‌شده
    WooSource::order(101, 'wc-completed', ['_customer_user' => 1, '_order_currency' => 'IRR', '_order_total' => 3000000, '_date_paid' => 1683000000],
        [[12, 'دوره‌ی پولی (نام قدیم)', 3000000], [999, 'دوره‌ی حذف‌شده', 0]], ['post_date_gmt' => '1402-02-12 10:00:00']);
    // رایگان با دو عدد
    WooSource::order(102, 'wc-completed', ['_customer_user' => 1, '_order_currency' => 'IRT', '_order_total' => 0, '_date_paid' => 1651000000],
        [[11, 'دوره‌ی فارسی', 0, 2]]);
    // معلق و مسترد
    WooSource::order(103, 'wc-on-hold', ['_customer_user' => 1, '_order_currency' => 'IRT', '_order_total' => 100000, '_payment_method' => 'cheque'], [[10, 'دوره‌ی پولی', 100000]]);
    WooSource::order(104, 'wc-refunded', ['_customer_user' => 0, '_billing_email' => 'stranger@example.test', '_order_currency' => 'IRT', '_order_total' => 70000,
        '_payment_method' => 'aqayepardakht', '_date_paid' => 1651000000], [[10, 'دوره‌ی پولی', 70000]]);

    wooImport(['--product-map' => $map])->assertSuccessful();

    $first = wooOrder(100);
    expect($first->user_id)->toBe($buyer->id)
        ->and($first->status)->toBe(Order::STATUS_COMPLETED)
        ->and($first->payment_status)->toBe(Order::PAYMENT_PAID)
        ->and((int) $first->total)->toBe(450000)
        ->and((int) $first->coupon_discount)->toBe(50000)
        ->and($first->created_at->format('Y-m-d H:i'))->toBe('2022-05-01 12:30')
        ->and($first->billing_address)->toBe(['receiver_name' => 'خریدار نمونه', 'phone' => '09121112233', 'email' => 'buyer@example.test'])
        ->and($first->items->first()->product_id)->toBe($paid->product_id)
        ->and($first->notes()->count())->toBe(2)
        ->and($first->notes()->where('is_private', false)->value('note'))->toBe('ممنون از خرید');
    $payment = Payment::query()->where('payment_ref', 'WC-100')->first();
    expect($payment->gateway)->toBe('zarinpal')
        ->and((int) $payment->amount)->toBe(450000)
        ->and($payment->status)->toBe(Payment::STATUS_COMPLETED)
        ->and($payment->transaction_id)->toBe('A000123');

    $rial = wooOrder(101);
    expect((int) $rial->total)->toBe(300000)
        ->and($rial->created_at->timestamp)->toBe(1683000000)
        ->and($rial->items)->toHaveCount(2)
        ->and($rial->items->firstWhere('product_id', null)->product_snapshot['legacy']['product_id'])->toBe(999);

    expect(wooOrder(103)->status)->toBe(Order::STATUS_CANCELLED)
        ->and(wooOrder(103)->cancelled_reason)->toContain('معلق')
        ->and(Payment::query()->where('payment_ref', 'WC-103')->exists())->toBeFalse()
        ->and(wooOrder(104)->status)->toBe(Order::STATUS_REFUNDED)
        ->and(wooOrder(104)->user_id)->toBeNull()
        ->and(Payment::query()->where('payment_ref', 'WC-104')->value('status'))->toBe(Payment::STATUS_REFUNDED);

    $enrollments = CourseEnrollment::query()->get()->keyBy('course_id');
    expect($enrollments)->toHaveCount(2)
        ->and($enrollments[$paid->id]->source)->toBe(CourseEnrollment::SOURCE_PURCHASE)
        ->and($enrollments[$paid->id]->order_id)->toBe($first->id)
        ->and($enrollments[$paid->id]->amount_paid)->toBe(450000)
        ->and($enrollments[$paid->id]->expires_at)->toBeNull()
        ->and($enrollments[$free->id]->source)->toBe(CourseEnrollment::SOURCE_FREE)
        ->and($enrollments[$free->id]->started_at->timestamp)->toBe(1651000000);

    Event::assertNotDispatched(OrderPlaced::class);
    Event::assertNotDispatched(PaymentSucceeded::class);
    Event::assertNotDispatched(OrderStatusChanged::class);
    Mail::assertNothingOutgoing();
});

it('is idempotent and revokes an enrollment whose order is refunded in a newer dump', function () {
    [$paid] = wooCatalog();
    User::factory()->create(['email' => 'buyer@example.test']);
    WooSource::user(1, 'buyer@example.test', WOO_WP_HASH);
    WooSource::order(100, 'wc-completed', ['_customer_user' => 1, '_order_currency' => 'IRT', '_order_total' => 450000, '_date_paid' => 1651392000],
        [[10, 'دوره‌ی پولی', 450000]], [], [['یادداشت', false]]);

    wooImport()->assertSuccessful();
    wooOrder(100)->notes()->create(['note' => 'یادداشت مدیر در سایت تازه', 'is_private' => true]);
    wooImport()->assertSuccessful();

    expect(Order::query()->count())->toBe(1)
        ->and(wooOrder(100)->items)->toHaveCount(1)
        ->and(wooOrder(100)->notes()->count())->toBe(2)
        ->and(Payment::query()->count())->toBe(1)
        ->and(CourseEnrollment::query()->count())->toBe(1);

    WooSource::db()->table('wp_posts')->where('ID', 100)->update(['post_status' => 'wc-refunded']);
    wooImport()->assertSuccessful();

    $enrollment = CourseEnrollment::query()->first();
    expect($enrollment->revoked_at)->not->toBeNull()
        ->and($enrollment->isActive())->toBeFalse()
        ->and(Payment::query()->value('status'))->toBe(Payment::STATUS_REFUNDED);
});

it('upgrades a weaker enrollment from another source and keeps the earliest start', function () {
    [$paid] = wooCatalog();
    $buyer = User::factory()->create(['email' => 'buyer@example.test']);
    $rocket = CourseEnrollment::create(['user_id' => $buyer->id, 'course_id' => $paid->id, 'source' => CourseEnrollment::SOURCE_MIGRATION,
        'started_at' => '2024-11-01 10:00:00', 'expires_at' => null, 'legacy_sale_id' => 700]);
    WooSource::user(1, 'buyer@example.test', WOO_WP_HASH);
    WooSource::order(100, 'wc-completed', ['_customer_user' => 1, '_order_currency' => 'IRT', '_order_total' => 450000, '_date_paid' => 1651392000],
        [[10, 'دوره‌ی پولی', 450000]]);

    wooImport()->assertSuccessful();

    $rocket->refresh();
    expect(CourseEnrollment::query()->count())->toBe(1)
        ->and($rocket->source)->toBe(CourseEnrollment::SOURCE_PURCHASE)
        ->and($rocket->order_id)->toBe(wooOrder(100)->id)
        ->and($rocket->started_at->timestamp)->toBe(1651392000)
        ->and($rocket->legacy_sale_id)->toBe(700);

    // ادعای ضعیف‌تر بعدی (مثل اجرای دوباره‌ی Rocket) چیزی را برنمی‌گرداند
    (new EnrollmentClaims(new ImportReport()))->apply($buyer->id, $paid, [
        'source' => CourseEnrollment::SOURCE_MIGRATION, 'started_at' => now()->subYear(), 'legacy_sale_id' => 700,
    ]);
    expect($rocket->refresh()->source)->toBe(CourseEnrollment::SOURCE_PURCHASE)
        ->and($rocket->order_id)->toBe(wooOrder(100)->id);
});

it('refuses an unknown course in the product map, HPOS orders and a missing table before writing', function () {
    wooCatalog();
    WooSource::user(1, 'buyer@example.test', WOO_WP_HASH);

    wooImport(['--product-map' => wooFile("product_id,course_slug\n12,no-such-course\n")])
        ->expectsOutputToContain('no-such-course')->assertFailed();

    WooSource::db()->getSchemaBuilder()->create('wp_wc_orders', function ($t) {
        $t->id();
        $t->string('type');
    });
    WooSource::db()->table('wp_wc_orders')->insert(['type' => 'shop_order']);
    wooImport()->expectsOutputToContain('HPOS')->assertFailed();

    WooSource::db()->getSchemaBuilder()->drop('wp_comments');
    wooImport()->expectsOutputToContain('wp_comments')->assertFailed();

    expect(User::query()->count())->toBe(0);
});

it('writes nothing on a dry run', function () {
    wooCatalog();
    WooSource::user(1, 'buyer@example.test', WOO_WP_HASH);
    WooSource::order(100, 'wc-completed', ['_customer_user' => 1, '_order_currency' => 'IRT', '_order_total' => 450000], [[10, 'دوره‌ی پولی', 450000]]);

    wooImport(['--dry-run' => true])->expectsOutputToContain('اجرای آزمایشی')->assertSuccessful();

    expect(User::query()->count())->toBe(0)
        ->and(Order::query()->count())->toBe(0)
        ->and(CourseEnrollment::query()->count())->toBe(0)
        ->and(LegacyMap::query()->count())->toBe(0);
});

it('converts source amounts by their own unit into the shop unit', function (string $shop, string $unit, float $amount, int $expected) {
    config(['shop.currency' => $shop]);

    expect(ShopMoney::convert($amount, $unit))->toBe($expected);
})->with([
    'toman shop, toman order'      => ['IRT', 'IRT', 450000, 450000],
    'toman shop, rial order'       => ['IRT', 'IRR', 4500005, 450001],
    'rial shop, toman order'       => ['IRR', 'IRT', 450000, 4500000],
    'toman shop, thousand tomans'  => ['IRT', 'IRHT', 450, 450000],
]);

it('refuses an unknown source unit and reads only real UTC dates', function () {
    expect(fn () => ShopMoney::convert(10, 'USD'))->toThrow(RuntimeException::class, 'USD')
        ->and(LegacyTime::fromUtc('1402-02-12 10:00:00'))->toBeNull()
        ->and(LegacyTime::fromUtc('0000-00-00 00:00:00'))->toBeNull()
        ->and(LegacyTime::fromUtc(''))->toBeNull()
        ->and(LegacyTime::fromUtc('2022-05-01 08:00:00')->format('Y-m-d H:i T'))->toBe('2022-05-01 12:30 +0430');
});

it('merges enrollment claims to the same result whatever order the sources run in', function () {
    [$paid] = wooCatalog();
    $user = User::factory()->create();
    $order = function (string $number, string $at): int {
        $order = new Order();
        $order->timestamps = false;
        $order->forceFill(['order_number' => $number, 'status' => Order::STATUS_COMPLETED, 'payment_status' => Order::PAYMENT_PAID,
            'created_at' => $at, 'updated_at' => $at])->save();

        return (int) $order->id;
    };
    $claims = [
        'free order'     => ['source' => CourseEnrollment::SOURCE_FREE, 'order_id' => $order('WC-1', '2021-12-22 10:00:00'), 'started_at' => Carbon\Carbon::parse('2021-12-22 10:00:00')],
        'later purchase' => ['source' => CourseEnrollment::SOURCE_PURCHASE, 'order_id' => $order('WC-2', '2022-08-15 10:00:00'), 'amount_paid' => 250000, 'started_at' => Carbon\Carbon::parse('2022-08-15 10:00:00')],
        'bulk manual'    => ['source' => CourseEnrollment::SOURCE_MANUAL, 'started_at' => Carbon\Carbon::parse('2021-07-12 23:26:47'), 'legacy_sale_id' => 334],
        'first purchase' => ['source' => CourseEnrollment::SOURCE_PURCHASE, 'order_id' => $order('RL-3', '2022-01-10 10:00:00'), 'amount_paid' => 100000,
            'started_at' => Carbon\Carbon::parse('2022-01-10 10:00:00'), 'expires_at' => Carbon\Carbon::parse('2023-01-10 10:00:00')],
    ];

    $permutations = function (array $items) use (&$permutations): array {
        if (count($items) <= 1) {
            return [$items];
        }
        $all = [];
        foreach ($items as $i => $item) {
            $rest = $items;
            unset($rest[$i]);
            foreach ($permutations(array_values($rest)) as $tail) {
                $all[] = array_merge([$item], $tail);
            }
        }

        return $all;
    };

    $results = [];
    foreach ($permutations(array_keys($claims)) as $sequence) {
        CourseEnrollment::query()->delete();
        foreach ($sequence as $name) {
            (new EnrollmentClaims(new ImportReport()))->apply($user->id, $paid, $claims[$name]);
        }
        $row = CourseEnrollment::query()->sole();
        $results[implode(' > ', $sequence)] = [$row->source, $row->order_id, $row->amount_paid, $row->started_at?->toDateTimeString(), $row->expires_at, $row->legacy_sale_id];
    }

    expect(array_unique(array_map('serialize', $results)))->toHaveCount(1)
        ->and(reset($results))->toBe([CourseEnrollment::SOURCE_PURCHASE, $claims['first purchase']['order_id'], 100000, '2021-12-22 10:00:00', null, 334]);
});
