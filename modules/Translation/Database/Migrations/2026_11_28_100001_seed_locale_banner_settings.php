<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * تنظیمات بنر «پیشنهاد زبان مرورگر» (۲۰۲۶-۱۱-۲۸).
 *
 * ردیف‌ها عمداً seed می‌شوند (نه فقط مقدار پیش‌فرض در کد): تا در صفحه‌ی «ترجمه‌ی رشته‌ها»
 * دیده شوند و مدیر بتواند متن بنر را برای هر زبان جدا بنویسد.
 *
 * پیش‌فرض خاموش است (`RULES.md` ۱.۴ — سایت زنده بدون اجازه‌ی مدیر نوار تازه نمی‌گیرد).
 */
return new class extends Migration
{
    /** @var array<string, array{value: string, type: string, group: string}> */
    private array $rows = [
        'translation_locale_banner' => ['value' => '0', 'type' => 'boolean', 'group' => 'translation'],
        'translation_banner_text'    => ['value' => 'This page is also available in :language', 'type' => 'text', 'group' => 'translation'],
        'translation_banner_dismiss' => ['value' => 'Not now', 'type' => 'text', 'group' => 'translation'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        foreach ($this->rows as $key => $row) {
            if (DB::table('settings')->where('key', $key)->exists()) {
                continue;
            }
            DB::table('settings')->insert(array_merge(['key' => $key], $row, [
                'created_at' => now(), 'updated_at' => now(),
            ]));
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('settings')) {
            DB::table('settings')->whereIn('key', array_keys($this->rows))->delete();
        }
    }
};
