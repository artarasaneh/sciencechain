<?php

namespace Modules\AiBuilder\Services;

/**
 * اجرای واقعی هر دو ابزار (update_field/add_widget) روی درخت containers —
 * مشترک بین هر ارائه‌دهنده‌ی مدل (Claude/Ollama/...) تا منطق فقط یک‌جا
 * نوشته شود.
 */
class ToolExecutor
{
    /** نوع‌هایی که در همین اجرا یک‌بار برای «افزودنِ تکراری» رد شده‌اند. */
    private static array $duplicateWarned = [];

    public static function resetGuards(): void
    {
        self::$duplicateWarned = [];
    }

    private static function findWidgetId(array $nodes, string $type): ?string
    {
        foreach ($nodes as $n) {
            if (($n['type'] ?? '') === 'widget' && ($n['widget'] ?? '') === $type) {
                return $n['id'] ?? null;
            }
            if (!empty($n['children']) && ($id = self::findWidgetId($n['children'], $type))) {
                return $id;
            }
        }
        return null;
    }

    public static function run(string $name, array $input, array &$containers): array
    {
        if ($name === 'update_field') {
            $nodeId = (string) ($input['node_id'] ?? '');
            $fieldPath = (string) ($input['field_path'] ?? '');
            $value = $input['value'] ?? null;
            $result = PageTreeService::setField($containers, $nodeId, $fieldPath, $value);
            $value = $result['value'] ?? $value; // مقدار نرمال‌شده (مثلاً «صورتی» → #EC4899)
            $valueLabel = is_scalar($value) ? (string) $value : json_encode($value);
            $desc = $result['ok']
                ? "فیلد «{$fieldPath}» روی عنصر {$nodeId} به «{$valueLabel}» تغییر کرد."
                : ($result['message'] ?? 'خطای نامشخص');
            return ['ok' => $result['ok'], 'description' => $desc];
        }

        if ($name === 'add_widget') {
            $parentId = (string) ($input['parent_id'] ?? '');
            $widgetType = (string) ($input['widget_type'] ?? '');
            $content = is_array($input['content'] ?? null) ? $input['content'] : [];
            // مدل کوچک گاهی به‌جای ویرایش، ویجت هم‌نوع جدید می‌سازد. اگر محتوای درخواستی
            // متن ندارد (یعنی ویجتِ تازه‌ی معنادار نیست)، فیلدها را روی ویجت موجود اعمال کن.
            $existing = self::findWidgetId($containers, $widgetType);
            if ($existing && !isset($content['text']) && $content) {
                $done = [];
                foreach ($content as $k => $v) {
                    if ($k === 'src') {
                        continue; // آدرس تصویر را از روی لینک حدس نزن
                    }
                    if (PageTreeService::setField($containers, $existing, "content.{$k}", $v)['ok']) {
                        $done[] = $k;
                    }
                }
                return ['ok' => (bool) $done, 'description' => "به‌جای ویجت جدید، ویجت «{$widgetType}» موجود ({$existing}) ویرایش شد: " . implode('، ', $done) . '.'];
            }
            $result = PageTreeService::addWidget($containers, $parentId, $widgetType, $content);
            $content = $result['content'] ?? $content;
            $desc = $result['ok']
                ? "یک ویجت «{$widgetType}» جدید داخل کانتینر {$parentId} اضافه شد" . self::describeContent($content) . '.'
                : ($result['message'] ?? 'خطای نامشخص');
            return ['ok' => $result['ok'], 'description' => $desc];
        }

        if ($name === 'get_widget_fields') {
            $type = (string) ($input['widget_type'] ?? '');
            $query = (string) ($input['query'] ?? '');
            $text = FieldMeta::render($type, $query, 15);
            if ($text === '') {
                $known = FieldMeta::forWidget($type) !== null;
                $text = $known
                    ? 'فیلد مرتبطی با این جستجو نبود؛ بدون query صدا بزن تا همه‌ی فیلدها را ببینی.'
                    : (isset(PageTreeService::widgetDefaults()[$type])
                        ? 'برای این ویجت فقط نام فیلدها موجود است: ' . implode('، ', array_map(fn ($k) => "content.{$k}", array_keys(PageTreeService::widgetDefaults()[$type])))
                        : "نوع «{$type}» شناخته‌شده نیست.");
            }
            // read=true: تغییری روی صفحه نیست؛ در فهرست تغییرات/خلاصه نمی‌آید.
            return ['ok' => true, 'read' => true, 'output' => $text, 'description' => 'خواندن فیلدها'];
        }

        return ['ok' => false, 'description' => "ابزار ناشناخته: {$name}"];
    }

    /** فهرست واقعی فیلدهای ست‌شده، برای اینکه خلاصه از روی داده‌ی واقعی ساخته شود. */
    private static function describeContent(array $content): string
    {
        if (!$content) {
            return '';
        }
        $parts = [];
        foreach ($content as $k => $v) {
            $parts[] = "{$k}=" . (is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE));
        }
        return ' (' . implode('، ', $parts) . ')';
    }

    /**
     * خلاصه‌ی پایانی قطعی: از نتیجه‌ی واقعی ابزارها ساخته می‌شود، نه از متن
     * مدل (که در تست واقعی رنگ/هاوری را ادعا کرد که هرگز اعمال نشده بود).
     * اگر هیچ ابزاری صدا زده نشد، متن مدل (مثلاً یک سؤال) حفظ می‌شود.
     *
     * @param array<array{ok: bool, description: string}> $outcomes
     */
    public static function summarize(array $outcomes, string $modelNote): string
    {
        if (!$outcomes) {
            return $modelNote;
        }
        $ok = count(array_filter($outcomes, fn ($o) => $o['ok']));
        $failed = count($outcomes) - $ok;
        $text = "{$ok} تغییر اعمال شد.";
        if ($failed) {
            $text .= " {$failed} مورد اعمال نشد (جزئیات در فهرست بالا با علامت ⚠️).";
        }
        return $text;
    }
}
