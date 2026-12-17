<?php

namespace Modules\Academy\Support;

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

    /** فقط مدرس تعیین‌شده اجازه‌ی دسترسی به محتوای دوره را دارد. */
    public static function authorize(User $user, Course $course): void
    {
        $id = self::memberId($user);
        abort_unless($id !== null && $id === $course->instructor_id, 404);
    }
}
