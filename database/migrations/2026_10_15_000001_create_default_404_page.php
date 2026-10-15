<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * «عمومی ‹ صفحه خطا ۴۰۴» ‹ «برگه ۴۰۴»: یک برگه‌ی پیش‌نویس «۴۰۴» با همان محتوای ۴۰۴ پیش‌فرض قالب
     * می‌سازد و انتخابش می‌کند تا مدیر فقط ویرایشش کند (App\Support\Page404). افزایشی و قابل‌تکرار
     * (RULES.md ۴.۱۱): اگر مدیر قبلاً برگه‌ای انتخاب کرده یا برگه‌ای با نامک page-404 دارد، چیزی
     * ساخته/عوض نمی‌شود؛ متن توضیحات/دکمه‌ی ذخیره‌شده‌ی خودش در محتوای برگه می‌آید.
     */
    public function up(): void
    {
        if (! Schema::hasTable('pages') || ! Schema::hasTable('settings')) {
            return;
        }
        if (DB::table('settings')->where('key', 'bootstrap_theme_page_404_page')->exists()) {
            return;
        }

        $setting = fn (string $key, string $default) => (string) (DB::table('settings')->where('key', $key)->value('value') ?? $default);
        $desc = e($setting('bootstrap_theme_page_404_description', 'ممکن است آدرس اشتباه باشد یا این صفحه حذف شده باشد.'));
        $btn = e($setting('bootstrap_theme_page_404_button_text', 'بازگشت به صفحه اصلی'));

        $id = DB::table('pages')->where('slug', 'page-404')->value('id');
        if ($id === null) {
            $now = now();
            $id = DB::table('pages')->insertGetId([
                'title' => '۴۰۴',
                'slug' => 'page-404',
                'content' => '<div class="text-center mx-auto" style="max-width:600px;">'
                    . '<div class="display-1 fw-bold text-primary mb-3">۴۰۴</div>'
                    . '<h1 class="h4 mb-3">صفحه‌ی موردنظر پیدا نشد</h1>'
                    . '<p class="text-muted mb-4">' . $desc . '</p>'
                    . '<a href="/" class="btn btn-primary">' . $btn . '</a></div>',
                'template' => 'default',
                'status' => 'draft',
                'order_column' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('settings')->insert([
            'key' => 'bootstrap_theme_page_404_page',
            'value' => 'page:' . $id,
            'type' => 'string',
            'group' => 'general',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        // insert مستقیم رویداد saved مدل Setting را صدا نمی‌زند ⇒ حافظه‌ی همین درخواست (مثلاً migrate داخل «به‌روزرسانی سیستم») کهنه نماند
        if (class_exists(\App\Support\SettingsMemo::class)) {
            app(\App\Support\SettingsMemo::class)->flush();
        }
    }

    /**
     * برگه/داده‌ی مدیر حذف نمی‌شود (RULES.md ۴.۱۱ ۲)؛ فقط انتخاب برمی‌گردد به «پیش‌فرض قالب».
     */
    public function down(): void
    {
        if (Schema::hasTable('settings')) {
            DB::table('settings')->where('key', 'bootstrap_theme_page_404_page')->delete();
        }
    }
};
