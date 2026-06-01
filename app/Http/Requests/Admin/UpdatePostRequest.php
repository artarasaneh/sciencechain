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
            'content'          => ['sometimes', 'required', 'string'],
            'excerpt'          => ['nullable', 'string', 'max:500'],
            'category_id'      => ['nullable', 'integer', 'exists:categories,id'],
            'status'           => ['sometimes', 'required', Rule::in(['draft', 'published', 'scheduled', 'archived'])],
            'featured_image'   => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
            'is_featured'      => ['nullable', 'boolean'],
            'is_commentable'   => ['nullable', 'boolean'],
            'tags'             => ['sometimes', 'nullable', 'array'],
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
            'content.required'         => 'محتوای پست الزامی است.',
            'excerpt.max'              => 'چکیده نباید بیشتر از ۵۰۰ کاراکتر باشد.',
            'category_id.exists'       => 'دسته‌بندی انتخاب‌شده در سیستم وجود ندارد.',
            'status.required'          => 'وضعیت پست الزامی است.',
            'status.in'                => 'وضعیت انتخاب‌شده معتبر نیست.',
            'featured_image.image'     => 'فایل آپلودی باید یک تصویر باشد.',
            'featured_image.mimes'     => 'فرمت تصویر باید jpg، png، gif یا webp باشد.',
            'featured_image.max'       => 'حجم تصویر نباید بیشتر از ۵ مگابایت باشد.',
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
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('is_featured')) {
            $this->merge(['is_featured' => $this->boolean('is_featured')]);
        }

        if ($this->has('is_commentable')) {
            $this->merge(['is_commentable' => $this->boolean('is_commentable')]);
        }
    }
}
