<?php

namespace Modules\Academy\Http\Controllers\Front;

use Illuminate\Http\Request;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseLesson;
use Modules\Academy\Services\EnrollmentService;
use Modules\Academy\Support\CourseMedia;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CourseVideoController
{
    public function introduction(Course $course): BinaryFileResponse
    {
        abort_unless($course->isPublished(), 404);

        return CourseMedia::serve($course->intro_video);
    }

    public function lesson(Request $request, CourseLesson $lesson, EnrollmentService $enrollments): BinaryFileResponse
    {
        abort_unless($lesson->type === CourseLesson::TYPE_VIDEO
            && ($lesson->section_id === null || $lesson->section?->is_published)
            && $enrollments->canViewLesson($request->user(), $lesson), 404);

        return CourseMedia::serve($lesson->media);
    }
}
