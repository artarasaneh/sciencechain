<?php

namespace Modules\Academy\Http\Controllers\Instructor;

use App\Models\TeamMember;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Modules\Academy\Models\AcademyOrder;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseCategory;
use Modules\Academy\Models\CourseEnrollment;
use Modules\Academy\Support\InstructorAccess;

class DashboardController
{
    /** پیشخوان و دوره‌های همین مدرس. */
    public function index(Request $request): View
    {
        $member = TeamMember::findOrFail($this->memberId($request));
        $courses = Course::query()->where('instructor_id', $member->id)
            ->withCount(['lessons', 'enrollments'])->orderBy('title')->paginate(24);

        $orders = $this->ordersFor($member->id);
        $currentMonth = now()->startOfMonth();
        $firstMonth = $currentMonth->copy()->subMonths(11);
        $orderDate = 'COALESCE(paid_at, created_at)';
        $monthKey = "SUBSTR({$orderDate}, 1, 7)";
        $revenue = (clone $orders)->paid()
            ->whereRaw("{$orderDate} >= ? AND {$orderDate} < ?", [$firstMonth, $currentMonth->copy()->addMonth()])
            ->selectRaw("{$monthKey} AS sale_month")->revenueInRials()
            ->groupByRaw($monthKey)->pluck('revenue_rials', 'sale_month');

        $monthlySales = collect(range(0, 11))->map(function (int $offset) use ($firstMonth, $revenue): array {
            $month = $firstMonth->copy()->addMonths($offset)->locale('fa');

            return [
                'month' => $month->format('n'),
                'label' => $month->translatedFormat('F Y'),
                'amount' => (int) ($revenue[$month->format('Y-m')] ?? 0),
            ];
        });

        return view('academy::instructor.index', [
            'member' => $member,
            'courses' => $courses,
            'ordersCount' => (clone $orders)->count(),
            'monthlySales' => $monthlySales,
            'recentOrders' => $orders->with('course:id,title')->latest('created_at')->latest('id')->limit(4)->get(),
            'studentsCount' => $this->studentsFor($member->id)->distinct()->count('user_id'),
        ]);
    }

    public function create(Request $request): View
    {
        $this->memberId($request);

        return view('academy::instructor.edit', [
            'course' => new Course(),
            'categories' => ['' => 'بدون دسته'] + CourseCategory::query()->orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }

    public function edit(Request $request, Course $course): View
    {
        InstructorAccess::authorize($request->user(), $course);

        return view('academy::instructor.edit', compact('course'));
    }

    public function orders(Request $request): View
    {
        $orders = $this->ordersFor($this->memberId($request))
            ->with(['course:id,title', 'user:id,name,display_name'])
            ->latest('created_at')->latest('id')->paginate(25);

        return view('academy::instructor.orders', compact('orders'));
    }

    public function students(Request $request): View
    {
        $enrollments = $this->studentsFor($this->memberId($request))->with(['course:id,title', 'user:id,name,display_name'])
            ->latest('started_at')->latest('id')->paginate(25);

        return view('academy::instructor.students', compact('enrollments'));
    }

    private function memberId(Request $request): int
    {
        $member = InstructorAccess::memberId($request->user());
        abort_if($member === null, 404);

        return $member;
    }

    private function ordersFor(int $member): Builder
    {
        return AcademyOrder::query()->whereHas('course', fn (Builder $course) => $course->where('instructor_id', $member));
    }

    private function studentsFor(int $member): Builder
    {
        return CourseEnrollment::query()->whereHas('course', fn (Builder $course) => $course->where('instructor_id', $member));
    }
}
