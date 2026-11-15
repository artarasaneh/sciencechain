<?php

use Illuminate\Support\Facades\Route;
use Modules\Seo\Support\LlmsTxt;

/**
 * روت‌های عمومی ماژول سئو (۲۰۲۶-۱۱-۱۵).
 *
 * `/llms.txt` — معرفی سایت به موتورهای هوش مصنوعی (قالب llmstxt.org). پویا ساخته می‌شود تا با اضافه/حذف
 * شدن برگه، دسته یا آیتم منو خودش به‌روز بماند (برخلاف فایل ثابتی که کهنه می‌شود).
 *
 * ⚠️ اگر فایل ثابتی به همین نام در ریشه‌ی وب باشد، وب‌سرور آن را سرو می‌کند و این روت هیچ‌وقت اجرا نمی‌شود.
 */
Route::get('/llms.txt', fn () => response(LlmsTxt::render(), 200)
    ->header('Content-Type', 'text/plain; charset=utf-8')
    ->header('X-Robots-Tag', 'noindex'))->name('llms');
