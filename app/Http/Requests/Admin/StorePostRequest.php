<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePostRequest extends FormRequest
{
    /** نقش‌هایی که می‌توانند «نویسنده»ی نوشته را انتخاب/عوض کنند (۲۰۲۶-۱۱-۱۴)؛ بقیه ⇒ user_id نادیده گرفته می‌شود. */
    public const AUTHOR_CHANGERS = ['admin', 'super-admin', 'editor'];

    /**
     * فقط کاربران ادمین/editor/author مجاز به ایجاد پست هستند
     */
    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole(['admin', 'super-admin', 'editor', 'author']) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title'            => ['required', 'string', 'min:3', 'max:255'],
            'slug'             => [
                'nullable', 'string', 'max:200',
                'regex:/^[\p{L}\p{N}]+(-[\p{L}\p{N}]+)*$/u',
                Rule::unique('posts', 'slug'),
            ],
            'content'          => ['required', 'string'],
            'excerpt'          => ['nullable', 'string', 'max:500'],
            'category_id'      => ['nullable', 'integer', 'exists:categories,id'],
            'user_id'          => ['nullable', 'integer', 'exists:users,id'],
            'status'           => ['required', Rule::in(['draft', 'published', 'scheduled', 'archived'])],
            'featured_image'   => ['nullable', 'string', 'max:500'],
            'is_featured'      => ['nullable', 'boolean'],
            'is_commentable'   => ['nullable', 'boolean'],
            'tags'             => ['nullable', 'array'],
            'tags.*'           => ['integer', 'exists:tags,id'],
            'meta_title'       => ['nullable', 'string', 'max:60'],
            'meta_description' => ['nullable', 'string', 'max:160'],
            'meta_keywords'    => ['nullable', 'string', 'max:255'],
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
            'scheduled_at.date'        => 'تاریخ زمان‌بندی معتبر نیست.',
            'scheduled_at.after'       => 'تاریخ زمان‌بندی باید در آینده باشد.',
        ];
    }

    /**
     * آماده‌سازی داده‌ها قبل از validation
     * checkbox های boolean را به true/false تبدیل می‌کند و فاصله‌های
     * اسلاگ (چه فارسی چه انگلیسی) را خودکار به خط‌تیره تبدیل می‌کند —
     * وگرنه کاربر باید خودش دستی خط‌تیره بین کلمات می‌گذاشت
     */
    protected function prepareForValidation(): void
    {
        if (! ($this->user()?->hasAnyRole(self::AUTHOR_CHANGERS) ?? false)) {
            $this->request->remove('user_id'); // نویسنده‌ی عادی فقط برای خودش می‌نویسد
        }
        $this->merge([
            'is_featured'    => $this->boolean('is_featured'),
            'is_commentable' => $this->boolean('is_commentable', true),
        ]);

        if ($this->filled('slug')) {
            $this->merge(['slug' => $this->normalizeSlug($this->input('slug'))]);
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
