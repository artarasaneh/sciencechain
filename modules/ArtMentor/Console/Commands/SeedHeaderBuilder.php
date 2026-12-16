<?php

namespace Modules\ArtMentor\Console\Commands;

use App\Models\Page;
use Illuminate\Console\Command;
use Modules\ArtMentor\Support\HeaderSample;

/**
 * یک هدر نمونه با همه 5 widget هدر می‌سازد
 * اجرا: php artisan header:seed
 */
class SeedHeaderBuilder extends Command
{
    protected $signature   = 'header:seed {--force : صفحه موجود را نیز بازنویسی کند}';
    protected $description = 'هدر نمونه با لوگو، منو، جستجو، سبد خرید و دکمه CTA می‌سازد';

    public function handle(): int
    {
        $existing = Page::where('slug', '__header__')->first();

        if ($existing && !$this->option('force')) {
            $this->warn('صفحه __header__ از قبل وجود دارد. برای بازنویسی --force را اضافه کنید.');
            return self::FAILURE;
        }

        // همان نمونه‌ی /admin/header-builder/seed (یک منبع: Support\HeaderSample)
        $config = HeaderSample::config();

        Page::updateOrCreate(
            ['slug' => '__header__'],
            [
                'title'   => 'Header Builder',
                'status'  => 'published',
                'content' => '',
                'config'  => $config,
            ]
        );

        $this->info('✅ هدر نمونه با موفقیت ساخته شد.');
        $this->line('');
        $this->line('  widget‌های فعال:');
        $this->line('  ✓ site-logo     — لوگوی سایت (از settings خوانده می‌شود)');
        $this->line('  ✓ nav-menu      — منوی main_menu');
        $this->line('  ✓ search-bar    — جستجو با /search');
        $this->line('  ✓ cart-menu     — سبد خرید منو (لینک به صفحه‌ی سبد، با حباب تعداد)');
        $this->line('  ✓ header-button — دکمه «تماس با ما»');
        $this->line('');
        $this->line('برای ویرایش: /admin/header-builder');

        return self::SUCCESS;
    }
}
