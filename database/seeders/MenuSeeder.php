<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $mainMenuItems = [
            ['label' => 'خانه',       'url' => '/',        'children' => []],
            ['label' => 'فروشگاه',    'url' => '/shop',    'children' => []],
            ['label' => 'وبلاگ',      'url' => '/blog',    'children' => []],
            ['label' => 'درباره ما',  'url' => '/about',   'children' => []],
            ['label' => 'تماس با ما', 'url' => '/contact', 'children' => []],
        ];

        Menu::updateOrCreate(
            ['location' => 'main_menu'],
            ['name' => 'منوی اصلی سایت', 'items' => $mainMenuItems]
        );

        Menu::updateOrCreate(
            ['location' => 'header'],
            [
                'name'  => 'منوی هدر',
                'items' => $mainMenuItems,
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
