<?php

use App\Models\User;

/**
 * پیام‌های اعتبارسنجی فارسی (`lang/fa/*`) — ۲۰۲۶-۱۱-۲۶.
 *
 * باگ باز از ۲۰۲۶-۱۰-۱۳: `lang/fa/validation.php` اصلاً وجود نداشت، پس لاراول به پیام‌های
 * انگلیسی خودش برمی‌گشت و مدیر سایت در فرم‌های پنل «The title field is required.» می‌دید.
 */

/** کاربر مدیر برای فرم‌های پنل. */
function pvAdmin(): User
{
    $user = User::factory()->create();
    \Spatie\Permission\Models\Role::findOrCreate('admin', 'web');
    $user->assignRole('admin');

    return $user;
}

test('a required field in a real admin form reports the error in Persian, with the Persian field name', function () {
    // فرم ابزارک عمداً انتخاب شده: پیام اختصاصی ندارد و مستقیم به پیام پیش‌فرض لاراول تکیه می‌کند
    // (فرم نوشته از قبل `messages()` فارسی خودش را داشت، پس باگ را نشان نمی‌داد)
    $this->actingAs(pvAdmin())
        ->from(route('admin.widgets.create'))
        ->post(route('admin.widgets.store'), ['content' => 'x'])
        ->assertRedirect(route('admin.widgets.create'));

    $errors = session('errors');

    expect($errors->get('title')[0] ?? '')->toBe('فیلد عنوان الزامی است.');
    expect($errors->get('type')[0] ?? '')->toBe('فیلد نوع الزامی است.');
});

test('login with wrong credentials reports the failure in Persian', function () {
    User::factory()->create(['email' => 'pv@example.test', 'password' => bcrypt('correct-password')]);

    $this->from('/login')->post('/login', ['email' => 'pv@example.test', 'password' => 'wrong-password'])
        ->assertRedirect('/login');

    expect(session('errors')->get('email')[0] ?? '')->toBe('این مشخصات با اطلاعات ما هم‌خوانی ندارد.');
});

test('the Persian validation file covers every key of the Laravel default, including nested ones', function () {
    $fa = require lang_path('fa/validation.php');
    $en = require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php');

    expect(array_diff(array_keys($en), array_keys($fa)))->toBe([]);

    foreach ($en as $key => $value) {
        if (! is_array($value) || in_array($key, ['custom', 'attributes'], true)) {
            continue;
        }
        expect(array_diff(array_keys($value), array_keys($fa[$key] ?? [])))->toBe([]);
    }
});

test('no Persian message is left as English text', function () {
    $fa = require lang_path('fa/validation.php');
    $flat = [];
    array_walk_recursive($fa, function ($v, $k) use (&$flat) { $flat[] = (string) $v; });

    foreach ($flat as $message) {
        if (str_starts_with($message, 'پیام دلخواه') || preg_match('/^[\p{L}\p{N} _-]+$/u', $message) && ! str_contains($message, ' ')) {
            continue; // مقادیر نمونه‌ی بخش custom و نام‌های تک‌کلمه‌ای فیلدها
        }
        expect($message)->toMatch('/\p{Arabic}/u');
    }
});
