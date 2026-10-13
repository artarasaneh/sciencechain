<?php

use Illuminate\Support\Facades\Validator;
use Modules\Shop\Http\Requests\Admin\StoreProductRequest;
use Modules\Shop\Http\Requests\Admin\UpdateProductRequest;

/**
 * خطای «قیمت متغیر خالی» در فرم محصول باید فارسی و با شماره‌ی ردیف قابل‌فهم
 * باشد (قبلاً: «The variations.3.price field is required…»). فقط قوانین
 * variations.* اعتبارسنجی می‌شوند تا تست به جدول‌های ماژول Shop وابسته نباشد.
 */
dataset('productRequests', [
    'store'  => [StoreProductRequest::class],
    'update' => [UpdateProductRequest::class],
]);

/**
 * @param  class-string<\Illuminate\Foundation\Http\FormRequest>  $class
 * @param  array<string, mixed>  $data
 * @return \Illuminate\Contracts\Validation\Validator
 */
function pvpmValidate(string $class, array $data): \Illuminate\Contracts\Validation\Validator
{
    $request = new $class();
    $rules = array_filter($request->rules(), fn ($key) => str_starts_with($key, 'variations.*.price'), ARRAY_FILTER_USE_KEY);

    return Validator::make($data, $rules + ['variations' => ['nullable', 'array']], $request->messages());
}

test('empty variation price gives a Persian message with the 1-based row number', function (string $class) {
    $v = pvpmValidate($class, ['variations' => [['price' => 1000], ['price' => '']]]);

    expect($v->fails())->toBeTrue()
        ->and($v->errors()->first('variations.1.price'))->toBe('قیمت متغیر ردیف 2 وارد نشده است (تب «متغیرها»).');
})->with('productRequests');

test('variations with prices pass the price rule', function (string $class) {
    $v = pvpmValidate($class, ['variations' => [['price' => 1000], ['price' => 0]]]);

    expect($v->fails())->toBeFalse();
})->with('productRequests');
