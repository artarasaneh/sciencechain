<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            SettingSeeder::class,
            CategorySeeder::class,
            TagSeeder::class,
            PostSeeder::class,
            PageSeeder::class,
            CommentSeeder::class,
            MenuSeeder::class,
            ProductSeeder::class,
            WidgetZoneSeeder::class,
        ]);
    }
}
