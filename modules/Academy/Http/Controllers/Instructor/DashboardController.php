<?php

namespace Modules\Academy\Http\Controllers\Instructor;

use App\Models\TeamMember;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Academy\Models\Course;
use Modules\Academy\Support\InstructorAccess;

class DashboardController
{
    /** پیشخوان و دوره‌های همین مدرس. */
    public function index(Request $request): View
    {
        $member = TeamMember::findOrFail(InstructorAccess::memberId($request->user()));
        $courses = Course::query()->where('instructor_id', $member->id)
            ->withCount(['lessons', 'enrollments'])->orderBy('title')->paginate(24);

        return view('academy::instructor.index', compact('member', 'courses'));
    }

    /** ویرایش سرفصل‌های دوره‌ی خود مدرس. */
    public function edit(Request $request, Course $course): View
    {
        InstructorAccess::authorize($request->user(), $course);

        return view('academy::instructor.edit', compact('course'));
    }
}
