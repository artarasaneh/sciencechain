<?php

namespace Database\Seeders;

use App\Models\Theme;
use Illuminate\Database\Seeder;

class ThemeSeeder extends Seeder
{
    public function run(): void
    {
        Theme::firstOrCreate(
            ['slug' => 'default-shop'],
            [
                'name'          => 'Default Shop (RTL)',
                'description'   => 'قالب فروشگاه پیش‌فرض با پشتیبانی RTL — تبدیل‌شده از Red Parts',
                'preview_image' => null,
                'is_active'     => true,
                'version'       => '1.0.0',
                'author'        => 'Kos (adapted for RTL)',
            ]
        );
    }
}
