<?php

namespace Modules\Academy\Http\Controllers\Admin;

use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Modules\Academy\Models\Course;

class InstructorController
{
    /** فهرست پروفایل‌های قابل تعیین به عنوان مدرس و حساب‌های متصل. */
    public function index(): View
    {
        return view('academy::admin.instructors', [
            'members' => TeamMember::query()->ordered()->paginate(25),
            'accounts' => DB::table('academy_instructors')->join('users', 'users.id', '=', 'academy_instructors.user_id')
                ->pluck('users.email', 'academy_instructors.team_member_id'),
            'counts' => Course::query()->whereNotNull('instructor_id')
                ->selectRaw('instructor_id, COUNT(*) AS total')->groupBy('instructor_id')->pluck('total', 'instructor_id'),
        ]);
    }

    /** اتصال یا قطع دسترسی حساب کاربری به پنل مدرس. */
    public function update(Request $request, TeamMember $member): RedirectResponse
    {
        $data = $request->validate(['email' => ['nullable', 'email', Rule::exists('users', 'email')]]);
        $email = $data['email'] ?? null;

        if ($email === null) {
            DB::table('academy_instructors')->where('team_member_id', $member->id)->delete();
        } else {
            $user = User::query()->where('email', $email)->firstOrFail();
            DB::transaction(function () use ($member, $user): void {
                User::query()->lockForUpdate()->findOrFail($user->id);
                $table = DB::table('academy_instructors');
                if ((clone $table)->where('user_id', $user->id)->where('team_member_id', '!=', $member->id)->exists()) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['email' => 'این حساب به مدرس دیگری وصل است.']);
                }
                $table->updateOrInsert(['team_member_id' => $member->id], ['user_id' => $user->id]);
            });
        }

        return back()->with('success', 'دسترسی مدرس ذخیره شد.');
    }
}
