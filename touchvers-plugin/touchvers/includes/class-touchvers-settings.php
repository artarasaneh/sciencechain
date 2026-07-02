<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * صفحه تنظیمات ادمین — آدرس TouchVitrine، site_id، کلید مخفی. ذخیره = اجرای handshake.
 */
class Touchvers_Settings
{
    const OPTION_GROUP       = 'touchvers_settings';
    const OPT_BASE_URL       = 'touchvers_base_url';
    const OPT_SITE_ID        = 'touchvers_site_id';
    const OPT_SECRET_KEY     = 'touchvers_secret_key';
    const OPT_LAST_HANDSHAKE = 'touchvers_last_handshake_status';

    public static function init(): void
    {
        add_action('admin_menu', [__CLASS__, 'add_menu']);
        add_action('admin_post_touchvers_save_settings', [__CLASS__, 'handle_save']);
    }

    public static function add_menu(): void
    {
        add_menu_page(
            __('TouchVers', 'touchvers'),
            __('TouchVers', 'touchvers'),
            'manage_woocommerce',
            'touchvers',
            [__CLASS__, 'render_page'],
            'dashicons-admin-links',
        );
    }

    public static function base_url(): string
    {
        return rtrim((string) get_option(self::OPT_BASE_URL, ''), '/');
    }

    public static function site_id(): string
    {
        return (string) get_option(self::OPT_SITE_ID, '');
    }

    public static function secret_key(): string
    {
        return (string) get_option(self::OPT_SECRET_KEY, '');
    }

    public static function handle_save(): void
    {
        if (!current_user_can('manage_woocommerce') || !check_admin_referer('touchvers_save_settings')) {
            wp_die(esc_html__('دسترسی غیرمجاز.', 'touchvers'));
        }

        update_option(self::OPT_BASE_URL, esc_url_raw(wp_unslash($_POST['touchvers_base_url'] ?? '')));
        update_option(self::OPT_SITE_ID, sanitize_text_field(wp_unslash($_POST['touchvers_site_id'] ?? '')));

        // فقط اگر فیلد کلید مخفی خالی نبود آپدیت کن — تا هربار سیو فرم، کلید فعلی پاک نشود
        if (!empty($_POST['touchvers_secret_key'])) {
            update_option(self::OPT_SECRET_KEY, sanitize_text_field(wp_unslash($_POST['touchvers_secret_key'])));
        }

        $result = Touchvers_Sync::handshake();
        update_option(self::OPT_LAST_HANDSHAKE, $result);

        wp_safe_redirect(add_query_arg(['page' => 'touchvers', 'saved' => '1'], admin_url('admin.php')));
        exit;
    }

    public static function render_page(): void
    {
        $last = get_option(self::OPT_LAST_HANDSHAKE, null);
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('تنظیمات TouchVers', 'touchvers'); ?></h1>

            <?php if (isset($_GET['saved'])) : ?>
                <div class="notice notice-<?php echo !empty($last['success']) ? 'success' : 'error'; ?>">
                    <p>
                        <?php if (!empty($last['success'])) : ?>
                            <?php esc_html_e('تنظیمات ذخیره شد و handshake با موفقیت انجام شد.', 'touchvers'); ?>
                        <?php else : ?>
                            <?php
                            printf(
                                /* translators: %s: error message returned from TouchVitrine */
                                esc_html__('تنظیمات ذخیره شد اما handshake ناموفق بود: %s', 'touchvers'),
                                esc_html($last['message'] ?? '')
                            );
                            ?>
                        <?php endif; ?>
                    </p>
                </div>
            <?php endif; ?>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="touchvers_save_settings">
                <?php wp_nonce_field('touchvers_save_settings'); ?>

                <table class="form-table">
                    <tr>
                        <th><label for="touchvers_base_url"><?php esc_html_e('آدرس TouchVitrine', 'touchvers'); ?></label></th>
                        <td>
                            <input type="url" id="touchvers_base_url" name="touchvers_base_url" class="regular-text"
                                   value="<?php echo esc_attr(self::base_url()); ?>"
                                   placeholder="https://touchvitrine.example.com" required>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="touchvers_site_id"><?php esc_html_e('Site ID', 'touchvers'); ?></label></th>
                        <td>
                            <input type="text" id="touchvers_site_id" name="touchvers_site_id" class="regular-text"
                                   value="<?php echo esc_attr(self::site_id()); ?>" required>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="touchvers_secret_key"><?php esc_html_e('کلید مخفی (Secret Key)', 'touchvers'); ?></label></th>
                        <td>
                            <input type="password" id="touchvers_secret_key" name="touchvers_secret_key" class="regular-text"
                                   placeholder="<?php echo self::secret_key() ? esc_attr__('برای تغییر وارد کنید — خالی یعنی بدون تغییر', 'touchvers') : ''; ?>"
                                   autocomplete="new-password">
                            <p class="description">
                                <?php esc_html_e('این مقدار در پنل فروشنده TouchVitrine فقط یک‌بار نمایش داده می‌شود؛ همان‌جا کپی کن.', 'touchvers'); ?>
                            </p>
                        </td>
                    </tr>
                </table>

                <?php submit_button(__('ذخیره و اتصال (Handshake)', 'touchvers')); ?>
            </form>
        </div>
        <?php
    }
}
