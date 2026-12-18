<?php

namespace Modules\Academy\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Modules\Academy\Http\Controllers\Instructor\ImpersonationController;
use Modules\Academy\Support\InstructorAccess;
use Symfony\Component\HttpFoundation\Response;

class RestrictInstructorImpersonation
{
    public function handle(Request $request, Closure $next): Response
    {
        $state = $request->session()->get(ImpersonationController::SESSION_KEY);
        if (! is_array($state) || $request->routeIs('academy.impersonation.stop')) {
            return $next($request);
        }

        $teacher = $request->user();
        $manager = User::find($state['manager']);
        if ($state['until'] <= now()->timestamp || ! ImpersonationController::eligible($teacher)
            || $teacher->id !== $state['teacher'] || InstructorAccess::memberId($teacher) !== $state['member']
            || ! $manager?->isActive() || ! $manager->hasAnyRole(['admin', 'super-admin'])) {
            Log::notice('Academy instructor impersonation invalidated', ['manager_id' => $state['manager'], 'teacher_id' => $state['teacher']]);
            Auth::guard('web')->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('login')->with('error', 'نشست ورود به جای مدرس پایان یافت.');
        }

        if (! $request->routeIs('academy.instructor.*')) {
            return to_route('academy.instructor.index');
        }

        return $next($request);
    }
}
