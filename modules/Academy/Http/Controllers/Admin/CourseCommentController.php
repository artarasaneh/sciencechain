<?php

namespace Modules\Academy\Http\Controllers\Admin;

use App\Models\Setting;
use App\Support\PageCache;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Academy\Models\Course;
use Modules\Academy\Models\CourseComment;
use Modules\Academy\Support\AcademySettings;

class CourseCommentController
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'course' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', Rule::in(array_keys(CourseComment::STATUSES))],
        ]);
        $comments = CourseComment::query()->with('course:id,title,slug')
            ->when(isset($filters['course']), fn ($query) => $query->where('course_id', $filters['course']))
            ->when(isset($filters['status']), fn ($query) => $query->where('status', $filters['status']))
            ->latest('id')->paginate(25)->withQueryString();

        return view('academy::admin.comments', [
            'comments' => $comments,
            'filters' => $filters,
            'courses' => Course::query()->orderBy('title')->pluck('title', 'id'),
            'enabled' => AcademySettings::commentsEnabled(),
        ]);
    }

    public function settings(Request $request): RedirectResponse
    {
        $request->validate(['enabled' => ['required', 'boolean']]);
        Setting::set(AcademySettings::COMMENTS_KEY, $request->boolean('enabled') ? '1' : '0');
        PageCache::bump();

        return back()->with('success', 'تنظیم نظرات دوره‌ها ذخیره شد.');
    }

    public function update(Request $request, CourseComment $comment): RedirectResponse
    {
        $comment->update($request->validate(['status' => ['required', Rule::in(array_keys(CourseComment::STATUSES))]]));
        PageCache::bump();

        return back()->with('success', 'وضعیت نظر ذخیره شد.');
    }
}
