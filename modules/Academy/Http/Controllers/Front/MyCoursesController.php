<?php

namespace Modules\Academy\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Academy\Models\CourseAnnouncement;
use Modules\Academy\Models\CourseCertificate;
use Modules\Academy\Models\CourseEnrollment;
use Modules\Academy\Support\CourseSeo;

/**
 * «دوره‌های من» در حساب کاربری: ثبت‌نام‌ها با پیشرفت و مهلت، و گواهی‌ها.
 */
class MyCoursesController extends Controller
{
    /**
     * فهرست دوره‌های کاربر. دسترسی فعال اول، بعد منقضی و لغوشده (تاریخچه می‌ماند).
     *
     * @param  Request  $request
     * @return View
     */
    public function index(Request $request): View
    {
        $userId = $request->user()->getKey();

        $enrollments = CourseEnrollment::query()->where('user_id', $userId)
            ->whereHas('course', fn ($q) => $q->published())
            ->with(['course.category', 'course.instructor'])
            ->orderByDesc('updated_at')->orderByDesc('id')
            ->get()
            ->sortBy(fn (CourseEnrollment $e) => $e->isActive() ? 0 : 1)
            ->values();

        $certificates = CourseCertificate::query()->where('user_id', $userId)
            ->with('course')->orderByDesc('issued_at')->get();

        $announcements = CourseAnnouncement::query()->with('course:id,title,slug')
            ->whereIn('course_id', CourseEnrollment::query()->where('user_id', $userId)->active()->select('course_id'))
            ->latest('id')->limit(20)->get();

        CourseSeo::private('دوره‌های من');

        return view('academy::front.account.courses', [
            'enrollments'  => $enrollments,
            'certificates' => $certificates,
            'announcements' => $announcements,
        ]);
    }
}
