<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    /**
     * ذخیره کامنت جدید با وضعیت اولیه pending
     * نیاز به احراز هویت دارد (middleware در route تعریف شده)
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'post_id'   => ['required', 'integer', 'exists:posts,id'],
            'parent_id' => ['nullable', 'integer', 'exists:comments,id'],
            'content'   => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'post_id.required'  => 'پست مشخص نیست.',
            'post_id.exists'    => 'پست موردنظر وجود ندارد.',
            'parent_id.exists'  => 'کامنت والد وجود ندارد.',
            'content.required'  => 'متن دیدگاه الزامی است.',
            'content.min'       => 'دیدگاه باید حداقل ۵ کاراکتر باشد.',
            'content.max'       => 'دیدگاه نباید بیشتر از ۲۰۰۰ کاراکتر باشد.',
        ]);

        $post = Post::where('id', $data['post_id'])
            ->where('status', 'published')
            ->where('is_commentable', true)
            ->first();

        if ($post === null) {
            return back()->withErrors(['content' => 'امکان ارسال دیدگاه برای این مطلب وجود ندارد.']);
        }

        // اگر parent_id داده شده، باید متعلق به همان پست باشد
        if (! empty($data['parent_id'])) {
            $parentExists = Comment::where('id', $data['parent_id'])
                ->where('post_id', $post->id)
                ->where('status', 'approved')
                ->exists();

            if (! $parentExists) {
                return back()->withErrors(['content' => 'دیدگاه والد معتبر نیست.']);
            }
        }

        $user = $request->user();

        Comment::create([
            'post_id'      => $post->id,
            'user_id'      => $user->id,
            'parent_id'    => $data['parent_id'] ?? null,
            'author_name'  => $user->display_name ?? $user->name,
            'author_email' => $user->email,
            'content'      => $data['content'],
            'status'       => 'pending',
            'ip_address'   => $request->ip(),
        ]);

        return redirect()
            ->to(route('blog.show', $post->slug) . '#comments')
            ->with('success', 'دیدگاه شما با موفقیت ثبت شد و پس از تأیید نمایش داده می‌شود.');
    }
}
