<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ThemeInstall extends Command
{
    protected $signature = 'theme:install {theme : نام slug قالب}';
    protected $description = 'نصب یک قالب: کپی assets از resources/themes به public/themes';

    public function handle(): int
    {
        $theme  = $this->argument('theme');
        $source = resource_path("themes/{$theme}/assets");
        $dest   = public_path("themes/{$theme}");

        if (! File::isDirectory($source)) {
            $this->error("پوشه assets قالب '{$theme}' پیدا نشد: {$source}");
            return self::FAILURE;
        }

        File::ensureDirectoryExists($dest);
        File::copyDirectory($source, $dest);

        $this->info("قالب '{$theme}' با موفقیت نصب شد.");
        $this->line("Assets در مسیر زیر کپی شدند: {$dest}");

        return self::SUCCESS;
    }
}
