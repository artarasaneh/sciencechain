<?php

namespace Modules\Academy\Http\Controllers\Front;

use App\Support\SpamGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Academy\Support\AcademySettings;

class CourseCommentController
{
    public function store(Request $request, string $slug): RedirectResponse
    {
        $course = CourseController::findPublished($slug);
        abort_unless(AcademySettings::commentsEnabled(), 404);

        $response = to_route('academy.course', $course->slug)->withFragment('academy-comments');
        if (SpamGuard::tripped($request)) {
            return $response->withErrors(['academy_comment' => 'ارسال نظر ناموفق بود. دوباره تلاش کنید.'], 'academyComment');
        }

        if (! SpamGuard::captchaPassed($request)) {
            return $response->withErrors(['captcha_answer' => 'پاسخ پرسش امنیتی درست نیست.'], 'academyComment')->withInput();
        }

        $data = $request->validateWithBag('academyComment', ['academy_comment' => ['required', 'string', 'min:5', 'max:2000']]);
        $user = $request->user();
        $course->comments()->create([
            'user_id' => $user->id,
            'author_name' => $user->display_name ?: $user->name,
            'body' => $data['academy_comment'],
            'status' => 'pending',
        ]);

        return $response->with('academy_comment_success', 'نظر ثبت شد و پس از تأیید نمایش داده می‌شود.');
    }
}
