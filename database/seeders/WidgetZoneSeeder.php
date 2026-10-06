<?php

namespace Database\Seeders;

use App\Models\WidgetZone;
use Illuminate\Database\Seeder;

class WidgetZoneSeeder extends Seeder
{
    public function run(): void
    {
        $zones = [
            ['name' => 'footer-col-1', 'label' => 'فوتر ستون اول',  'description' => 'ستون اول فوتر سایت'],
            ['name' => 'footer-col-2', 'label' => 'فوتر ستون دوم',  'description' => 'ستون دوم فوتر سایت'],
            ['name' => 'footer-social', 'label' => 'فوتر — شبکه‌های اجتماعی', 'description' => 'جایگاه شبکه‌های اجتماعی در فوتر (جایگزین Newsletter سابق)'],
            ['name' => 'sidebar',      'label' => 'سایدبار',         'description' => 'سایدبار صفحات داخلی'],
            ['name' => 'header',       'label' => 'هدر',             'description' => 'ناحیه هدر سایت'],
            ['name' => 'offcanvas',    'label' => 'بوم خاموش',       'description' => 'ابزارک‌های پنل «نوار کناری بوم خاموش» در سربرگ'],
        ];

        foreach ($zones as $zone) {
            WidgetZone::firstOrCreate(['name' => $zone['name']], $zone);
        }
    }
}
