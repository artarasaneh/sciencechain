<?php

namespace Modules\Academy\Support;

use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Academy\Models\Course;

final class InstructorAccess
{
    /** پروفایل مدرسی که مدیر به این حساب وصل کرده است. */
    public static function memberId(User $user): ?int
    {
        $id = DB::table('academy_instructors')->where('user_id', $user->id)->value('team_member_id');

        return $id === null ? null : (int) $id;
    }

    public static function account(TeamMember $member): ?User
    {
        $id = DB::table('academy_instructors')->where('team_member_id', $member->id)->value('user_id');

        return $id === null ? null : User::find($id);
    }

    /** فقط مدرس تعیین‌شده اجازه‌ی دسترسی به محتوای دوره را دارد. */
    public static function authorize(User $user, Course $course): void
    {
        $id = self::memberId($user);
        abort_unless($id !== null && $id === $course->instructor_id, 404);
    }
}
