<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

class PostSeeder extends Seeder
{
    public function run(): void
    {
        $admin  = User::where('email', 'admin@example.com')->first();
        $ali    = User::where('email', 'ali@techblog.ir')->first();
        $sara   = User::where('email', 'sara@techblog.ir')->first();
        $mina   = User::where('email', 'mina@techblog.ir')->first();

        $catProg   = Category::where('slug', 'programming')->first();
        $catWeb    = Category::where('slug', 'web-design')->first();
        $catAI     = Category::where('slug', 'artificial-intelligence')->first();
        $catSec    = Category::where('slug', 'cybersecurity')->first();
        $catMobile = Category::where('slug', 'mobile-development')->first();
        $catDevOps = Category::where('slug', 'devops')->first();
        $catTools  = Category::where('slug', 'tools-software')->first();
        $catNews   = Category::where('slug', 'tech-news')->first();

        $posts = [
            [
                'title'       => 'راهنمای جامع Laravel 11 — از صفر تا استقرار',
                'slug'        => 'laravel-11-complete-guide',
                'excerpt'     => 'در این مقاله با تمام ویژگی‌های جدید Laravel 11 آشنا می‌شوید و یاد می‌گیرید چطور یک پروژه واقعی را از ابتدا تا انتها بسازید.',
                'content'     => '<h2>چرا Laravel 11؟</h2><p>Laravel 11 با تغییرات بنیادی در ساختار پروژه، حذف فایل‌های اضافی و بهبود عملکرد، تجربه توسعه را به سطح جدیدی برده است. در این نسخه، ساختار پوشه‌ها ساده‌تر شده و فایل‌های bootstrap کاهش یافته‌اند.</p><h2>نصب و راه‌اندازی</h2><p>برای شروع کافی است دستور زیر را اجرا کنید:</p><pre><code>composer create-project laravel/laravel my-project</code></pre><p>پس از نصب، فایل <code>.env</code> را تنظیم کرده و دستور <code>php artisan migrate</code> را اجرا کنید.</p><h2>ویژگی‌های جدید</h2><p>Laravel 11 چند تغییر مهم دارد: ساختار پیش‌فرض ساده‌تر، Health Check داخلی، بهبود Eloquent و پشتیبانی بهتر از PHP 8.3. همچنین سیستم routing بهبود یافته و حالا می‌توان route‌ها را مستقیم در فایل bootstrap/app.php تعریف کرد.</p><h2>نتیجه‌گیری</h2><p>Laravel 11 یک قدم بزرگ در تکامل این فریم‌ورک محبوب است. اگر هنوز از نسخه‌های قدیمی‌تر استفاده می‌کنید، حتماً ارتقا را در نظر بگیرید.</p>',
                'user_id'     => $admin->id,
                'category_id' => $catProg->id,
                'status'      => 'published',
                'is_featured' => true,
                'is_commentable' => true,
                'published_at' => now()->subDays(2),
                'view_count'  => 1240,
                'tags'        => ['php', 'laravel', 'architecture'],
            ],
            [
                'title'       => 'Docker برای توسعه‌دهندگان PHP — راه‌اندازی محیط توسعه',
                'slug'        => 'docker-for-php-developers',
                'excerpt'     => 'با استفاده از Docker، محیط توسعه‌ای یکسان برای کل تیم بسازید و از مشکل "روی دستگاه من کار می‌کنه" برای همیشه خلاص شوید.',
                'content'     => '<h2>چرا Docker؟</h2><p>یکی از بزرگ‌ترین چالش‌های تیم‌های توسعه، تفاوت محیط‌های کاری است. Docker این مشکل را با استانداردسازی محیط‌ها حل می‌کند.</p><h2>docker-compose.yml برای پروژه Laravel</h2><p>یک فایل <code>docker-compose.yml</code> ساده برای پروژه Laravel شامل سرویس‌های nginx، php-fpm، mysql و redis می‌شود. با دستور <code>docker compose up -d</code> کل محیط در چند ثانیه آماده است.</p><h2>تنظیم Xdebug</h2><p>برای دیباگ کردن کد PHP داخل container، می‌توان Xdebug را با تنظیمات ساده‌ای فعال کرد و از IDE مورد علاقه برای debugging استفاده نمود.</p><h2>نکات مهم</h2><p>استفاده از volumes برای کد منبع، تنظیم صحیح network و مدیریت environment variables از نکات کلیدی استفاده از Docker در توسعه PHP است.</p>',
                'user_id'     => $ali->id,
                'category_id' => $catDevOps->id,
                'status'      => 'published',
                'is_featured' => true,
                'is_commentable' => true,
                'published_at' => now()->subDays(5),
                'view_count'  => 980,
                'tags'        => ['docker', 'php', 'laravel', 'devops'],
            ],
            [
                'title'       => 'معرفی Tailwind CSS 4 — انقلابی در استایل‌دهی',
                'slug'        => 'tailwind-css-4-introduction',
                'excerpt'     => 'Tailwind CSS 4 با موتور جدید، سرعت بالاتر و ویژگی‌های هیجان‌انگیز آمده. بیایید ببینیم چه تغییراتی را باید انتظار داشت.',
                'content'     => '<h2>Tailwind CSS 4 چیست؟</h2><p>Tailwind CSS 4 با بازنویسی کامل موتور پردازشی خود، سرعت build را تا ۱۰ برابر افزایش داده است. این نسخه از CSS cascade layers استفاده می‌کند و نیاز به فایل تنظیمات را به حداقل رسانده.</p><h2>ویژگی‌های جدید</h2><p>در این نسخه، تعریف تم مستقیم در CSS انجام می‌شود. دیگر نیازی به tailwind.config.js نیست. همچنین پشتیبانی از container queries و CSS variables بهبود یافته.</p><h2>مهاجرت از نسخه ۳</h2><p>مهاجرت نسبتاً ساده است. اکثر کلاس‌ها تغییری نکرده‌اند اما چند مورد deprecated شده‌اند که باید جایگزین شوند.</p>',
                'user_id'     => $sara->id,
                'category_id' => $catWeb->id,
                'status'      => 'published',
                'is_featured' => false,
                'is_commentable' => true,
                'published_at' => now()->subDays(7),
                'view_count'  => 756,
                'tags'        => ['css', 'tailwind', 'javascript'],
            ],
            [
                'title'       => 'هوش مصنوعی در ۲۰۲۵ — نگاهی به پیشرفت‌های اخیر',
                'slug'        => 'ai-progress-2025',
                'excerpt'     => 'از مدل‌های زبانی بزرگ تا ربات‌های مستقل، هوش مصنوعی در سال ۲۰۲۵ با سرعت بی‌سابقه‌ای در حال پیشرفت است.',
                'content'     => '<h2>مدل‌های زبانی بزرگ</h2><p>سال ۲۰۲۵ شاهد ظهور نسل جدیدی از مدل‌های زبانی بودیم. مدل‌هایی که نه تنها متن بلکه کد، تصویر و صدا را با دقت بالایی پردازش می‌کنند. رقابت شدید میان OpenAI، Google، Anthropic و Meta به کاربران گزینه‌های متنوعی داده است.</p><h2>هوش مصنوعی در توسعه نرم‌افزار</h2><p>ابزارهایی مانند GitHub Copilot، Cursor و Claude Code به بخش جدایی‌ناپذیر جعبه‌ابزار توسعه‌دهندگان تبدیل شده‌اند. مطالعات نشان می‌دهد استفاده از این ابزارها سرعت کدنویسی را تا ۵۵٪ افزایش می‌دهد.</p><h2>چالش‌ها و نگرانی‌ها</h2><p>با رشد هوش مصنوعی، نگرانی‌هایی درباره حریم خصوصی، جایگزینی مشاغل و سوء استفاده نیز مطرح شده است. جامعه جهانی در حال تدوین مقررات برای مدیریت این فناوری است.</p>',
                'user_id'     => $mina->id,
                'category_id' => $catAI->id,
                'status'      => 'published',
                'is_featured' => true,
                'is_commentable' => true,
                'published_at' => now()->subDays(9),
                'view_count'  => 2100,
                'tags'        => ['ai', 'python'],
            ],
            [
                'title'       => 'آموزش Git برای مبتدیان — همه چیز درباره کنترل نسخه',
                'slug'        => 'git-tutorial-for-beginners',
                'excerpt'     => 'Git ابزاری ضروری برای هر توسعه‌دهنده‌ای است. در این آموزش با مفاهیم پایه تا پیشرفته Git آشنا می‌شوید.',
                'content'     => '<h2>Git چیست؟</h2><p>Git یک سیستم کنترل نسخه توزیع‌شده است که به شما امکان می‌دهد تاریخچه تغییرات کد خود را ردیابی کنید. ساخته لینوس توروالدز در ۲۰۰۵، اکنون استاندارد صنعت است.</p><h2>دستورات پایه</h2><p>مهم‌ترین دستورات Git که باید بدانید: <code>git init</code> برای شروع، <code>git add</code> برای stage کردن، <code>git commit</code> برای ذخیره و <code>git push</code> برای ارسال به سرور.</p><h2>Branch و Merge</h2><p>یکی از قدرتمندترین ویژگی‌های Git، سیستم branching آن است. با <code>git branch feature/new-feature</code> یک شاخه جدید بسازید و با <code>git merge</code> تغییرات را ادغام کنید.</p><h2>Git Flow</h2><p>Git Flow یک استراتژی branching محبوب است که تیم‌ها را در مدیریت releases، features و hotfixes یاری می‌کند.</p>',
                'user_id'     => $admin->id,
                'category_id' => $catTools->id,
                'status'      => 'published',
                'is_featured' => false,
                'is_commentable' => true,
                'published_at' => now()->subDays(12),
                'view_count'  => 890,
                'tags'        => ['git', 'devops'],
            ],
            [
                'title'       => 'امنیت در Laravel — محافظت از برنامه در برابر حملات رایج',
                'slug'        => 'laravel-security-best-practices',
                'excerpt'     => 'SQL Injection، XSS، CSRF — این حملات می‌توانند برنامه شما را نابود کنند. بیایید ببینیم Laravel چگونه از شما محافظت می‌کند.',
                'content'     => '<h2>SQL Injection</h2><p>Laravel با استفاده از PDO Prepared Statements به صورت پیش‌فرض از SQL Injection جلوگیری می‌کند. هرگز مستقیم input کاربر را در query قرار ندهید.</p><h2>XSS Protection</h2><p>Blade template engine به صورت خودکار output را escape می‌کند. استفاده از <code>{{ }}</code> به جای <code>{!! !!}</code> در بیشتر موارد کافی است.</p><h2>CSRF Protection</h2><p>Laravel برای تمام فرم‌های POST به صورت خودکار CSRF token اضافه می‌کند. کافی است <code>@csrf</code> را در فرم‌هایتان قرار دهید.</p><h2>Authentication و Authorization</h2><p>استفاده از Sanctum یا Passport برای API authentication و Gates/Policies برای authorization توصیه می‌شود.</p><h2>نکات بیشتر</h2><p>فعال‌سازی HTTPS، تنظیم صحیح CORS، محدود کردن rate، و validation دقیق input از دیگر اقدامات مهم امنیتی هستند.</p>',
                'user_id'     => $ali->id,
                'category_id' => $catSec->id,
                'status'      => 'published',
                'is_featured' => false,
                'is_commentable' => true,
                'published_at' => now()->subDays(14),
                'view_count'  => 1560,
                'tags'        => ['laravel', 'security', 'php'],
            ],
            [
                'title'       => 'React 19 — ویژگی‌های جدید که باید بدانید',
                'slug'        => 'react-19-new-features',
                'excerpt'     => 'React 19 با Actions، Transitions بهتر و Server Components پایدار، تجربه توسعه را متحول کرده است.',
                'content'     => '<h2>Actions در React 19</h2><p>یکی از بزرگ‌ترین تغییرات React 19، معرفی مفهوم Actions است. این ویژگی مدیریت وضعیت async را ساده‌تر کرده و از useTransition به عنوان پایه استفاده می‌کند.</p><h2>Server Components</h2><p>Server Components که در نسخه‌های آزمایشی بود، حالا پایدار و آماده استفاده در production است. این ویژگی کمک می‌کند منطق سنگین روی سرور اجرا شود.</p><h2>use() Hook جدید</h2><p>hook جدید <code>use()</code> امکان خواندن مستقیم Promises و Context را فراهم می‌کند و کد ناهمزمان را ساده‌تر می‌نویسد.</p><h2>بهبود Hydration</h2><p>React 19 خطاهای hydration را بهتر مدیریت می‌کند و پیام‌های خطای بهتری ارائه می‌دهد.</p>',
                'user_id'     => $sara->id,
                'category_id' => $catWeb->id,
                'status'      => 'published',
                'is_featured' => false,
                'is_commentable' => true,
                'published_at' => now()->subDays(16),
                'view_count'  => 1120,
                'tags'        => ['react', 'javascript', 'typescript'],
            ],
            [
                'title'       => 'Python برای یادگیری ماشین — شروع با scikit-learn',
                'slug'        => 'python-machine-learning-scikit-learn',
                'excerpt'     => 'اولین قدم‌های خود را در دنیای یادگیری ماشین با Python و scikit-learn بردارید. هیچ پیش‌نیاز خاصی لازم نیست!',
                'content'     => '<h2>نصب محیط</h2><p>ابتدا Python را نصب کرده و یک محیط مجازی بسازید. سپس کتابخانه‌های مورد نیاز را نصب کنید: <code>pip install scikit-learn pandas numpy matplotlib</code></p><h2>اولین مدل</h2><p>با dataset iris شروع می‌کنیم. این dataset شامل اطلاعات ۱۵۰ گل از ۳ نوع مختلف است. هدف، ساخت مدلی است که بتواند نوع گل را بر اساس ابعادش پیش‌بینی کند.</p><h2>پیش‌پردازش داده</h2><p>قبل از آموزش مدل، باید داده‌ها را نرمال‌سازی کرده و به مجموعه train و test تقسیم کنیم. StandardScaler و train_test_split از ابزارهای اصلی این مرحله هستند.</p><h2>ارزیابی مدل</h2><p>accuracy_score، confusion_matrix و classification_report سه معیار اصلی ارزیابی مدل‌های طبقه‌بندی هستند.</p>',
                'user_id'     => $mina->id,
                'category_id' => $catAI->id,
                'status'      => 'published',
                'is_featured' => false,
                'is_commentable' => true,
                'published_at' => now()->subDays(18),
                'view_count'  => 870,
                'tags'        => ['python', 'ai'],
            ],
            [
                'title'       => 'Redis — کش‌گذاری هوشمند برای Laravel',
                'slug'        => 'redis-caching-laravel',
                'excerpt'     => 'با استفاده صحیح از Redis، سرعت برنامه‌تان را چند برابر کنید و بار پایگاه داده را کاهش دهید.',
                'content'     => '<h2>چرا کش؟</h2><p>بیشترین مشکل عملکردی در برنامه‌های وب، query های سنگین پایگاه داده است. کش‌گذاری هوشمند می‌تواند زمان پاسخ را از ثانیه‌ها به میلی‌ثانیه برساند.</p><h2>راه‌اندازی Redis در Laravel</h2><p>ابتدا پکیج predis را نصب کرده و در فایل <code>.env</code> تنظیمات Redis را وارد کنید. سپس Cache driver را به redis تغییر دهید.</p><h2>کش‌گذاری Query ها</h2><p>با <code>Cache::remember()</code> می‌توان نتیجه query های سنگین را کش کرد. مثال: <code>Cache::remember(\'posts\', 3600, fn() => Post::all());</code></p><h2>Cache Tags</h2><p>Cache Tags امکان invalidate کردن گروهی از cache‌ها را فراهم می‌کند. این ویژگی در مدیریت کش محتوای پویا بسیار مفید است.</p><h2>Session در Redis</h2><p>ذخیره Session در Redis به جای فایل، باعث بهبود عملکرد در محیط‌های چند سرور می‌شود.</p>',
                'user_id'     => $admin->id,
                'category_id' => $catProg->id,
                'status'      => 'published',
                'is_featured' => false,
                'is_commentable' => true,
                'published_at' => now()->subDays(20),
                'view_count'  => 1340,
                'tags'        => ['redis', 'laravel', 'php'],
            ],
            [
                'title'       => 'Flutter یا React Native — کدام را انتخاب کنیم؟',
                'slug'        => 'flutter-vs-react-native',
                'excerpt'     => 'مقایسه‌ای جامع بین دو فریم‌ورک محبوب توسعه اپلیکیشن موبایل Cross-Platform تا تصمیم بهتری بگیرید.',
                'content'     => '<h2>خلاصه مقایسه</h2><p>هر دو فریم‌ورک برای ساخت اپلیکیشن‌های موبایل برای iOS و Android از یک کد استفاده می‌کنند. اما رویکرد متفاوتی دارند.</p><h2>Flutter</h2><p>Flutter از زبان Dart استفاده می‌کند و کنترل‌های UI خودش را رندر می‌کند. مزیت اصلی: عملکرد بالا و ظاهر یکسان در همه پلتفرم‌ها. معایب: یادگیری Dart و جامعه کوچک‌تر.</p><h2>React Native</h2><p>React Native از JavaScript/TypeScript استفاده می‌کند و کامپوننت‌های بومی پلتفرم را رندر می‌کند. مزیت: جامعه بزرگ‌تر و استفاده از مهارت React. معایب: عملکرد کمتر در موارد پیچیده.</p><h2>توصیه نهایی</h2><p>اگر تیم شما تجربه JavaScript/React دارد، React Native انتخاب بهتری است. اگر نیاز به عملکرد بالا یا UI پیچیده دارید، Flutter را توصیه می‌کنیم.</p>',
                'user_id'     => $sara->id,
                'category_id' => $catMobile->id,
                'status'      => 'published',
                'is_featured' => false,
                'is_commentable' => true,
                'published_at' => now()->subDays(22),
                'view_count'  => 1890,
                'tags'        => ['javascript', 'react', 'typescript'],
            ],
            [
                'title'       => 'مقدمه‌ای بر Kubernetes — مدیریت Container در مقیاس بزرگ',
                'slug'        => 'kubernetes-introduction',
                'excerpt'     => 'Kubernetes پیچیده به نظر می‌رسد، اما با مثال‌های عملی این آموزش، در کمتر از یک ساعت با مفاهیم پایه آشنا می‌شوید.',
                'content'     => '<h2>Kubernetes چیست؟</h2><p>Kubernetes یا K8s یک سیستم orchestration برای container هاست که توسط Google توسعه داده شده. وظیفه اصلی آن deployment، scaling و مدیریت برنامه‌های containerized است.</p><h2>مفاهیم اصلی</h2><p>Pod (کوچک‌ترین واحد اجرایی)، Service (دسترسی به Pod ها)، Deployment (مدیریت replica ها) و Namespace (جداسازی منطقی) مفاهیم پایه K8s هستند.</p><h2>شروع با Minikube</h2><p>Minikube یک cluster یک نودی برای تست محلی است. با دستور <code>minikube start</code> می‌توانید یک cluster کوچک روی لپ‌تاپ خود بسازید.</p>',
                'user_id'     => $ali->id,
                'category_id' => $catDevOps->id,
                'status'      => 'published',
                'is_featured' => false,
                'is_commentable' => true,
                'published_at' => now()->subDays(25),
                'view_count'  => 720,
                'tags'        => ['docker', 'devops', 'linux'],
            ],
            [
                'title'       => 'TypeScript در ۲۰۲۵ — چرا همه به آن مهاجرت می‌کنند؟',
                'slug'        => 'why-typescript-2025',
                'excerpt'     => 'TypeScript از یک ابزار اختیاری به استاندارد صنعت تبدیل شده. دلایل این محبوبیت روزافزون را بررسی می‌کنیم.',
                'content'     => '<h2>TypeScript چیست؟</h2><p>TypeScript یک superset از JavaScript است که type system استاتیک به آن اضافه می‌کند. کد TypeScript در نهایت به JavaScript کامپایل می‌شود.</p><h2>چرا TypeScript؟</h2><p>تشخیص خطا در زمان کامپایل، auto-complete بهتر در IDE، refactoring امن‌تر و مستندسازی بهتر از مزایای اصلی TypeScript هستند. در پروژه‌های بزرگ، این مزایا چندین برابر می‌شوند.</p><h2>نقطه شروع</h2><p>مهاجرت از JavaScript به TypeScript نیازی به بازنویسی کامل ندارد. می‌توان به تدریج فایل‌های <code>.js</code> را به <code>.ts</code> تبدیل کرد.</p>',
                'user_id'     => $sara->id,
                'category_id' => $catWeb->id,
                'status'      => 'published',
                'is_featured' => false,
                'is_commentable' => true,
                'published_at' => now()->subDays(28),
                'view_count'  => 945,
                'tags'        => ['typescript', 'javascript'],
            ],
            [
                'title'       => 'معماری Microservices با Laravel — راهنمای عملی',
                'slug'        => 'laravel-microservices-guide',
                'excerpt'     => 'معماری Microservices مزایای زیادی دارد اما پیچیدگی‌هایی هم ایجاد می‌کند. در این مقاله با رویکرد عملی در Laravel بررسی می‌کنیم.',
                'content'     => '<h2>Microservices چیست؟</h2><p>در معماری Microservices، برنامه به سرویس‌های کوچک و مستقل تقسیم می‌شود. هر سرویس یک وظیفه مشخص دارد و از طریق API با بقیه ارتباط برقرار می‌کند.</p><h2>مزایا و معایب</h2><p>مزایا: مقیاس‌پذیری مستقل، استقرار جداگانه، تکنولوژی‌های متنوع. معایب: پیچیدگی بیشتر، مدیریت distributed transactions، debugging سخت‌تر.</p><h2>ارتباط بین سرویس‌ها</h2><p>دو روش اصلی وجود دارد: Synchronous (REST/gRPC) و Asynchronous (Message Queue مانند RabbitMQ یا Kafka). انتخاب بستگی به use case دارد.</p>',
                'user_id'     => $admin->id,
                'category_id' => $catProg->id,
                'status'      => 'published',
                'is_featured' => false,
                'is_commentable' => true,
                'published_at' => now()->subDays(30),
                'view_count'  => 1100,
                'tags'        => ['laravel', 'php', 'architecture', 'api'],
            ],
            [
                'title'       => 'VS Code — ۲۰ افزونه که هر توسعه‌دهنده‌ای باید داشته باشد',
                'slug'        => 'vscode-20-must-have-extensions',
                'excerpt'     => 'از Prettier تا GitLens، این ۲۰ افزونه VS Code بهره‌وری شما را به طرز چشمگیری افزایش می‌دهند.',
                'content'     => '<h2>افزونه‌های ضروری</h2><p><strong>Prettier</strong>: فرمت کردن خودکار کد. <strong>ESLint</strong>: تشخیص خطا در JavaScript. <strong>GitLens</strong>: بهبود یکپارچگی Git در IDE.</p><h2>افزونه‌های بهره‌وری</h2><p><strong>GitHub Copilot</strong>: دستیار هوش مصنوعی برای کدنویسی. <strong>Path Intellisense</strong>: تکمیل خودکار مسیر فایل‌ها. <strong>Auto Rename Tag</strong>: تغییر همزمان tag‌های HTML.</p><h2>افزونه‌های ظاهری</h2><p><strong>One Dark Pro</strong>: تم تاریک محبوب. <strong>Material Icon Theme</strong>: آیکون‌های زیبا برای فایل‌ها. <strong>Bracket Pair Colorizer</strong>: رنگ‌بندی متفاوت برای هر جفت براکت.</p>',
                'user_id'     => $ali->id,
                'category_id' => $catTools->id,
                'status'      => 'published',
                'is_featured' => false,
                'is_commentable' => true,
                'published_at' => now()->subDays(33),
                'view_count'  => 2340,
                'tags'        => ['devops', 'javascript', 'php'],
            ],
            [
                'title'       => 'MySQL بهینه‌سازی — ۱۰ تکنیک برای Query های سریع‌تر',
                'slug'        => 'mysql-performance-optimization',
                'excerpt'     => 'Query های کند می‌توانند کل برنامه را کُند کنند. با این ۱۰ تکنیک، عملکرد پایگاه داده MySQL خود را بهینه کنید.',
                'content'     => '<h2>۱. از Index استفاده کنید</h2><p>Index مهم‌ترین ابزار بهینه‌سازی است. روی ستون‌هایی که در WHERE، JOIN و ORDER BY استفاده می‌کنید Index بگذارید.</p><h2>۲. از EXPLAIN استفاده کنید</h2><p>دستور <code>EXPLAIN SELECT ...</code> نحوه اجرای query را نشان می‌دهد. به type و key در خروجی توجه کنید.</p><h2>۳. N+1 Query را حل کنید</h2><p>N+1 یکی از رایج‌ترین مشکلات عملکردی است. در Laravel از <code>with()</code> برای Eager Loading استفاده کنید.</p><h2>۴. از Pagination استفاده کنید</h2><p>هرگز تمام رکوردها را یکجا بارگذاری نکنید. از <code>LIMIT</code> و <code>OFFSET</code> یا cursor-based pagination استفاده کنید.</p>',
                'user_id'     => $admin->id,
                'category_id' => $catProg->id,
                'status'      => 'published',
                'is_featured' => false,
                'is_commentable' => true,
                'published_at' => now()->subDays(35),
                'view_count'  => 1670,
                'tags'        => ['mysql', 'php', 'laravel'],
            ],
        ];

        foreach ($posts as $postData) {
            $tagSlugs = $postData['tags'];
            unset($postData['tags']);

            // مسیر تصویر شاخص بر اساس slug
            if (empty($postData['featured_image'])) {
                $postData['featured_image'] = 'posts/' . $postData['slug'] . '.jpg';
            }

            $post = Post::updateOrCreate(['slug' => $postData['slug']], $postData);

            $tagIds = Tag::whereIn('slug', $tagSlugs)->pluck('id');
            $post->tags()->sync($tagIds);
        }
    }
}
