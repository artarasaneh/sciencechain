<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            // عمومی
            ['key' => 'site_name',        'value' => 'وبلاگ نمونه',                             'type' => 'string',  'group' => 'general', 'description' => 'نام سایت'],
            ['key' => 'site_title',       'value' => 'وبلاگ نمونه — مرجع آموزش برنامه‌نویسی',  'type' => 'string',  'group' => 'general', 'description' => 'عنوان سایت'],
            ['key' => 'site_description', 'value' => 'آموزش برنامه‌نویسی، طراحی وب، هوش مصنوعی و آخرین اخبار دنیای فناوری به زبان فارسی', 'type' => 'string', 'group' => 'general', 'description' => 'توضیحات سایت'],
            ['key' => 'admin_email',      'value' => 'admin@example.com',                    'type' => 'string',  'group' => 'general', 'description' => 'ایمیل مدیر'],
            ['key' => 'posts_per_page',   'value' => '12',                                   'type' => 'integer', 'group' => 'general', 'description' => 'تعداد پست در هر صفحه'],
            ['key' => 'allow_comments',   'value' => '1',                                    'type' => 'boolean', 'group' => 'general', 'description' => 'اجازه ارسال دیدگاه'],
            // ۲۰۲۶-۱۱-۱۶ — کلید عوض شد: صفحه‌ی تنظیمات ادمین `require_comment_approval` ذخیره می‌کند،
            // نه `comment_moderation`. سیدر قدیمی کلیدی می‌نوشت که هیچ‌جا خوانده نمی‌شد.
            ['key' => 'require_comment_approval', 'value' => '1',                            'type' => 'boolean', 'group' => 'general', 'description' => 'تأیید دیدگاه قبل از نمایش'],
            // ۲۰۲۶-۱۱-۱۶ — کپچا پیش‌فرض خاموش: honeypot و تله‌ی زمانی نامرئی‌اند و برای اکثر سایت‌ها کافی‌اند
            ['key' => 'form_captcha_enabled', 'value' => '0',                                'type' => 'boolean', 'group' => 'general', 'description' => 'کپچای ریاضی فرم‌های عمومی'],

            // SEO
            ['key' => 'meta_title',       'value' => 'وبلاگ نمونه — آموزش برنامه‌نویسی و فناوری', 'type' => 'string', 'group' => 'seo', 'description' => 'عنوان متا پیش‌فرض'],
            ['key' => 'meta_description', 'value' => 'وبلاگ نمونه یک مرجع فارسی برای آموزش برنامه‌نویسی، طراحی وب و هوش مصنوعی است.', 'type' => 'string', 'group' => 'seo', 'description' => 'توضیحات متا پیش‌فرض'],
            ['key' => 'google_analytics', 'value' => '',                                     'type' => 'string',  'group' => 'seo', 'description' => 'کد Google Analytics'],

            // شبکه‌های اجتماعی
            ['key' => 'social_twitter',   'value' => 'https://x.com/',      'type' => 'string',  'group' => 'social', 'description' => 'آدرس توییتر'],
            ['key' => 'social_telegram',  'value' => 'https://t.me/',             'type' => 'string',  'group' => 'social', 'description' => 'آدرس تلگرام'],
            ['key' => 'social_instagram', 'value' => 'https://instagram.com/',    'type' => 'string',  'group' => 'social', 'description' => 'آدرس اینستاگرام'],
            ['key' => 'social_github',    'value' => 'https://github.com/',       'type' => 'string',  'group' => 'social', 'description' => 'آدرس گیت‌هاب'],

            // ایمیل
            ['key' => 'mail_from_name',   'value' => 'وبلاگ نمونه',                             'type' => 'string',  'group' => 'mail', 'description' => 'نام فرستنده ایمیل'],
            ['key' => 'mail_from_address', 'value' => 'noreply@example.com',                 'type' => 'string',  'group' => 'mail', 'description' => 'آدرس فرستنده ایمیل'],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
