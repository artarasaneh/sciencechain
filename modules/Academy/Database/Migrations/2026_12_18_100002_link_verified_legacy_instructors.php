<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** فقط تطبیق یک‌به‌یکِ شناسه مبدأ و ایمیل صریح حساب مدرس را منتقل می‌کند. */
    public function up(): void
    {
        $matches = DB::table('academy_legacy_map as instructor')
            ->join('academy_legacy_map as account', function ($join): void {
                $join->on('account.source', '=', 'instructor.source')
                    ->on('account.legacy_id', '=', 'instructor.legacy_id')->where('account.entity', 'user');
            })
            ->join('users', 'users.id', '=', 'account.local_id')
            ->join('team_members', 'team_members.id', '=', 'instructor.local_id')
            ->where('instructor.entity', 'instructor')
            ->where('users.is_active', true)
            ->whereNotNull('team_members.user_email')
            ->where('team_members.user_email', '<>', '')
            ->whereRaw('LOWER(TRIM(team_members.user_email)) = LOWER(TRIM(users.email))')
            ->whereIn('team_members.id', DB::table('courses')->whereNotNull('instructor_id')->select('instructor_id'))
            ->distinct()->get(['team_members.id as team_member_id', 'users.id as user_id']);

        $byMember = $matches->countBy('team_member_id');
        $byUser = $matches->countBy('user_id');
        foreach ($matches as $match) {
            if ($byMember[$match->team_member_id] === 1 && $byUser[$match->user_id] === 1) {
                DB::table('academy_instructors')->insertOrIgnore((array) $match);
            }
        }
    }

    /** دسترسی‌های ثبت‌شده پس از انتشار ممکن است از پنل ویرایش شده باشند. */
    public function down(): void {}
};
