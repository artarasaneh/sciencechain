<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckPermissionMiddleware
{
    /**
     * بررسی می‌کند کاربر permission مشخص‌شده را دارد
     * برای AJAX: JSON 403 | برای web: redirect با پیام خطا
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        if (! Auth::check()) {
            return $this->unauthorized($request, 'برای دسترسی به این بخش باید وارد شوید.');
        }

        if (! $request->user()->can($permission)) {
            return $this->forbidden($request, "شما مجوز انجام عملیات «{$permission}» را ندارید.");
        }

        return $next($request);
    }

    /**
     * پاسخ ۴۰۱ برای کاربر احراز هویت‌نشده
     */
    private function unauthorized(Request $request, string $message): Response
    {
        if ($request->expectsJson()) {
            return new JsonResponse(['message' => $message], Response::HTTP_UNAUTHORIZED);
        }

        return redirect()->route('login')->with('error', $message);
    }

    /**
     * پاسخ ۴۰۳ برای کاربر فاقد مجوز
     */
    private function forbidden(Request $request, string $message): Response
    {
        if ($request->expectsJson()) {
            return new JsonResponse(['message' => $message], Response::HTTP_FORBIDDEN);
        }

        return redirect()->back()->with('error', $message);
    }
}
