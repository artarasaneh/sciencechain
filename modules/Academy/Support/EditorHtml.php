<?php

namespace Modules\Academy\Support;

use DOMElement;
use DOMNode;
use DOMText;
use Masterminds\HTML5;

final class EditorHtml
{
    private const TAGS = [
        'p', 'div', 'br', 'hr', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'pre', 'code',
        'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup', 'ul', 'ol', 'li', 'a', 'img',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'figure', 'figcaption',
    ];

    public static function clean(?string $html): ?string
    {
        if (trim((string) $html) === '') {
            return null;
        }

        $fragment = (new HTML5(['disable_html_ns' => true]))->loadHTMLFragment($html);
        $safe = trim(self::children($fragment));

        $text = html_entity_decode(strip_tags($safe), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (preg_match('/\A\s*\z/u', $text) && ! preg_match('~<(?:img|hr|table)\b~', $safe)) {
            return null;
        }

        return $safe;
    }

    /** Legacy lesson descriptions may contain literal HTML examples. */
    public static function lessonInput(?string $body, bool $isHtml): ?string
    {
        return $isHtml ? self::clean($body) : nl2br(e((string) $body), false);
    }

    private static function children(DOMNode $parent): string
    {
        $html = '';
        foreach ($parent->childNodes as $node) {
            $html .= match (true) {
                $node instanceof DOMText => e($node->nodeValue),
                $node instanceof DOMElement => self::element($node),
                default => '',
            };
        }

        return $html;
    }

    private static function element(DOMElement $element): string
    {
        $tag = strtolower($element->tagName);
        if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template'], true)) {
            return '';
        }

        if (! in_array($tag, self::TAGS, true)) {
            return self::children($element);
        }

        if ($tag === 'img') {
            $src = self::webUrl($element->getAttribute('src'));

            return $src === null ? '' : '<img src="'.e($src).'" alt="'.e($element->getAttribute('alt')).'">';
        }

        if ($tag === 'br' || $tag === 'hr') {
            return '<'.$tag.'>';
        }

        $attrs = '';
        if ($tag === 'a' && ($href = self::webUrl($element->getAttribute('href'))) !== null) {
            $attrs = ' href="'.e($href).'" rel="nofollow noopener"';
        }
        if (in_array($tag, ['td', 'th'], true)) {
            foreach (['colspan', 'rowspan'] as $name) {
                if (preg_match('/\A[1-9][0-9]?\z/', $element->getAttribute($name))) {
                    $attrs .= ' '.$name.'="'.$element->getAttribute($name).'"';
                }
            }
        }

        return '<'.$tag.$attrs.'>'.self::children($element).'</'.$tag.'>';
    }

    private static function webUrl(string $url): ?string
    {
        $url = trim($url);
        if (preg_match('/[\x00-\x20\x7f\\\\]/', $url)) {
            return null;
        }

        return preg_match('~\A(?:https?://[^/]|/(?!/)|\#)~i', $url) ? $url : null;
    }
}
