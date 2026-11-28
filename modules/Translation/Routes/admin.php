<?php

use Illuminate\Support\Facades\Route;
use Modules\Translation\Http\Controllers\ContentOverviewController;
use Modules\Translation\Http\Controllers\LanguageController;
use Modules\Translation\Http\Controllers\StringTranslationController;
use Modules\Translation\Http\Controllers\TranslationController;

/**
 * پنل ماژول چندزبانگی.
 *
 * - `زبان‌ها`: افزودن/ویرایش/ترتیب/فعال‌سازی زبان‌ها و انتخاب زبان پیش‌فرض.
 * - `وضعیت ترجمه‌ها`: جدول محتوا × زبان — چه چیزی هنوز ترجمه نشده.
 * - `ترجمه‌ی رشته‌ها`: مقدار هر تنظیم متنی (عنوان سایت، شعار، متن‌های کاستومایزر) در هر زبان،
 *   به‌علاوه‌ی ورود/خروج CSV همان ترجمه‌ها.
 * - `ترجمه‌ی محتوا`: ساخت/جدا کردن نسخه‌ی زبان دیگر یک نوشته/برگه/محصول/دسته/… .
 */
Route::prefix('admin/languages')->middleware(['web', 'auth', 'admin'])->group(function () {
    Route::get('/', [LanguageController::class, 'index'])->name('admin.languages.index');
    Route::post('/', [LanguageController::class, 'store'])->name('admin.languages.store');
    Route::put('/{language}', [LanguageController::class, 'update'])->name('admin.languages.update');
    Route::post('/{language}/default', [LanguageController::class, 'makeDefault'])->name('admin.languages.default');
    Route::post('/{language}/toggle', [LanguageController::class, 'toggle'])->name('admin.languages.toggle');
    Route::delete('/{language}', [LanguageController::class, 'destroy'])->name('admin.languages.destroy');

    // زبان پنل مدیریت (جدا از زبان محتوای سایت)
    Route::post('/admin-locale', [LanguageController::class, 'setAdminLocale'])->name('admin.languages.admin-locale');

    // بنر «پیشنهاد زبان مرورگر» (روشن/خاموش — پیش‌فرض خاموش)
    Route::post('/locale-banner', [LanguageController::class, 'setLocaleBanner'])->name('admin.languages.banner');

    // وضعیت ترجمه‌ها: جدول «محتوا × زبان» با فیلتر نوع/جستجو/فقط ترجمه‌نشده‌ها
    Route::get('/content', [ContentOverviewController::class, 'index'])->name('admin.languages.content');

    // ترجمه‌ی رشته‌ها (تنظیمات متنی + متن‌های ثابت قالب)
    Route::get('/strings', [StringTranslationController::class, 'index'])->name('admin.languages.strings');
    Route::post('/strings', [StringTranslationController::class, 'update'])->name('admin.languages.strings.update');

    // ورود/خروج CSV ترجمه‌ها (برای سپردن به مترجم بیرونی)
    Route::get('/strings/export', [StringTranslationController::class, 'export'])->name('admin.languages.strings.export');
    Route::post('/strings/import', [StringTranslationController::class, 'import'])->name('admin.languages.strings.import');
});

Route::prefix('admin/translations')->middleware(['web', 'auth', 'admin'])->group(function () {
    // ⚠️ ترتیب مهم است: `store` الگوی عمومی `/{type}/{id}/{locale}` دارد و اگر اول بیاید،
    // `/menu/5/language` را با locale='language' می‌گیرد. علاوه بر ترتیب، `{locale}` هم با
    // الگوی واقعی کد زبان محدود شده تا این تداخل دوباره برنگردد.
    // زبان یک منو/ابزارک (ترجمه نمی‌شود، فقط به یک زبان تعلق می‌گیرد؛ خالی = همه‌ی زبان‌ها)
    Route::post('/{type}/{id}/language', [TranslationController::class, 'setLanguage'])
        ->whereNumber('id')->name('admin.translations.language');
    Route::post('/{type}/{id}/link/{targetId}', [TranslationController::class, 'link'])
        ->whereNumber('id')->whereNumber('targetId')->name('admin.translations.link');
    Route::post('/{type}/{id}/{locale}', [TranslationController::class, 'store'])
        ->whereNumber('id')->where('locale', '[a-z]{2,3}(-[A-Za-z0-9]{2,8})?')->name('admin.translations.store');
    Route::delete('/{type}/{id}', [TranslationController::class, 'detach'])
        ->whereNumber('id')->name('admin.translations.detach');
});
