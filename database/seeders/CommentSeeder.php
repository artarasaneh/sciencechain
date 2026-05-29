<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

class CommentSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all()->keyBy('email');
        $admin = $users['admin@example.com'];
        $ali   = $users['ali@techblog.ir']   ?? $admin;
        $sara  = $users['sara@techblog.ir']  ?? $admin;
        $mina  = $users['mina@techblog.ir']  ?? $admin;

        $commentsData = [
            'laravel-11-complete-guide' => [
                [
                    'user'    => $ali,
                    'content' => 'مقاله بسیار کاملی بود. من از Laravel 10 به 11 مهاجرت کردم و این راهنما خیلی کمک کرد. مخصوصاً بخش تغییرات ساختاری که توضیح دادید.',
                    'status'  => 'approved',
                    'replies' => [
                        ['user' => $admin, 'content' => 'ممنون از نظرتون! مهاجرت از ۱۰ به ۱۱ معمولاً روان‌تر از نسخه‌های قدیمی‌تره. اگر مشکلی داشتید بپرسید.', 'status' => 'approved'],
                    ],
                ],
                [
                    'user'    => $sara,
                    'content' => 'آیا با PHP 8.2 هم سازگاره؟ روی سرور قدیمی هستم و نمی‌تونم PHP ارتقا بدم.',
                    'status'  => 'approved',
                    'replies' => [
                        ['user' => $admin, 'content' => 'بله، Laravel 11 با PHP 8.2 و 8.3 کار می‌کنه. PHP 8.1 دیگه پشتیبانی نمی‌شه.', 'status' => 'approved'],
                    ],
                ],
                [
                    'user'    => $mina,
                    'content' => 'خیلی ممنون. یه سوال داشتم، آیا Telescope در Laravel 11 هنوز کار می‌کنه؟',
                    'status'  => 'approved',
                    'replies' => [],
                ],
            ],
            'docker-for-php-developers' => [
                [
                    'user'    => $sara,
                    'content' => 'بالاخره یه آموزش Docker به زبان فارسی که درست باشه! قبلاً با docker-compose کلی مشکل داشتم. این مثال‌ها خیلی واضح بودن.',
                    'status'  => 'approved',
                    'replies' => [
                        ['user' => $ali, 'content' => 'خوشحالم که مفید بود! اگر خواستید یه مقاله جداگانه برای Xdebug هم بنویسم.', 'status' => 'approved'],
                    ],
                ],
                [
                    'user'    => $admin,
                    'content' => 'آیا این روش روی Windows هم کار می‌کنه؟ با WSL2 مشکل دارم.',
                    'status'  => 'approved',
                    'replies' => [
                        ['user' => $ali, 'content' => 'بله با WSL2 کار می‌کنه. باید Docker Desktop را نصب کنی و WSL2 integration را فعال کنی.', 'status' => 'approved'],
                    ],
                ],
            ],
            'ai-progress-2025' => [
                [
                    'user'    => $admin,
                    'content' => 'تحلیل بسیار جامعی بود. به نظرم مهم‌ترین چالش پیش رو، مسئله امنیت و اخلاق در AI هست که متأسفانه هنوز جواب قانع‌کننده‌ای نداره.',
                    'status'  => 'approved',
                    'replies' => [
                        ['user' => $mina, 'content' => 'کاملاً موافقم. در حال نوشتن مقاله‌ای در مورد AI Ethics هستم که به زودی منتشر می‌شه.', 'status' => 'approved'],
                    ],
                ],
                [
                    'user'    => $ali,
                    'content' => 'استفاده از AI در توسعه نرم‌افزار واقعاً انقلابی بوده. من با GitHub Copilot کارم خیلی سریع‌تر شده.',
                    'status'  => 'approved',
                    'replies' => [],
                ],
                [
                    'user'    => $sara,
                    'content' => 'نگران جایگزین شدن کارها هستم. به خصوص برای مشاغل entry-level.',
                    'status'  => 'approved',
                    'replies' => [
                        ['user' => $mina, 'content' => 'این نگرانی وجود داره، ولی تاریخ نشون داده فناوری بیشتر از اینکه شغل حذف کنه، شغل جدید می‌سازه. مهارت‌های انسانی همیشه ارزش دارن.', 'status' => 'approved'],
                    ],
                ],
            ],
            'laravel-security-best-practices' => [
                [
                    'user'    => $mina,
                    'content' => 'خیلی مفید بود! یه نکته اضافه کنم: Rate Limiting در Laravel 11 خیلی بهبود پیدا کرده و می‌تونه کمک زیادی به امنیت API بکنه.',
                    'status'  => 'approved',
                    'replies' => [
                        ['user' => $ali, 'content' => 'ممنون از اضافه کردن! بله Rate Limiting خیلی مهمه. در مقاله بعدی این مورد رو هم پوشش می‌دم.', 'status' => 'approved'],
                    ],
                ],
                [
                    'user'    => $sara,
                    'content' => 'آیا استفاده از WAF هم توصیه می‌کنید؟ یا همین موارد کافیه؟',
                    'status'  => 'approved',
                    'replies' => [],
                ],
            ],
            'vscode-20-must-have-extensions' => [
                [
                    'user'    => $mina,
                    'content' => 'من Vim mode رو هم اضافه می‌کنم به لیست! بعد از عادت کردن بهش سرعت ویرایش کد خیلی بالا می‌ره.',
                    'status'  => 'approved',
                    'replies' => [],
                ],
                [
                    'user'    => $sara,
                    'content' => 'Thunder Client برای تست API هم خیلی خوبه. جایگزین خوبی برای Postman داخل VS Code.',
                    'status'  => 'approved',
                    'replies' => [
                        ['user' => $ali, 'content' => 'آره Thunder Client عالیه! حتماً در مقاله بعدی اضافه می‌کنم.', 'status' => 'approved'],
                    ],
                ],
            ],
        ];

        foreach ($commentsData as $postSlug => $comments) {
            $post = Post::where('slug', $postSlug)->first();
            if (! $post) {
                continue;
            }

            foreach ($comments as $commentData) {
                $parent = Comment::create([
                    'post_id'      => $post->id,
                    'user_id'      => $commentData['user']->id,
                    'author_name'  => $commentData['user']->display_name ?? $commentData['user']->name,
                    'author_email' => $commentData['user']->email,
                    'content'      => $commentData['content'],
                    'status'       => $commentData['status'],
                    'ip_address'   => '127.0.0.1',
                ]);

                foreach ($commentData['replies'] as $reply) {
                    Comment::create([
                        'post_id'      => $post->id,
                        'user_id'      => $reply['user']->id,
                        'parent_id'    => $parent->id,
                        'author_name'  => $reply['user']->display_name ?? $reply['user']->name,
                        'author_email' => $reply['user']->email,
                        'content'      => $reply['content'],
                        'status'       => $reply['status'],
                        'ip_address'   => '127.0.0.1',
                    ]);
                }
            }
        }
    }
}
