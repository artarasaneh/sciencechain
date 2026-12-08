<?php

namespace Modules\BalePay\Console;

use Illuminate\Console\Command;
use Modules\BalePay\Services\BaleClient;
use Throwable;

/**
 * ثبت، بررسی و حذف وب‌هوک بازوی بله از خط فرمان — ۲۰۲۶-۱۲-۰۷.
 *
 * بدون این دستور، روز راه‌اندازی باید `setWebhook` را دستی صدا زد، یعنی توکن بازو را در
 * نوار آدرس مرورگر نوشت (و در تاریخچه‌اش گذاشت). اینجا آدرس از خود مسیر `bale-pay.webhook`
 * و `APP_URL` ساخته می‌شود و پیش از ارسال سنجیده می‌شود: بله فقط HTTPS روی پورت ۴۴۳ یا ۸۸
 * را صدا می‌زند. توکن بازو و راز وب‌هوک هرگز در خروجی چاپ نمی‌شوند.
 */
class BaleWebhookCommand extends Command
{
    /** @var string */
    protected $signature = 'bale-pay:webhook
        {--set : وب‌هوک را روی آدرس همین سایت ثبت می‌کند}
        {--remove : وب‌هوک را حذف می‌کند؛ تا ثبت دوباره هیچ پرداختی تأیید نمی‌شود}
        {--force : حذف بدون پرسش}';

    /** @var string */
    protected $description = 'وب‌هوک بازوی «پرداخت با بله» را نشان می‌دهد، ثبت یا حذف می‌کند';

    /** پورت‌هایی که بله وب‌هوک را رویشان صدا می‌زند */
    private const PORTS = [443, 88];

    /**
     * بدون گزینه فقط وضعیت را نشان می‌دهد؛ `--set` ثبت و `--remove` حذف می‌کند.
     *
     * @param  \Modules\BalePay\Services\BaleClient  $client
     * @return int
     */
    public function handle(BaleClient $client): int
    {
        try {
            if ($this->option('set')) {
                return $this->set($client);
            }

            if ($this->option('remove')) {
                return $this->remove($client);
            }

            return $this->show($client);
        } catch (Throwable $e) {
            // پیام خطای اتصال آدرس کامل درخواست را دارد و توکن بازو بخشی از همان آدرس است
            $this->error($this->mask($e->getMessage()));

            return self::FAILURE;
        }
    }

    /**
     * وب‌هوک را روی مسیر همین سایت ثبت و نتیجه را از خود بله می‌خواند.
     *
     * @param  \Modules\BalePay\Services\BaleClient  $client
     * @return int
     */
    private function set(BaleClient $client): int
    {
        $url = $this->expectedUrl();

        if ($url === null) {
            $this->error('BALE_WEBHOOK_SECRET خالی است؛ بدون راز، هر کسی می‌توانست پرداخت جعلی به وب‌هوک بفرستد.');

            return self::FAILURE;
        }

        $problem = $this->unreachableReason($url);
        if ($problem !== null) {
            $this->error($problem);

            return self::FAILURE;
        }

        $client->call('setWebhook', ['url' => $url]);
        $this->info('وب‌هوک ثبت شد: ' . $this->mask($url));

        return $this->show($client);
    }

    /**
     * وب‌هوک را برمی‌دارد (بله «deleteWebhook» ندارد؛ `setWebhook` با آدرس خالی همین کار را می‌کند).
     *
     * @param  \Modules\BalePay\Services\BaleClient  $client
     * @return int
     */
    private function remove(BaleClient $client): int
    {
        if (! $this->option('force')
            && ! $this->confirm('وب‌هوک حذف شود؟ تا ثبت دوباره هیچ پرداخت بله‌ای تأیید نمی‌شود.', false)) {
            $this->line('کاری انجام نشد.');

            return self::SUCCESS;
        }

        $client->call('setWebhook', ['url' => '']);
        $this->warn('وب‌هوک حذف شد. پرداخت با بله تا اجرای «bale-pay:webhook --set» کار نمی‌کند.');

        return self::SUCCESS;
    }

    /**
     * وضعیت فعلی از `getWebhookInfo` و مقایسه با آدرسی که این سایت انتظار دارد.
     *
     * @param  \Modules\BalePay\Services\BaleClient  $client
     * @return int
     */
    private function show(BaleClient $client): int
    {
        $info = (array) $client->call('getWebhookInfo');
        $current = (string) ($info['url'] ?? '');
        $expected = $this->expectedUrl();

        if ($current === '') {
            $this->warn('وب‌هوکی ثبت نشده؛ بله پرداخت‌ها را به این سایت خبر نمی‌دهد. برای ثبت: php artisan bale-pay:webhook --set');
        } elseif ($expected !== null && hash_equals($expected, $current)) {
            $this->info('وب‌هوک روی همین سایت است: ' . $this->mask($current));
        } else {
            $this->warn('وب‌هوک به آدرس دیگری اشاره می‌کند: ' . $this->mask($current));
            $this->line('آدرس مورد انتظار این سایت: ' . ($expected === null ? '(BALE_WEBHOOK_SECRET خالی است)' : $this->mask($expected)));
        }

        $pending = (int) ($info['pending_update_count'] ?? 0);
        if ($pending > 0) {
            $this->line("آپدیت‌های تحویل‌نشده: {$pending}");
        }

        if (! empty($info['last_error_message'])) {
            $when = isset($info['last_error_date']) ? date('Y-m-d H:i', (int) $info['last_error_date']) . ' — ' : '';
            $this->warn('آخرین خطای تحویل: ' . $when . $this->mask((string) $info['last_error_message']));
        }

        return self::SUCCESS;
    }

    /**
     * آدرس وب‌هوک این سایت، یا null وقتی راز وب‌هوک تنظیم نشده.
     *
     * ریشه‌ی آدرس در خط فرمان از `APP_URL` می‌آید.
     *
     * @return string|null
     */
    private function expectedUrl(): ?string
    {
        $secret = (string) config('bale-pay.webhook_secret', '');

        return $secret === '' ? null : route('bale-pay.webhook', ['secret' => $secret]);
    }

    /**
     * اگر بله نتواند این آدرس را صدا بزند، دلیلش؛ وگرنه null.
     *
     * @param  string  $url
     * @return string|null
     */
    private function unreachableReason(string $url): ?string
    {
        $parts = parse_url($url) ?: [];

        if (($parts['scheme'] ?? '') !== 'https') {
            return 'بله فقط آدرس HTTPS را صدا می‌زند؛ APP_URL را روی آدرس https سایت بگذارید (الان: ' . $this->mask($url) . ').';
        }

        $host = (string) ($parts['host'] ?? '');
        if ($host === '' || $host === 'localhost' || filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return 'آدرس وب‌هوک باید دامنه‌ی عمومی سایت باشد، نه ' . ($host === '' ? 'آدرس خالی' : $host) . '.';
        }

        $port = (int) ($parts['port'] ?? 443);
        if (! in_array($port, self::PORTS, true)) {
            return "بله وب‌هوک را فقط روی پورت ۴۴۳ یا ۸۸ صدا می‌زند، نه {$port}.";
        }

        return null;
    }

    /**
     * توکن بازو و راز وب‌هوک را از متن خروجی برمی‌دارد.
     *
     * @param  string  $text
     * @return string
     */
    private function mask(string $text): string
    {
        foreach ([(string) config('bale-pay.bot_token', ''), (string) config('bale-pay.webhook_secret', '')] as $secret) {
            if ($secret !== '') {
                $text = str_replace($secret, '***', $text);
            }
        }

        // راز ناشناخته‌ای که سایت دیگری ثبت کرده هم چاپ نشود
        return (string) preg_replace('#(/webhooks/bale/)[^/?\s]+#u', '$1***', $text);
    }
}
