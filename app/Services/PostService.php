<?php

namespace App\Services;

use App\Jobs\PublishScheduledPost;
use App\Models\Post;
use App\Models\User;
use App\Repositories\Contracts\PostRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PostService
{
    public function __construct(
        private readonly PostRepositoryInterface $postRepository,
        private readonly MediaService $mediaService,
    ) {}

    /**
     * ساخت پست جدید با آپلود تصویر و زمان‌بندی اختیاری
     *
     * @param  array<string, mixed>  $data
     * @throws ValidationException
     */
    public function createPost(array $data, User $author): Post
    {
        $this->validatePostData($data);

        // نویسنده‌ی انتخابی فرم (فقط مدیر/ویرایشگر — StorePostRequest) وگرنه سازنده
        $data['user_id'] = ! empty($data['user_id']) ? (int) $data['user_id'] : $author->id;

        // آپلود featured_image اگر وجود داشت
        if (isset($data['featured_image']) && $data['featured_image'] instanceof UploadedFile) {
            $uploaded = $this->mediaService->uploadImage($data['featured_image'], 'posts');
            $data['featured_image'] = $uploaded['original'];
        }

        // tags را جدا می‌کنیم؛ repository آن را sync می‌کند
        $tags = $data['tags'] ?? [];
        unset($data['tags']);

        $post = $this->postRepository->create(array_merge($data, ['tags' => $tags]));

        // اگر پست زمان‌بندی‌شده باشد job ارسال می‌کنیم
        if ($post->status === 'scheduled' && $post->scheduled_at !== null) {
            PublishScheduledPost::dispatch($post)->delay($post->scheduled_at);
        }

        return $post;
    }

    /**
     * به‌روزرسانی پست موجود
     * فقط owner، admin، یا editor مجاز است
     *
     * @param  array<string, mixed>  $data
     * @throws \Illuminate\Auth\Access\AuthorizationException
     * @throws ValidationException
     */
    public function updatePost(Post $post, array $data): Post
    {
        Gate::authorize('update', $post);

        $this->validatePostData($data, isUpdate: true);

        // «نویسنده» خالی ⇒ نویسنده‌ی فعلی حفظ شود
        if (array_key_exists('user_id', $data) && empty($data['user_id'])) {
            unset($data['user_id']);
        }

        // آپلود تصویر جدید و حذف تصویر قدیمی
        if (isset($data['featured_image']) && $data['featured_image'] instanceof UploadedFile) {
            if ($post->featured_image) {
                $this->mediaService->deleteImage($post->featured_image);
            }

            $uploaded = $this->mediaService->uploadImage($data['featured_image'], 'posts');
            $data['featured_image'] = $uploaded['original'];
        }

        $updatedPost = $this->postRepository->update($post->id, $data);

        // اگر status به scheduled تغییر کرده و scheduled_at دارد، job جدید می‌فرستیم
        if ($updatedPost->status === 'scheduled' && $updatedPost->scheduled_at !== null) {
            PublishScheduledPost::dispatch($updatedPost)->delay($updatedPost->scheduled_at);
        }

        return $updatedPost;
    }

    /**
     * حذف (soft delete) پست و تصویر مرتبط
     */
    public function deletePost(Post $post): bool
    {
        Gate::authorize('delete', $post);

        // از وقتی پیکر مشترک رسانه اضافه شد، تصویر شاخص یک پست ممکنه از
        // کتابخانه‌ی مشترک (uploads/) انتخاب شده و جای دیگه‌ای (محصول دیگر،
        // پست دیگر) هم استفاده شده باشه — پس حذف این پست نباید خودکار اون
        // فایل مشترک رو از دیسک پاک کنه. پاک‌سازی فایل‌های بلااستفاده کار
        // خودِ صفحه‌ی «رسانه»ست.
        if ($post->featured_image && ! str_starts_with($post->featured_image, 'uploads/')) {
            $this->mediaService->deleteImage($post->featured_image);
        }

        return $this->postRepository->delete($post->id);
    }

    /**
     * انتشار فوری پست (تغییر وضعیت به published)
     */
    public function publishPost(Post $post): Post
    {
        Gate::authorize('update', $post);

        return $this->postRepository->update($post->id, [
            'status'       => 'published',
            'published_at' => $post->published_at ?? now(),
        ]);
    }

    /**
     * لیست پست‌ها برای پنل مدیریت
     * نقش author فقط پست‌های خودش را می‌بیند
     *
     * @param  array<string, mixed>  $filters
     */
    public function getPostsForAdmin(array $filters, User $user): LengthAwarePaginator
    {
        // author فقط پست‌های خودش را می‌بیند
        if ($user->hasRole('author') && ! $user->hasAnyRole(['admin', 'super-admin', 'editor'])) {
            $filters['author_id'] = $user->id;
        }

        return $this->postRepository->getAll($filters);
    }

    /**
     * اعتبارسنجی داده‌های پست
     *
     * @param  array<string, mixed>  $data
     * @throws ValidationException
     */
    private function validatePostData(array $data, bool $isUpdate = false): void
    {
        $rules = [
            'title'            => ($isUpdate ? 'sometimes|' : 'required|') . 'string|max:255',
            'slug'             => ($isUpdate ? 'sometimes|required|' : 'nullable|') . 'string|max:200|regex:/^[\p{L}\p{N}]+(-[\p{L}\p{N}]+)*$/u',
            'content'          => ($isUpdate ? 'sometimes|' : 'required|') . 'string',
            'status'           => 'sometimes|in:draft,published,archived,scheduled',
            'category_id'      => 'nullable|integer|exists:categories,id',
            'user_id'          => 'nullable|integer|exists:users,id',
            'excerpt'          => 'nullable|string|max:500',
            'meta_title'       => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:255',
            'is_featured'      => 'nullable|boolean',
            'is_commentable'   => 'nullable|boolean',
            // تاریخ انتشار می‌تواند گذشته باشد (اصلاح مقاله‌های مهاجرت‌شده)
            'published_at'     => 'nullable|date',
            'scheduled_at'     => 'nullable|date|after:now',
            'tags'             => 'sometimes|nullable|array',
            'tags.*'           => 'integer|exists:tags,id',
        ];

        // اگر status=scheduled باشد، scheduled_at اجباری است
        if (($data['status'] ?? '') === 'scheduled') {
            $rules['scheduled_at'] = 'required|date|after:now';
        }

        $validator = validator($data, $rules, $this->validationMessages());

        $validator->validate();
    }

    /**
     * پیام‌های خطای اعتبارسنجی به فارسی
     *
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'title.required'       => 'عنوان پست الزامی است.',
            'title.max'            => 'عنوان نباید بیش از ۲۵۵ کاراکتر باشد.',
            'slug.required'        => 'اسلاگ نباید خالی باشد.',
            'slug.max'             => 'اسلاگ نباید بیش از ۲۰۰ کاراکتر باشد.',
            'slug.regex'           => 'اسلاگ فقط می‌تواند شامل حروف فارسی یا انگلیسی، عدد و خط تیره باشد.',
            'content.required'     => 'محتوای پست الزامی است.',
            'status.in'            => 'وضعیت انتخاب‌شده معتبر نیست.',
            'category_id.exists'   => 'دسته‌بندی انتخاب‌شده وجود ندارد.',
            'scheduled_at.required' => 'برای پست زمان‌بندی‌شده، تاریخ انتشار الزامی است.',
            'scheduled_at.after'   => 'تاریخ زمان‌بندی باید در آینده باشد.',
            'tags.*.exists'        => 'یکی از تگ‌های انتخاب‌شده وجود ندارد.',
        ];
    }
}
