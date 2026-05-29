<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * بررسی می‌کند کاربر لاگین است و نقش admin یا super-admin دارد
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login')
                ->with('error', 'برای دسترسی به این بخش باید وارد حساب کاربری خود شوید.');
        }

        if (! $request->user()->hasAnyRole(['admin', 'super-admin'])) {
            return redirect()->route('login')
                ->with('error', 'شما مجوز دسترسی به پنل مدیریت را ندارید.');
        }

        return $next($request);
    }
}
