<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommentController extends Controller
{
    /**
     * لیست کامنت‌ها با فیلتر status، post_id، search
     */
    public function index(Request $request): View
    {
        $query = Comment::with(['post:id,title,slug', 'user:id,name,email'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->get('status'));
        }

        if ($request->filled('post_id')) {
            $query->where('post_id', (int) $request->get('post_id'));
        }

        if ($request->filled('search')) {
            $keyword = $request->get('search');
            $query->where(function ($q) use ($keyword) {
                $q->where('content', 'LIKE', "%{$keyword}%")
                  ->orWhere('author_name', 'LIKE', "%{$keyword}%")
                  ->orWhere('author_email', 'LIKE', "%{$keyword}%");
            });
        }

        $comments     = $query->paginate(20)->withQueryString();
        $pendingCount = Comment::pending()->count();

        // لیست پست‌ها برای فیلتر dropdown
        $posts = Post::orderByDesc('created_at')->limit(100)->get(['id', 'title']);

        return view('admin.comments.index', compact('comments', 'pendingCount', 'posts'));
    }

    /**
     * نمایش کامنت با پست مربوطه و پاسخ‌ها
     */
    public function show(Comment $comment): View
    {
        $comment->load([
            'post:id,title,slug',
            'user:id,name,email,avatar',
            'parent.user:id,name',
            'replies.user:id,name',
        ]);

        return view('admin.comments.show', compact('comment'));
    }

    /**
     * ویرایش محتوای کامنت (اصلاح تایپو یا حذف محتوای نامناسب)
     */
    public function edit(Comment $comment): View
    {
        $comment->load('post:id,title');

        return view('admin.comments.edit', compact('comment'));
    }

    /**
     * به‌روزرسانی محتوای کامنت
     */
    public function update(Request $request, Comment $comment): RedirectResponse
    {
        $request->validate([
            'content' => ['required', 'string', 'min:2', 'max:2000'],
        ], [
            'content.required' => 'محتوای دیدگاه الزامی است.',
            'content.min'      => 'محتوای دیدگاه باید حداقل ۲ کاراکتر باشد.',
            'content.max'      => 'محتوای دیدگاه نباید بیشتر از ۲۰۰۰ کاراکتر باشد.',
        ]);

        $comment->update(['content' => $request->input('content')]);

        return redirect()
            ->route('admin.comments.show', $comment)
            ->with('success', 'دیدگاه با موفقیت ویرایش شد.');
    }

    /**
     * تأیید کامنت (تغییر status به approved)
     */
    public function approve(Comment $comment): RedirectResponse
    {
        $comment->update(['status' => 'approved']);

        return $this->redirectBack($comment, 'دیدگاه با موفقیت تأیید شد.');
    }

    /**
     * علامت‌گذاری کامنت به عنوان spam
     */
    public function markAsSpam(Comment $comment): RedirectResponse
    {
        $comment->update(['status' => 'spam']);

        return $this->redirectBack($comment, 'دیدگاه به عنوان اسپم علامت‌گذاری شد.');
    }

    /**
     * حذف (soft delete) کامنت
     */
    public function destroy(Comment $comment): RedirectResponse
    {
        $comment->delete();

        return redirect()
            ->route('admin.comments.index')
            ->with('success', 'دیدگاه با موفقیت حذف شد.');
    }

    /**
     * برگشت به صفحه قبلی یا لیست کامنت‌ها
     * اگر request از صفحه show آمده به آنجا برمی‌گردد
     */
    private function redirectBack(Comment $comment, string $message): RedirectResponse
    {
        $previous = url()->previous();
        $showUrl  = route('admin.comments.show', $comment);

        $target = str_contains($previous, 'comments') ? $previous : $showUrl;

        return redirect($target)->with('success', $message);
    }
}
