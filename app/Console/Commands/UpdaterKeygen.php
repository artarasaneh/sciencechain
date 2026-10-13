<?php

namespace App\Console\Commands;

use App\Updater\UpdateSignature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * ساخت جفت‌کلید امضای بسته‌های آپدیت — فقط یک بار، روی سیستم توسعه‌دهنده.
 *
 * کلید خصوصی خارج از ریپو ذخیره می‌شود (پیش‌فرض ~/.artacms/update-signing.key)
 * و کلید عمومی مستقیم در config/updater.php نوشته می‌شود تا commit شود.
 */
class UpdaterKeygen extends Command
{
    protected $signature = 'artacms:keygen
        {--path= : مسیر ذخیره‌ی کلید خصوصی (پیش‌فرض ~/.artacms/update-signing.key)}
        {--force : جایگزینی کلید موجود (سایت‌های نصب‌شده با کلید قبلی دیگر بسته‌ی جدید را نمی‌پذیرند)}';

    protected $description = 'ساخت جفت‌کلید Ed25519 برای امضای بسته‌های آپدیت ArtaCMS';

    /**
     * @return int
     */
    public function handle(): int
    {
        $keyPath    = $this->option('path') ?: self::defaultKeyPath();
        $configPath = config_path('updater.php');
        $config     = File::get($configPath);
        $hasPublic  = preg_match("/'public_key'\s*=>\s*'([^']+)'/", $config) === 1;

        if (! $this->option('force') && (File::exists($keyPath) || $hasPublic)) {
            $this->error('کلید امضا از قبل وجود دارد. تعویض کلید یعنی سایت‌هایی که کلید قبلی را دارند دیگر بسته‌ی جدید را نمی‌پذیرند.');
            $this->line('اگر واقعاً لازم است، با --force اجرا کنید (راهنما: docs/UPDATER.md ‹ تعویض کلید).');

            return self::FAILURE;
        }

        $pair = UpdateSignature::generateKeyPair();

        File::ensureDirectoryExists(dirname($keyPath), 0700);
        File::put($keyPath, $pair['secret'] . "\n");
        @chmod($keyPath, 0600);

        $updated = preg_replace(
            "/'public_key'\s*=>\s*'[^']*'/",
            "'public_key' => '" . $pair['public'] . "'",
            $config,
            1,
            $count,
        );
        if ($count !== 1) {
            $this->error("خط 'public_key' در {$configPath} پیدا نشد؛ کلید عمومی را دستی بنویسید: {$pair['public']}");

            return self::FAILURE;
        }
        File::put($configPath, $updated);

        $this->info('جفت‌کلید ساخته شد.');
        $this->line("کلید خصوصی: {$keyPath}");
        $this->line('کلید عمومی در config/updater.php نوشته شد — این فایل را commit کنید.');
        $this->warn('⚠️ از کلید خصوصی نسخه‌ی پشتیبان امن (خارج از این کامپیوتر) نگه دارید و هرگز commit یا ارسالش نکنید.');
        $this->warn('   گم شدنش یعنی دیگر نمی‌توانید برای سایت‌های فعلی مشتری‌ها آپدیت معتبر بسازید.');

        return self::SUCCESS;
    }

    /**
     * @return string
     */
    public static function defaultKeyPath(): string
    {
        $home = getenv('HOME') ?: getenv('USERPROFILE') ?: sys_get_temp_dir();

        return rtrim($home, '/\\') . '/.artacms/update-signing.key';
    }
}
