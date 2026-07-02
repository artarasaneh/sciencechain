<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * صف تلاش مجدد محلی — اگر TouchVitrine موقتاً در دسترس نباشد، تغییرات اینجا ذخیره
 * و توسط WP-Cron هر ۵ دقیقه دوباره ارسال می‌شوند (طبق بخش ۶ اسپک: "local retry queue").
 */
class Touchvers_Retry_Queue
{
    const TABLE          = 'touchvers_retry_queue';
    const MAX_ATTEMPTS   = 10;
    const CRON_HOOK      = 'touchvers_retry_queue_process';
    const CRON_INTERVAL  = 'touchvers_five_minutes';

    public static function table_name(): string
    {
        global $wpdb;

        return $wpdb->prefix . self::TABLE;
    }

    public static function create_table(): void
    {
        global $wpdb;

        $table           = self::table_name();
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            endpoint VARCHAR(255) NOT NULL,
            payload LONGTEXT NOT NULL,
            attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            last_error TEXT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id)
        ) {$charset_collate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    public static function push(string $endpoint, array $payload): void
    {
        global $wpdb;

        $wpdb->insert(self::table_name(), [
            'endpoint'   => $endpoint,
            'payload'    => wp_json_encode($payload),
            'attempts'   => 0,
            'created_at' => current_time('mysql', true),
        ]);
    }

    public static function schedule_cron(): void
    {
        if (!wp_next_scheduled(self::CRON_HOOK)) {
            wp_schedule_event(time() + 300, self::CRON_INTERVAL, self::CRON_HOOK);
        }
    }

    public static function unschedule_cron(): void
    {
        $timestamp = wp_next_scheduled(self::CRON_HOOK);
        if ($timestamp) {
            wp_unschedule_event($timestamp, self::CRON_HOOK);
        }
    }

    public static function init_cron(): void
    {
        add_filter('cron_schedules', function ($schedules) {
            $schedules[self::CRON_INTERVAL] = [
                'interval' => 300,
                'display'  => __('Every 5 minutes (TouchVers retry queue)', 'touchvers'),
            ];

            return $schedules;
        });

        add_action(self::CRON_HOOK, [__CLASS__, 'process_queue']);
    }

    public static function process_queue(): void
    {
        global $wpdb;

        $table = self::table_name();
        $rows  = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$table} WHERE attempts < %d ORDER BY id ASC LIMIT 20",
                self::MAX_ATTEMPTS,
            ),
        );

        if (empty($rows)) {
            return;
        }

        foreach ($rows as $row) {
            $payload = json_decode($row->payload, true);
            $result  = Touchvers_Sync::send_raw($row->endpoint, is_array($payload) ? $payload : []);

            if ($result === true) {
                $wpdb->delete($table, ['id' => $row->id]);

                continue;
            }

            $wpdb->update(
                $table,
                [
                    'attempts'   => (int) $row->attempts + 1,
                    'last_error' => is_string($result) ? $result : 'unknown error',
                ],
                ['id' => $row->id],
            );
        }
    }
}
