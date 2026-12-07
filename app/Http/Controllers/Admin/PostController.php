<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePostRequest;
use App\Http\Requests\Admin\UpdatePostRequest;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Services\PostService;
use App\Support\AdminListLanguage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PostController extends Controller
{
    public function __construct(private readonly PostService $postService) {}

    /**
     * لیست پست‌ها با فیلتر، مرتب‌سازی و صفحه‌بندی
     * نقش author فقط پست‌های خودش را می‌بیند
     */
    public function index(Request $request): View
    {
        $filters = $request->only(['status', 'category_id', 'author_id', 'search', 'date_from', 'date_to']);

        $allowedSorts = ['created_at', 'published_at', 'view_count', 'title'];
        $filters['sort_by']  = in_array($request->get('sort_by'), $allowedSorts, true)
            ? $request->get('sort_by')
            : 'created_at';
        $filters['sort_dir'] = $request->get('sort_dir') === 'asc' ? 'asc' : 'desc';

        // سایت چندزبانه: هر نوشته یک ردیف (زبان انتخاب‌شده‌ی فهرست)، نسخه‌های دیگرش در
        // ستون‌های زبان — بدون ماژول چندزبانگی همان کوئری قبلی (AdminListLanguage)
        $posts = AdminListLanguage::run(
            Post::class,
            fn () => $this->postService->getPostsForAdmin($filters, $request->user())
        );
        // بدون این، لینک صفحه‌ی ۲ زبان/وضعیت/جستجوی انتخاب‌شده را گم می‌کرد
        $posts->withQueryString();
        $categories = Category::active()->orderBy('order_column')->get(['id', 'name']);

        return view('admin.posts.index', compact('posts', 'categories', 'filters'));
    }

    /**
     * فرم ایجاد پست جدید با لیست دسته‌بندی‌ها و تگ‌ها
     */
    public function create(): View
    {
        $categories = Category::active()->orderBy('order_column')->get(['id', 'name']);
        $tags       = Tag::orderBy('name')->get(['id', 'name', 'color']);
        $authors    = $this->authorOptions();

        return view('admin.posts.create', compact('categories', 'tags', 'authors'));
    }

    /**
     * ذخیره پست جدید از طریق PostService
     */
    public function store(StorePostRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // تصویر شاخص حالا یک input مخفی (مسیر انتخاب‌شده از پیکر رسانه) است،
        // نه فایل — همیشه در request حاضره، پس رشته‌ی خالی رو باید صریح
        // null کنیم وگرنه به‌جای نبودِ تصویر، یک رشته‌ی خالی ذخیره می‌شه.
        if (($data['featured_image'] ?? null) === '') {
            $data['featured_image'] = null;
        }

        // اگر کاربر اسلاگ را خالی بگذارد، اصلاً نباید در $data باشد — وگرنه
        // Post::create() یک رشته‌ی خالی را به‌عنوان اسلاگ ذخیره می‌کند و
        // Spatie\Sluggable (چون هر مقداری غیر از مقدار اصلی/null را «اسلاگ
        // دستی کاربر» حساب می‌کند) دیگر از عنوان پست، اسلاگ خودکار نمی‌سازد.
        if (($data['slug'] ?? null) === '') {
            unset($data['slug']);
        }

        // فایل آپلودی را به عنوان UploadedFile به service می‌دهیم
        if ($request->hasFile('featured_image')) {
            $data['featured_image'] = $request->file('featured_image');
        }

        $post = $this->postService->createPost($data, $request->user());

        return redirect()
            ->route('admin.posts.edit', $post)
            ->with('success', 'پست با موفقیت ایجاد شد.');
    }

    /**
     * نمایش جزئیات پست به همراه آخرین کامنت‌ها
     */
    public function show(Post $post): View
    {
        $post->load([
            'user',
            'category',
            'tags',
            'comments' => fn ($q) => $q->latest()->limit(10),
        ]);

        return view('admin.posts.show', compact('post'));
    }

    /**
     * فرم ویرایش پست
     */
    public function edit(Post $post): View
    {
        Gate::authorize('update', $post);

        $post->load(['tags', 'category']);

        $categories   = Category::active()->orderBy('order_column')->get(['id', 'name']);
        $tags         = Tag::orderBy('name')->get(['id', 'name', 'color']);
        $selectedTags = $post->tags->pluck('id')->toArray();
        $authors      = $this->authorOptions();

        return view('admin.posts.edit', compact('post', 'categories', 'tags', 'selectedTags', 'authors'));
    }

    /**
     * به‌روزرسانی پست از طریق PostService
     */
    public function update(UpdatePostRequest $request, Post $post): RedirectResponse
    {
        $data = $request->validated();

        if (($data['featured_image'] ?? null) === '') {
            $data['featured_image'] = null;
        }

        if ($request->hasFile('featured_image')) {
            $data['featured_image'] = $request->file('featured_image');
        }

        // تاریخ انتشار خالی ⇒ دست‌نخورده بماند، نه null. خالی‌کردنش یعنی نوشته‌ی
        // منتشرشده تاریخش را از دست بدهد و `jdate`/نقشه‌ی سایت خالی شوند.
        if (array_key_exists('published_at', $data) && ($data['published_at'] === '' || $data['published_at'] === null)) {
            unset($data['published_at']);
        }

        $this->postService->updatePost($post, $data);

        return redirect()
            ->route('admin.posts.edit', $post)
            ->with('success', 'پست با موفقیت به‌روزرسانی شد.');
    }

    /**
     * حذف نرم پست (soft delete) با بررسی مجوز
     */
    public function destroy(Post $post): RedirectResponse
    {
        Gate::authorize('delete', $post);

        $this->postService->deletePost($post);

        return redirect()
            ->route('admin.posts.index')
            ->with('success', 'پست با موفقیت حذف شد.');
    }

    /**
     * انتشار فوری پست (تغییر status به published)
     */
    public function publish(Post $post): RedirectResponse
    {
        $this->postService->publishPost($post);

        return redirect()
            ->route('admin.posts.show', $post)
            ->with('success', 'پست با موفقیت منتشر شد.');
    }

    /**
     * اعمال عملیات دسته‌جمعی روی پست‌های انتخاب‌شده
     * action های مجاز: delete، publish، draft، archive
     */
    public function bulkAction(Request $request): RedirectResponse
    {
        $request->validate([
            'action'     => ['required', 'in:delete,publish,draft,archive'],
            'post_ids'   => ['required', 'array', 'min:1'],
            'post_ids.*' => ['integer', 'exists:posts,id'],
        ], [
            'action.required'   => 'عملیات مورد نظر را انتخاب کنید.',
            'action.in'         => 'عملیات انتخاب‌شده معتبر نیست.',
            'post_ids.required' => 'حداقل یک پست را انتخاب کنید.',
            'post_ids.min'      => 'حداقل یک پست را انتخاب کنید.',
            'post_ids.*.exists' => 'یکی از پست‌های انتخاب‌شده وجود ندارد.',
        ]);

        $action  = $request->input('action');
        $postIds = $request->input('post_ids');
        $user    = $request->user();

        $posts = Post::whereIn('id', $postIds)->get();
        $count = 0;

        foreach ($posts as $post) {
            // author فقط روی پست‌های خودش عملیات انجام می‌دهد
            if (
                ! $user->hasAnyRole(['admin', 'super-admin', 'editor'])
                && $post->user_id !== $user->id
            ) {
                continue;
            }

            match ($action) {
                'delete'  => $this->postService->deletePost($post),
                'publish' => $this->postService->publishPost($post),
                'draft'   => $post->update(['status' => 'draft']),
                'archive' => $post->update(['status' => 'archived']),
            };

            $count++;
        }

        return redirect()
            ->route('admin.posts.index')
            ->with('success', "عملیات روی {$count} پست با موفقیت انجام شد.");
    }

    /**
     * فهرست کاربران برای «نویسنده» — فقط مدیر/ویرایشگر حق انتخاب نویسنده دارد (۲۰۲۶-۱۱-۱۴)؛ بقیه ⇒ خالی (فیلد پنهان).
     *
     * @return \Illuminate\Support\Collection<int, \App\Models\User>
     */
    private function authorOptions(): \Illuminate\Support\Collection
    {
        if (! (auth()->user()?->hasAnyRole(\App\Http\Requests\Admin\StorePostRequest::AUTHOR_CHANGERS) ?? false)) {
            return collect();
        }

        return \App\Models\User::orderBy('name')->get();
    }
}
