<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name'         => 'sara.moradi',
                'display_name' => 'سارا مرادی',
                'email'        => 'sara@techblog.ir',
                'password'     => Hash::make('password'),
                'bio'          => 'توسعه‌دهنده فرانت‌اند با ۵ سال تجربه در React و Vue.js. علاقه‌مند به UI/UX و طراحی سیستم.',
                'is_active'    => true,
                'role'         => 'editor',
            ],
            [
                'name'         => 'ali.hosseini',
                'display_name' => 'علی حسینی',
                'email'        => 'ali@techblog.ir',
                'password'     => Hash::make('password'),
                'bio'          => 'توسعه‌دهنده بک‌اند با تخصص در PHP و Laravel. علاقه‌مند به معماری نرم‌افزار و بهینه‌سازی.',
                'is_active'    => true,
                'role'         => 'author',
            ],
            [
                'name'         => 'mina.karimi',
                'display_name' => 'مینا کریمی',
                'email'        => 'mina@techblog.ir',
                'password'     => Hash::make('password'),
                'bio'          => 'محقق هوش مصنوعی و یادگیری ماشین. دانش‌آموخته مهندسی کامپیوتر.',
                'is_active'    => true,
                'role'         => 'author',
            ],
        ];

        foreach ($users as $data) {
            $role = $data['role'];
            unset($data['role']);

            if (! User::where('email', $data['email'])->exists()) {
                $user = User::create($data);
                $user->assignRole($role);
            }
        }
    }
}
