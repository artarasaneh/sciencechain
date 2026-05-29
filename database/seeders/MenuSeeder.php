<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        Menu::updateOrCreate(
            ['location' => 'header'],
            [
                'name'  => 'منوی اصلی',
                'items' => [
                    ['label' => 'درباره ما',  'url' => '/page/about-us',  'target' => ''],
                    ['label' => 'تماس با ما', 'url' => '/page/contact',   'target' => ''],
                ],
            ]
        );

        Menu::updateOrCreate(
            ['location' => 'footer'],
            [
                'name'  => 'منوی فوتر',
                'items' => [
                    ['label' => 'درباره ما',       'url' => '/page/about-us',        'target' => ''],
                    ['label' => 'تماس با ما',      'url' => '/page/contact',         'target' => ''],
                    ['label' => 'حریم خصوصی',      'url' => '/page/privacy-policy',  'target' => ''],
                    ['label' => 'قوانین و مقررات', 'url' => '/page/terms-of-service','target' => ''],
                ],
            ]
        );
    }
}
