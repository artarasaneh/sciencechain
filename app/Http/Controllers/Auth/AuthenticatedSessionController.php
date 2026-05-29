<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * نمایش فرم ورود
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * پردازش درخواست ورود، آپدیت last_login_at و redirect بر اساس نقش
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        /** @var \App\Models\User $user */
        $user = Auth::user();

        // ثبت زمان آخرین ورود بدون تغییر updated_at
        $user->updateLastLogin();

        return redirect()->intended($this->redirectByRole($user));
    }

    /**
     * خروج از حساب کاربری
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    /**
     * آدرس redirect را بر اساس نقش کاربر برمی‌گرداند
     */
    private function redirectByRole(\App\Models\User $user): string
    {
        return match (true) {
            $user->hasRole('super-admin'),
            $user->hasRole('admin')                            => '/admin/dashboard',
            $user->hasRole('editor'), $user->hasRole('author') => '/admin/posts',
            default                                            => '/',
        };
    }
}
