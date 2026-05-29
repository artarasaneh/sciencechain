<?php

namespace Database\Seeders;

use App\Models\Tag;
use Illuminate\Database\Seeder;

class TagSeeder extends Seeder
{
    public function run(): void
    {
        $tags = [
            ['name' => 'PHP',         'slug' => 'php',         'color' => '#7c3aed', 'description' => 'زبان برنامه‌نویسی PHP'],
            ['name' => 'Laravel',     'slug' => 'laravel',     'color' => '#ef4444', 'description' => 'فریم‌ورک PHP لاراول'],
            ['name' => 'JavaScript',  'slug' => 'javascript',  'color' => '#eab308', 'description' => 'زبان برنامه‌نویسی JavaScript'],
            ['name' => 'TypeScript',  'slug' => 'typescript',  'color' => '#3b82f6', 'description' => 'TypeScript'],
            ['name' => 'React',       'slug' => 'react',       'color' => '#06b6d4', 'description' => 'کتابخانه React'],
            ['name' => 'Vue.js',      'slug' => 'vuejs',       'color' => '#10b981', 'description' => 'فریم‌ورک Vue.js'],
            ['name' => 'Python',      'slug' => 'python',      'color' => '#f59e0b', 'description' => 'زبان برنامه‌نویسی Python'],
            ['name' => 'Docker',      'slug' => 'docker',      'color' => '#0ea5e9', 'description' => 'پلتفرم Docker'],
            ['name' => 'Linux',       'slug' => 'linux',       'color' => '#78716c', 'description' => 'سیستم عامل Linux'],
            ['name' => 'Git',         'slug' => 'git',         'color' => '#f97316', 'description' => 'سیستم کنترل نسخه Git'],
            ['name' => 'MySQL',       'slug' => 'mysql',       'color' => '#0284c7', 'description' => 'پایگاه داده MySQL'],
            ['name' => 'Redis',       'slug' => 'redis',       'color' => '#dc2626', 'description' => 'پایگاه داده Redis'],
            ['name' => 'API',         'slug' => 'api',         'color' => '#8b5cf6', 'description' => 'طراحی و توسعه API'],
            ['name' => 'CSS',         'slug' => 'css',         'color' => '#2563eb', 'description' => 'زبان CSS'],
            ['name' => 'Tailwind',    'slug' => 'tailwind',    'color' => '#0891b2', 'description' => 'فریم‌ورک Tailwind CSS'],
            ['name' => 'Node.js',     'slug' => 'nodejs',      'color' => '#16a34a', 'description' => 'پلتفرم Node.js'],
            ['name' => 'DevOps',      'slug' => 'devops',      'color' => '#64748b', 'description' => 'فرهنگ و ابزارهای DevOps'],
            ['name' => 'هوش مصنوعی', 'slug' => 'ai',          'color' => '#a21caf', 'description' => 'هوش مصنوعی و یادگیری ماشین'],
            ['name' => 'امنیت',      'slug' => 'security',    'color' => '#b91c1c', 'description' => 'امنیت وب و نرم‌افزار'],
            ['name' => 'معماری',     'slug' => 'architecture', 'color' => '#92400e', 'description' => 'معماری نرم‌افزار'],
        ];

        foreach ($tags as $tag) {
            Tag::updateOrCreate(['slug' => $tag['slug']], $tag);
        }
    }
}
