<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\SpamGuard;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * نمایش فرم ثبت‌نام — صفحه ترکیبی لاگین/ثبت‌نام
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * پردازش درخواست ثبت‌نام و اعطای نقش subscriber به کاربر جدید
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        // ضد اسپم (۲۰۲۶-۱۱-۱۶): ثبت‌نام باز است، پس بدون این، ربات حساب می‌سازد
        // و بعد از پشتِ لاگین دیدگاه اسپم می‌فرستد. (App\Support\SpamGuard)
        if (SpamGuard::tripped($request)) {
            return back()->withErrors(['email' => 'ثبت‌نام ناموفق بود. دوباره تلاش کنید.'], 'register');
        }

        if (! SpamGuard::captchaPassed($request)) {
            return back()->withErrors(['captcha_answer' => 'پاسخ پرسش امنیتی درست نیست.'], 'register')->withInput();
        }

        $request->validateWithBag('register', [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // اعطای نقش subscriber به کاربر تازه‌ثبت‌نام‌شده
        // Spatie نقشِ ناموجود را خودکار نمی‌سازد (RoleDoesNotExist → خطای ۵۰۰ روی سایت تازه)؛ پس اگر نبود ساخته می‌شود
        \Spatie\Permission\Models\Role::findOrCreate('subscriber', 'web');
        $user->assignRole('subscriber');

        event(new Registered($user));

        Auth::login($user);

        // ماژول Shop ممکن است غیرفعال باشد (route وجود ندارد) → صفحه‌ی اصلی
        return \Illuminate\Support\Facades\Route::has('shop.account.dashboard')
            ? redirect()->route('shop.account.dashboard')
            : redirect('/');
    }
}
