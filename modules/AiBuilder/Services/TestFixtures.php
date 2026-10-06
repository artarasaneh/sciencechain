<?php

namespace Modules\AiBuilder\Services;

/**
 * مجموعه‌ی ثابت جملات محاوره‌ای برای سنجش کیفیت دستیار — هر تغییر روی
 * ToolSchema/FieldMeta/PageTreeService باید با همین ۳۰ مورد دوباره سنجیده
 * شود، نه فقط با چند جمله‌ی دستی که یک‌بار در چت تست شده‌اند. هر مورد یک
 * درخت اولیه می‌سازد و بعد از اجرای عامل، فقط نتیجه‌ی نهایی درخت را چک
 * می‌کند — مستقل از این‌که کدام ابزار صدا زده شده.
 */
class TestFixtures
{
    private static function emptyContainer(): array
    {
        return [['id' => 'c_1', 'type' => 'container', 'children' => []]];
    }

    private static function containerWithButton(array $extraContent = []): array
    {
        return [[
            'id' => 'c_1', 'type' => 'container',
            'advanced' => ['padding' => ['top' => 10, 'right' => 10, 'bottom' => 10, 'left' => 10]],
            'children' => [[
                'id' => 'w_1', 'type' => 'widget', 'widget' => 'button',
                'content' => array_merge(['text' => 'کلیک کنید', 'bgColor' => ''], $extraContent),
            ]],
        ]];
    }

    private static function containerWithHeading(): array
    {
        return [['id' => 'c_1', 'type' => 'container', 'children' => [
            ['id' => 'w_1', 'type' => 'widget', 'widget' => 'heading', 'content' => ['text' => 'عنوان', 'tag' => 'h2']],
        ]]];
    }

    private static function containerWithImage(): array
    {
        return [['id' => 'c_1', 'type' => 'container', 'children' => [
            ['id' => 'w_1', 'type' => 'widget', 'widget' => 'image', 'content' => ['src' => 'https://example.com/a.jpg']],
        ]]];
    }

    private static function containerWith(string $widget): array
    {
        return [['id' => 'c_1', 'type' => 'container', 'children' => [
            ['id' => 'w_1', 'type' => 'widget', 'widget' => $widget, 'content' => PageTreeService::widgetDefaults()[$widget]],
        ]]];
    }

    private static function find(array $containers, string $id): ?array
    {
        foreach ($containers as $n) {
            if (($n['id'] ?? null) === $id) {
                return $n;
            }
            if (!empty($n['children'])) {
                $f = self::find($n['children'], $id);
                if ($f) {
                    return $f;
                }
            }
        }
        return null;
    }

    /** اولین ویجت با id غیر از w_1 (یعنی تازه‌ساخته‌شده با add_widget). */
    private static function findNewWidget(array $containers): ?array
    {
        foreach ($containers as $n) {
            if (($n['type'] ?? '') === 'widget' && ($n['id'] ?? '') !== 'w_1') {
                return $n;
            }
            if (!empty($n['children'])) {
                $f = self::findNewWidget($n['children']);
                if ($f) {
                    return $f;
                }
            }
        }
        return null;
    }

    private static function get(array $data, string $path): mixed
    {
        $cur = $data;
        foreach (explode('.', $path) as $k) {
            if (!is_array($cur) || !array_key_exists($k, $cur)) {
                return null;
            }
            $cur = $cur[$k];
        }
        return $cur;
    }

    /**
     * @return array<int, array{id: string, prompt: string, tree: callable, assert: callable}>
     */
    public static function cases(): array
    {
        $c = [];

        // ---------- رنگ و سایه (جمله‌ی مرجع کاربر) ----------
        $c[] = ['id' => 'btn-sky-radius5-purple-soft-shadow', 'prompt' => 'یک دکمه بساز با ردیوس ۵ و رنگ آبی آسمانی و دورش یه سایه محو بنفش',
            'tree' => fn () => self::emptyContainer(),
            'assert' => function (array $out) {
                $w = self::findNewWidget($out);
                if (!$w) {
                    return 'دکمه‌ای ساخته نشد';
                }
                if (self::get($w, 'content.bgColor') !== '#87CEEB') {
                    return 'bgColor غلط: ' . self::get($w, 'content.bgColor');
                }
                if ((int) self::get($w, 'content.borderRadius') !== 5) {
                    return 'borderRadius غلط: ' . self::get($w, 'content.borderRadius');
                }
                if (self::get($w, 'style.shadow.enabled') !== true) {
                    return 'سایه فعال نشد';
                }
                $col = (string) self::get($w, 'style.shadow.color');
                if (!preg_match('/^rgba\(124,58,237,0?\.\d+\)$/', $col)) {
                    return 'رنگ سایه بنفش-محو نیست: ' . $col;
                }
                if ((float) self::get($w, 'style.shadow.blur') < 10) {
                    return 'سایه محو نیست (blur کم)';
                }
                return true;
            }];

        $c[] = ['id' => 'btn-add-green-strong-shadow', 'prompt' => 'دور دکمه یه سایه سبز پررنگ بنداز',
            'tree' => fn () => self::containerWithButton(),
            'assert' => function (array $out) {
                $w = self::find($out, 'w_1');
                if (self::get($w, 'style.shadow.enabled') !== true) {
                    return 'سایه فعال نشد';
                }
                $col = (string) self::get($w, 'style.shadow.color');
                if (!preg_match('/^rgba\(22,163,74,/', $col)) {
                    return 'رنگ سایه سبز نیست: ' . $col;
                }
                return true;
            }];

        // ---------- دکمه ----------
        $c[] = ['id' => 'btn-pink-round-orange-hover', 'prompt' => 'یک دکمه بزار رنگ صورتی با گوشه گرد و موس اور بشه رنگش بشه نارنجی',
            'tree' => fn () => self::emptyContainer(),
            'assert' => function (array $out) {
                $w = self::findNewWidget($out);
                if (!$w) {
                    return 'دکمه‌ای ساخته نشد';
                }
                if (self::get($w, 'content.bgColor') !== '#EC4899') {
                    return 'bgColor غلط: ' . self::get($w, 'content.bgColor');
                }
                if ((int) self::get($w, 'content.borderRadius') < 12) {
                    return 'borderRadius کم';
                }
                if (self::get($w, 'content.bgColorHover') !== '#F97316') {
                    return 'bgColorHover غلط: ' . self::get($w, 'content.bgColorHover');
                }
                return true;
            }];

        $c[] = ['id' => 'btn-blue-white-text', 'prompt' => 'دکمه رو آبی کن و رنگ نوشته‌اش رو سفید کن',
            'tree' => fn () => self::containerWithButton(),
            'assert' => function (array $out) {
                $w = self::find($out, 'w_1');
                if (self::get($w, 'content.bgColor') !== '#2563EB') {
                    return 'bgColor غلط: ' . self::get($w, 'content.bgColor');
                }
                if (self::get($w, 'content.textColor') !== '#FFFFFF') {
                    return 'textColor غلط: ' . self::get($w, 'content.textColor');
                }
                return true;
            }];

        $c[] = ['id' => 'btn-only-hover-red', 'prompt' => 'دکمه رو موس اور کن قرمز',
            'tree' => fn () => self::containerWithButton(['bgColor' => '#2563EB']),
            'assert' => function (array $out) {
                $w = self::find($out, 'w_1');
                if (self::get($w, 'content.bgColorHover') !== '#DC2626') {
                    return 'bgColorHover غلط: ' . self::get($w, 'content.bgColorHover');
                }
                if (self::get($w, 'content.bgColor') !== '#2563EB') {
                    return 'رنگ عادی نباید عوض شود';
                }
                return true;
            }];

        $c[] = ['id' => 'btn-bigger-text', 'prompt' => 'اندازه فونت دکمه رو بزرگتر کن، ۲۲ بذار',
            'tree' => fn () => self::containerWithButton(),
            'assert' => fn (array $out) => ((int) self::get(self::find($out, 'w_1'), 'content.fontSize')) === 22
                ?: 'fontSize غلط: ' . self::get(self::find($out, 'w_1'), 'content.fontSize')];

        $c[] = ['id' => 'btn-bold', 'prompt' => 'متن دکمه رو بولد کن',
            'tree' => fn () => self::containerWithButton(),
            'assert' => fn (array $out) => ((int) self::get(self::find($out, 'w_1'), 'content.fontWeight')) >= 700
                ?: 'fontWeight کم: ' . self::get(self::find($out, 'w_1'), 'content.fontWeight')];

        $c[] = ['id' => 'btn-link-new-tab', 'prompt' => 'لینک دکمه رو به /contact بده و توی تب جدید باز بشه',
            'tree' => fn () => self::containerWithButton(),
            'assert' => function (array $out) {
                $w = self::find($out, 'w_1');
                if (self::get($w, 'content.url') !== '/contact') {
                    return 'url غلط: ' . self::get($w, 'content.url');
                }
                if (self::get($w, 'content.target') !== '_blank') {
                    return 'target غلط: ' . self::get($w, 'content.target');
                }
                return true;
            }];

        $c[] = ['id' => 'btn-gradient', 'prompt' => 'پس‌زمینه دکمه رو گرادیان کن',
            'tree' => fn () => self::containerWithButton(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.bgType') === 'gradient'
                ?: 'bgType غلط: ' . self::get(self::find($out, 'w_1'), 'content.bgType')];

        $c[] = ['id' => 'btn-nofollow', 'prompt' => 'لینک دکمه رو نوفالو کن',
            'tree' => fn () => self::containerWithButton(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.nofollow') === true
                ?: 'nofollow غلط: ' . var_export(self::get(self::find($out, 'w_1'), 'content.nofollow'), true)];

        $c[] = ['id' => 'btn-id', 'prompt' => 'شناسه دکمه رو bt1 بذار',
            'tree' => fn () => self::containerWithButton(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.id') === 'bt1'
                ?: 'id غلط: ' . self::get(self::find($out, 'w_1'), 'content.id')];

        $c[] = ['id' => 'btn-capsule-round', 'prompt' => 'گوشه‌های دکمه رو کاملاً کپسولی و گرد کن',
            'tree' => fn () => self::containerWithButton(),
            'assert' => fn (array $out) => ((int) self::get(self::find($out, 'w_1'), 'content.borderRadius')) >= 30
                ?: 'borderRadius کم: ' . self::get(self::find($out, 'w_1'), 'content.borderRadius')];

        // ---------- عنوان ----------
        $c[] = ['id' => 'heading-welcome', 'prompt' => 'یه عنوان بذار با متن «خوش آمدید» بزرگ و بولد و وسط چین',
            'tree' => fn () => self::emptyContainer(),
            'assert' => function (array $out) {
                $w = self::findNewWidget($out);
                if (!$w || $w['widget'] !== 'heading') {
                    return 'عنوان ساخته نشد';
                }
                if (self::get($w, 'content.text') !== 'خوش آمدید') {
                    return 'متن غلط: ' . self::get($w, 'content.text');
                }
                if (self::get($w, 'content.align') !== 'center') {
                    return 'align غلط: ' . self::get($w, 'content.align');
                }
                if ((int) self::get($w, 'content.fontWeight') < 700) {
                    return 'fontWeight کم';
                }
                return true;
            }];

        $c[] = ['id' => 'heading-color-only', 'prompt' => 'رنگ عنوان رو سبز کن',
            'tree' => fn () => self::containerWithHeading(),
            'assert' => function (array $out) {
                $w = self::find($out, 'w_1');
                if (self::get($w, 'content.color') !== '#16A34A') {
                    return 'color غلط: ' . self::get($w, 'content.color');
                }
                if (self::get($w, 'content.align')) {
                    return 'align نباید ست شود (خواسته نشده)';
                }
                return true;
            }];

        $c[] = ['id' => 'heading-tag-h1', 'prompt' => 'عنوان رو h1 کن',
            'tree' => fn () => self::containerWithHeading(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.tag') === 'h1'
                ?: 'tag غلط: ' . self::get(self::find($out, 'w_1'), 'content.tag')];

        $c[] = ['id' => 'heading-underline', 'prompt' => 'زیر عنوان خط بکش',
            'tree' => fn () => self::containerWithHeading(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.textDecoration') === 'underline'
                ?: 'textDecoration غلط: ' . self::get(self::find($out, 'w_1'), 'content.textDecoration')];

        $c[] = ['id' => 'heading-italic', 'prompt' => 'عنوان رو کج کن، ایتالیک بشه',
            'tree' => fn () => self::containerWithHeading(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.fontStyle') === 'italic'
                ?: 'fontStyle غلط: ' . self::get(self::find($out, 'w_1'), 'content.fontStyle')];

        $c[] = ['id' => 'heading-uppercase', 'prompt' => 'حروف عنوان رو بزرگ کن (آپرکیس)',
            'tree' => fn () => self::containerWithHeading(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.textTransform') === 'uppercase'
                ?: 'textTransform غلط: ' . self::get(self::find($out, 'w_1'), 'content.textTransform')];

        $c[] = ['id' => 'heading-hover-color', 'prompt' => 'وقتی موس رفت روی عنوان، رنگش بشه زرد',
            'tree' => fn () => self::containerWithHeading(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.colorHover') === '#FACC15'
                ?: 'colorHover غلط: ' . self::get(self::find($out, 'w_1'), 'content.colorHover')];

        // ---------- متن ----------
        $c[] = ['id' => 'text-red-center', 'prompt' => 'یه متن بذار «سلام دنیا» رنگش قرمز و وسط‌چین',
            'tree' => fn () => self::emptyContainer(),
            'assert' => function (array $out) {
                $w = self::findNewWidget($out);
                if (!$w || $w['widget'] !== 'text') {
                    return 'متن ساخته نشد';
                }
                if (self::get($w, 'content.color') !== '#DC2626') {
                    return 'color غلط: ' . self::get($w, 'content.color');
                }
                if (self::get($w, 'content.align') !== 'center') {
                    return 'align غلط: ' . self::get($w, 'content.align');
                }
                return true;
            }];

        $c[] = ['id' => 'text-font-size-20', 'prompt' => 'یه متن اضافه کن با اندازه فونت ۲۰',
            'tree' => fn () => self::emptyContainer(),
            'assert' => function (array $out) {
                $w = self::findNewWidget($out);
                if (!$w) {
                    // اگر ویجت متن قبلاً نبود، مدل باید یکی بسازد؛ اگر نساخت شکست است.
                    return 'ویجت متنی ساخته/ویرایش نشد';
                }
                return ((int) self::get($w, 'content.fontSize')) === 20 ?: 'fontSize غلط: ' . self::get($w, 'content.fontSize');
            }];

        // ---------- تصویر ----------
        $c[] = ['id' => 'image-width-half', 'prompt' => 'عرض تصویر رو ۵۰ درصد کن',
            'tree' => fn () => self::containerWithImage(),
            'assert' => function (array $out) {
                $v = (string) self::get(self::find($out, 'w_1'), 'content.width');
                return str_contains($v, '50') ?: "width غلط: {$v}";
            }];

        $c[] = ['id' => 'image-link-custom', 'prompt' => 'تصویر رو به آدرس /shop لینک بده',
            'tree' => fn () => self::containerWithImage(),
            'assert' => function (array $out) {
                $w = self::find($out, 'w_1');
                if (self::get($w, 'content.linkTo') !== 'custom') {
                    return 'linkTo غلط: ' . self::get($w, 'content.linkTo');
                }
                if (self::get($w, 'content.link') !== '/shop') {
                    return 'link غلط: ' . self::get($w, 'content.link');
                }
                return true;
            }];

        $c[] = ['id' => 'image-alt-text', 'prompt' => 'متن جایگزین تصویر رو بذار «لوگوی شرکت»',
            'tree' => fn () => self::containerWithImage(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.alt') === 'لوگوی شرکت'
                ?: 'alt غلط: ' . self::get(self::find($out, 'w_1'), 'content.alt')];

        $c[] = ['id' => 'image-caption-custom', 'prompt' => 'زیر تصویر بنویس «عکس محصول»',
            'tree' => fn () => self::containerWithImage(),
            'assert' => function (array $out) {
                $w = self::find($out, 'w_1');
                if (self::get($w, 'content.captionSource') !== 'custom') {
                    return 'captionSource غلط: ' . self::get($w, 'content.captionSource');
                }
                return self::get($w, 'content.caption') === 'عکس محصول' ?: 'caption غلط: ' . self::get($w, 'content.caption');
            }];

        // ---------- کانتینر ----------
        $c[] = ['id' => 'container-padding-40', 'prompt' => 'فاصله داخلی کانتینر رو ۴۰ کن',
            'tree' => fn () => self::emptyContainer(),
            'assert' => function (array $out) {
                foreach (['top', 'right', 'bottom', 'left'] as $side) {
                    if ((int) self::get($out[0], "advanced.padding.{$side}") !== 40) {
                        return "padding.{$side} غلط: " . self::get($out[0], "advanced.padding.{$side}");
                    }
                }
                return true;
            }];

        $c[] = ['id' => 'container-margin-20', 'prompt' => 'فاصله بیرونی کانتینر رو ۲۰ کن',
            'tree' => fn () => self::emptyContainer(),
            'assert' => function (array $out) {
                foreach (['top', 'right', 'bottom', 'left'] as $side) {
                    if ((int) self::get($out[0], "advanced.margin.{$side}") !== 20) {
                        return "margin.{$side} غلط: " . self::get($out[0], "advanced.margin.{$side}");
                    }
                }
                return true;
            }];

        $c[] = ['id' => 'container-bg-color', 'prompt' => 'پس‌زمینه کانتینر رو آبی کن',
            'tree' => fn () => self::emptyContainer(),
            'assert' => function (array $out) {
                if (self::get($out[0], 'style.background.type') !== 'color') {
                    return 'background.type غلط: ' . self::get($out[0], 'style.background.type');
                }
                return self::get($out[0], 'style.background.color') === '#2563EB'
                    ?: 'background.color غلط: ' . self::get($out[0], 'style.background.color');
            }];

        $c[] = ['id' => 'container-column-direction', 'prompt' => 'چیدمان کانتینر رو عمودی کن',
            'tree' => fn () => self::emptyContainer(),
            'assert' => fn (array $out) => self::get($out[0], 'layout.direction') === 'column'
                ?: 'direction غلط: ' . self::get($out[0], 'layout.direction')];

        $c[] = ['id' => 'container-gap-30', 'prompt' => 'فاصله بین آیتم‌های کانتینر رو ۳۰ کن',
            'tree' => fn () => self::emptyContainer(),
            'assert' => fn (array $out) => (int) self::get($out[0], 'layout.gap.col') === 30
                ?: 'gap.col غلط: ' . self::get($out[0], 'layout.gap.col')];

        $c[] = ['id' => 'container-round-corners', 'prompt' => 'گوشه‌های کانتینر رو گرد کن',
            'tree' => fn () => self::emptyContainer(),
            'assert' => function (array $out) {
                foreach (['tl', 'tr', 'br', 'bl'] as $corner) {
                    if ((int) self::get($out[0], "style.border.radius.{$corner}") < 8) {
                        return "radius.{$corner} کم: " . self::get($out[0], "style.border.radius.{$corner}");
                    }
                }
                return true;
            }];

        $c[] = ['id' => 'container-boxed-full-width', 'prompt' => 'کانتینر رو تمام عرض کن',
            'tree' => fn () => self::emptyContainer(),
            'assert' => fn (array $out) => self::get($out[0], 'layout.contentWidth') === 'full'
                ?: 'contentWidth غلط: ' . self::get($out[0], 'layout.contentWidth')];

        // ---------- ترکیبی / لبه‌ای ----------
        $c[] = ['id' => 'combo-btn-add-signup', 'prompt' => 'یک دکمه با متن «ثبت نام» اضافه کن',
            'tree' => fn () => self::emptyContainer(),
            'assert' => function (array $out) {
                $w = self::findNewWidget($out);
                return ($w && $w['widget'] === 'button' && self::get($w, 'content.text') === 'ثبت نام')
                    ?: 'دکمه یا متن غلط';
            }];

        $c[] = ['id' => 'no-op-should-not-crash', 'prompt' => 'چطوری؟',
            'tree' => fn () => self::emptyContainer(),
            'assert' => fn (array $out) => is_array($out) ?: 'خروجی معتبر نیست'];

        // ── جمله‌های تازه (held-out): بعد از تنظیم مثال‌ها و مترادف‌ها نوشته شدند ──
        $c[] = ['id' => 'new-btn-red-text-white', 'prompt' => 'دکمه قرمز باشه و نوشته‌اش سفید',
            'tree' => fn () => self::containerWithButton(),
            'assert' => function (array $out) {
                $w = self::find($out, 'w_1');
                if (self::get($w, 'content.bgColor') !== '#DC2626') {
                    return 'bgColor غلط: ' . self::get($w, 'content.bgColor');
                }
                return self::get($w, 'content.textColor') === '#FFFFFF' ?: 'textColor غلط: ' . self::get($w, 'content.textColor');
            }];

        $c[] = ['id' => 'new-btn-italic', 'prompt' => 'متن دکمه رو کج کن',
            'tree' => fn () => self::containerWithButton(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.fontStyle') === 'italic'
                ?: 'fontStyle غلط: ' . self::get(self::find($out, 'w_1'), 'content.fontStyle')];

        $c[] = ['id' => 'new-btn-newtab', 'prompt' => 'لینک دکمه تو صفحه‌ی جدید باز بشه',
            'tree' => fn () => self::containerWithButton(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.target') === '_blank'
                ?: 'target غلط: ' . self::get(self::find($out, 'w_1'), 'content.target')];

        $c[] = ['id' => 'new-heading-center', 'prompt' => 'عنوان رو وسط بچین',
            'tree' => fn () => self::containerWithHeading(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.align') === 'center'
                ?: 'align غلط: ' . self::get(self::find($out, 'w_1'), 'content.align')];

        $c[] = ['id' => 'new-heading-green', 'prompt' => 'رنگ عنوان سبز بشه',
            'tree' => fn () => self::containerWithHeading(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.color') === '#16A34A'
                ?: 'color غلط: ' . self::get(self::find($out, 'w_1'), 'content.color')];

        $c[] = ['id' => 'new-heading-underline', 'prompt' => 'زیر عنوان خط بکش',
            'tree' => fn () => self::containerWithHeading(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.textDecoration') === 'underline'
                ?: 'textDecoration غلط: ' . self::get(self::find($out, 'w_1'), 'content.textDecoration')];

        $c[] = ['id' => 'new-image-narrow', 'prompt' => 'تصویر رو باریک‌تر کن، عرضش ۳۰ درصد باشه',
            'tree' => fn () => self::containerWithImage(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.width') === '30%'
                ?: 'width غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.width'))];

        $c[] = ['id' => 'new-container-padding-60', 'prompt' => 'فاصله داخلی کانتینر رو ۶۰ کن',
            'tree' => fn () => self::emptyContainer(),
            'assert' => fn (array $out) => (int) self::get($out[0], 'advanced.padding.top') === 60 && (int) self::get($out[0], 'advanced.padding.left') === 60
                ?: 'padding غلط: ' . json_encode(self::get($out[0], 'advanced.padding'))];

        $c[] = ['id' => 'new-container-bg-red', 'prompt' => 'بک‌گراند کانتینر قرمز بشه',
            'tree' => fn () => self::emptyContainer(),
            'assert' => fn (array $out) => self::get($out[0], 'style.background.color') === '#DC2626'
                ?: 'background.color غلط: ' . self::get($out[0], 'style.background.color')];

        $c[] = ['id' => 'new-container-row', 'prompt' => 'المان‌های کانتینر کنار هم باشن',
            'tree' => fn () => self::emptyContainer(),
            'assert' => fn (array $out) => self::get($out[0], 'layout.direction') === 'row'
                ?: 'direction غلط: ' . self::get($out[0], 'layout.direction')];

        // ── دور دوم جمله‌های کاملاً تازه (fresh): بدون هیچ tune روی alias/few-shot نوشته شدند ──
        // بعد از اولین اجرا و گزارش، این‌ها هم «tune‌شده» حساب می‌شوند؛ برای سنجش بعدی باید ۱۰ جمله‌ی تازه‌ی دیگر نوشت.
        $c[] = ['id' => 'fresh-btn-blue', 'prompt' => 'این دکمه رو آبی کن بابا',
            'tree' => fn () => self::containerWithButton(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.bgColor') === '#2563EB'
                ?: 'bgColor غلط: ' . self::get(self::find($out, 'w_1'), 'content.bgColor')];

        $c[] = ['id' => 'fresh-btn-bold', 'prompt' => 'نوشته‌ی دکمه کلفت‌تر بشه',
            'tree' => fn () => self::containerWithButton(),
            'assert' => fn (array $out) => in_array((int) self::get(self::find($out, 'w_1'), 'content.fontWeight'), [600, 700, 800, 900], true)
                ?: 'fontWeight غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.fontWeight'))];

        $c[] = ['id' => 'fresh-btn-text-buy', 'prompt' => 'روی دکمه بنویس «همین الان بخر»',
            'tree' => fn () => self::containerWithButton(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.text') === 'همین الان بخر'
                ?: 'text غلط: ' . self::get(self::find($out, 'w_1'), 'content.text')];

        $c[] = ['id' => 'fresh-btn-left', 'prompt' => 'دکمه بره سمت چپ صفحه',
            'tree' => fn () => self::containerWithButton(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.align') === 'left'
                ?: 'align غلط: ' . self::get(self::find($out, 'w_1'), 'content.align')];

        $c[] = ['id' => 'fresh-heading-red', 'prompt' => 'تیتر رو بکن قرمز',
            'tree' => fn () => self::containerWithHeading(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.color') === '#DC2626'
                ?: 'color غلط: ' . self::get(self::find($out, 'w_1'), 'content.color')];

        $c[] = ['id' => 'fresh-heading-text', 'prompt' => 'تیتر بشه «خوش اومدید»',
            'tree' => fn () => self::containerWithHeading(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.text') === 'خوش اومدید'
                ?: 'text غلط: ' . self::get(self::find($out, 'w_1'), 'content.text')];

        $c[] = ['id' => 'fresh-heading-h1', 'prompt' => 'تیتر رو h1 کن',
            'tree' => fn () => self::containerWithHeading(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.tag') === 'h1'
                ?: 'tag غلط: ' . self::get(self::find($out, 'w_1'), 'content.tag')];

        $c[] = ['id' => 'fresh-image-alt', 'prompt' => 'برای عکس توضیح بذار: «نمای بیرونی ساختمان»',
            'tree' => fn () => self::containerWithImage(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.alt') === 'نمای بیرونی ساختمان'
                ?: 'alt غلط: ' . self::get(self::find($out, 'w_1'), 'content.alt')];

        $c[] = ['id' => 'fresh-container-col', 'prompt' => 'آیتم‌های کانتینر زیر هم چیده بشن',
            'tree' => fn () => self::emptyContainer(),
            'assert' => fn (array $out) => self::get($out[0], 'layout.direction') === 'column'
                ?: 'direction غلط: ' . self::get($out[0], 'layout.direction')];

        $c[] = ['id' => 'fresh-container-bg-dark', 'prompt' => 'پشت کانتینر مشکی باشه',
            'tree' => fn () => self::emptyContainer(),
            'assert' => fn (array $out) => self::get($out[0], 'style.background.color') === '#000000'
                ?: 'background.color غلط: ' . self::get($out[0], 'style.background.color')];

        // ── دور سوم (fresh2): بعد از رفع پنج شکست دور دوم نوشته شدند؛ tune نشده‌اند ──
        $c[] = ['id' => 'fresh2-btn-yellow', 'prompt' => 'دکمه رو زرد بزن',
            'tree' => fn () => self::containerWithButton(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.bgColor') === '#FACC15'
                ?: 'content.bgColor غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.bgColor'))];

        $c[] = ['id' => 'fresh2-btn-text-black', 'prompt' => 'نوشته‌ی روی دکمه مشکی باشه',
            'tree' => fn () => self::containerWithButton(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.textColor') === '#000000'
                ?: 'content.textColor غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.textColor'))];

        $c[] = ['id' => 'fresh2-btn-caps', 'prompt' => 'حروف دکمه همه بزرگ بشن',
            'tree' => fn () => self::containerWithButton(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.textTransform') === 'uppercase'
                ?: 'content.textTransform غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.textTransform'))];

        $c[] = ['id' => 'fresh2-heading-right', 'prompt' => 'تیتر بره سمت راست',
            'tree' => fn () => self::containerWithHeading(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.align') === 'right'
                ?: 'content.align غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.align'))];

        $c[] = ['id' => 'fresh2-heading-blue', 'prompt' => 'عنوان آبی بشه',
            'tree' => fn () => self::containerWithHeading(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.color') === '#2563EB'
                ?: 'content.color غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.color'))];

        $c[] = ['id' => 'fresh2-heading-h3', 'prompt' => 'تگ عنوان رو بذار h3',
            'tree' => fn () => self::containerWithHeading(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.tag') === 'h3'
                ?: 'content.tag غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.tag'))];

        $c[] = ['id' => 'fresh2-image-left', 'prompt' => 'عکس بچسبه به چپ',
            'tree' => fn () => self::containerWithImage(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.align') === 'left'
                ?: 'content.align غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.align'))];

        $c[] = ['id' => 'fresh2-image-newtab', 'prompt' => 'لینک عکس تو تب جدید باز شه',
            'tree' => fn () => self::containerWithImage(),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.linkTarget') === '_blank'
                ?: 'content.linkTarget غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.linkTarget'))];

        $c[] = ['id' => 'fresh2-container-bg-green', 'prompt' => 'پشت کانتینر سبز باشه',
            'tree' => fn () => self::emptyContainer(),
            'assert' => fn (array $out) => self::get($out[0], 'style.background.color') === '#16A34A'
                ?: 'style.background.color غلط: ' . json_encode(self::get($out[0], 'style.background.color'))];

        $c[] = ['id' => 'fresh2-container-stack', 'prompt' => 'چیدمان کانتینر عمودی بشه',
            'tree' => fn () => self::emptyContainer(),
            'assert' => fn (array $out) => self::get($out[0], 'layout.direction') === 'column'
                ?: 'layout.direction غلط: ' . json_encode(self::get($out[0], 'layout.direction'))];

        // ── دور چهارم (fresh3): ویجت‌هایی که تازه متادیتا گرفتند؛ tune نشده‌اند ──
        $c[] = ['id' => 'fresh3-counter', 'prompt' => 'عدد شمارنده رو بکن ۵۰۰',
            'tree' => fn () => self::containerWith('counter'),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.number') === 500
                ?: 'content.number غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.number'))];

        $c[] = ['id' => 'fresh3-alert-danger', 'prompt' => 'هشدار قرمز باشه، نوع خطا',
            'tree' => fn () => self::containerWith('alert'),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.type') === 'danger'
                ?: 'content.type غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.type'))];

        $c[] = ['id' => 'fresh3-divider-dotted', 'prompt' => 'خط جداکننده نقطه‌چین بشه',
            'tree' => fn () => self::containerWith('divider'),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.style') === 'dotted'
                ?: 'content.style غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.style'))];

        $c[] = ['id' => 'fresh3-spacer-80', 'prompt' => 'فاصله‌گذار رو بکن ۸۰ پیکسل',
            'tree' => fn () => self::containerWith('spacer'),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.height.value') === 80
                ?: 'content.height.value غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.height.value'))];

        $c[] = ['id' => 'fresh3-stars-3', 'prompt' => 'امتیاز ستاره‌ها بشه ۳',
            'tree' => fn () => self::containerWith('star-rating'),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.rating') === 3
                ?: 'content.rating غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.rating'))];

        $c[] = ['id' => 'fresh3-accordion-header', 'prompt' => 'رنگ زمینه‌ی سربرگ آکاردئون آبی باشه',
            'tree' => fn () => self::containerWith('accordion'),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.headerBg') === '#2563EB'
                ?: 'content.headerBg غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.headerBg'))];

        $c[] = ['id' => 'fresh3-tabs-active', 'prompt' => 'رنگ تب فعال قرمز بشه',
            'tree' => fn () => self::containerWith('tabs'),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.activeTabBg') === '#DC2626'
                ?: 'content.activeTabBg غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.activeTabBg'))];

        $c[] = ['id' => 'fresh3-cta-btn', 'prompt' => 'متن دکمه‌ی بنر رو بذار «تماس بگیرید»',
            'tree' => fn () => self::containerWith('cta'),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.btnText') === 'تماس بگیرید'
                ?: 'content.btnText غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.btnText'))];

        $c[] = ['id' => 'fresh3-icon-size', 'prompt' => 'آیکون رو بزرگ‌تر کن، ۸۰',
            'tree' => fn () => self::containerWith('icon'),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.size.value') === 80
                ?: 'content.size.value غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.size.value'))];

        $c[] = ['id' => 'fresh3-video-autoplay', 'prompt' => 'ویدیو خودکار پخش بشه',
            'tree' => fn () => self::containerWith('video'),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.autoplay') === true
                ?: 'content.autoplay غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.autoplay'))];

        // ── دور پنجم (fresh4): ویجت‌های کمتر رایج؛ tune نشده‌اند ──
        $c[] = ['id' => 'fresh4-form-submit', 'prompt' => 'متن دکمه‌ی فرم بشه «ارسال درخواست»',
            'tree' => fn () => self::containerWith('form'),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.submitText') === 'ارسال درخواست'
                ?: 'content.submitText غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.submitText'))];

        $c[] = ['id' => 'fresh4-form-email', 'prompt' => 'ایمیل گیرنده‌ی فرم بشه info@arta.ir',
            'tree' => fn () => self::containerWith('form'),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.toEmail') === 'info@arta.ir'
                ?: 'content.toEmail غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.toEmail'))];

        $c[] = ['id' => 'fresh4-price-currency', 'prompt' => 'واحد پول جدول قیمت ریال باشه',
            'tree' => fn () => self::containerWith('price-table'),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.currency') === 'ریال'
                ?: 'content.currency غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.currency'))];

        $c[] = ['id' => 'fresh4-price-cols', 'prompt' => 'جدول قیمت ۲ ستونه بشه',
            'tree' => fn () => self::containerWith('price-table'),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.columns') === 2
                ?: 'content.columns غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.columns'))];

        $c[] = ['id' => 'fresh4-gallery-cols', 'prompt' => 'گالری ۴ ستونه باشه',
            'tree' => fn () => self::containerWith('image-gallery'),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.columns') === 4
                ?: 'content.columns غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.columns'))];

        $c[] = ['id' => 'fresh4-toc-title', 'prompt' => 'عنوان فهرست مطالب بشه «سرفصل‌ها»',
            'tree' => fn () => self::containerWith('toc'),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.title') === 'سرفصل‌ها'
                ?: 'content.title غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.title'))];

        $c[] = ['id' => 'fresh4-testimonial-name', 'prompt' => 'اسم نظردهنده رو بذار «مریم رضایی»',
            'tree' => fn () => self::containerWith('testimonial'),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.name') === 'مریم رضایی'
                ?: 'content.name غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.name'))];

        $c[] = ['id' => 'fresh4-iconlist-size', 'prompt' => 'آیکون‌های لیست بزرگ‌تر بشن، ۲۴',
            'tree' => fn () => self::containerWith('icon-list'),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.iconSize') === 24
                ?: 'content.iconSize غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.iconSize'))];

        $c[] = ['id' => 'fresh4-map-zoom', 'prompt' => 'نقشه رو بیشتر زوم کن، ۱۷',
            'tree' => fn () => self::containerWith('google-map'),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.zoom') === 17
                ?: 'content.zoom غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.zoom'))];

        $c[] = ['id' => 'fresh4-carousel-noauto', 'prompt' => 'اسلایدر خودش عوض نشه',
            'tree' => fn () => self::containerWith('image-carousel'),
            'assert' => fn (array $out) => self::get(self::find($out, 'w_1'), 'content.autoplay') === false
                ?: 'content.autoplay غلط: ' . json_encode(self::get(self::find($out, 'w_1'), 'content.autoplay'))];

        return $c;
    }
}
