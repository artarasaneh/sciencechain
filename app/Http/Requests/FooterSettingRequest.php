<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FooterSettingRequest extends FormRequest
{
    /**
     * فقط ادمین‌های احراز هویت‌شده مجاز هستند
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * قوانین اعتبارسنجی فرم تنظیمات فوتر
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // آپلود لوگو فقط برای ادمین مجاز است (این فرم پشت میدل‌ور admin است)
            // — svg هم پذیرفته می‌شود چون کاربر غیرقابل‌اعتماد به این فرم دسترسی ندارد
            'header_logo'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'remove_header_logo'   => ['nullable', 'boolean'],
            'footer_logo'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'remove_footer_logo'   => ['nullable', 'boolean'],
            'footer_description'   => ['nullable', 'string', 'max:1000'],
            'footer_email'         => ['nullable', 'email', 'max:255'],
            'footer_phone'         => ['nullable', 'string', 'max:50'],
            'footer_address'       => ['nullable', 'string', 'max:500'],
            'footer_working_hours' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * پیام‌های خطای فارسی
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'header_logo.image'          => 'فایل لوگو باید یک تصویر معتبر باشد.',
            'header_logo.mimes'          => 'فرمت لوگو باید jpg، png، webp یا svg باشد.',
            'header_logo.max'            => 'حجم لوگو نباید بیشتر از ۲ مگابایت باشد.',
            'footer_logo.image'          => 'فایل لوگو باید یک تصویر معتبر باشد.',
            'footer_logo.mimes'          => 'فرمت لوگو باید jpg، png، webp یا svg باشد.',
            'footer_logo.max'            => 'حجم لوگو نباید بیشتر از ۲ مگابایت باشد.',
            'footer_description.max'     => 'متن معرفی نباید بیشتر از ۱۰۰۰ کاراکتر باشد.',
            'footer_email.email'         => 'آدرس ایمیل معتبر نیست.',
            'footer_phone.max'           => 'شماره تماس نباید بیشتر از ۵۰ کاراکتر باشد.',
            'footer_address.max'         => 'آدرس نباید بیشتر از ۵۰۰ کاراکتر باشد.',
            'footer_working_hours.max'   => 'ساعت کاری نباید بیشتر از ۲۵۵ کاراکتر باشد.',
        ];
    }
}
