<?php

namespace Tests\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * دیتابیس مبدأ ساختگی به شکل دامپ Rocket LMS، برای تست واردکننده‌ی ماژول آموزش — ۲۰۲۶-۱۲-۰۷.
 *
 * فقط ستون‌هایی که واردکننده می‌خواند، با همان نام و نوع Rocket (زمان‌ها عدد یونیکس، مبلغ ریال).
 * داده‌ی هر تست ساختگی است؛ هیچ ردیفی از دامپ واقعی اینجا نمی‌آید.
 */
final class RocketSource
{
    /** نام اتصال مبدأ در تست */
    public const CONNECTION = 'rocket_test';

    /**
     * اتصال sqlite حافظه‌ای جدا و همه‌ی جدول‌ها.
     *
     * @return void
     */
    public static function boot(): void
    {
        config(['database.connections.' . self::CONNECTION => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false,
        ]]);
        DB::purge(self::CONNECTION);

        $schema = Schema::connection(self::CONNECTION);

        $schema->create('categories', function (Blueprint $t) {
            $t->unsignedInteger('id')->primary();
            $t->string('slug');
            $t->integer('parent_id')->nullable();
            $t->string('icon')->nullable();
            $t->unsignedInteger('order')->nullable();
        });
        $schema->create('category_translations', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('category_id');
            $t->string('locale');
            $t->string('title');
        });
        $schema->create('users', function (Blueprint $t) {
            $t->unsignedInteger('id')->primary();
            $t->string('full_name')->nullable();
            $t->string('role_name')->default('user');
            $t->string('mobile')->nullable();
            $t->string('email')->nullable();
            $t->string('bio')->nullable();
            $t->string('password')->nullable();
            $t->string('avatar')->nullable();
            $t->string('headline')->nullable();
            $t->text('about')->nullable();
            $t->string('status')->default('active');
            $t->boolean('ban')->default(false);
            $t->boolean('verified')->default(true);
            $t->unsignedInteger('logged_count')->default(0);
            $t->string('timezone')->nullable();
            $t->integer('created_at')->default(1718800000);
            $t->integer('updated_at')->nullable();
            $t->integer('deleted_at')->nullable();
        });
        $schema->create('webinars', function (Blueprint $t) {
            $t->unsignedInteger('id')->primary();
            $t->unsignedInteger('teacher_id');
            $t->unsignedInteger('category_id')->nullable();
            $t->string('type')->default('course');
            $t->boolean('private')->default(false);
            $t->string('slug');
            $t->string('thumbnail')->default('');
            $t->string('image_cover')->default('');
            $t->string('video_demo')->nullable();
            $t->string('video_demo_source')->nullable();
            $t->double('price')->nullable();
            $t->unsignedInteger('duration')->nullable();
            $t->unsignedInteger('access_days')->nullable();
            $t->string('status')->default('active');
            $t->integer('created_at')->default(1718800000);
            $t->integer('deleted_at')->nullable();
        });
        $schema->create('webinar_translations', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('webinar_id');
            $t->string('locale');
            $t->string('title');
            $t->text('seo_description')->nullable();
            $t->longText('description')->nullable();
        });
        $schema->create('webinar_chapters', function (Blueprint $t) {
            $t->unsignedInteger('id')->primary();
            $t->unsignedInteger('webinar_id');
            $t->unsignedInteger('order')->nullable();
            $t->string('status')->default('active');
        });
        $schema->create('webinar_chapter_translations', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('webinar_chapter_id');
            $t->string('locale');
            $t->string('title');
        });
        $schema->create('webinar_chapter_items', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('chapter_id');
            $t->unsignedInteger('item_id');
            $t->string('type')->default('file');
            $t->unsignedInteger('order')->nullable();
        });
        $schema->create('files', function (Blueprint $t) {
            $t->unsignedInteger('id')->primary();
            $t->unsignedInteger('webinar_id');
            $t->unsignedInteger('chapter_id')->nullable();
            $t->string('accessibility')->default('paid');
            $t->text('file');
            $t->string('file_type')->default('video');
            $t->unsignedInteger('order')->nullable();
            $t->string('status')->default('active');
            $t->integer('deleted_at')->nullable();
        });
        $schema->create('file_translations', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('file_id');
            $t->string('locale');
            $t->string('title');
            $t->text('description')->nullable();
        });

        $schema->create('orders', function (Blueprint $t) {
            $t->unsignedInteger('id')->primary();
            $t->unsignedInteger('user_id')->nullable();
            $t->string('status');
            $t->string('payment_method')->nullable();
            $t->decimal('amount', 13, 2)->nullable();
            $t->decimal('tax', 13, 2)->nullable();
            $t->decimal('total_discount', 13, 2)->nullable();
            $t->decimal('total_amount', 13, 2)->nullable();
            $t->decimal('product_delivery_fee', 13, 2)->nullable();
            $t->string('reference_id')->nullable();
            $t->integer('created_at')->default(1735700000);
        });
        $schema->create('order_items', function (Blueprint $t) {
            $t->unsignedInteger('id')->primary();
            $t->unsignedInteger('user_id')->nullable();
            $t->unsignedInteger('order_id');
            foreach (['webinar_id', 'bundle_id', 'subscribe_id', 'promotion_id', 'gift_id', 'registration_package_id', 'product_id', 'installment_payment_id', 'reserve_meeting_id', 'become_instructor_id'] as $column) {
                $t->unsignedInteger($column)->nullable();
            }
            $t->decimal('amount', 13, 2)->nullable();
            $t->decimal('discount', 13, 2)->nullable();
            $t->decimal('total_amount', 13, 2)->nullable();
            $t->integer('created_at')->default(1735700000);
        });
        $schema->create('sales', function (Blueprint $t) {
            $t->unsignedInteger('id')->primary();
            $t->unsignedInteger('buyer_id')->nullable();
            $t->unsignedInteger('order_id')->nullable();
            $t->unsignedInteger('webinar_id')->nullable();
            $t->string('type')->default('webinar');
            $t->string('payment_method')->default('credit');
            $t->decimal('total_amount', 13, 2)->nullable();
            $t->boolean('manual_added')->default(false);
            $t->boolean('access_to_purchased_item')->default(true);
            $t->integer('created_at')->default(1735700000);
            $t->integer('refund_at')->nullable();
        });
        $schema->create('course_learning', function (Blueprint $t) {
            $t->unsignedInteger('id')->primary();
            $t->unsignedInteger('user_id');
            $t->unsignedInteger('file_id')->nullable();
            $t->unsignedInteger('text_lesson_id')->nullable();
            $t->unsignedInteger('session_id')->nullable();
            $t->integer('created_at')->default(1735800000);
        });
        $schema->create('certificates', function (Blueprint $t) {
            $t->unsignedInteger('id')->primary();
            $t->unsignedInteger('student_id');
            $t->unsignedInteger('webinar_id')->nullable();
            $t->unsignedInteger('quiz_id')->nullable();
            $t->string('type')->default('course');
            $t->integer('created_at')->default(1735900000);
        });

        $schema->create('blog_categories', function (Blueprint $t) {
            $t->unsignedInteger('id')->primary();
            $t->string('slug');
            $t->text('description')->nullable();
        });
        $schema->create('blog_category_translations', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('blog_category_id');
            $t->string('locale');
            $t->string('title');
        });
        $schema->create('blog', function (Blueprint $t) {
            $t->unsignedInteger('id')->primary();
            $t->unsignedInteger('category_id')->nullable();
            $t->unsignedInteger('author_id');
            $t->string('slug');
            $t->string('image')->default('');
            $t->unsignedInteger('visit_count')->default(0);
            $t->boolean('enable_comment')->default(true);
            $t->string('status')->default('publish');
            $t->integer('created_at')->default(1757000000);
            $t->integer('updated_at')->nullable();
        });
        $schema->create('blog_translations', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('blog_id');
            $t->string('locale');
            $t->string('title');
            $t->text('description');
            $t->longText('content');
            $t->text('meta_description')->nullable();
        });
    }

    /**
     * کاتالوگ نمونه: دو دسته، یک مدرس، دوره‌ی پولی ۱۰۰ (۱٬۵۰۰٬۰۰۰ ریال؛ جلسه‌های منتشرشده‌ی ۵۰۰۰ و ۵۰۰۳،
     * پیش‌نویس‌های ۵۰۰۱ و ۵۰۰۲)، دوره‌ی رایگان ۱۰۱ با مهلت ۵۰ روز (جلسه‌ی منتشرشده‌ی ۵۰۰۴) و دوره‌ی
     * حذف‌شده‌ی ۱۰۲.
     *
     * @return void
     */
    public static function catalog(): void
    {
        self::insert('categories', [
            ['id' => 10, 'slug' => 'programming', 'parent_id' => null, 'icon' => '/store/1/cat.png', 'order' => 2],
            ['id' => 11, 'slug' => 'design', 'parent_id' => null, 'icon' => null, 'order' => 1],
        ]);
        self::insert('category_translations', [
            ['category_id' => 10, 'locale' => 'es', 'title' => 'Programación'],
            ['category_id' => 10, 'locale' => 'en', 'title' => 'برنامه‌نویسی'],
            ['category_id' => 11, 'locale' => 'en', 'title' => 'Design'],
            ['category_id' => 11, 'locale' => 'fa', 'title' => 'طراحی'],
        ]);
        self::insert('users', [
            ['id' => 5, 'full_name' => 'مدرس آزمایشی', 'role_name' => 'teacher', 'email' => 'Teacher@Example.test',
                'headline' => 'برنامه‌نویس', 'bio' => 'بیوی کوتاه', 'about' => '<p>درباره</p>', 'avatar' => '/store/5/avatar.png'],
        ]);
        self::insert('webinars', [
            ['id' => 100, 'teacher_id' => 5, 'category_id' => 10, 'slug' => 'Learning-PHP', 'thumbnail' => '/store/1/php.jpg',
                'image_cover' => '/store/1/php.jpg', 'video_demo' => 'https://dl.example.test/demo.mp4',
                'video_demo_source' => 'external_link', 'price' => 1500000, 'duration' => 600, 'access_days' => null, 'created_at' => 1718800000],
            ['id' => 101, 'teacher_id' => 5, 'category_id' => 11, 'slug' => 'free-design',
                'thumbnail' => 'https://old.example.test/scince-chain-sample.jpg', 'image_cover' => '',
                'video_demo' => '1', 'video_demo_source' => 'external_link', 'price' => null, 'duration' => null, 'access_days' => 50, 'created_at' => 1718800000],
            ['id' => 102, 'teacher_id' => 5, 'category_id' => 10, 'slug' => 'deleted-course', 'price' => null, 'deleted_at' => 1718900000],
        ]);
        self::insert('webinar_translations', [
            ['webinar_id' => 100, 'locale' => 'en', 'title' => 'عنوان ردیف en', 'seo_description' => null, 'description' => '<p>en</p>'],
            ['webinar_id' => 100, 'locale' => 'fa', 'title' => 'آموزش پی‌اچ‌پی', 'seo_description' => 'خلاصه‌ی سئو', 'description' => '<p>متن دوره</p>'],
            ['webinar_id' => 101, 'locale' => 'en', 'title' => 'طراحی رایگان', 'seo_description' => '', 'description' => '<p>طراحی</p>'],
        ]);
        self::insert('webinar_chapters', [
            ['id' => 1000, 'webinar_id' => 100, 'order' => null],
            ['id' => 1001, 'webinar_id' => 100, 'order' => null],
            ['id' => 1002, 'webinar_id' => 101, 'order' => 2],
            ['id' => 1003, 'webinar_id' => 101, 'order' => 1],
        ]);
        self::insert('webinar_chapter_translations', [
            ['webinar_chapter_id' => 1000, 'locale' => 'en', 'title' => 'فصل اول'],
            ['webinar_chapter_id' => 1001, 'locale' => 'fa', 'title' => 'فصل دوم'],
            ['webinar_chapter_id' => 1002, 'locale' => 'en', 'title' => 'فصل ب'],
            ['webinar_chapter_id' => 1003, 'locale' => 'en', 'title' => 'فصل الف'],
        ]);
        self::insert('files', [
            ['id' => 5000, 'webinar_id' => 100, 'chapter_id' => 1000, 'accessibility' => 'free', 'file' => 'https://dl.example.test/a.mp4', 'file_type' => 'video'],
            ['id' => 5001, 'webinar_id' => 100, 'chapter_id' => 1000, 'accessibility' => 'paid', 'file' => '#', 'file_type' => 'video'],
            ['id' => 5002, 'webinar_id' => 100, 'chapter_id' => 1001, 'accessibility' => 'paid', 'file' => 'https://old.example.test/academy/product/x/#', 'file_type' => 'video'],
            ['id' => 5003, 'webinar_id' => 100, 'chapter_id' => 1001, 'accessibility' => 'paid', 'file' => 'http://dl.example.test/b.wmv', 'file_type' => 'video'],
            ['id' => 5004, 'webinar_id' => 101, 'chapter_id' => 1002, 'accessibility' => 'paid', 'file' => 'https://dl.example.test/c.zip', 'file_type' => 'project'],
            ['id' => 5005, 'webinar_id' => 100, 'chapter_id' => 1000, 'accessibility' => 'paid', 'file' => 'https://dl.example.test/gone.mp4', 'file_type' => 'video', 'deleted_at' => 1718900000],
        ]);
        self::insert('file_translations', [
            ['file_id' => 5000, 'locale' => 'en', 'title' => 'جلسه یک', 'description' => 'توضیح'],
            ['file_id' => 5001, 'locale' => 'fa', 'title' => 'جلسه دو', 'description' => null],
            ['file_id' => 5002, 'locale' => '190', 'title' => 'garbage', 'description' => null],
            ['file_id' => 5002, 'locale' => 'en', 'title' => 'جلسه سه', 'description' => null],
            ['file_id' => 5003, 'locale' => 'fa', 'title' => ' ', 'description' => null],
            ['file_id' => 5003, 'locale' => 'en', 'title' => 'جلسه چهار', 'description' => null],
        ]);
        self::insert('webinar_chapter_items', [
            ['chapter_id' => 1000, 'item_id' => 5000, 'type' => 'file', 'order' => 2],
            ['chapter_id' => 1000, 'item_id' => 5001, 'type' => 'file', 'order' => 1],
            ['chapter_id' => 1001, 'item_id' => 5002, 'type' => 'file', 'order' => 1],
            ['chapter_id' => 1001, 'item_id' => 5003, 'type' => 'file', 'order' => 2],
            ['chapter_id' => 1002, 'item_id' => 5004, 'type' => 'file', 'order' => 1],
        ]);
    }

    /**
     * ردیف‌ها در یک جدول مبدأ.
     *
     * @param  string  $table
     * @param  list<array<string, mixed>>  $rows
     * @return void
     */
    public static function insert(string $table, array $rows): void
    {
        // ردیف‌به‌ردیف: ستون‌های هر ردیف می‌توانند فرق کنند (بقیه پیش‌فرض جدول را می‌گیرند)
        foreach ($rows as $row) {
            DB::connection(self::CONNECTION)->table($table)->insert($row);
        }
    }
}
