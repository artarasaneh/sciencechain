<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name'             => 'برنامه‌نویسی',
                'slug'             => 'programming',
                'description'      => 'آموزش زبان‌های برنامه‌نویسی، الگوریتم‌ها و بهترین شیوه‌های کدنویسی',
                'meta_title'       => 'برنامه‌نویسی — وبلاگ نمونه',
                'meta_description' => 'مقالات و آموزش‌های برنامه‌نویسی به زبان فارسی',
                'order_column'     => 1,
                'is_active'        => true,
            ],
            [
                'name'             => 'طراحی وب',
                'slug'             => 'web-design',
                'description'      => 'آموزش HTML، CSS، JavaScript و فریم‌ورک‌های فرانت‌اند',
                'meta_title'       => 'طراحی وب — وبلاگ نمونه',
                'meta_description' => 'آموزش جامع طراحی و توسعه وب به زبان فارسی',
                'order_column'     => 2,
                'is_active'        => true,
            ],
            [
                'name'             => 'هوش مصنوعی',
                'slug'             => 'artificial-intelligence',
                'description'      => 'مقالات هوش مصنوعی، یادگیری ماشین و پردازش زبان طبیعی',
                'meta_title'       => 'هوش مصنوعی — وبلاگ نمونه',
                'meta_description' => 'اخبار و آموزش‌های هوش مصنوعی و یادگیری ماشین',
                'order_column'     => 3,
                'is_active'        => true,
            ],
            [
                'name'             => 'امنیت سایبری',
                'slug'             => 'cybersecurity',
                'description'      => 'آموزش امنیت وب، تست نفوذ و محافظت از داده‌ها',
                'meta_title'       => 'امنیت سایبری — وبلاگ نمونه',
                'meta_description' => 'آموزش امنیت سایبری و بهترین شیوه‌های حفاظت از داده',
                'order_column'     => 4,
                'is_active'        => true,
            ],
            [
                'name'             => 'توسعه موبایل',
                'slug'             => 'mobile-development',
                'description'      => 'آموزش توسعه اپلیکیشن‌های Android، iOS و Cross-Platform',
                'meta_title'       => 'توسعه موبایل — وبلاگ نمونه',
                'meta_description' => 'آموزش توسعه اپلیکیشن موبایل برای iOS و Android',
                'order_column'     => 5,
                'is_active'        => true,
            ],
            [
                'name'             => 'ابزار و نرم‌افزار',
                'slug'             => 'tools-software',
                'description'      => 'معرفی ابزارهای توسعه، IDE ها و نرم‌افزارهای کاربردی',
                'meta_title'       => 'ابزار و نرم‌افزار — وبلاگ نمونه',
                'meta_description' => 'معرفی بهترین ابزارها و نرم‌افزارهای توسعه',
                'order_column'     => 6,
                'is_active'        => true,
            ],
            [
                'name'             => 'DevOps و زیرساخت',
                'slug'             => 'devops',
                'description'      => 'آموزش Docker، Kubernetes، CI/CD و مدیریت سرور',
                'meta_title'       => 'DevOps — وبلاگ نمونه',
                'meta_description' => 'آموزش DevOps، Docker و مدیریت زیرساخت',
                'order_column'     => 7,
                'is_active'        => true,
            ],
            [
                'name'             => 'اخبار فناوری',
                'slug'             => 'tech-news',
                'description'      => 'آخرین اخبار دنیای فناوری، استارتاپ‌ها و محصولات جدید',
                'meta_title'       => 'اخبار فناوری — وبلاگ نمونه',
                'meta_description' => 'آخرین اخبار دنیای فناوری و فضای دیجیتال',
                'order_column'     => 8,
                'is_active'        => true,
            ],
        ];

        foreach ($categories as $data) {
            Category::updateOrCreate(['slug' => $data['slug']], $data);
        }
    }
}
