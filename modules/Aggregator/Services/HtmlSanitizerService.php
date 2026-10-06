<?php

namespace Modules\Aggregator\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * پاک‌سازی HTML توضیحات محصول قبل از نمایش عمومی — این محتوا از سایت‌های
 * فروشندگان خارجی (کمتر قابل‌اعتماد از محتوای خودمان) از طریق sync می‌آید،
 * پس نباید بدون فیلتر با {!! !!} در بلید رندر شود (ریسک stored XSS: یک
 * فروشنده می‌تواند <script> یا onclick در توضیحات بگذارد که برای هر بازدیدکننده
 * اجرا شود). فقط تگ‌ها/attribute های امن سفید‌لیست‌شده باقی می‌مانند؛ بقیه یا
 * حذف کامل می‌شوند (script/iframe/...) یا باز می‌شوند (unwrap — فقط تگ حذف،
 * محتوای داخلش نگه داشته می‌شود).
 */
class HtmlSanitizerService
{
    private const ALLOWED_TAGS = [
        'div', 'p', 'span', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li',
        'strong', 'b', 'em', 'i', 'u', 'a', 'br', 'hr', 'img', 'table', 'thead',
        'tbody', 'tr', 'td', 'th', 'blockquote',
    ];

    /** این تگ‌ها با تمام محتوای داخلشان کامل حذف می‌شوند — نه فقط unwrap */
    private const REMOVE_ENTIRELY = [
        'script', 'style', 'iframe', 'object', 'embed', 'form', 'input',
        'button', 'svg', 'link', 'meta', 'base', 'noscript',
    ];

    private const GLOBAL_ATTRS = ['style', 'class'];

    private const TAG_ATTRS = [
        'a'   => ['href', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height'],
        'td'  => ['colspan', 'rowspan'],
        'th'  => ['colspan', 'rowspan'],
    ];

    public function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="utf-8"?><html><body>' . $html . '</body></html>',
            LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_HTML_NODEFDTD,
        );
        libxml_clear_errors();

        $body = $dom->getElementsByTagName('body')->item(0);
        if (! $body) {
            return '';
        }

        $this->cleanNode($body);

        $innerHtml = '';
        foreach ($body->childNodes as $child) {
            $innerHtml .= $dom->saveHTML($child);
        }

        return $innerHtml;
    }

    private function cleanNode(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_TEXT_NODE || $child->nodeType === XML_COMMENT_NODE) {
                if ($child->nodeType === XML_COMMENT_NODE) {
                    $node->removeChild($child);
                }
                continue;
            }

            if ($child->nodeType !== XML_ELEMENT_NODE) {
                $node->removeChild($child);
                continue;
            }

            /** @var DOMElement $child */
            $tag = strtolower($child->tagName);

            if (in_array($tag, self::REMOVE_ENTIRELY, true)) {
                $node->removeChild($child);
                continue;
            }

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            $this->sanitizeAttributes($child, $tag);
            $this->cleanNode($child);
        }
    }

    private function sanitizeAttributes(DOMElement $el, string $tag): void
    {
        $allowed = array_merge(self::GLOBAL_ATTRS, self::TAG_ATTRS[$tag] ?? []);

        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->name);

            if (! in_array($name, $allowed, true)) {
                $el->removeAttribute($attr->name);
                continue;
            }

            if ($name === 'style' && $this->hasDangerousStyle($attr->value)) {
                $el->removeAttribute('style');
                continue;
            }

            if (in_array($name, ['href', 'src'], true) && $this->hasDangerousUrl($attr->value)) {
                $el->removeAttribute($attr->name);
            }
        }

        if ($tag === 'a' && $el->hasAttribute('href')) {
            $el->setAttribute('rel', 'noopener noreferrer nofollow');
            $el->setAttribute('target', '_blank');
        }
    }

    private function hasDangerousStyle(string $style): bool
    {
        return (bool) preg_match('/expression\s*\(|javascript\s*:|behavior\s*:/i', $style);
    }

    private function hasDangerousUrl(string $url): bool
    {
        return (bool) preg_match('/^\s*(javascript|data|vbscript)\s*:/i', trim($url));
    }
}
