<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMenuItemsRequest extends FormRequest
{
    /**
     * حداکثر عمق تودرتویی — دقیقاً همان چیزی که هدر سایت رندر می‌کند
     * (آیتم اصلی ← زیرمنو ← زیر-زیرمنو)، سطح چهارم رندر نمی‌شود.
     */
    private const MAX_DEPTH = 3;

    /**
     * «مگامنو» — فقط برای آیتم‌های سطح ۱ معنا دارد (سطح ۲ = عنوان ستون،
     * سطح ۳ = لینک‌های زیر هر ستون). بازه‌ی مجاز «تعداد ستون».
     */
    private const MEGA_COLUMNS_MIN = 2;
    private const MEGA_COLUMNS_MAX = 6;

    public function authorize(): bool { return true; }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'items' => ['present', 'array'],
        ];
    }

    public function withValidator(ValidatorContract $validator): void
    {
        $validator->after(function (ValidatorContract $validator) {
            $items = $this->input('items', []);

            if (! is_array($items)) {
                $validator->errors()->add('items', 'ساختار آیتم‌های منو نامعتبر است.');

                return;
            }

            $this->validateNodes($items, 1, $validator, 'items');
        });
    }

    /**
     * هر گره را به صورت بازگشتی اعتبارسنجی می‌کند: label، url، target، is_active، children.
     *
     * @param  array<int, mixed>  $nodes
     */
    private function validateNodes(array $nodes, int $depth, ValidatorContract $validator, string $path): void
    {
        foreach ($nodes as $index => $node) {
            $nodePath = "{$path}.{$index}";

            if (! is_array($node)) {
                $validator->errors()->add($nodePath, 'آیتم منو نامعتبر است.');
                continue;
            }

            $label = $node['label'] ?? null;
            if (! is_string($label) || trim($label) === '' || mb_strlen($label) > 255) {
                $validator->errors()->add("{$nodePath}.label", 'برچسب آیتم منو الزامی است (حداکثر ۲۵۵ کاراکتر).');
            }

            $url = $node['url'] ?? null;
            if ($url !== null && (! is_string($url) || mb_strlen($url) > 500)) {
                $validator->errors()->add("{$nodePath}.url", 'آدرس URL نامعتبر است.');
            }

            $target = $node['target'] ?? '_self';
            if (! in_array($target, ['_self', '_blank'], true)) {
                $validator->errors()->add("{$nodePath}.target", 'مقدار target نامعتبر است.');
            }

            if (array_key_exists('is_active', $node) && ! is_bool($node['is_active'])) {
                $validator->errors()->add("{$nodePath}.is_active", 'مقدار is_active باید true یا false باشد.');
            }

            if (array_key_exists('mega', $node) && ! is_bool($node['mega'])) {
                $validator->errors()->add("{$nodePath}.mega", 'مقدار mega باید true یا false باشد.');
            }

            if (array_key_exists('mega_columns', $node)
                && (! is_int($node['mega_columns']) || $node['mega_columns'] < self::MEGA_COLUMNS_MIN || $node['mega_columns'] > self::MEGA_COLUMNS_MAX)) {
                $validator->errors()->add("{$nodePath}.mega_columns", 'تعداد ستون مگامنو باید عددی بین ۲ تا ۶ باشد.');
            }

            $children = $node['children'] ?? [];
            if (! is_array($children)) {
                $validator->errors()->add("{$nodePath}.children", 'ساختار زیرمنو نامعتبر است.');

                continue;
            }

            if (! empty($children)) {
                if ($depth >= self::MAX_DEPTH) {
                    $validator->errors()->add(
                        "{$nodePath}.children",
                        'حداکثر ۳ سطح تودرتویی پشتیبانی می‌شود (هدر سایت بیشتر از این رندر نمی‌کند).'
                    );

                    continue;
                }

                $this->validateNodes($children, $depth + 1, $validator, "{$nodePath}.children");
            }
        }
    }

    /**
     * آیتم‌ها را با مقادیر پیش‌فرض و پاک‌سازی‌شده (strip_tags) آماده ذخیره می‌کند.
     *
     * @return array<int, array<string, mixed>>
     */
    public function sanitizedItems(): array
    {
        return $this->sanitizeNodes($this->input('items', []), 1);
    }

    /**
     * @param  array<int, mixed>  $nodes
     * @param  int  $depth  عمق فعلی (۱ = آیتم‌های اصلی) — برای محدود کردن «مگامنو» به سطح ۱
     * @return array<int, array<string, mixed>>
     */
    private function sanitizeNodes(array $nodes, int $depth): array
    {
        $clean = [];

        foreach ($nodes as $node) {
            if (! is_array($node)) {
                continue;
            }

            $children = is_array($node['children'] ?? null) ? $this->sanitizeNodes($node['children'], $depth + 1) : [];

            $rawUrl = $node['url'] ?? null;
            $rawTarget = $node['target'] ?? '_self';

            $item = [
                'label'     => trim(strip_tags((string) ($node['label'] ?? ''))),
                'url'       => $rawUrl !== null && $rawUrl !== '' ? trim(strip_tags((string) $rawUrl)) : null,
                'target'    => in_array($rawTarget, ['_self', '_blank'], true) ? $rawTarget : '_self',
                'is_active' => array_key_exists('is_active', $node) ? (bool) $node['is_active'] : true,
                'children'  => $children,
            ];

            // «آیکون» (کلاس فونت‌آیکون self-hosted، مثل «fa-solid fa-house») و «زیرنویس» هر آیتم (هر سطح) —
            // فقط وقتی پر هستن ذخیره می‌شن تا آیتم‌های قبلی بایت‌به‌بایت دست‌نخورده بمونن. رندر: bs_menu_label_html().
            $icon = trim((string) preg_replace('/\s+/', ' ', (string) preg_replace('/[^A-Za-z0-9 _-]/', '', (string) ($node['icon'] ?? ''))));
            if ($icon !== '') {
                $item['icon'] = mb_substr($icon, 0, 100);
            }
            $subtitle = trim(strip_tags((string) ($node['subtitle'] ?? '')));
            if ($subtitle !== '') {
                $item['subtitle'] = mb_substr($subtitle, 0, 100);
            }

            // «صفت عنوان» (title) و «کلاس CSS» دلخواه هر آیتم (هر سطح) — رندر: bs_menu_link_attrs().
            $titleAttr = trim(strip_tags((string) ($node['title_attr'] ?? '')));
            if ($titleAttr !== '') {
                $item['title_attr'] = mb_substr($titleAttr, 0, 255);
            }
            $cssClass = trim((string) preg_replace('/\s+/', ' ', (string) preg_replace('/[^A-Za-z0-9 _-]/', '', (string) ($node['css_class'] ?? ''))));
            if ($cssClass !== '') {
                $item['css_class'] = mb_substr($cssClass, 0, 150);
            }

            // «مگامنو» فقط روی سطح ۱ و فقط وقتی روشن است ذخیره می‌شود؛ آیتمی که
            // با جابه‌جایی به سطح ۲/۳ رفته، این دو کلید را خودکار از دست می‌دهد.
            if ($depth === 1 && ($node['mega'] ?? false) === true) {
                $item['mega'] = true;
                $item['mega_columns'] = max(self::MEGA_COLUMNS_MIN, min(self::MEGA_COLUMNS_MAX, (int) ($node['mega_columns'] ?? self::MEGA_COLUMNS_MIN)));
            }

            $clean[] = $item;
        }

        return $clean;
    }
}
