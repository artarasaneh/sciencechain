{{--
    ویجت «فیلتر طبقه‌بندی» (taxonomy-filter؛ Taxonomy Filter المنتور پرو) — رندرر PHP سایت و کانواس نسخه‌ی ۲
    (قانون ۴.۷؛ گام ۶ نقشه‌ی راه، ویجت ۴ از ۱۱، ۲۰۲۶-۱۲-۰۹). منطق (فهرست طبقه‌ها، پارامتر آدرس، اعمال روی کوئری شبکه):
    Support\TaxonomyFilter؛ CSS پایه: public/css/artmentor/taxonomy-filter.css؛ رفتار: public/js/artmentor/taxonomy-filter.js.

    مارک‌آپ: یک گروه دکمه (role=group) با aria-pressed روی هر مورد؛ «همه» (اولین مورد) یعنی بدون فیلتر. حالت فعال از
    آدرس همین درخواست خوانده می‌شود، پس بارگذاری دوباره/پیوند اشتراکی همان انتخاب را نشان می‌دهد.
    تنظیم‌نشده (بدون شبکه/طبقه‌بندی) ⇒ روی سایت هیچ، در کانواس فقط یک یادداشت (data-pb-tf-note).
--}}
@php
    use Modules\ArtMentor\Support\TaxonomyFilter as TF;
    use Modules\ArtMentor\Support\MegaMenuWidget as MM;
    use Modules\ArtMentor\Support\NestedWidgets as NW;

    $c  = is_array($content ?? null) ? $content : [];
    $st = is_array($c['tfStyle'] ?? null) ? $c['tfStyle'] : [];
    $wid = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($widget['id'] ?? 'w')) ?: 'w';
    $uid = 'pb-tf-' . $wid;
    $S   = '#' . $uid;

    $gridId = (string) ($c['targetGrid'] ?? '');
    $tax    = MM::pick($c['taxonomy'] ?? null, TF::TAXONOMIES, '');
    $grid   = $gridId !== '' ? TF::grid($gridId) : null;
    $kind   = $grid ? TF::kind($grid) : '';
    $note = match (true) {
        $gridId === '' => 'فیلتر طبقه‌بندی: یک «شبکه حلقه» انتخاب کنید',
        $grid === null => 'فیلتر طبقه‌بندی: شبکه حلقه‌ی انتخاب‌شده در این برگه نیست',
        $kind === '' => 'فیلتر طبقه‌بندی: منبع این شبکه حلقه طبقه‌بندی ندارد',
        $tax === '' => 'فیلتر طبقه‌بندی: یک طبقه‌بندی انتخاب کنید',
        default => '',
    };

    $multi   = !empty($c['multiple']);
    $op      = MM::pick($c['logic'] ?? null, ['and', 'or'], 'and');
    $first   = ($c['showFirst'] ?? true) !== false;
    $firstTitle = trim((string) ($c['firstTitle'] ?? ''));
    $firstTitle = $firstTitle !== '' ? $firstTitle : 'همه';
    $terms = $note === '' ? TF::terms($kind, $tax, [
        'showEmpty' => !empty($c['showEmpty']),
        'children'  => !empty($c['showChildren']),
        'depth'     => (int) ($c['depth'] ?? 1),
        'limit'     => is_numeric($c['limit'] ?? null) ? (int) $c['limit'] : 0,
    ]) : [];
    $selected = $note === '' ? (TF::active($gridId)[$tax]['terms'] ?? []) : [];
    $taxLabel = TF::taxonomyLabels($kind)[$tax] ?? 'طبقه‌بندی';

    // ── CSS اختصاصی همین نمونه — سه دسته (دسکتاپ/تبلت/موبایل)؛ فیلدهای ریسپانسیو key / key_tablet / key_mobile ──
    $bp = [[], [], []];
    $I  = $S . ' > .pb-tf__item';
    $col = fn ($k) => NW::color($st[$k] ?? null);
    // «جهت»، «ترازبندی مورد» و «اسکرول افقی» به هم وابسته‌اند (تراز افقی = justify، عمودی = align) ⇒ مقدار مؤثر هر
    // اندازه (تبلت ⇐ دسکتاپ، موبایل ⇐ تبلت) حساب و کل دسته دوباره نوشته می‌شود؛ فقط وقتی همان اندازه چیزی دارد.
    $eff = ['direction' => 'horizontal', 'itemAlign' => 'center', 'hScroll' => 'off'];
    $allowed = ['direction' => ['horizontal', 'vertical'], 'itemAlign' => ['start', 'center', 'end', 'stretch'], 'hScroll' => ['off', 'on']];
    $flex = ['start' => 'flex-start', 'center' => 'center', 'end' => 'flex-end', 'stretch' => 'stretch'];
    foreach (['' => 0, '_tablet' => 1, '_mobile' => 2] as $sx => $i) {
        $own = false;
        foreach ($eff as $k => $v) {
            $raw = $c[$k . $sx] ?? null;
            if (in_array($raw, $allowed[$k], true)) { $eff[$k] = $raw; $own = true; }
        }
        if ($i > 0 && ! $own) continue;
        if ($eff['direction'] === 'vertical') {
            $bp[$i][] = [$S, ['flex-direction:column', 'flex-wrap:nowrap', 'justify-content:flex-start', 'align-items:' . $flex[$eff['itemAlign']], 'overflow:visible']];
            $bp[$i][] = [$I, ['flex:0 0 auto']];
        } else {
            $scroll = $eff['hScroll'] === 'on';
            $bp[$i][] = [$S, ['flex-direction:row', 'flex-wrap:' . ($scroll ? 'nowrap' : 'wrap'), 'justify-content:' . ($eff['itemAlign'] === 'stretch' ? 'flex-start' : $flex[$eff['itemAlign']]),
                'align-items:center', $scroll ? 'overflow-x:auto' : 'overflow:visible', $scroll ? 'overflow-y:hidden' : '']];
            $bp[$i][] = [$I, ['flex:' . ($eff['itemAlign'] === 'stretch' ? '1 1 auto' : '0 0 auto')]];
        }
    }
    NW::sizeRule($bp, $S, 'gap:%s', $st, 'itemGap');

    // «آیتم‌ها»: تایپوگرافی + سه حالت (نرمال / هاور / فعال)
    [$tyD, $tyT, $tyM] = NW::typography($st['itemTypo'] ?? []);
    if ($tyD) $bp[0][] = [$I, $tyD];
    if ($tyT) $bp[1][] = [$I, $tyT];
    if ($tyM) $bp[2][] = [$I, $tyM];
    foreach (['' => $I, 'Hover' => $I . ':hover', 'Active' => $I . '[aria-pressed="true"]'] as $k => $sel) {
        $d = [];
        if ($v = $col('itemColor' . $k)) $d[] = 'color:' . $v;
        if ($v = MM::textShadowCss($st['itemTShadow' . $k] ?? null)) $d[] = $v;
        $d = array_merge($d, MM::bgCss($st['itemBg' . $k] ?? null));
        if ($v = MM::shadowCss($st['itemShadow' . $k] ?? null)) $d[] = $v;
        [$b0, $b1, $b2] = MM::borderCss($st['itemBorder' . $k] ?? null);
        $bp[0][] = [$sel, array_merge($d, $b0)];
        if ($b1) $bp[1][] = [$sel, $b1];
        if ($b2) $bp[2][] = [$sel, $b2];
    }
    NW::boxRule($bp, $I, 'border-radius:%s', $st, 'itemRadius');
    NW::boxRule($bp, $I, 'padding:%s', $st, 'itemPadding');
    $scopedCss = NW::emitResponsive($bp);
@endphp
@if ($note !== '')
<div class="pb-tf-note" data-pb-tf-note>{{ $note }}</div>
@else
<style>{!! $scopedCss !!}</style>
<div class="pb-tf" id="{{ $uid }}" role="group" aria-label="فیلتر {{ $taxLabel }}" data-pb-tf data-grid="{{ $gridId }}" data-key="{{ TF::key($gridId) }}"
     data-tax="{{ $tax }}" data-multi="{{ $multi ? '1' : '0' }}" data-op="{{ $op }}">
    @if ($first)
        <button type="button" class="pb-tf__item pb-tf__item--all" data-term="" aria-pressed="{{ $selected ? 'false' : 'true' }}">{{ $firstTitle }}</button>
    @endif
    @foreach ($terms as $t)
        <button type="button" class="pb-tf__item" data-term="{{ $t['slug'] }}" data-depth="{{ $t['depth'] }}" aria-pressed="{{ in_array($t['slug'], $selected, true) ? 'true' : 'false' }}">{{ $t['name'] }}</button>
    @endforeach
</div>
@endif
{!! TF::assets() !!}
