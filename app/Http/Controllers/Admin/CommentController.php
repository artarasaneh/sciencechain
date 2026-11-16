<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Post;
use App\Support\PageCache;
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
        $query = $this->filtered($request)->with(['post:id,title,slug', 'page:id,title,slug', 'user:id,name,email']);

        $comments     = $query->paginate(20)->withQueryString();
        $pendingCount = Comment::pending()->count();

        // لیست پست‌ها برای فیلتر dropdown
        $posts = Post::orderByDesc('created_at')->limit(100)->get(['id', 'title']);

        return view('admin.comments.index', compact('comments', 'pendingCount', 'posts'));
    }

    /**
     * کوئری فیلترشده‌ی لیست — منبع واحد برای نمایش و برای «انتخاب همه‌ی نتایج»
     * در عملیات گروهی، تا این دو هیچ‌وقت از هم واگرا نشوند.
     *
     * ۲۰۲۶-۱۱-۱۶ — فیلتر `type` اضافه شد چون دیدگاه برگه‌ها از این لیست
     * قابل‌تشخیص نبود (ستون «در» خالی می‌ماند).
     */
    private function filtered(Request $request): \Illuminate\Database\Eloquent\Builder
    {
        $query = Comment::query()->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->get('status'));
        }

        if ($request->filled('post_id')) {
            $query->where('post_id', (int) $request->get('post_id'));
        }

        if (($type = $request->get('type')) === 'posts') {
            $query->whereNotNull('post_id');
        } elseif ($type === 'pages') {
            $query->whereNotNull('page_id');
        }

        if ($request->filled('search')) {
            $keyword = $request->get('search');
            $query->where(function ($q) use ($keyword) {
                $q->where('content', 'LIKE', "%{$keyword}%")
                  ->orWhere('author_name', 'LIKE', "%{$keyword}%")
                  ->orWhere('author_email', 'LIKE', "%{$keyword}%");
            });
        }

        return $query;
    }

    /**
     * عملیات گروهی روی دیدگاه‌ها — ۲۰۲۶-۱۱-۱۶.
     *
     * بدون این، تأیید یک دسته‌ی بزرگ (مثلاً هزاران دیدگاه در انتظار) عملاً ممکن
     * نبود: پنل فقط دکمه‌ی تک‌تک داشت و هر صفحه ۲۰ ردیف است.
     *
     * دو حالت: idهای تیک‌خورده، یا `all=1` که **همه‌ی نتایج فیلتر فعلی** را
     * می‌گیرد (نه فقط صفحه‌ی جاری) — عمداً همان کوئری `filtered()` استفاده
     * می‌شود تا چیزی که کاربر می‌بیند با چیزی که عمل می‌شود یکی باشد.
     */
    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:approve,spam,pending,delete'],
            'ids'    => ['array'],
            'ids.*'  => ['integer'],
            'all'    => ['nullable', 'boolean'],
        ], [
            'action.required' => 'عملیات مشخص نیست.',
            'action.in'       => 'عملیات نامعتبر است.',
        ]);

        $query = $request->boolean('all')
            ? $this->filtered($request)
            : Comment::whereIn('id', $data['ids'] ?? []);

        if (! $request->boolean('all') && empty($data['ids'])) {
            return back()->with('error', 'هیچ دیدگاهی انتخاب نشده بود.');
        }

        $count = (clone $query)->count();

        if ($count === 0) {
            return back()->with('error', 'هیچ دیدگاهی با این فیلتر پیدا نشد.');
        }

        if ($data['action'] === 'delete') {
            $query->delete();   // soft delete — مثل دکمه‌ی تکیِ همین صفحه
            $msg = sprintf('%d دیدگاه حذف شد.', $count);
        } else {
            // 🐛 نام عملیات با مقدار ستون یکی نیست: `approve` در برابر `approved`.
            // بدون این نگاشت، `status` مقدار نامعتبر `approve` می‌گرفت (تست گرفت).
            $status = ['approve' => 'approved', 'spam' => 'spam', 'pending' => 'pending'][$data['action']];
            $label  = ['approve' => 'تأیید', 'spam' => 'اسپم', 'pending' => 'در انتظار تأیید'][$data['action']];

            $query->update(['status' => $status]);
            $msg = sprintf('%d دیدگاه %s شد.', $count, $label);
        }

        // 🐛 ۲۰۲۶-۱۱-۱۶ (از سایت زنده): `PageCacheInvalidationProvider` به رخدادهای
        // Eloquent (`saved`/`deleted`) وصل است، ولی این‌جا عمداً از query builder
        // به‌صورت گروهی update/delete می‌شود — و update گروهی **هیچ رخداد مدلی
        // شلیک نمی‌کند**. نتیجه: دیدگاه تأیید می‌شد ولی تا ۶ ساعت (TTL کش صفحه‌ی
        // مهمان) بازدیدکننده همان نسخه‌ی قدیمی را می‌دید. دکمه‌های تکی این مشکل را
        // نداشتند چون `$comment->update()` روی مدل است.
        PageCache::bump();

        return back()->with('success', $msg);
    }

    /**
     * نمایش کامنت با پست مربوطه و پاسخ‌ها
     */
    public function show(Comment $comment): View
    {
        $comment->load([
            'post:id,title,slug',
            'page:id,title,slug',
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
