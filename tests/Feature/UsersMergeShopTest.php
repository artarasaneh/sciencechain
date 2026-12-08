<?php

use App\Models\Module;
use App\Models\User;
use App\Modules\ModuleManager;
use App\Support\UserMerge\UserMerger;
use App\Support\UserMerge\UserReferences;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Modules\Shop\Models\Product;
use Modules\Shop\Services\WalletService;

/**
 * جدول‌های فروشگاه در `users:merge` — ۲۰۲۶-۱۲-۰۸: سفارش و پرداخت و نقد جابه‌جا می‌شوند، علاقه‌مندی و رأی
 * تکراری یکی می‌شود، یک نشانی پیش‌فرض، کیف پول با دو تراکنش، امتیاز وفاداری جمع، سبد یکی، کوپن ویژه.
 * همه‌ی داده‌ها ساختگی‌اند.
 */
beforeEach(function () {
    UserReferences::flush();   // ماژول فروشگاه موقع boot دوباره ثبت می‌کند
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'shop'], ['name' => 'shop', 'status' => 'active', 'path' => 'modules/Shop', 'activated_at' => now()]);
    if (! Schema::hasTable('products')) {
        $this->artisan('migrate', ['--path' => 'modules/Shop/Database/Migrations', '--force' => true]);
        app(Kernel::class)->setArtisan(null);
    }
    app(ModuleManager::class)->loadActive();
    $this->logDir = sys_get_temp_dir() . '/umerge-shop-' . uniqid();
    $this->app->useStoragePath($this->logDir);
});

afterEach(function () {
    File::deleteDirectory($this->logDir);
});

/** @return array{0: User, 1: User} */
function umsUsers(): array
{
    return [
        User::factory()->create(['email' => 'keep@example.test']),
        User::factory()->create(['email' => 'drop@example.test']),
    ];
}

function umsProduct(): Product
{
    return Product::create([
        'title' => 'محصول آزمایشی', 'slug' => 'ums-' . uniqid(), 'price' => 1000, 'status' => 'published', 'manage_stock' => false,
    ]);
}

function umsMerge(User $keep, User $drop): Illuminate\Testing\PendingCommand
{
    return test()->artisan('users:merge', ['keep' => $keep->id, 'drop' => [$drop->id], '--write' => true, '--no-interaction' => true]);
}

it('moves orders, payments, notes and reviews, and joins wishlist entries and votes that both accounts have', function () {
    [$keep, $drop] = umsUsers();
    [$a, $b] = [umsProduct(), umsProduct()];
    $order = DB::table('orders')->insertGetId(['order_number' => 'UMS-1', 'user_id' => $drop->id, 'created_at' => now(), 'updated_at' => now()]);
    DB::table('payments')->insert(['user_id' => $drop->id, 'gateway' => 'zarinpal', 'amount' => 1000, 'payment_ref' => 'UMS-PAY-1']);
    DB::table('order_notes')->insert(['order_id' => $order, 'user_id' => $drop->id, 'note' => 'یادداشت']);
    DB::table('order_status_history')->insert(['order_id' => $order, 'to_status' => 'processing', 'changed_by' => $drop->id]);
    $mine = DB::table('product_reviews')->insertGetId(['product_id' => $a->id, 'user_id' => $drop->id, 'rating' => 5, 'body' => 'خوب']);
    $theirs = DB::table('product_reviews')->insertGetId(['product_id' => $b->id, 'user_id' => User::factory()->create()->id, 'rating' => 4, 'body' => 'بد نیست', 'helpful_count' => 2]);
    DB::table('review_votes')->insert([
        ['review_id' => $theirs, 'user_id' => $keep->id, 'vote' => 'helpful'],
        ['review_id' => $theirs, 'user_id' => $drop->id, 'vote' => 'helpful'],
    ]);
    DB::table('wishlists')->insert([
        ['user_id' => $keep->id, 'product_id' => $a->id, 'variation_id' => null],
        ['user_id' => $drop->id, 'product_id' => $a->id, 'variation_id' => null],
        ['user_id' => $drop->id, 'product_id' => $b->id, 'variation_id' => null],
    ]);

    umsMerge($keep, $drop)
        ->expectsOutputToContain('سفارش')
        ->assertSuccessful();

    foreach (['orders', 'payments', 'order_notes', 'product_reviews', 'wishlists', 'review_votes'] as $table) {
        expect(DB::table($table)->where('user_id', $drop->id)->exists())->toBeFalse("{$table} still points at the merged account");
    }
    expect((int) DB::table('orders')->where('id', $order)->value('user_id'))->toBe($keep->id)
        ->and((int) DB::table('order_status_history')->where('order_id', $order)->value('changed_by'))->toBe($keep->id)
        ->and((int) DB::table('product_reviews')->where('id', $mine)->value('user_id'))->toBe($keep->id)
        ->and(DB::table('wishlists')->where('user_id', $keep->id)->orderBy('product_id')->pluck('product_id')->map(fn ($id) => (int) $id)->all())->toBe([$a->id, $b->id])
        ->and(DB::table('review_votes')->where('review_id', $theirs)->count())->toBe(1)
        // شمار «مفید» از ردیف‌های رأی است: دو رأی یک نفر یکی شد
        ->and((int) DB::table('product_reviews')->where('id', $theirs)->value('helpful_count'))->toBe(1);
});

it('keeps a single default address', function () {
    [$keep, $drop] = umsUsers();
    $address = fn (User $user, bool $default) => DB::table('addresses')->insertGetId([
        'user_id' => $user->id, 'title' => 'خانه', 'receiver_name' => 'گیرنده', 'phone' => '09120000000',
        'province' => 'تهران', 'city' => 'تهران', 'address' => 'نشانی آزمایشی', 'is_default' => $default,
    ]);
    $kept = $address($keep, true);
    $moved = $address($drop, true);

    umsMerge($keep, $drop)->assertSuccessful();

    expect(DB::table('addresses')->where('user_id', $keep->id)->count())->toBe(2)
        ->and((bool) DB::table('addresses')->where('id', $kept)->value('is_default'))->toBeTrue()
        ->and((bool) DB::table('addresses')->where('id', $moved)->value('is_default'))->toBeFalse();
});

it('moves the wallet of the merged account, or transfers its balance when both have one', function () {
    $wallets = app(WalletService::class);

    [$keep, $drop] = umsUsers();
    $wallets->charge($drop->id, 5000);
    umsMerge($keep, $drop)->assertSuccessful();
    expect($wallets->getBalance($keep->id))->toBe(5000)
        ->and(DB::table('wallets')->where('user_id', $drop->id)->exists())->toBeFalse();

    [$keep2, $drop2] = [User::factory()->create(), User::factory()->create()];
    $wallets->charge($keep2->id, 1000);
    $wallets->charge($drop2->id, 4000);
    umsMerge($keep2, $drop2)
        ->expectsOutputToContain('هر دو حساب کیف پول داشتند')
        ->assertSuccessful();

    $dropWallet = DB::table('wallets')->where('user_id', $drop2->id)->first();
    expect($wallets->getBalance($keep2->id))->toBe(5000)
        ->and((int) $dropWallet->balance)->toBe(0)
        // تاریخچه‌ی هر کیف پول با موجودی خودش می‌خواند
        ->and(DB::table('wallet_transactions')->where('wallet_id', $dropWallet->id)->orderByDesc('id')->value('description'))
        ->toBe("انتقال موجودی به حساب #{$keep2->id} (ادغام حساب‌ها)")
        ->and((int) DB::table('wallet_transactions')->where('wallet_id', $dropWallet->id)->orderByDesc('id')->value('balance_after'))->toBe(0);
});

it('adds up loyalty points and joins the carts and user-only coupons', function () {
    [$keep, $drop] = umsUsers();
    [$a, $b] = [umsProduct(), umsProduct()];
    DB::table('loyalty_points')->insert([
        ['user_id' => $keep->id, 'points' => 10, 'total_earned' => 10, 'total_redeemed' => 0],
        ['user_id' => $drop->id, 'points' => 5, 'total_earned' => 7, 'total_redeemed' => 2],
    ]);
    DB::table('loyalty_transactions')->insert(['user_id' => $drop->id, 'type' => 'earn', 'points' => 7]);
    $keepCart = DB::table('carts')->insertGetId(['user_id' => $keep->id]);
    $dropCart = DB::table('carts')->insertGetId(['user_id' => $drop->id]);
    $item = fn (int $cart, Product $product) => DB::table('cart_items')->insertGetId([
        'cart_id' => $cart, 'product_id' => $product->id, 'quantity' => 1, 'price' => 1000, 'original_price' => 1000,
    ]);
    $item($keepCart, $a);
    $item($dropCart, $a);
    $movedItem = $item($dropCart, $b);
    $onlyDrop = DB::table('coupons')->insertGetId(['code' => 'UMS-A', 'title' => 'ویژه', 'user_ids' => json_encode([$drop->id, 99])]);
    $both = DB::table('coupons')->insertGetId(['code' => 'UMS-B', 'title' => 'ویژه', 'user_ids' => json_encode([(string) $keep->id, $drop->id])]);

    umsMerge($keep, $drop)->assertSuccessful();

    $points = DB::table('loyalty_points')->where('user_id', $keep->id)->first();
    expect([(int) $points->points, (int) $points->total_earned, (int) $points->total_redeemed])->toBe([15, 17, 2])
        ->and(DB::table('loyalty_points')->where('user_id', $drop->id)->exists())->toBeFalse()
        ->and(DB::table('loyalty_transactions')->where('user_id', $keep->id)->count())->toBe(1)
        ->and(DB::table('carts')->where('id', $dropCart)->exists())->toBeFalse()
        ->and(DB::table('cart_items')->where('cart_id', $keepCart)->count())->toBe(2)
        ->and((int) DB::table('cart_items')->where('id', $movedItem)->value('cart_id'))->toBe($keepCart)
        ->and(json_decode(DB::table('coupons')->where('id', $onlyDrop)->value('user_ids'), true))->toBe([$keep->id, 99])
        ->and(json_decode(DB::table('coupons')->where('id', $both)->value('user_ids'), true))->toBe([(string) $keep->id]);

    // برگرداندن دستی: ردیف‌های پاک‌شده و مقدار پیشین در گزارش هست
    $log = json_decode(trim(File::get($this->logDir . '/logs/' . UserMerger::LOG_FILE)), true);
    expect($log['deleted'])->toHaveKeys(['loyalty_points', 'carts', 'cart_items'])
        ->and($log['changed']['coupons'])->toHaveKeys([$onlyDrop, $both]);
});

it('moves the whole cart when the kept account has none', function () {
    [$keep, $drop] = umsUsers();
    $cart = DB::table('carts')->insertGetId(['user_id' => $drop->id]);

    umsMerge($keep, $drop)->assertSuccessful();

    expect((int) DB::table('carts')->where('id', $cart)->value('user_id'))->toBe($keep->id);
});
