<?php
/**
 * Plugin Name: TouchVers
 * Plugin URI: https://artarasaneh.com
 * Description: اتصال فروشگاه ووکامرس این سایت به تجمیع‌کننده TouchVitrine — همگام‌سازی خودکار محصولات، قیمت، موجودی و تنوع‌ها.
 * Version: 1.0.0
 * Author: ArtaRasaneh
 * Text Domain: touchvers
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * License: MIT
 */

if (!defined('ABSPATH')) {
    exit;
}

define('TOUCHVERS_VERSION', '1.0.0');
define('TOUCHVERS_PLUGIN_FILE', __FILE__);
define('TOUCHVERS_PLUGIN_DIR', plugin_dir_path(__FILE__));

add_action('plugins_loaded', function () {
    if (!class_exists('WooCommerce')) {
        add_action('admin_notices', function () {
            echo '<div class="notice notice-error"><p>'
                . esc_html__('TouchVers نیازمند فعال بودن ووکامرس است.', 'touchvers')
                . '</p></div>';
        });

        return;
    }

    require_once TOUCHVERS_PLUGIN_DIR . 'includes/class-touchvers-hmac.php';
    require_once TOUCHVERS_PLUGIN_DIR . 'includes/class-touchvers-retry-queue.php';
    require_once TOUCHVERS_PLUGIN_DIR . 'includes/class-touchvers-product-payload.php';
    require_once TOUCHVERS_PLUGIN_DIR . 'includes/class-touchvers-settings.php';
    require_once TOUCHVERS_PLUGIN_DIR . 'includes/class-touchvers-sync.php';
    require_once TOUCHVERS_PLUGIN_DIR . 'includes/class-touchvers-rest.php';

    Touchvers_Settings::init();
    Touchvers_Sync::init();
    Touchvers_REST::init();
    Touchvers_Retry_Queue::init_cron();
});

register_activation_hook(__FILE__, function () {
    require_once plugin_dir_path(__FILE__) . 'includes/class-touchvers-retry-queue.php';
    Touchvers_Retry_Queue::create_table();
    Touchvers_Retry_Queue::schedule_cron();
});

register_deactivation_hook(__FILE__, function () {
    require_once plugin_dir_path(__FILE__) . 'includes/class-touchvers-retry-queue.php';
    Touchvers_Retry_Queue::unschedule_cron();
});
