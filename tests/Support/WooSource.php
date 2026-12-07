<?php

namespace Tests\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * دیتابیس وردپرس/ووکامرس ساختگی برای تست واردکننده‌ی ماژول آموزش — ۲۰۲۶-۱۲-۰۷.
 *
 * فقط ستون‌هایی که واردکننده می‌خواند، با نام و پیشوند وردپرس (`wp_`) و ذخیره‌ی سفارش در posts.
 * همه‌ی داده‌ی تست ساختگی است.
 */
final class WooSource
{
    /** نام اتصال مبدأ در تست */
    public const CONNECTION = 'woo_test';

    /**
     * اتصال sqlite حافظه‌ای و جدول‌ها.
     *
     * @return void
     */
    public static function boot(): void
    {
        config(['database.connections.' . self::CONNECTION => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false,
        ]]);
        DB::purge(self::CONNECTION);
        $schema = Schema::connection(self::CONNECTION);

        $schema->create('wp_users', function (Blueprint $t) {
            $t->unsignedBigInteger('ID')->primary();
            $t->string('user_login');
            $t->string('user_pass');
            $t->string('user_email');
            $t->string('user_registered')->default('2021-03-01 10:00:00');
            $t->string('user_activation_key')->default('');
            $t->string('display_name')->default('');
        });
        foreach (['wp_usermeta' => ['umeta_id', 'user_id'], 'wp_postmeta' => ['meta_id', 'post_id'], 'wp_commentmeta' => ['meta_id', 'comment_id'], 'wp_woocommerce_order_itemmeta' => ['meta_id', 'order_item_id']] as $table => [$key, $foreign]) {
            $schema->create($table, function (Blueprint $t) use ($key, $foreign) {
                $t->increments($key);
                $t->unsignedBigInteger($foreign);
                $t->string('meta_key');
                $t->text('meta_value')->nullable();
            });
        }
        $schema->create('wp_posts', function (Blueprint $t) {
            $t->unsignedBigInteger('ID')->primary();
            $t->string('post_type');
            $t->string('post_status')->default('publish');
            $t->string('post_name')->default('');
            $t->text('post_excerpt')->default('');
            $t->string('post_date_gmt')->default('2022-05-01 08:00:00');
            $t->string('post_modified_gmt')->default('2022-05-01 08:30:00');
        });
        $schema->create('wp_options', function (Blueprint $t) {
            $t->increments('option_id');
            $t->string('option_name');
            $t->text('option_value');
        });
        $schema->create('wp_woocommerce_order_items', function (Blueprint $t) {
            $t->unsignedBigInteger('order_item_id')->primary();
            $t->string('order_item_name');
            $t->string('order_item_type');
            $t->unsignedBigInteger('order_id');
        });
        $schema->create('wp_comments', function (Blueprint $t) {
            $t->unsignedBigInteger('comment_ID')->primary();
            $t->unsignedBigInteger('comment_post_ID');
            $t->text('comment_content');
            $t->string('comment_type');
            $t->string('comment_date_gmt')->default('2022-05-01 08:05:00');
        });

        self::db()->table('wp_options')->insert(['option_name' => 'woocommerce_currency', 'option_value' => 'IRT']);
    }

    /**
     * کاربر وردپرس با متاهایش.
     *
     * @param  int  $id
     * @param  string  $email
     * @param  string  $hash
     * @param  array<string, string>  $meta
     * @param  array<string, string>  $columns
     * @return void
     */
    public static function user(int $id, string $email, string $hash, array $meta = [], array $columns = []): void
    {
        self::db()->table('wp_users')->insert($columns + ['ID' => $id, 'user_login' => 'login' . $id, 'user_pass' => $hash, 'user_email' => $email]);
        foreach ($meta as $key => $value) {
            self::db()->table('wp_usermeta')->insert(['user_id' => $id, 'meta_key' => $key, 'meta_value' => $value]);
        }
    }

    /**
     * محصول ووکامرس.
     *
     * @param  int  $id
     * @param  string  $slug  همان‌طور که وردپرس ذخیره می‌کند (فارسی درصدی)
     * @return void
     */
    public static function product(int $id, string $slug): void
    {
        self::db()->table('wp_posts')->insert(['ID' => $id, 'post_type' => 'product', 'post_name' => $slug]);
    }

    /**
     * سفارش با قلم‌ها، متا و یادداشت‌ها.
     *
     * @param  int  $id
     * @param  string  $status  مثل `wc-completed`
     * @param  array<string, string|int>  $meta
     * @param  list<array{0: int, 1: string, 2: int|float, 3?: int}>  $items  [محصول، نام، جمع قلم، تعداد]
     * @param  array<string, string>  $post
     * @param  list<array{0: string, 1: bool}>  $notes  [متن، برای مشتری]
     * @return void
     */
    public static function order(int $id, string $status, array $meta, array $items = [], array $post = [], array $notes = []): void
    {
        self::db()->table('wp_posts')->insert($post + ['ID' => $id, 'post_type' => 'shop_order', 'post_status' => $status]);
        foreach ($meta as $key => $value) {
            self::db()->table('wp_postmeta')->insert(['post_id' => $id, 'meta_key' => $key, 'meta_value' => (string) $value]);
        }
        foreach ($items as $i => $item) {
            $itemId = $id * 100 + $i;
            self::db()->table('wp_woocommerce_order_items')->insert(['order_item_id' => $itemId, 'order_item_name' => $item[1], 'order_item_type' => 'line_item', 'order_id' => $id]);
            foreach (['_product_id' => $item[0], '_variation_id' => 0, '_qty' => $item[3] ?? 1, '_line_subtotal' => $item[2], '_line_total' => $item[2]] as $key => $value) {
                self::db()->table('wp_woocommerce_order_itemmeta')->insert(['order_item_id' => $itemId, 'meta_key' => $key, 'meta_value' => (string) $value]);
            }
        }
        foreach ($notes as $i => [$text, $customer]) {
            $noteId = $id * 100 + $i;
            self::db()->table('wp_comments')->insert(['comment_ID' => $noteId, 'comment_post_ID' => $id, 'comment_content' => $text, 'comment_type' => 'order_note']);
            if ($customer) {
                self::db()->table('wp_commentmeta')->insert(['comment_id' => $noteId, 'meta_key' => 'is_customer_note', 'meta_value' => '1']);
            }
        }
    }

    /**
     * سازنده‌ی کوئری روی مبدأ.
     *
     * @return \Illuminate\Database\Connection
     */
    public static function db(): \Illuminate\Database\Connection
    {
        return DB::connection(self::CONNECTION);
    }
}
