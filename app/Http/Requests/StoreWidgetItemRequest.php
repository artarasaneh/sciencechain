<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWidgetItemRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title'     => ['required', 'string', 'max:255'],
            'url'       => ['nullable', 'string', 'max:500'],
            'target'    => ['required', Rule::in(['_self', '_blank'])],
            'is_active' => ['boolean'],
            'order'     => ['integer', 'min:0'],
        ];
    }
}
