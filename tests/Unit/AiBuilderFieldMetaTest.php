<?php

use Modules\AiBuilder\Services\FieldMeta;

// هر ویجتی که field-meta/{widget}.json دارد باید دقیقاً همان فیلدهای
// widget-defaults.json را پوشش بدهد — نه کمتر (فیلد بدون معنا) و نه بیشتر
// (متادیتای فیلد ناموجود). با اضافه/حذف شدن فیلد در ArtMentor، این تست قرمز می‌شود.
foreach (FieldMeta::widgetsWithMeta() as $widget) {
    it("field meta of [{$widget}] matches widget-defaults", function () use ($widget) {
        expect(FieldMeta::drift($widget))->toBe(['missing' => [], 'extra' => []]);
    });

    it("every field of [{$widget}] has a label and a known type", function () use ($widget) {
        $types = ['text', 'url', 'bool', 'enum', 'color', 'number', 'size', 'object', 'gradient'];
        foreach (FieldMeta::forWidget($widget) as $path => $f) {
            expect($f['label'] ?? null)->not->toBeEmpty("{$widget}.{$path} label");
            expect($types)->toContain($f['type'] ?? null);
        }
    });
}

it('renders hover link and aliases for the button background color', function () {
    $out = FieldMeta::render('button', 'موس اور');
    expect($out)->toContain('content.bgColorHover')->toContain('هاور');
});

it('container meta uses full paths accepted by the tool whitelist', function () {
    $regex = (new ReflectionClassConstant(\Modules\AiBuilder\Services\PageTreeService::class, 'ALLOWED_FIELD_REGEX'))->getValue();
    expect(FieldMeta::prefix('container'))->toBe('');
    foreach (array_keys(FieldMeta::forWidget('container')) as $path) {
        expect(preg_match($regex, $path))->toBe(1, "path not allowed: {$path}");
    }
});

it('hover and requires references point to fields that exist in the same meta', function () {
    foreach (FieldMeta::widgetsWithMeta() as $widget) {
        $fields = FieldMeta::forWidget($widget);
        foreach ($fields as $path => $f) {
            if (!empty($f['hover'])) {
                expect($fields)->toHaveKey($f['hover']);
            }
            foreach (array_keys($f['requires'] ?? []) as $dep) {
                expect($fields)->toHaveKey($dep);
            }
        }
    }
});

use Modules\AiBuilder\Services\PageTreeService;

function aiTree(): array
{
    return [[
        'id' => 'c1', 'type' => 'container',
        'advanced' => ['padding' => ['top' => 10]],
        'children' => [['id' => 'b1', 'type' => 'widget', 'widget' => 'button', 'content' => ['text' => 'x', 'bgColor' => '']]],
    ]];
}

it('finds hover, radius and color fields for the pink/rounded/orange-hover sentence', function () {
    $paths = FieldMeta::search('button', 'دکمه صورتی با گوشه گرد و موس اور بشه رنگش بشه نارنجی');
    expect($paths)->toContain('bgColor')->toContain('bgColorHover')->toContain('borderRadius');
});

it('injects container fields only when the prompt names a container', function () {
    expect(FieldMeta::relevantFor('دکمه رو گرد کن', aiTree()))->not->toContain('[کانتینر');
    expect(FieldMeta::relevantFor('پدینگ کانتینر رو بیشتر کن', aiTree()))->toContain('advanced.padding.top');
});

it('maps persian color names, option labels and clamps numbers', function () {
    $t = aiTree();
    expect(PageTreeService::setField($t, 'b1', 'content.bgColor', 'صورتی')['ok'])->toBeTrue();
    expect($t[0]['children'][0]['content']['bgColor'])->toBe('#EC4899');

    PageTreeService::setField($t, 'b1', 'content.fontWeight', 'ضخیم/بولد');
    expect($t[0]['children'][0]['content']['fontWeight'])->toBe(700);

    PageTreeService::setField($t, 'b1', 'content.borderRadius', 9999);
    expect($t[0]['children'][0]['content']['borderRadius'])->toBe(100);
});

it('rejects invalid colors, enum values and javascript urls', function () {
    $t = aiTree();
    expect(PageTreeService::setField($t, 'b1', 'content.bgColor', 'pinkish')['ok'])->toBeFalse();
    expect(PageTreeService::setField($t, 'b1', 'content.target', 'popup')['ok'])->toBeFalse();
    expect(PageTreeService::setField($t, 'b1', 'content.url', 'javascript:alert(1)')['ok'])->toBeFalse();
    expect(PageTreeService::setField($t, 'b1', 'content.url', '/contact')['ok'])->toBeTrue();
});

it('wraps a bare number for size fields and writes container padding', function () {
    $t = [['id' => 'h1', 'type' => 'widget', 'widget' => 'heading', 'content' => []]] ;
    PageTreeService::setField($t, 'h1', 'content.fontSize', 40);
    expect($t[0]['content']['fontSize'])->toBe(['value' => 40, 'unit' => 'px']);

    $c = aiTree();
    expect(PageTreeService::setField($c, 'c1', 'advanced.padding.top', '40')['ok'])->toBeTrue();
    expect($c[0]['advanced']['padding']['top'])->toBe(40);
});

it('drops empty text overrides so the widget keeps its default label', function () {
    $t = aiTree();
    $r = PageTreeService::addWidget($t, 'c1', 'button', ['text' => '', 'bgColor' => 'نارنجی', 'bgColorHover' => '#F97316']);
    expect($r['ok'])->toBeTrue();
    $added = end($t[0]['children']);
    expect($added['content']['text'])->toBe('کلیک کنید')->and($added['content']['bgColor'])->toBe('#F97316');
});

it('sets all four sides with the .all path', function () {
    $t = aiTree();
    expect(PageTreeService::setField($t, 'c1', 'advanced.padding.all', 40)['ok'])->toBeTrue();
    expect($t[0]['advanced']['padding'])->toMatchArray(['top' => 40, 'right' => 40, 'bottom' => 40, 'left' => 40]);
    PageTreeService::setField($t, 'c1', 'style.border.radius.all', 9999);
    expect($t[0]['style']['border']['radius'])->toMatchArray(['tl' => 500, 'tr' => 500, 'br' => 500, 'bl' => 500]);
});

it('keeps the system prompt small', function () {
    expect(mb_strlen(\Modules\AiBuilder\Services\ToolSchema::systemPrompt()))->toBeLessThan(6500);
});

it('renders every widget meta without errors (array/bool requires)', function () {
    foreach (FieldMeta::widgetsWithMeta() as $widget) {
        foreach (array_keys(FieldMeta::forWidget($widget)) as $path) {
            expect(FieldMeta::render($widget, $path))->toBeString();
        }
    }
});

it('lists widgets present in the tree before widgets only named in the prompt', function () {
    $tree = [['id' => 'c_1', 'type' => 'container', 'children' => [
        ['id' => 'w_1', 'type' => 'widget', 'widget' => 'cta', 'content' => []],
    ]]];
    // جمله‌ی «ساختن» لازم است — وگرنه از 2b2a29a ویجتِ فقط‌نام‌برده (button) کلاً حذف می‌شود و ترتیبی برای چک نمی‌ماند
    $out = FieldMeta::relevantFor('یک دکمه زیر بنر بساز', $tree);
    expect($out)->toContain('— button]');
    expect(strpos($out, '— cta]'))->toBeLessThan(strpos($out, '— button]'));
});

it('resolves sky-blue color names tolerant of zwnj and spaces', function () {
    $t = aiTree();
    foreach (['آبی آسمانی', 'آبی‌آسمانی', 'آسمانی', ' آبی آسمانی '] as $name) {
        PageTreeService::setField($t, 'b1', 'content.bgColor', $name);
        expect($t[0]['children'][0]['content']['bgColor'])->toBe('#87CEEB');
    }
});

it('sets a soft purple shadow in one call with rgba alpha', function () {
    $t = aiTree();
    $r = PageTreeService::setShadow($t, 'b1', ['color' => 'بنفش', 'intensity' => 'soft']);
    expect($r['ok'])->toBeTrue();
    $s = $t[0]['children'][0]['style']['shadow'];
    expect($s['enabled'])->toBeTrue()
        ->and($s['color'])->toBe('rgba(124,58,237,0.3)')
        ->and($s['blur'])->toBe(24);
});

it('lets explicit numbers override the intensity preset and normalizes percent opacity', function () {
    $t = aiTree();
    PageTreeService::setShadow($t, 'b1', ['color' => '#16A34A', 'intensity' => 'strong', 'blur' => 40, 'opacity' => 50]);
    $s = $t[0]['children'][0]['style']['shadow'];
    expect($s['blur'])->toBe(40)->and($s['color'])->toBe('rgba(22,163,74,0.5)');
});

it('rejects an unknown shadow color and can switch the shadow off', function () {
    $t = aiTree();
    expect(PageTreeService::setShadow($t, 'b1', ['color' => 'pinkish'])['ok'])->toBeFalse();
    PageTreeService::setShadow($t, 'b1', ['color' => 'قرمز']);
    PageTreeService::setShadow($t, 'b1', ['enabled' => false]);
    expect($t[0]['children'][0]['style']['shadow']['enabled'])->toBeFalse();
});

it('auto-enables the shadow when a legacy update_field sets a style.shadow value', function () {
    $t = aiTree();
    PageTreeService::setField($t, 'b1', 'style.shadow.blur', 12);
    expect($t[0]['children'][0]['style']['shadow']['enabled'])->toBeTrue();
});

use Modules\AiBuilder\Services\IntentParser;

function parserEmpty(): array
{
    return [['id' => 'c_1', 'type' => 'container', 'children' => []]];
}

it('parses the reference sentence deterministically without a model', function () {
    $r = IntentParser::tryRun('یک دکمه بساز با ردیوس ۵ و رنگ آبی آسمانی و دورش یه سایه محو بنفش', parserEmpty());
    $w = $r['containers'][0]['children'][0];
    expect($r['via'])->toBe('parser')
        ->and($w['content']['bgColor'])->toBe('#87CEEB')
        ->and($w['content']['borderRadius'])->toBe(5)
        ->and($w['style']['shadow']['color'])->toBe('rgba(124,58,237,0.3)');
});

it('understands persian number words and digits for the radius', function () {
    $r = IntentParser::parse('یک دکمه قرمز بساز با گوشه های ده', parserEmpty());
    expect($r['fields']['content.borderRadius'])->toBe(10);
});

it('defers anything it does not fully understand to the model', function () {
    $one = [['id' => 'c', 'type' => 'container', 'children' => [['id' => 'b', 'type' => 'widget', 'widget' => 'button', 'content' => []]]]];
    foreach ([
        'دکمه رو آبی کن و سبز',                    // دو رنگ
        'دکمه رو بزرگ کن و آبی',                   // «بزرگ» ناشناس
        'رنگ نوشته دکمه موس اور بشه قرمز',          // هاور متن، نه پس‌زمینه
        'سایه دکمه قرمز و ردیوس ۸',                // رنگ قرمز مبهم
        'یک دکمه با متن «ثبت نام» اضافه کن',        // متن گیومه‌ای
        'یک دکمه آبی بساز و گوشه هاش ۲۰۰ باشه',     // عدد خارج بازه
        'رنگ عنوان رو سبز کن',                     // دکمه نیست
    ] as $p) {
        expect(IntentParser::parse($p, $one))->toBeNull($p);
    }
});

it('edits the single existing button but refuses when there are several', function () {
    $mk = fn (int $n) => [['id' => 'c', 'type' => 'container', 'children' => array_map(
        fn ($i) => ['id' => "b{$i}", 'type' => 'widget', 'widget' => 'button', 'content' => []], range(1, $n))]];
    expect(IntentParser::parse('دکمه رو آبی کن', $mk(1))['target'])->toBe('b1');
    expect(IntentParser::parse('دکمه رو آبی کن', $mk(2)))->toBeNull();
});

it('converts persian color names server-side even for fields without metadata', function () {
    $t = [['id' => 'c', 'type' => 'container', 'children' => [['id' => 'h', 'type' => 'widget', 'widget' => 'heading', 'content' => ['text' => 'x']]]]];
    PageTreeService::setField($t, 'h', 'style.border.color', 'قرمز');
    expect($t[0]['children'][0]['style']['border']['color'])->toBe('#DC2626');
    PageTreeService::setField($t, 'h', 'content.color', 'سبز');
    expect($t[0]['children'][0]['content']['color'])->toBe('#16A34A');
});

it('keeps the model prompt small', function () {
    $tree = aiTree();
    $bytes = strlen(\Modules\AiBuilder\Services\ToolSchema::systemPrompt())
        + strlen(json_encode(\Modules\AiBuilder\Services\ToolSchema::forOllama(), JSON_UNESCAPED_UNICODE))
        + strlen(\Modules\AiBuilder\Services\ToolSchema::userMessage('دکمه رو آبی کن', $tree));
    expect($bytes)->toBeLessThan(11000); // قبل از کوچک‌سازی ≈ ۱۷۰۰۰ بود
});

it('parses simple heading and container sentences deterministically', function () {
    $tree = [['id' => 'c_1', 'type' => 'container', 'children' => [['id' => 'h_1', 'type' => 'widget', 'widget' => 'heading', 'content' => ['text' => 'x']]]]];
    $r = IntentParser::tryRun('عنوان رو وسط بچین و آبی کن', $tree);
    expect($r['containers'][0]['children'][0]['content']['align'])->toBe('center')
        ->and($r['containers'][0]['children'][0]['content']['color'])->toBe('#2563EB');

    $r = IntentParser::tryRun('فاصله داخلی کانتینر رو ۴۰ کن', $tree);
    expect($r['containers'][0]['advanced']['padding']['top'])->toBe(40);
});

it('defers ambiguous or out-of-range heading/container sentences', function () {
    $tree = [['id' => 'c_1', 'type' => 'container', 'children' => [['id' => 'h_1', 'type' => 'widget', 'widget' => 'heading', 'content' => ['text' => 'x']]]]];
    foreach (['عنوان رو سبز کن و تیتر رو قرمز', 'پشت عنوان سبز بشه', 'فاصله داخلی کانتینر رو ۹۹۹ کن', 'کانتینر رو عمودی و افقی کن', 'عنوان رو h2 کن و h3'] as $p) {
        expect(IntentParser::tryRun($p, $tree))->toBeNull($p);
    }
});

it('handles button link, new tab, id, nofollow, gradient, caps and round corners without a model', function () {
    $tree = [['id' => 'c_1', 'type' => 'container', 'children' => [['id' => 'w_1', 'type' => 'widget', 'widget' => 'button', 'content' => ['text' => 'x']]]]];
    $r = IntentParser::tryRun('لینک دکمه رو به /contact بده و توی تب جدید باز بشه', $tree);
    $c = $r['containers'][0]['children'][0]['content'];
    expect($c['url'])->toBe('/contact')->and($c['target'])->toBe('_blank');

    expect(IntentParser::tryRun('شناسه دکمه رو Bt1 بذار', $tree)['containers'][0]['children'][0]['content']['id'])->toBe('Bt1');
    expect(IntentParser::tryRun('لینک دکمه رو نوفالو کن', $tree)['containers'][0]['children'][0]['content']['nofollow'])->toBeTrue();
    expect(IntentParser::tryRun('حروف دکمه همه بزرگ بشن', $tree)['containers'][0]['children'][0]['content']['textTransform'])->toBe('uppercase');
    expect(IntentParser::tryRun('پس‌زمینه دکمه رو گرادیان کن', $tree)['containers'][0]['children'][0]['content']['bgType'])->toBe('gradient');
});

it('never accepts external or scripted link targets from a sentence', function () {
    $tree = [['id' => 'c_1', 'type' => 'container', 'children' => [['id' => 'w_1', 'type' => 'widget', 'widget' => 'button', 'content' => ['text' => 'x']]]]];
    foreach (['لینک دکمه رو به //evil بده', 'لینک دکمه رو به https://evil.com بده', 'لینک دکمه رو به javascript:alert(1) بده', 'حروف دکمه رو بزرگ کن', 'دکمه رو گرادیان آبی کن'] as $p) {
        expect(IntentParser::tryRun($p, $tree))->toBeNull($p);
    }
});

it('treats "نوشته‌ی روی دکمه مشکی" as text color, not background', function () {
    $tree = [['id' => 'c', 'type' => 'container', 'children' => [['id' => 'w_1', 'type' => 'widget', 'widget' => 'button', 'content' => ['text' => 'x']]]]];
    $r = IntentParser::tryRun('نوشته‌ی روی دکمه مشکی باشه', $tree);
    expect($r['containers'][0]['children'][0]['content']['textColor'])->toBe('#000000');
});

it('does not inject fields of widget types that are only named, when the page already has widgets', function () {
    $tree = [['id' => 'c', 'type' => 'container', 'children' => [['id' => 'w_1', 'type' => 'widget', 'widget' => 'cta', 'content' => []]]]];
    $msg = FieldMeta::relevantFor('متن دکمه‌ی بنر رو بذار «تماس بگیرید»', $tree);
    expect($msg)->toContain('content.btnText')->not->toContain('[دکمه — button]');
    // ولی وقتی کاربر ساختن می‌خواهد، ویجت نامبرده شده هم می‌آید
    expect(FieldMeta::relevantFor('یک دکمه اضافه کن', $tree))->toContain('[دکمه — button]');
});
