<?php

namespace Modules\SmsLogin\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireVerifiedContacts
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || self::isStaff($user)
            || $request->session()->hasAny(['academy.instructor_impersonation', 'vendor_impersonation'])
            || $request->routeIs('sms-login.*', 'logout', 'verification.*', 'shop.payment.callback',
                'shop.payment.success', 'shop.payment.failed', 'shop.payment.cancel')) {
            return $next($request);
        }

        if ($user->hasVerifiedEmail() && $user->verified_mobile) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'ایمیل و شماره موبایل خود را تأیید کنید.', 'redirect' => route('sms-login.show')], 403);
        }

        return $request->isMethod('GET')
            ? redirect()->guest(route('sms-login.show'))
            : to_route('sms-login.show');
    }

    public static function isStaff(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'super-admin', 'editor', 'author']);
    }
}
