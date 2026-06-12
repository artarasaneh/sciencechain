<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreWidgetZoneRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name'        => ['required', 'string', 'max:100', 'unique:widget_zones,name', 'regex:/^[a-z0-9\-]+$/'],
            'label'       => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.regex' => 'کلید zone فقط می‌تواند شامل حروف کوچک انگلیسی، اعداد و خط‌تیره باشد.',
            'name.unique' => 'این کلید zone قبلاً ثبت شده است.',
        ];
    }
}
