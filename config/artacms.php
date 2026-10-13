<?php

return [

    'name'        => 'ArtaCMS',
    // تک منبع نسخه = فایل VERSION ریشه (همراه هر بسته‌ی آپدیت عوض می‌شود)
    'version'     => trim((string) @file_get_contents(base_path('VERSION'))) ?: '0.0.0',
    'homepage'    => 'https://artarasaneh.com',
    'author'      => 'Maryam Goharzad',

    'builder' => [
        'name'    => 'ArtMentor',
        'version' => '1.0.0',
    ],

];
