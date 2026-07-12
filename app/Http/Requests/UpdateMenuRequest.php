<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMenuRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $menu = $this->route('menu');

        return [
            'name'     => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9_-]+$/', Rule::unique('menus', 'location')->ignore($menu)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'location.regex'  => 'موقعیت منو فقط می‌تواند شامل حروف انگلیسی کوچک، عدد، خط‌تیره و زیرخط باشد.',
            'location.unique' => 'منویی با این موقعیت قبلاً ثبت شده است.',
        ];
    }
}
