<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePostRequest extends FormRequest
{
    /**
     * بررسی مجوز ویرایش: owner یا نقش‌های ممتاز
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $post = $this->route('post');

        if ($user === null || $post === null) {
            return false;
        }

        // ادمین و editor به همه پست‌ها دسترسی دارند
        if ($user->hasAnyRole(['admin', 'super-admin', 'editor'])) {
            return true;
        }

        // author فقط پست‌های خودش را ویرایش می‌کند
        return $post->user_id === $user->id;
    }

    /**
     * همه فیلدها در update اختیاری‌اند (sometimes)
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title'            => ['sometimes', 'required', 'string', 'min:3', 'max:255'],
            'slug'             => [
                'sometimes', 'required', 'string', 'max:200',
                'regex:/^[\p{L}\p{N}]+(-[\p{L}\p{N}]+)*$/u',
                Rule::unique('posts', 'slug')->ignore($this->route('post')),
            ],
            'content'          => ['sometimes', 'required', 'string'],
            'excerpt'          => ['nullable', 'string', 'max:500'],
            'category_id'      => ['nullable', 'integer', 'exists:categories,id'],
            'user_id'          => ['nullable', 'integer', 'exists:users,id'],
            'status'           => ['sometimes', 'required', Rule::in(['draft', 'published', 'scheduled', 'archived'])],
            'featured_image'   => ['nullable', 'string', 'max:500'],
            'is_featured'      => ['nullable', 'boolean'],
            'is_commentable'   => ['nullable', 'boolean'],
            'tags'             => ['sometimes', 'nullable', 'array'],
            'tags.*'           => ['integer', 'exists:tags,id'],
            'meta_title'       => ['nullable', 'string', 'max:60'],
            'meta_description' => ['nullable', 'string', 'max:160'],
            'meta_keywords'    => ['nullable', 'string', 'max:255'],
            // ۲۰۲۶-۱۱-۱۶ — تاریخ انتشار قابل ویرایش: عمداً `after:now` ندارد (برخلاف
            // `scheduled_at`) چون باید بتوان تاریخ گذشته گذاشت — مقاله‌های مهاجرت‌شده
            // از وردپرس تاریخ انتشار اشتباه دارند و باید دستی اصلاح شوند.
            'published_at'     => ['nullable', 'date'],
            'scheduled_at'     => ['required_if:status,scheduled', 'nullable', 'date', 'after:now'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required'           => 'عنوان پست الزامی است.',
            'title.min'                => 'عنوان پست باید حداقل ۳ کاراکتر باشد.',
            'title.max'                => 'عنوان پست نباید بیشتر از ۲۵۵ کاراکتر باشد.',
            'slug.required'            => 'اسلاگ نباید خالی باشد.',
            'slug.max'                 => 'اسلاگ نباید بیشتر از ۲۰۰ کاراکتر باشد.',
            'slug.regex'               => 'اسلاگ فقط می‌تواند شامل حروف فارسی یا انگلیسی، عدد و خط تیره باشد (بدون فاصله).',
            'slug.unique'              => 'این اسلاگ قبلاً برای پست دیگری استفاده شده است.',
            'content.required'         => 'محتوای پست الزامی است.',
            'excerpt.max'              => 'چکیده نباید بیشتر از ۵۰۰ کاراکتر باشد.',
            'category_id.exists'       => 'دسته‌بندی انتخاب‌شده در سیستم وجود ندارد.',
            'user_id.exists'           => 'نویسنده‌ی انتخاب‌شده در سیستم وجود ندارد.',
            'status.required'          => 'وضعیت پست الزامی است.',
            'status.in'                => 'وضعیت انتخاب‌شده معتبر نیست.',
            'tags.array'               => 'تگ‌ها باید به صورت آرایه ارسال شوند.',
            'tags.*.exists'            => 'یکی از تگ‌های انتخاب‌شده وجود ندارد.',
            'meta_title.max'           => 'عنوان SEO نباید بیشتر از ۶۰ کاراکتر باشد.',
            'meta_description.max'     => 'توضیحات SEO نباید بیشتر از ۱۶۰ کاراکتر باشد.',
            'scheduled_at.required_if' => 'برای پست زمان‌بندی‌شده، تاریخ انتشار الزامی است.',
            'published_at.date'        => 'تاریخ انتشار معتبر نیست.',
            'scheduled_at.date'        => 'تاریخ زمان‌بندی معتبر نیست.',
            'scheduled_at.after'       => 'تاریخ زمان‌بندی باید در آینده باشد.',
        ];
    }

    /**
     * آماده‌سازی داده‌ها قبل از validation — فاصله‌های اسلاگ (چه فارسی چه
     * انگلیسی) را خودکار به خط‌تیره تبدیل می‌کند وگرنه کاربر باید خودش
     * دستی خط‌تیره بین کلمات می‌گذاشت
     */
    protected function prepareForValidation(): void
    {
        if (! ($this->user()?->hasAnyRole(StorePostRequest::AUTHOR_CHANGERS) ?? false)) {
            $this->request->remove('user_id'); // فقط مدیر/ویرایشگر نویسنده را عوض می‌کند
        }
        if ($this->has('is_featured')) {
            $this->merge(['is_featured' => $this->boolean('is_featured')]);
        }

        if ($this->filled('slug')) {
            $this->merge(['slug' => $this->normalizeSlug($this->input('slug'))]);
        }

        if ($this->has('is_commentable')) {
            $this->merge(['is_commentable' => $this->boolean('is_commentable')]);
        }
    }

    /**
     * فاصله‌ها (یک یا چند تایی) را به یک خط‌تیره تبدیل می‌کند، خط‌تیره‌های
     * پشت‌سرهم را یکی می‌کند و خط‌تیره‌ی ابتدا/انتها را حذف می‌کند
     */
    private function normalizeSlug(string $slug): string
    {
        $slug = preg_replace('/\s+/u', '-', trim($slug));
        $slug = preg_replace('/-+/', '-', $slug);

        return trim($slug, '-');
    }
}
