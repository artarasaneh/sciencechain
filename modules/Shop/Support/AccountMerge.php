<?php

namespace Modules\Shop\Support;

use App\Models\User;
use App\Support\UserMerge\MergeContext;
use App\Support\UserMerge\UserReferences;
use Illuminate\Support\Facades\DB;
use Modules\Shop\Services\WalletService;

/**
 * جدول‌های فروشگاه در ادغام دو حساب یک نفر (`users:merge` هسته) — ۲۰۲۶-۱۲-۰۸.
 *
 * - سفارش، پرداخت، یادداشت، نقد، مرجوعی، پرسش و استفاده از کوپن همان‌طور به حساب ماندنی می‌روند
 *   (نام و ایمیلِ ثبت‌شده روی سفارش تاریخی است و عوض نمی‌شود).
 * - علاقه‌مندی و رأی به نقدی که در هر دو حساب هست یکی می‌شود (شمار «مفید» نقد دوباره شمرده می‌شود).
 * - نشانی‌ها می‌روند؛ اگر حساب ماندنی نشانی پیش‌فرض دارد، پیش‌فرضِ آمده پیش‌فرض نمی‌ماند.
 * - سبد: سبد خرید یک‌به‌یک با کاربر است (`CartService::getCart()`)؛ اگر حساب ماندنی سبد دارد، قلم‌هایی
 *   که ندارد به همان می‌رود (تعداد جمع نمی‌شود: دوره یکی است) و سبد حساب ادغامی پاک می‌شود.
 * - کوپن ویژه‌ی کاربر (`coupons.user_ids`): شناسه‌ی حساب ادغامی جایش را به حساب ماندنی می‌دهد.
 * - کیف پول یکی برای هر کاربر است: اگر فقط حساب ادغامی کیف پول دارد همان منتقل می‌شود؛ اگر هر دو
 *   دارند موجودی با دو تراکنش (برداشت از یکی، شارژ دیگری) منتقل می‌شود و تاریخچه‌ی هیچ‌کدام بازنویسی
 *   نمی‌شود (`balance_after` هر تراکنش با کیف پول خودش می‌خواند).
 * - امتیاز وفاداری: تراکنش‌ها منتقل و جمع‌ها روی ردیف حساب ماندنی جمع می‌شوند.
 */
final class AccountMerge
{
    /**
     * ثبت در رجیستری هسته (هسته‌ی قدیمیِ بی رجیستری ⇐ هیچ).
     *
     * @return void
     */
    public static function register(): void
    {
        if (! class_exists(UserReferences::class)) {
            return;
        }

        UserReferences::move('orders', 'user_id', 'سفارش');
        UserReferences::move('payments', 'user_id', 'پرداخت');
        UserReferences::move('order_notes', 'user_id', 'یادداشت سفارش');
        UserReferences::move('order_status_history', 'changed_by', 'تغییر وضعیت سفارش');
        UserReferences::move('coupon_usage', 'user_id', 'استفاده از کوپن');
        UserReferences::move('product_reviews', 'user_id', 'نقد محصول');
        UserReferences::move('return_requests', 'user_id', 'درخواست مرجوعی');
        UserReferences::move('product_questions', 'user_id', 'پرسش محصول');
        UserReferences::move('stock_movements', 'created_by', 'جابه‌جایی انبار');
        UserReferences::move('products', 'seller_id', 'محصول (فروشنده)');
        UserReferences::moveUnique('wishlists', 'user_id', ['product_id', 'variation_id'], 'علاقه‌مندی');
        UserReferences::register('shop-review-votes', ['review_votes.user_id'], 'رأی به نقد', self::reviewVotes(...));
        UserReferences::register('shop-addresses', ['addresses.user_id'], 'نشانی', self::addresses(...));
        UserReferences::register('shop-carts', ['carts.user_id'], 'سبد خرید', self::carts(...));
        UserReferences::register('shop-coupons', [], 'کوپن ویژه‌ی کاربر', self::coupons(...));
        UserReferences::register('shop-wallet', ['wallets.user_id'], 'کیف پول', self::wallet(...));
        UserReferences::register('shop-loyalty', ['loyalty_points.user_id', 'loyalty_transactions.user_id'], 'امتیاز وفاداری', self::loyalty(...));
    }

    /**
     * رأی به نقد: رأیی که در هر دو حساب هست یکی می‌شود (رأی حساب ماندنی می‌ماند) و شمار «مفید» آن نقد
     * دوباره شمرده می‌شود، چون `helpful_count` شمار ردیف‌های رأی است (`ReviewService::vote()`).
     *
     * @param  MergeContext  $ctx
     * @return void
     */
    public static function reviewVotes(MergeContext $ctx): void
    {
        if (! $ctx->hasColumn('review_votes', 'user_id')) {
            return;
        }

        $joined = DB::table('review_votes')->where('user_id', $ctx->dropId())
            ->whereIn('review_id', DB::table('review_votes')->where('user_id', $ctx->keepId())->select('review_id'))
            ->pluck('review_id')->all();

        $ctx->moveUnique('review_votes', 'user_id', ['review_id'], 'رأی به نقد');

        if ($joined === [] || ! $ctx->hasColumn('product_reviews', 'helpful_count')) {
            return;
        }
        foreach (DB::table('product_reviews')->whereIn('id', $joined)->orderBy('id')->get(['id', 'helpful_count']) as $review) {
            $helpful = DB::table('review_votes')->where('review_id', $review->id)->where('vote', 'helpful')->count();
            $ctx->update('product_reviews', $review, ['helpful_count' => $helpful]);
        }
    }

    /**
     * نشانی‌ها؛ فقط یک پیش‌فرض.
     *
     * @param  MergeContext  $ctx
     * @return void
     */
    public static function addresses(MergeContext $ctx): void
    {
        if (! $ctx->hasColumn('addresses', 'user_id')) {
            return;
        }

        if (DB::table('addresses')->where('user_id', $ctx->keepId())->where('is_default', true)->exists()) {
            foreach (DB::table('addresses')->where('user_id', $ctx->dropId())->where('is_default', true)->get() as $address) {
                $ctx->update('addresses', $address, ['is_default' => false]);
            }
        }

        $ctx->move('addresses', 'user_id', 'نشانی');
    }

    /**
     * سبد خرید.
     *
     * @param  MergeContext  $ctx
     * @return void
     */
    public static function carts(MergeContext $ctx): void
    {
        if (! $ctx->hasColumn('carts', 'user_id')) {
            return;
        }

        $carts = DB::table('carts')->where('user_id', $ctx->dropId())->orderBy('id')->get();
        if ($carts->isEmpty()) {
            return;
        }

        $target = DB::table('carts')->where('user_id', $ctx->keepId())->orderBy('id')->first();
        if ($target === null) {
            $ctx->move('carts', 'user_id', 'سبد خرید');

            return;
        }

        $key = static fn (object $item): string => $item->product_id . '|' . ($item->variation_id ?? '');
        $present = [];
        foreach (DB::table('cart_items')->where('cart_id', $target->id)->get() as $item) {
            $present[$key($item)] = true;
        }

        $cartIds = $carts->pluck('id')->all();
        foreach (DB::table('cart_items')->whereIn('cart_id', $cartIds)->orderBy('id')->get() as $item) {
            if (isset($present[$key($item)])) {
                continue;
            }
            $ctx->update('cart_items', $item, ['cart_id' => $target->id]);
            $present[$key($item)] = true;
            $ctx->count('سبد خرید', 'قلم به سبد حساب ماندنی رفت');
        }

        $left = DB::table('cart_items')->whereIn('cart_id', $cartIds)->get();
        $ctx->deleted('cart_items', $left);
        $ctx->deleted('carts', $carts);
        DB::table('cart_items')->whereIn('cart_id', $cartIds)->delete();
        DB::table('carts')->whereIn('id', $cartIds)->delete();
        $ctx->count('سبد خرید', 'سبد حساب ادغامی پاک شد', count($cartIds));
    }

    /**
     * کوپن‌هایی که فقط برای کاربران مشخصی‌اند.
     *
     * @param  MergeContext  $ctx
     * @return void
     */
    public static function coupons(MergeContext $ctx): void
    {
        if (! $ctx->hasColumn('coupons', 'user_ids')) {
            return;
        }

        $drop = (string) $ctx->dropId();
        foreach (DB::table('coupons')->whereNotNull('user_ids')->orderBy('id')->get(['id', 'user_ids']) as $coupon) {
            $ids = json_decode((string) $coupon->user_ids, true);
            if (! is_array($ids) || ! in_array($drop, array_map('strval', $ids), true)) {
                continue;
            }

            // بقیه‌ی شناسه‌ها همان‌طور که ذخیره شده‌اند (عدد یا رشته) می‌مانند
            $next = [];
            foreach ($ids as $id) {
                $id = (string) $id === $drop ? $ctx->keepId() : $id;
                if (! in_array((string) $id, array_map('strval', $next), true)) {
                    $next[] = $id;
                }
            }
            $ctx->update('coupons', $coupon, ['user_ids' => json_encode($next)]);
            $ctx->count('کوپن ویژه‌ی کاربر', 'به حساب ماندنی داده شد');
        }
    }

    /**
     * کیف پول.
     *
     * @param  MergeContext  $ctx
     * @return void
     */
    public static function wallet(MergeContext $ctx): void
    {
        if (! $ctx->hasColumn('wallets', 'user_id')) {
            return;
        }

        $wallet = DB::table('wallets')->where('user_id', $ctx->dropId())->first();
        if ($wallet === null) {
            return;
        }

        if (! DB::table('wallets')->where('user_id', $ctx->keepId())->exists()) {
            $ctx->move('wallets', 'user_id', 'کیف پول');

            return;
        }

        $balance = (int) $wallet->balance;
        if ($balance > 0) {
            $service = app(WalletService::class);
            $out = $service->deduct($ctx->dropId(), $balance, "انتقال موجودی به حساب #{$ctx->keepId()} (ادغام حساب‌ها)", User::class, $ctx->keepId());
            $in = $service->charge($ctx->keepId(), $balance, "انتقال موجودی از حساب ادغام‌شده‌ی #{$ctx->dropId()}", User::class, $ctx->dropId());
            $ctx->created('wallet_transactions', $out->id);
            $ctx->created('wallet_transactions', $in->id);
            $ctx->count('کیف پول', 'مبلغ موجودیِ منتقل‌شده', $balance);
            $ctx->note('هر دو حساب کیف پول داشتند: موجودی با یک برداشت و یک شارژ منتقل شد و تاریخچه‌ی کیف پول حساب ادغامی روی همان حساب ماند.');

            return;
        }
        $ctx->note('هر دو حساب کیف پول داشتند؛ کیف پول حساب ادغامی موجودی نداشت و با تاریخچه‌اش روی همان حساب ماند.');
    }

    /**
     * امتیاز وفاداری.
     *
     * @param  MergeContext  $ctx
     * @return void
     */
    public static function loyalty(MergeContext $ctx): void
    {
        $ctx->move('loyalty_transactions', 'user_id', 'تراکنش امتیاز وفاداری');

        if (! $ctx->hasColumn('loyalty_points', 'user_id')) {
            return;
        }

        $points = DB::table('loyalty_points')->where('user_id', $ctx->dropId())->first();
        if ($points === null) {
            return;
        }

        $target = DB::table('loyalty_points')->where('user_id', $ctx->keepId())->first();
        if ($target === null) {
            $ctx->move('loyalty_points', 'user_id', 'امتیاز وفاداری');

            return;
        }

        $ctx->update('loyalty_points', $target, [
            'points'         => (int) $target->points + (int) $points->points,
            'total_earned'   => (int) $target->total_earned + (int) $points->total_earned,
            'total_redeemed' => (int) $target->total_redeemed + (int) $points->total_redeemed,
            'updated_at'     => now(),
        ]);
        $ctx->deleted('loyalty_points', [$points]);
        DB::table('loyalty_points')->where('id', $points->id)->delete();
        $ctx->count('امتیاز وفاداری', 'امتیاز به حساب ماندنی افزوده شد', (int) $points->points);
    }
}
