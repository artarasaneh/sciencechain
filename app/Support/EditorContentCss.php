<?php

namespace App\Support;

use App\Models\Page;

/**
 * تایپوگرافی واقعی متن (تیترها، بندها، لینک‌ها، فهرست‌ها، تصاویر) داخل ویرایشگرهای ادمین — ۲۰۲۶-۱۱-۲۴.
 *
 * ⚠️ از ۲۰۲۶-۱۱-۲۵ در هسته است (نه ماژول آرت‌منتور): ویرایشگر معمولی نوشته/برگه (Jodit) هم از آن استفاده می‌کند
 * و باید بدون نصب آرت‌منتور کار کند. مصرف‌کننده‌ها: `admin.partials._editor-content-css` (Jodit) و بوم/TinyMCE آرت‌منتور.
 *
 * چرا: بوم ویرایشگر Tailwind دارد و preflight آن همه‌ی تیترها را هم‌اندازه‌ی متن (۱۴px، وزن ۴۰۰)، بندها را بی‌فاصله
 * و لینک‌ها را هم‌رنگ متن می‌کند؛ روی سایت همان HTML با CSS بوت‌استرپ قالب (و برای نوشته‌ها CSS «قالب تک‌نوشته»)
 * نمایش داده می‌شود ⇒ ویرایشگر هیچ شباهتی به سایت نداشت (روی همه‌ی نوشته‌ها و برگه‌ها).
 *
 * دو لایه، هر دو با ریشه‌ی `__ROOT__` تا روی بوم (`:where(#pb-canvas) :where(.pb-richtext,.pb-post-content)`)، داخل iframe ویرایشگر
 * «متن» (TinyMCE، ریشه = `body`) و روی ویرایشگر Jodit فرم‌های معمولی نوشته/برگه (ریشه = `.jodit-wysiwyg`) به کار بروند:
 * - base(): پیش‌فرض‌های بوت‌استرپ ۵ (همان چیزی که سایت برای برگه‌ها نشان می‌دهد).
 * - postTemplate(): فقط برای ویرایش نوشته — قواعد CSS دلخواه «قالب تک‌نوشته» که به بدنه‌ی نوشته (ویجت
 *   «محتوای نوشته» و نیاکانش) مربوط‌اند، از روی خودِ برگه‌ی قالب خوانده و به ریشه‌ی ویرایشگر برگردانده می‌شوند —
 *   هیچ رنگ/اندازه‌ای این‌جا هاردکد نیست؛ اگر قالب عوض شود ویرایشگر هم عوض می‌شود.
 *
 * `:where()` عمداً: ویژگی (specificity) ریشه صفر می‌ماند تا تنظیمات اختصاصی هر ویجت متن (رنگ لینک و…، با انتخابگر
 * `[data-container-id] .pb-richtext a`) همچنان برنده باشند — دقیقاً مثل سایت.
 */
class EditorContentCss
{
    /** ریشه‌ی بوم ویرایشگر */
    public const CANVAS_ROOT = ':where(#pb-canvas) :where(.pb-richtext,.pb-post-content)';

    /**
     * پیش‌فرض‌های متن بوت‌استرپ ۵ (bootstrap.rtl قالب)؛ اندازه‌ی تیترها = مقدار عرض دسکتاپ (≥۱۲۰۰px).
     *
     * @return string
     */
    public static function base(): string
    {
        return '__ROOT__ h1,__ROOT__ h2,__ROOT__ h3,__ROOT__ h4,__ROOT__ h5,__ROOT__ h6{margin:0 0 .5rem;font-weight:500;line-height:1.2;color:inherit}'
            . '__ROOT__ h1{font-size:2.5rem}__ROOT__ h2{font-size:2rem}__ROOT__ h3{font-size:1.75rem}'
            . '__ROOT__ h4{font-size:1.5rem}__ROOT__ h5{font-size:1.25rem}__ROOT__ h6{font-size:1rem}'
            . '__ROOT__ p{margin:0 0 1rem}'
            . '__ROOT__ ul,__ROOT__ ol{margin:0 0 1rem;padding-right:2rem;padding-left:0}'
            . '__ROOT__ ul{list-style:disc}__ROOT__ ol{list-style:decimal}__ROOT__ li{display:list-item}'
            . '__ROOT__ a{color:#0d6efd;text-decoration:underline}'
            . '__ROOT__ strong,__ROOT__ b{font-weight:bolder}'
            . '__ROOT__ img{display:inline;max-width:100%;height:auto;vertical-align:middle}'
            . '__ROOT__ blockquote{margin:0 0 1rem}'
            . '__ROOT__ hr{margin:1rem 0;border:0;border-top:1px solid;opacity:.25}'
            . '__ROOT__ table{border-collapse:collapse;caption-side:bottom}'
            // آینه‌ی `.ar-table` سایت (`resources/css/frontend.css`، ۲۰۲۶-۱۲-۰۱): در ویرایشگر، HTML ذخیره‌شده
            // هنوز کلاس ندارد (کلاس را `ContentTables` لحظه‌ی رندر می‌گذارد) ⇒ همان استثنا با `:not([class])`.
            . '__ROOT__ table:not([class]){border-collapse:collapse!important;max-width:100%;margin-bottom:1rem}'
            . '__ROOT__ table:not([class]) :is(th,td){border:1px solid #dee2e6;padding:.5rem .75rem;vertical-align:top}'
            . '__ROOT__ table:not([class]) :is(th,thead td){background-color:#f8f9fa;font-weight:600}'
            . '__ROOT__ pre{margin:0 0 1rem;overflow:auto}'
            // کلاس‌های تایپوگرافی بوت‌استرپ که داخل متن‌ها استفاده شده‌اند (مثلاً <p class="h3 fw-bold"> در «خرید سایت»)
            . '__ROOT__ .h1,__ROOT__ .h2,__ROOT__ .h3,__ROOT__ .h4,__ROOT__ .h5,__ROOT__ .h6{font-weight:500;line-height:1.2}'
            . '__ROOT__ .h1{font-size:2.5rem}__ROOT__ .h2{font-size:2rem}__ROOT__ .h3{font-size:1.75rem}'
            . '__ROOT__ .h4{font-size:1.5rem}__ROOT__ .h5{font-size:1.25rem}__ROOT__ .h6{font-size:1rem}'
            . '__ROOT__ .fs-1{font-size:2.5rem!important}__ROOT__ .fs-2{font-size:2rem!important}__ROOT__ .fs-3{font-size:1.75rem!important}'
            . '__ROOT__ .fs-4{font-size:1.5rem!important}__ROOT__ .fs-5{font-size:1.25rem!important}__ROOT__ .fs-6{font-size:1rem!important}'
            . '__ROOT__ .lead{font-size:1.25rem;font-weight:300}__ROOT__ .small,__ROOT__ small{font-size:.875em}'
            . '__ROOT__ .fw-light{font-weight:300!important}__ROOT__ .fw-normal{font-weight:400!important}'
            . '__ROOT__ .fw-medium{font-weight:500!important}__ROOT__ .fw-semibold{font-weight:600!important}'
            . '__ROOT__ .fw-bold{font-weight:700!important}__ROOT__ .fw-bolder{font-weight:bolder!important}'
            . '__ROOT__ .text-center{text-align:center!important}__ROOT__ .text-start{text-align:right!important}'
            . '__ROOT__ .text-end{text-align:left!important}__ROOT__ .text-decoration-none{text-decoration:none!important}'
            . '__ROOT__ .text-white{color:#fff!important}__ROOT__ .text-light{color:#f8f9fa!important}'
            . '__ROOT__ .text-dark{color:#212529!important}__ROOT__ .text-body{color:#212529!important}'
            . '__ROOT__ .text-muted,__ROOT__ .text-secondary{color:rgba(33,37,41,.75)!important}'
            . self::displayAndSpacing();
    }

    /**
     * `.display-1..6` و فاصله‌های `m{,t,b,y}-0..5` بوت‌استرپ (همان مقادیر bootstrap.rtl قالب، عرض دسکتاپ).
     *
     * @return string
     */
    private static function displayAndSpacing(): string
    {
        $css = '__ROOT__ :is(.display-1,.display-2,.display-3,.display-4,.display-5,.display-6){font-weight:300;line-height:1.2}';
        foreach ([1 => '5rem', 2 => '4.5rem', 3 => '4rem', 4 => '3.5rem', 5 => '3rem', 6 => '2.5rem'] as $n => $size) {
            $css .= "__ROOT__ .display-{$n}{font-size:{$size}}";
        }
        foreach (['0', '.25rem', '.5rem', '1rem', '1.5rem', '3rem'] as $n => $v) {
            $css .= "__ROOT__ .m-{$n}{margin:{$v}!important}"
                . "__ROOT__ .mt-{$n}{margin-top:{$v}!important}__ROOT__ .mb-{$n}{margin-bottom:{$v}!important}"
                . "__ROOT__ .my-{$n}{margin-top:{$v}!important;margin-bottom:{$v}!important}";
        }

        return $css;
    }

    /**
     * قواعد بدنه‌ی نوشته از برگه‌ی «قالب تک‌نوشته» (null ⇒ قالب انتخاب نشده یا ویجت «محتوای نوشته» ندارد).
     *
     * @return string
     */
    public static function postTemplate(): string
    {
        $id = BlogSingleSettings::templatePageId();
        $page = $id !== null ? Page::find($id) : null;
        $path = $page ? self::pathTo($page->config['containers'] ?? [], 'post-content') : null;
        if ($path === null) {
            return '';
        }

        // کلاس‌های CSS نیاکان (و خودِ) ویجت «محتوای نوشته» + پوسته‌ی خودِ ویجت
        $classes = ['pb-post-content'];
        foreach ($path as $node) {
            foreach (preg_split('/\s+/', trim((string) ($node['advanced']['cssClass'] ?? ''))) as $c) {
                if ($c !== '') {
                    $classes[] = $c;
                }
            }
        }

        $out = '';
        foreach ($path as $node) {
            $css = (string) ($node['advanced']['customCss'] ?? '');
            if ($css === '') {
                continue;
            }
            // فقط قواعد سطح بالا (قواعد @media عمداً کنار می‌روند: بوم پیش‌فرض دسکتاپ است)
            $css = preg_replace('/@media[^{]*\{(?:[^{}]*\{[^{}]*\})*[^{}]*\}/', '', $css);
            preg_match_all('/([^{}]+)\{([^{}]*)\}/', (string) $css, $rules, PREG_SET_ORDER);
            foreach ($rules as [$all, $selectors, $body]) {
                $mapped = [];
                foreach (explode(',', $selectors) as $sel) {
                    $m = self::mapSelector(trim($sel), $classes);
                    if ($m !== null) {
                        $mapped[] = $m;
                    }
                }
                if ($mapped !== []) {
                    $out .= implode(',', $mapped) . '{' . trim($body) . '}';
                }
            }
        }

        return $out;
    }

    /**
     * انتخابگر قالب ⇒ انتخابگر ریشه‌ی ویرایشگر؛ null یعنی ربطی به بدنه‌ی نوشته ندارد.
     * `selector .ar-post-body h2` ⇒ `__ROOT__ h2`؛ `selector .ar-post-body .pb-post-content` ⇒ `__ROOT__`.
     *
     * @param  string  $sel
     * @param  array<int,string>  $classes
     * @return ?string
     */
    private static function mapSelector(string $sel, array $classes): ?string
    {
        $tokens = preg_split('/\s+/', $sel);
        if (($tokens[0] ?? '') !== 'selector') {
            return null;
        }
        array_shift($tokens);
        $stripped = 0;
        while ($tokens !== [] && preg_match('/^(\.[A-Za-z0-9_-]+)+$/', $tokens[0])) {
            $own = array_filter(explode('.', $tokens[0]));
            if (array_diff($own, $classes) !== []) {
                break;
            }
            array_shift($tokens);
            $stripped++;
        }
        if ($stripped === 0) {
            return null;
        }

        return trim('__ROOT__ ' . implode(' ', $tokens));
    }

    /**
     * مسیر گره‌ها (کانتینرها … تا خودِ ویجت) تا اولین ویجت از نوع داده‌شده.
     *
     * @param  array  $nodes
     * @param  string  $widget
     * @return ?array
     */
    private static function pathTo(array $nodes, string $widget): ?array
    {
        foreach ($nodes as $node) {
            if (! is_array($node)) {
                continue;
            }
            if (($node['type'] ?? '') === 'widget' && ($node['widget'] ?? '') === $widget) {
                return [$node];
            }
            $sub = self::pathTo($node['children'] ?? [], $widget);
            if ($sub !== null) {
                return array_merge([$node], $sub);
            }
        }

        return null;
    }

    /**
     * CSS نهایی با ریشه‌ی داده‌شده.
     *
     * @param  string  $root  `self::CANVAS_ROOT`، `body` (iframe ویرایشگر متن) یا `.jodit-wysiwyg` (فرم معمولی)
     * @param  bool  $forPost  ویرایش نوشته ⇒ قواعد قالب تک‌نوشته هم
     * @return string
     */
    public static function css(string $root, bool $forPost): string
    {
        $css = self::base() . ($forPost ? self::postTemplate() : '');

        return str_replace('__ROOT__', $root, $css);
    }
}
