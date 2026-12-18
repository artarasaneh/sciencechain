<?php

namespace Modules\Academy\Http\Controllers\Admin;

use App\Support\PageCache;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Modules\Academy\Mail\CourseStudentMessage;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseAnnouncement;
use Modules\Academy\Support\CourseMetrics;

class CourseManagementController
{
    public function index(): View
    {
        $courses = CourseMetrics::query()->latest('id')->paginate(30);

        return view('academy::admin.index', compact('courses'));
    }

    public function publication(Request $request, Course $course): RedirectResponse
    {
        $request->validate(['published' => ['required', 'boolean']]);
        $published = $request->boolean('published');
        $course->status = $published ? Course::STATUS_PUBLISHED : Course::STATUS_DRAFT;
        if ($published && ($course->published_at === null || $course->published_at->isFuture())) {
            $course->published_at = now();
        }

        $course->save();
        PageCache::bump();

        return back()->with('success', $published ? 'دوره منتشر شد.' : 'دوره از انتشار خارج شد.');
    }

    public function students(Course $course): View
    {
        $enrollments = $course->enrollments()->with('user:id,name,email')->latest('id')->paginate(30);

        return view('academy::admin.students', compact('course', 'enrollments'));
    }

    public function statistics(Course $course): View
    {
        $course = CourseMetrics::query()->findOrFail($course->id);
        $completed = $course->enrollments()->active()->whereNotNull('completed_at')->count();

        return view('academy::admin.statistics', compact('course', 'completed'));
    }

    public function compose(Course $course, string $channel): View
    {
        $recipients = $channel === 'email' ? $this->emailRecipients($course)->count() : $course->enrollments()->active()->count();

        return view('academy::admin.communicate', compact('course', 'channel', 'recipients'));
    }

    public function send(Request $request, Course $course, string $channel): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160', 'not_regex:/[\r\n]/'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        if ($channel === 'announcement') {
            CourseAnnouncement::create(['course_id' => $course->id, ...$data]);

            return to_route('admin.academy.courses.index')->with('success', 'اعلان در پنل دانشجویان دوره منتشر شد.');
        }

        $url = $course->isPublished() ? route('academy.course', $course->slug) : null;
        $queued = 0;
        $this->emailRecipients($course)->with('user:id,name,email')->chunkById(100, function ($recipients) use ($course, $data, $url, &$queued): void {
            foreach ($recipients as $recipient) {
                Mail::to($recipient->user->email)->queue(new CourseStudentMessage($course->title, $data['title'], $data['body'], $url));
                $queued++;
            }
        });

        if ($queued === 0) {
            return back()->withInput()->with('error', 'دانشجوی دارای دسترسی فعال و ایمیل برای این دوره پیدا نشد.');
        }

        return to_route('admin.academy.courses.index')->with('success', "پیام برای {$queued} دانشجو در صف ارسال قرار گرفت.");
    }

    public function destroy(Course $course): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($course): bool {
            $course = Course::query()->lockForUpdate()->findOrFail($course->id);
            if ($course->enrollments()->exists() || $course->orders()->exists() || $course->comments()->withTrashed()->exists()
                || DB::table('course_lesson_progress')->where('course_id', $course->id)->exists()
                || DB::table('course_certificates')->where('course_id', $course->id)->exists()) {
                return false;
            }

            return (bool) $course->delete();
        });

        if (! $deleted) {
            return back()->with('error', 'این دوره نظر ثبت‌شده، سابقهٔ آموزشی یا سابقهٔ خرید دارد. برای پنهان‌کردن دوره از عدم انتشار استفاده کنید.');
        }

        PageCache::bump();

        return to_route('admin.academy.courses.index')->with('success', 'دوره حذف شد.');
    }

    private function emailRecipients(Course $course): Builder
    {
        return $course->enrollments()->getQuery()->active()->whereHas('user', fn (Builder $users) => $users
            ->where('is_active', true)->whereNotNull('email')->where('email', '<>', ''));
    }
}
