<?php

use Illuminate\Support\Facades\Schema;

/**
 * migrationهایی که روی سایت مشتری ممکن است ستون/جدولشان از قبل (خارج از
 * جدول migrations) وجود داشته باشد، باید دوباره‌اجراشدنی باشند — وگرنه
 * کل migrate (و آپدیت از پنل) متوقف می‌شود (RULES.md ۴.۱۱).
 */
test('auto_add_new_pages migration is a no-op when the column already exists', function () {
    expect(Schema::hasColumn('menus', 'auto_add_new_pages'))->toBeTrue();

    $migration = require database_path('migrations/2026_09_19_000906_add_auto_add_new_pages_to_menus_table.php');
    $migration->up();

    expect(Schema::hasColumn('menus', 'auto_add_new_pages'))->toBeTrue();
});
