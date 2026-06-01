<?php

namespace App\Console\Commands;

use App\Services\ThemeService;
use Illuminate\Console\Command;

class ThemeActivate extends Command
{
    protected $signature = 'theme:activate {theme : نام slug قالب}';
    protected $description = 'فعال‌سازی یک قالب در پایگاه داده و پاک‌سازی cache';

    public function __construct(private ThemeService $themeService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $slug = $this->argument('theme');

        try {
            $theme = $this->themeService->activate($slug);
            $this->info("قالب '{$theme->name}' با موفقیت فعال شد.");
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            $this->error("قالب '{$slug}' در پایگاه داده ثبت نشده است. ابتدا Seeder را اجرا کنید.");
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
