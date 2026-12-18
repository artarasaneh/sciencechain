<?php

namespace Modules\Academy\Http\Controllers\Instructor;

use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Modules\Academy\Support\InstructorAccess;

class ImpersonationController
{
    public const SESSION_KEY = 'academy.instructor_impersonation';

    public function start(Request $request, TeamMember $member): RedirectResponse
    {
        $manager = $request->user();
        $teacher = InstructorAccess::account($member);
        abort_unless($manager->isActive() && $manager->hasAnyRole(['admin', 'super-admin']), 403);

        if (! self::eligible($teacher)) {
            return back()->with('error', 'ورود به جای مدرس برای این حساب در دسترس نیست.');
        }

        Auth::guard('web')->login($teacher);
        $request->session()->regenerateToken();
        $request->session()->put(self::SESSION_KEY, [
            'manager' => $manager->id,
            'teacher' => $teacher->id,
            'member' => $member->id,
            'until' => now()->addMinutes(30)->timestamp,
        ]);
        Log::notice('Academy instructor impersonation started', ['manager_id' => $manager->id, 'teacher_id' => $teacher->id]);

        return to_route('academy.instructor.index');
    }

    public function stop(Request $request): RedirectResponse
    {
        $state = $request->session()->pull(self::SESSION_KEY);
        abort_unless(is_array($state) && $request->user()->id === $state['teacher'], 403);

        $manager = User::find($state['manager']);
        if ($state['until'] <= now()->timestamp || ! $manager?->isActive()
            || ! $manager->hasAnyRole(['admin', 'super-admin'])) {
            Auth::guard('web')->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('login')->with('error', 'برای ادامه دوباره وارد حساب مدیریت شوید.');
        }

        Auth::guard('web')->login($manager);
        $request->session()->regenerateToken();
        Log::notice('Academy instructor impersonation ended', ['manager_id' => $manager->id, 'teacher_id' => $state['teacher']]);

        return to_route('admin.academy.instructors.index');
    }

    public static function eligible(?User $teacher): bool
    {
        return $teacher !== null && $teacher->isActive() && ! $teacher->hasAnyRole(['admin', 'super-admin']);
    }
}
