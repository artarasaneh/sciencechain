<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWidgetRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title'     => ['required', 'string', 'max:255'],
            'type'      => ['required', 'string', Rule::in(['links', 'menu', 'text', 'html', 'recent_posts'])],
            'content'   => ['nullable', 'string'],
            'is_active' => ['boolean'],
            'order'     => ['integer', 'min:0'],
        ];
    }
}
