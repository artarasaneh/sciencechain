<?php

namespace Modules\Translation\Support;

/**
 * المان «سوییچر زبان» نوارهای سربرگ/پاورقیِ بوت‌استرپ کاستومایزر.
 *
 * چرا اینجا و نه در `app/helpers.php`: هسته نباید از درون ماژول خبر داشته باشد. هسته فقط
 * وقتی ماژول فعال است این کلاس را صدا می‌زند؛ وگرنه همان نشانِ ثابت قبلی را نشان می‌دهد
 * (رفتار سایت‌های موجود دست‌نخورده می‌ماند).
 *
 * ⚠️ آینه‌ی JS این خروجی در `resources/themes/bootstrap-classic/views/layouts/app.blade.php`
 * (تابع `bscRenderTopbarElement`) است — همان دام همیشگی «رندر PHP و JS جدا»: هر تغییر مارک‌آپ
 * اینجا باید آنجا هم انجام شود، وگرنه پیش‌نمایش زنده‌ی کاستومایزر با سایت فرق می‌کند.
 * داده‌ی زبان‌ها برای آن سمت در `frontend/partials/_lang_switcher_preview.blade.php`
 * به‌صورت `BSC_LANGS` تزریق می‌شود.
 */
class BarSwitcher
{
    /** شمارنده‌ی المان‌های کشویی در یک صفحه (هر کدام id یکتا لازم دارد). */
    private static int $seq = 0;

    /**
     * صفر کردن شمارنده (تست‌ها / پردازه‌های ماندگار).
     */
    public static function resetSequence(): void
    {
        self::$seq = 0;
    }

    /**
     * آیا این نصب اصلاً سوییچر واقعی دارد؟ (ماژول فعال و بیش از یک زبان)
     */
    public static function available(): bool
    {
        return Locales::multilingual();
    }

    /**
     * زبان‌های سوییچر برای صفحه‌ی جاری: کد، برچسب، پرچم، آدرس و اینکه زبان جاری است یا نه.
     *
     * آدرس هر زبان = ترجمه‌ی **همین صفحه** (توصیه‌ی گوگل)؛ اگر این صفحه در آن زبان ترجمه
     * نشده باشد، خانه‌ی همان زبان با توضیح در `title`.
     *
     * @return array<int, array{code: string, label: string, flag: string, url: string, active: bool, translated: bool}>
     */
    public static function languages(): array
    {
        $current = Locales::currentCode();
        $alternates = PageContext::alternates();
        $out = [];

        foreach (Locales::all() as $language) {
            $translated = isset($alternates[$language->code]);

            $out[] = [
                'code'       => $language->code,
                'label'      => $language->label(),
                'flag'       => (string) ($language->flag ?? ''),
                'url'        => $alternates[$language->code]['url'] ?? LocaleUrl::home($language),
                'active'     => $language->code === $current,
                'translated' => $translated,
            ];
        }

        return $out;
    }

    /**
     * HTML داخلیِ المان (بدون wrapper نوار — آن را خودِ هسته می‌گذارد).
     *
     * گزینه‌های پنل: `languageTitle` (برچسب دلخواه زبان جاری)، `languageToggleModeEnabled`
     * (حالت کشویی به‌جای ردیفی)، `languageShowFlag`، و سه رنگ اختیاری.
     *
     * @param  array<string, mixed>  $item
     * @return string
     */
    public static function html(array $item): string
    {
        $languages = self::languages();
        if (count($languages) < 2) {
            return '';
        }

        $dropdown = ! empty($item['languageToggleModeEnabled']);
        $showFlag = ! empty($item['languageShowFlag']);
        $title = trim((string) ($item['languageTitle'] ?? ''));

        $id = 'bscLang' . (++self::$seq);
        $style = self::colorStyle($item);

        $piece = function (array $l) use ($showFlag): string {
            $flag = $showFlag && $l['flag'] !== '' ? '<span class="bsc-el-lang-flag">' . e($l['flag']) . '</span>' : '';

            return $flag . '<span class="bsc-el-lang-label">' . e($l['label']) . '</span>';
        };

        $hint = fn (array $l): string => $l['translated']
            ? $l['label']
            : $l['label'] . ' — این صفحه در این زبان ترجمه نشده؛ به خانه می‌روید';

        $currentRow = null;
        $others = [];
        foreach ($languages as $l) {
            if ($l['active']) {
                $currentRow = $l;

                continue;
            }
            $others[] = $l;
        }
        $currentRow ??= $languages[0];

        if (! $dropdown) {
            $items = '';
            foreach ($languages as $l) {
                $items .= $l['active']
                    ? '<span class="bsc-el-lang-current" aria-current="true" title="' . e($l['label']) . '">'
                        . ($title !== '' ? '<span class="bsc-el-lang-label">' . e($title) . '</span>' : $piece($l)) . '</span>'
                    : '<a class="bsc-el-lang-item" href="' . e($l['url']) . '" hreflang="' . e($l['code']) . '" lang="' . e($l['code'])
                        . '" rel="alternate" title="' . e($hint($l)) . '">' . $piece($l) . '</a>';
            }

            return '<div class="bsc-el-lang-inline"' . $style . '>' . $items . '</div>';
        }

        $menu = '';
        foreach ($others as $l) {
            $menu .= '<a class="bsc-el-lang-item" href="' . e($l['url']) . '" hreflang="' . e($l['code']) . '" lang="' . e($l['code'])
                . '" rel="alternate" title="' . e($hint($l)) . '">' . $piece($l) . '</a>';
        }

        return '<div class="bsc-el-lang-dd" id="' . $id . '"' . $style . '>'
            . '<button type="button" class="bsc-el-lang-current" aria-haspopup="true" aria-expanded="false" title="' . e($currentRow['label']) . '">'
            . ($title !== '' ? '<span class="bsc-el-lang-label">' . e($title) . '</span>' : $piece($currentRow))
            . '<span class="bsc-el-lang-caret" aria-hidden="true">▾</span></button>'
            . '<div class="bsc-el-lang-menu">' . $menu . '</div></div>'
            . '<style>#' . $id . ':hover .bsc-el-lang-menu,#' . $id . ':focus-within .bsc-el-lang-menu{display:block}</style>';
    }

    /**
     * سه رنگ اختیاری پنل روی متغیرهای CSS همین المان (خالی = دست‌نخورده، ارث از قالب).
     *
     * @param  array<string, mixed>  $item
     * @return string
     */
    private static function colorStyle(array $item): string
    {
        $map = [
            '--bsc-lang-current' => trim((string) ($item['languageCurrentColor'] ?? '')),
            '--bsc-lang-bg'      => trim((string) ($item['languageBgColor'] ?? '')),
            '--bsc-lang-inner'   => trim((string) ($item['languageInnerColor'] ?? '')),
        ];

        $css = '';
        foreach ($map as $var => $value) {
            if ($value !== '') {
                $css .= $var . ':' . $value . ';';
            }
        }

        return $css === '' ? '' : ' style="' . e($css) . '"';
    }
}
