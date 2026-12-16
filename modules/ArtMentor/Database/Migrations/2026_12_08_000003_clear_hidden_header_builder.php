<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * سربرگ‌ساز (برگه‌ی `__header__`) پیش از نمایش روی سایت خالی می‌شود — ۲۰۲۶-۱۲-۰۸، تصمیم کاربر («خالی کن»).
 *
 * از همین نسخه، سربرگ‌ساز اگر کانتینر داشته باشد جای سربرگ پیش‌فرض قالب روی همه‌ی صفحه‌ها می‌نشیند
 * (`components/theme/header.blade.php`). تا پیش از آن، از حذف RedParts، هیچ ویویی این برگه را نمی‌خواند ⇒ هر محتوایی
 * که هر سایتی در سربرگ‌ساز دارد (مثلاً «سربرگ نمونه»ی قدیمی) هرگز دیده نشده و با آپدیت ناگهان جای سربرگ فعلی
 * می‌نشست. این migration کانتینرهای موجود را خالی می‌کند ⇒ بعد از آپدیت سربرگ هیچ سایتی عوض نمی‌شود؛ هر محتوایی که
 * از این به بعد در سربرگ‌ساز ساخته شود آگاهانه و دیده‌شده است.
 *
 * ایمنی (مثل migration ادغام ویجت‌ها):
 *  - قبل از خالی کردن، کل ردیف در `storage/app/artmentor-backups/header-builder-2026-12-08/pages-{id}.json`
 *    ذخیره می‌شود (پشتیبان موجود بازنویسی نمی‌شود)؛
 *  - فقط `config` عوض می‌شود (`containers` = [])؛ بقیه‌ی ستون‌ها دست نمی‌خورند؛
 *  - قابل‌تکرار است (بار دوم چیزی برای خالی کردن نیست)؛
 *  - `down()` محتوا را از پشتیبان برمی‌گرداند، فقط اگر سربرگ‌ساز هنوز خالی است (کار تازه بازنویسی نمی‌شود).
 */
return new class extends Migration
{
    /** پوشه‌ی پشتیبان */
    private const BACKUP_DIR = 'app/artmentor-backups/header-builder-2026-12-08';

    /**
     * خالی کردن سربرگ‌ساز با پشتیبان.
     */
    public function up(): void
    {
        if (! Schema::hasTable('pages') || ! Schema::hasColumn('pages', 'config')) {
            return;
        }

        $dir = storage_path(self::BACKUP_DIR);
        foreach (DB::table('pages')->where('slug', '__header__')->get() as $row) {
            $config = json_decode((string) $row->config, true);
            if (! is_array($config) || empty($config['containers'])) {
                continue;
            }

            File::ensureDirectoryExists($dir);
            $file = $dir . '/pages-' . $row->id . '.json';
            if (! File::exists($file)) {
                File::put($file, json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            }

            $config['containers'] = [];
            DB::table('pages')->where('id', $row->id)->update(['config' => json_encode($config, JSON_UNESCAPED_UNICODE)]);
        }
    }

    /**
     * برگرداندن محتوای سربرگ‌ساز از پشتیبان (فقط وقتی هنوز خالی است).
     */
    public function down(): void
    {
        $dir = storage_path(self::BACKUP_DIR);
        if (! Schema::hasTable('pages') || ! File::isDirectory($dir)) {
            return;
        }

        foreach (File::files($dir) as $file) {
            $saved = json_decode((string) File::get($file->getPathname()), true);
            $id    = (int) ($saved['id'] ?? 0);
            $row   = $id ? DB::table('pages')->where('id', $id)->first() : null;
            if (! $row) {
                continue;
            }
            $current = json_decode((string) $row->config, true);
            if (is_array($current) && ! empty($current['containers'])) {
                continue;
            }
            DB::table('pages')->where('id', $id)->update(['config' => $saved['config'] ?? null]);
        }
    }
};
