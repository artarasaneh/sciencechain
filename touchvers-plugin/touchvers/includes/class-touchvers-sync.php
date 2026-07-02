<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handshake اولیه + push افزایشی به بخش ۵.۱ و ۵.۲ اسپک TouchVitrine.
 * هوک‌های ووکامرس را برای ساخت/ویرایش/تغییر موجودی/حذف محصول و variation گوش می‌دهد.
 */
class Touchvers_Sync
{
    public static function init(): void
    {
        add_action('woocommerce_update_product', [__CLASS__, 'on_product_saved']);
        add_action('woocommerce_new_product', [__CLASS__, 'on_product_saved']);

        add_action('woocommerce_update_product_variation', [__CLASS__, 'on_variation_saved']);
        add_action('woocommerce_new_product_variation', [__CLASS__, 'on_variation_saved']);

        // تغییر آنی موجودی (مثلاً هنگام ثبت سفارش) بدون save کامل محصول
        add_action('woocommerce_product_set_stock', [__CLASS__, 'on_product_saved']);
        add_action('woocommerce_variation_set_stock', [__CLASS__, 'on_variation_saved']);

        add_action('wp_trash_post', [__CLASS__, 'on_post_deleted']);
        add_action('before_delete_post', [__CLASS__, 'on_post_deleted']);
    }

    public static function on_product_saved($product_id): void
    {
        $product = wc_get_product($product_id);

        if (!$product || $product->is_type('variation')) {
            return;
        }

        self::push([Touchvers_Product_Payload::build($product, 'upsert')]);
    }

    public static function on_variation_saved($variation_id): void
    {
        $variation = wc_get_product($variation_id);

        if (!$variation) {
            return;
        }

        self::push([Touchvers_Product_Payload::build($variation, 'upsert')]);
    }

    public static function on_post_deleted($post_id): void
    {
        $post = get_post($post_id);

        if (!$post || !in_array($post->post_type, ['product', 'product_variation'], true)) {
            return;
        }

        self::push([[
            'external_product_id' => (int) $post_id,
            'action'               => 'delete',
        ]]);
    }

    /** ارسال یک batch محصول به /sync/products — در صورت شکست، در صف retry ذخیره می‌شود */
    public static function push(array $products): void
    {
        if (!self::is_configured()) {
            return;
        }

        $endpoint = '/api/v1/aggregator/sync/products';
        $result   = self::send($endpoint, $products);

        if ($result !== true) {
            Touchvers_Retry_Queue::push($endpoint, $products);
        }
    }

    /** فراخوانی یک‌باره handshake — روی ذخیره تنظیمات صدا زده می‌شود */
    public static function handshake(): array
    {
        if (!self::is_configured()) {
            return ['success' => false, 'message' => __('تنظیمات کامل نیست.', 'touchvers')];
        }

        $body = wp_json_encode([
            'site_url'   => home_url(),
            'wc_version' => defined('WC_VERSION') ? WC_VERSION : null,
            'wp_version' => get_bloginfo('version'),
        ]);

        $response = self::request('/api/v1/aggregator/handshake', $body);

        if (is_wp_error($response)) {
            return ['success' => false, 'message' => $response->get_error_message()];
        }

        $code = wp_remote_retrieve_response_code($response);

        if ($code === 200) {
            return ['success' => true];
        }

        return ['success' => false, 'message' => sprintf('HTTP %d — %s', $code, wp_remote_retrieve_body($response))];
    }

    /** استفاده‌شده توسط صف retry برای تلاش مجدد یک payload ذخیره‌شده */
    public static function send_raw(string $endpoint, array $payload)
    {
        return self::send($endpoint, $payload);
    }

    private static function send(string $endpoint, array $payload)
    {
        $body     = wp_json_encode($payload);
        $response = self::request($endpoint, $body);

        if (is_wp_error($response)) {
            return $response->get_error_message();
        }

        $code = wp_remote_retrieve_response_code($response);

        if ($code >= 200 && $code < 300) {
            return true;
        }

        return sprintf('HTTP %d — %s', $code, wp_remote_retrieve_body($response));
    }

    private static function request(string $endpoint, string $raw_body)
    {
        $secret    = Touchvers_Settings::secret_key();
        $site_id   = Touchvers_Settings::site_id();
        $base      = Touchvers_Settings::base_url();
        $signature = Touchvers_HMAC::sign($raw_body, $secret);

        return wp_remote_post($base . $endpoint, [
            'headers' => [
                'Content-Type'     => 'application/json',
                'X-Site-Id'        => $site_id,
                'X-Signature'      => $signature,
                'X-Plugin-Version' => TOUCHVERS_VERSION,
            ],
            'body'    => $raw_body,
            'timeout' => 15,
        ]);
    }

    public static function is_configured(): bool
    {
        return (bool) (Touchvers_Settings::base_url() && Touchvers_Settings::site_id() && Touchvers_Settings::secret_key());
    }
}
