<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Page;
use App\Models\Post;
use App\Support\CommentSettings;
use App\Support\SpamGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    /**
     * ذخیره کامنت جدید با وضعیت اولیه pending
     * نیاز به احراز هویت دارد (middleware در route تعریف شده)
     *
     * ۲۰۲۶-۱۱-۱۶ — دیدگاه برای برگه هم پذیرفته می‌شود: دقیقاً یکی از
     * `post_id` یا `page_id` باید بیاید (ستون افزایشی `comments.page_id`؛
     * دلیل انتخاب این معماری در migration نوشته شده).
     */
    public function store(Request $request): RedirectResponse
    {
        // کلید اصلی «تنظیمات ‹ عمومی ‹ اجازه ارسال دیدگاه» (تا ۲۰۲۶-۱۱-۱۶ بی‌اثر بود)
        if (! CommentSettings::allowed()) {
            return back()->withErrors(['content' => 'ارسال دیدگاه در این سایت غیرفعال است.']);
        }

        // ضد اسپم: honeypot + تله‌ی زمانی. عمداً ساکت و با پیام عمومی — به ربات
        // نمی‌گوییم کدام لایه گرفتش. (App\Support\SpamGuard)
        if (SpamGuard::tripped($request)) {
            return back()->withErrors(['content' => 'ارسال دیدگاه ناموفق بود. دوباره تلاش کنید.']);
        }

        if (! SpamGuard::captchaPassed($request)) {
            return back()->withErrors(['captcha_answer' => 'پاسخ پرسش امنیتی درست نیست.'])->withInput();
        }

        $data = $request->validate([
            'post_id'   => ['nullable', 'integer', 'exists:posts,id', 'required_without:page_id'],
            'page_id'   => ['nullable', 'integer', 'exists:pages,id', 'required_without:post_id'],
            'parent_id' => ['nullable', 'integer', 'exists:comments,id'],
            'content'   => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'post_id.exists'            => 'پست موردنظر وجود ندارد.',
            'post_id.required_without'  => 'پست یا برگه مشخص نیست.',
            'page_id.exists'            => 'برگه‌ی موردنظر وجود ندارد.',
            'page_id.required_without'  => 'پست یا برگه مشخص نیست.',
            'parent_id.exists'          => 'کامنت والد وجود ندارد.',
            'content.required'          => 'متن دیدگاه الزامی است.',
            'content.min'               => 'دیدگاه باید حداقل ۵ کاراکتر باشد.',
            'content.max'               => 'دیدگاه نباید بیشتر از ۲۰۰۰ کاراکتر باشد.',
        ]);

        // هر دو با هم = درخواست مبهم؛ نه اینکه یکی را خودسرانه انتخاب کنیم
        if (! empty($data['post_id']) && ! empty($data['page_id'])) {
            return back()->withErrors(['content' => 'دیدگاه هم‌زمان برای پست و برگه معتبر نیست.']);
        }

        $target = ! empty($data['post_id'])
            ? Post::where('id', $data['post_id'])->where('status', 'published')->where('is_commentable', true)->first()
            : Page::where('id', $data['page_id'])->where('status', 'published')->where('is_commentable', true)->first();

        if ($target === null) {
            return back()->withErrors(['content' => 'امکان ارسال دیدگاه برای این مطلب وجود ندارد.']);
        }

        $isPost  = $target instanceof Post;
        $ownerId = ['post_id' => $isPost ? $target->id : null, 'page_id' => $isPost ? null : $target->id];

        // اگر parent_id داده شده، باید متعلق به همان پست/برگه باشد
        if (! empty($data['parent_id'])) {
            $parentExists = Comment::where('id', $data['parent_id'])
                ->where($isPost ? 'post_id' : 'page_id', $target->id)
                ->where('status', 'approved')
                ->exists();

            if (! $parentExists) {
                return back()->withErrors(['content' => 'دیدگاه والد معتبر نیست.']);
            }
        }

        $user = $request->user();

        Comment::create($ownerId + [
            'user_id'      => $user->id,
            'parent_id'    => $data['parent_id'] ?? null,
            'author_name'  => $user->display_name ?? $user->name,
            'author_email' => $user->email,
            'content'      => $data['content'],
            // «نیاز به تأیید دیدگاه» (پیش‌فرض روشن ⇒ همان رفتار قبلی: pending)
            'status'       => CommentSettings::initialStatus(),
            'ip_address'   => $request->ip(),
        ]);

        return redirect()
            ->to(($isPost ? route('blog.show', $target->slug) : route('page.show', $target->slug)) . '#comments')
            ->with('success', CommentSettings::needsApproval()
                ? 'دیدگاه شما با موفقیت ثبت شد و پس از تأیید نمایش داده می‌شود.'
                : 'دیدگاه شما ثبت شد.');
    }
}
