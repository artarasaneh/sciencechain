<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateWidgetZoneRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    /**
     * برخلاف StoreWidgetZoneRequest، «name» اینجا نیست — فیلد `name` در فرم ویرایش
     * disabled است (کلید zone قابل ویرایش نیست، کامنت edit.blade.php) پس اصلاً در
     * درخواست فرستاده نمی‌شود؛ WidgetZoneController::update() هم فقط label/description
     * را ذخیره می‌کند. اعتبارسنجی `name` به‌عنوان required اینجا (مثل قبلاً، با همون
     * StoreWidgetZoneRequest مشترک) هر ذخیره را بی‌صدا با «The name field is
     * required.» رد می‌کرد — ۲۰۲۶-۱۰-۱۸.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'label'       => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }
}
