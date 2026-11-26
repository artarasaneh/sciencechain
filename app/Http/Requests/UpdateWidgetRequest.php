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
            'title'        => ['required', 'string', 'max:255'],
            'type'         => ['required', 'string', Rule::in(['links', 'menu', 'text', 'html', 'recent_posts', 'social', 'about', 'ads', 'hours', 'fancy-list', 'custom-menu-list', 'posts-list', 'page-content', 'custom-menu', 'portfolio', 'login-register', 'post-carousel', 'gallery', 'rss', 'recent_comments', 'tag_cloud', 'info', 'archives', 'pages', 'image', 'calendar', 'search', 'product_search', 'categories', 'product_categories', 'cart', 'audio', 'video', 'nav-menu', 'product-list', 'recently-viewed', 'product-rating-filter', 'product-price-filter', 'product-active-filters', 'product-attribute-filter', 'product-top-rated', 'product-recent-reviews', 'artmentor-library', 'language-switcher'])],
            'content'      => ['nullable', 'string'],
            'settings'     => ['nullable', 'array'],
            'is_active'    => ['boolean'],
            'order'        => ['integer', 'min:0'],
            'social'       => ['array'],
            'social.*.icon'  => ['nullable', 'string', 'max:100'],
            'social.*.label' => ['nullable', 'string', 'max:255'],
            'social.*.url'   => ['nullable', 'string', 'max:500', function (string $attribute, mixed $value, callable $fail) {
                if ($value === null || $value === '') {
                    return;
                }
                if (preg_match('/^(tel:|mailto:)/i', $value)) {
                    return;
                }
                if (! filter_var($value, FILTER_VALIDATE_URL)) {
                    $fail('آدرس URL نامعتبر است.');
                }
            }],
        ];
    }
}
