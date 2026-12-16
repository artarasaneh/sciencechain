{{--
    ویجت «جستجو» (search-bar؛ ارتقای «نوار جستجو» به Search المنتور پرو با نتایج زنده) — پنل تنظیمات (قانون ۴.۷، ۲.۱؛
    ۲۰۲۶-۱۲-۰۹). $tab: content | style. برچسب‌ها از سه فیلم پنل فارسی المنتور کاربر:
      محتوا: «فیلد جستجو» (ورودی: نگهدارنده، آیکون، تکمیل خودکار؛ پاک کردن: آیکون؛ ثبت: ارسال با، متن، آیکون)، «نتایج»
      (نتایج زنده + الگو، حداقل حروف جستجو، ستون‌ها، آیتم‌ها، ارتفاع مساوی، نشانگر بارگذاری، پیام نبود نتیجه + تگ HTML)،
      «کوئری» (منبع، مشمول/محروم کردن، تاریخ، مرتب سازی بر اساس، ترتیب، شناسه کوئری)، «تنظیمات اضافی» (صفحه‌گذاری).
      استایل: «فیلد جستجو»، «پاک کردن»، «دکمه ثبت»، «نتایج» و بعد چهار آکاردئون مشترک (RULES.md ۳.۵؛ «رنگ لینک‌ها» نه).
    ترجمه‌های ماشینی/انگلیسی پنل کاربر به فارسی روان: «ماشه» ⇒ «ارسال با»، «تایپ کردن» ⇒ «نوع»، Placeholder Color ⇒
    «رنگ نگهدارنده»، Gap between input and button ⇒ «فاصله ورودی و دکمه»، Distance from search field ⇒ «فاصله از فیلد
    جستجو»، Dropdown Width ⇒ «عرض کشو». افزوده‌ی آگاهانه: «عرض ویجت» (المنتور در تب پیشرفته دارد، ویرایشگر ما ندارد؛
    همان «عرض» نوار جستجوی قدیمی).
    رندر: views/widgets/search-bar.blade.php — پیش‌فرض‌ها: js/widgets/search-bar.js — منطق: Support\SearchWidget.
--}}
@php
    use Modules\ArtMentor\Support\SearchWidget as SWS;
    use Modules\ArtMentor\Support\MegaMenuWidget as MMW;
    $fx = 'artmentor::partials.widget-settings.';
    $w = '150px'; // دراپ‌داون‌های هم‌ردیف هم‌عرض (قانون ۲.۱)
    $hint = 'margin:6px 0 0;font-size:11px;color:#94a3b8;line-height:1.7';
    $sub = 'margin:12px 0 6px;font-size:12px;font-weight:600;color:#374151';
    $lb = SWS::labels();
    $ss = 'content.swStyle.';
    $rf = fn (string $k) => "getResponsiveField(selected, '{$k}')";
    $rs = fn (string $k, string $expr) => "setResponsiveField(selected, '{$k}', {$expr})";
    // عدد ریسپانسیو تک‌خطی (ستون‌ها، آیتم‌ها)
    $rNum = function (string $path, string $label, int $min, int $max, string $ph) use ($fx, $rf, $rs) {
        return '<div class="pb-field"><div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px"><div style="display:flex;align-items:center;gap:4px">'
            . '<label class="pb-label" style="margin:0">' . e($label) . '</label>' . view($fx . '_bp_switch')->render() . '</div>'
            . '<input type="number" class="pb-input" style="width:80px;flex:none" min="' . $min . '" max="' . $max . '" step="1" placeholder="' . e($ph) . '"'
            . ' :value="' . $rf($path) . " ?? ''\" @input=\"" . $rs($path, "\$event.target.value === '' ? '' : Math.max({$min}, Math.min({$max}, +\$event.target.value))") . '"></div></div>';
    };
    $iconPick = function (string $path, string $label) {
        return '<div class="pb-field"><div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">'
            . '<label class="pb-label" style="margin:0">' . e($label) . '</label><span style="display:flex;align-items:center;gap:4px">'
            . '<button type="button" class="pb-nested-icon-btn" title="انتخاب آیکون" @click="openIconPicker(cls => { selected.' . $path . ' = cls; isDirty = true })">'
            . '<i :class="selected.' . $path . " || 'ti ti-photo-plus'\" aria-hidden=\"true\"></i></button>"
            . '<template x-if="selected.' . $path . '"><button type="button" class="pb-nested-item__btn" title="بدون آیکون" @click="selected.' . $path . " = ''; isDirty = true\"><i class=\"ti ti-x\" aria-hidden=\"true\"></i></button></template>"
            . '</span></div></div>';
    };
    $stateTabs = function (string $key, string $second, string $secondLabel) {
        return '<div class="pb-state-tabs" style="margin-top:8px">'
            . '<button type="button" :class="{active: (stateTab.' . $key . "||'normal')==='normal'}\" @click=\"stateTab.{$key}='normal'\">نرمال</button>"
            . '<button type="button" :class="{active: stateTab.' . $key . "==='{$second}'}\" @click=\"stateTab.{$key}='{$second}'\">{$secondLabel}</button></div>";
    };
@endphp
<template x-if="selected.type === 'widget' && selected.widget === 'search-bar'">
@if ($tab === 'content')
    <div>
        {{-- ══ فیلد جستجو ══ --}}
        @include($fx . '_product_acc', ['key' => 'swField', 'title' => 'فیلد جستجو'])
        <template x-if="activeSidebarSections.swField">
            <div class="pb-accordion-body">
                <p style="{{ $sub }};margin-top:0">ورودی</p>
                @include($fx . '_fx_row', ['type' => 'text', 'path' => 'content.placeholder', 'label' => 'نگهدارنده', 'width' => '170px', 'placeholder' => 'برای جستجو تایپ کنید...'])
                {!! $iconPick('content.inputIcon', 'آیکون') !!}
                @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.autocomplete', 'label' => 'تکمیل خودکار'])
                <p style="{{ $hint }};margin-top:0">پیشنهادهای ذخیره‌شده‌ی مرورگر زیر فیلد (با نتایج زنده بهتر است خاموش بماند).</p>
                <p style="{{ $sub }}">پاک کردن</p>
                {!! $iconPick('content.clearIcon', 'آیکون') !!}
                <p style="{{ $sub }}">ثبت</p>
                @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.trigger', 'label' => 'ارسال با', 'width' => $w, 'options' => $lb['trigger']])
                <template x-if="selected.content.trigger !== 'enter'">
                    <div>
                        @include($fx . '_fx_row', ['type' => 'text', 'path' => 'content.buttonText', 'label' => 'متن', 'width' => $w, 'placeholder' => 'جستجو'])
                        {!! $iconPick('content.buttonIcon', 'آیکون') !!}
                    </div>
                </template>
                <template x-if="selected.content.trigger === 'enter'">
                    <p style="{{ $hint }}">بدون دکمه؛ با زدن Enter داخل فیلد، صفحه‌ی نتایج باز می‌شود.</p>
                </template>
            </div>
        </template>

        {{-- ══ نتایج ══ --}}
        @include($fx . '_product_acc', ['key' => 'swResults', 'title' => 'نتایج'])
        <template x-if="activeSidebarSections.swResults">
            <div class="pb-accordion-body" x-init="swFetchTemplates(selected)">
                @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.liveResults', 'label' => 'نتایج زنده'])
                <template x-if="!selected.content.liveResults">
                    <p style="{{ $hint }};margin-top:0">روشن کنید تا هنگام تایپ، نتایج زیر فیلد نمایش داده شوند.</p>
                </template>
                <template x-if="selected.content.liveResults">
                    <div>
                        <div class="pb-field">
                            <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                                <label class="pb-label" style="margin:0">الگو</label>
                                <select class="pb-input" style="width:{{ $w }};flex:none"
                                        @change="selected.content.templatePageId = $event.target.value ? +$event.target.value : null; selected.content.templateName = $event.target.selectedOptions[0] ? $event.target.selectedOptions[0].text : ''; isDirty = true">
                                    <option value="" :selected="!selected.content.templatePageId">یک الگو را انتخاب کنید</option>
                                    <template x-for="t in loopTemplateOptions" :key="t.id">
                                        <option :value="t.id" :selected="String(t.id) === String(selected.content.templatePageId)" x-text="t.title"></option>
                                    </template>
                                </select>
                            </div>
                            <div style="display:flex;gap:6px;margin-top:6px">
                                <button type="button" class="pb-btn-secondary" style="flex:1;padding:6px 8px;font-size:12px;border:1px dashed #1967d2;border-radius:6px;background:#f8fafc;color:#1967d2;cursor:pointer" @click="swCreateTemplate(selected)">ایجاد الگو</button>
                                <template x-if="selected.content.templatePageId">
                                    <button type="button" style="flex:1;padding:6px 8px;font-size:12px;border:1px solid #e5e7eb;border-radius:6px;background:#fff;color:#374151;cursor:pointer" @click="openLoopTemplateEditor(selected.content.templatePageId)">ویرایش الگو</button>
                                </template>
                            </div>
                            <p style="{{ $hint }}">همان الگوهای «شبکه حلقه». بدون الگو، هر نتیجه یک ردیف ساده است: عنوان پیوندی + نویسنده و تاریخ.</p>
                        </div>
                        @include($fx . '_fx_row', ['type' => 'number', 'path' => 'content.minChars', 'label' => 'حداقل حروف جستجو', 'min' => 1, 'max' => 20, 'step' => 1, 'width' => '80px', 'placeholder' => '3'])
                        {!! $rNum('content.columns', 'ستون‌ها', 1, 6, '1') !!}
                        {!! $rNum('content.perPage', 'آیتم‌ها', 1, 50, '6') !!}
                        @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.equalHeight', 'label' => 'ارتفاع مساوی'])
                        @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.loader', 'label' => 'نشانگر بارگذاری'])
                        @include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.noResults', 'label' => 'پیام نبود نتیجه'])
                        <p style="{{ $hint }};margin-top:0">این پیام وقتی نمایش داده می‌شود که جستجو نتیجه‌ای نداشته باشد.</p>
                        <template x-if="selected.content.noResults">
                            <div>
                                <div class="pb-field">
                                    <textarea class="pb-input" x-model="selected.content.noResultsMsg" rows="3" style="resize:vertical;min-height:64px;width:100%" placeholder="{{ SWS::NO_RESULTS_MSG }}"></textarea>
                                </div>
                                @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.noResultsTag', 'label' => 'تگ HTML', 'width' => '80px', 'options' => $lb['noResultsTag']])
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </template>

        {{-- ══ کوئری ══ --}}
        @include($fx . '_product_acc', ['key' => 'swQuery', 'title' => 'کوئری'])
        <template x-if="activeSidebarSections.swQuery">
            <div class="pb-accordion-body">
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                        <label class="pb-label" style="margin:0">منبع</label>
                        <select class="pb-input" style="width:{{ $w }};flex:none" @change="swSetSource(selected, $event.target.value)">
                            @foreach ($lb['source'] as $v => $l)
                                <option value="{{ $v }}" :selected="(selected.content.source || 'all') === '{{ $v }}'">{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <p style="{{ $hint }}">«همه» = نوشته‌ها، محصولات، برگه‌ها و پروژه‌ها با هم. صفحه‌ی نتایج بعد از Enter همین منبع و فیلترها را نشان می‌دهد («محصولات» بدون فیلتر ⇒ صفحه‌ی فروشگاه).</p>
                </div>

                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center">
                        <label class="pb-label" style="margin:0">شامل بر اساس</label>
                        <div class="pb-btn-group" style="width:150px">
                            <button type="button" title="محروم کردن" style="min-width:0" :class="{active: selected.content.includeExclude==='exclude'}" @click="selected.content.includeExclude='exclude'"><span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0;display:block">محروم کردن</span></button>
                            <button type="button" title="مشمول" style="min-width:0" :class="{active: (selected.content.includeExclude||'include')==='include'}" @click="selected.content.includeExclude='include'"><span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;min-width:0;display:block">مشمول</span></button>
                        </div>
                    </div>
                </div>

                <template x-if="(selected.content.source || 'all') === 'all'">
                    <p style="{{ $hint }};margin-top:0">دسته‌ها، برچسب‌ها و نویسنده‌ها مال هر منبع جداست؛ برای محدود کردن با آن‌ها یک منبع مشخص انتخاب کنید.</p>
                </template>
                <template x-if="['posts','products','projects'].includes(selected.content.source)">
                    <div>
                        <template x-for="(crit, idx) in selected.content.includeBy" :key="idx">
                            <div class="pb-field" x-data="{ open:false, search:'', options:[] }" @click.outside="open=false" style="padding:10px;border:1px solid #e5e7eb;border-radius:6px;margin-bottom:8px">
                                <div class="pb-row" style="justify-content:space-between;align-items:center">
                                    <select class="pb-input pb-select" style="width:auto" x-model="crit.type" @change="crit.items=[]; options=[]; open=false">
                                        <option value="term">شرط</option>
                                        <option value="author">نویسنده</option>
                                    </select>
                                    <button type="button" @click="selected.content.includeBy.splice(idx,1)" style="background:none;border:none;color:#ef4444;cursor:pointer;font-size:14px;padding:4px" title="حذف معیار">✕</button>
                                </div>
                                <div style="position:relative;margin-top:6px">
                                    <div @click="open=true; if(!options.length) fetch(loopGridCriterionEndpoint(selected.content, crit.type)).then(r=>r.json()).then(d=>options=d)"
                                         style="min-height:30px;border:1px solid #e5e7eb;border-radius:6px;padding:4px 6px;display:flex;flex-wrap:wrap;gap:4px;align-items:center;cursor:pointer">
                                        <template x-for="item in crit.items" :key="item.id">
                                            <span style="display:inline-flex;align-items:center;gap:4px;background:#eef2ff;color:#1967d2;border-radius:4px;padding:2px 6px;font-size:11px">
                                                <span x-text="item.label"></span>
                                                <button type="button" @click.stop="crit.items = crit.items.filter(i => i.id!==item.id)" style="background:none;border:none;color:#1967d2;cursor:pointer;padding:0;font-size:12px;line-height:1">✕</button>
                                            </span>
                                        </template>
                                        <template x-if="!crit.items.length"><span style="font-size:11px;color:#94a3b8">انتخاب کنید...</span></template>
                                    </div>
                                    <div x-show="open" x-cloak @click.stop style="position:absolute;top:34px;right:0;left:0;background:#fff;border:1px solid #e5e7eb;border-radius:6px;box-shadow:0 4px 12px rgba(0,0,0,.08);z-index:20;max-height:220px;overflow:auto">
                                        <input type="text" x-model="search" placeholder="جستجو..." class="pb-input" style="margin:6px;width:calc(100% - 12px)">
                                        <template x-for="opt in options.filter(o => !search || o.label.includes(search))" :key="(opt.type||'')+'-'+opt.id">
                                            <div @click="if(!crit.items.some(i=>i.id===opt.id)) crit.items.push({id:opt.id, label:opt.label}); open=false"
                                                 style="padding:7px 10px;font-size:12px;color:#374151;cursor:pointer;display:flex;justify-content:space-between">
                                                <span x-text="opt.label"></span>
                                                <template x-if="opt.type"><span style="color:#94a3b8;font-size:10px" x-text="opt.type==='category'?'دسته':'برچسب'"></span></template>
                                            </div>
                                        </template>
                                        <template x-if="!options.filter(o => !search || o.label.includes(search)).length"><div style="padding:10px;text-align:center;color:#94a3b8;font-size:11px">موردی یافت نشد</div></template>
                                    </div>
                                </div>
                            </div>
                        </template>
                        <button type="button" @click="selected.content.includeBy.push({type:'term', items:[]})"
                                style="width:100%;padding:8px;background:#f8fafc;border:1px dashed #1967d2;border-radius:6px;color:#1967d2;font-size:12px;cursor:pointer;margin-bottom:8px">
                            + افزودن معیار
                        </button>
                    </div>
                </template>

                {{-- «انتخاب دستی» (فقط «محروم کردن»؛ همان چیپ‌پیکر «انتخاب آیتم‌ها»ی شبکه حلقه) --}}
                <template x-if="selected.content.includeExclude === 'exclude' && (selected.content.source || 'all') !== 'all'">
                    <div class="pb-field" x-data="{ open:false, search:'', options:[] }" @click.outside="open=false">
                        <div class="pb-row" style="justify-content:space-between;align-items:flex-start;gap:8px">
                            <label class="pb-label" style="margin:0;padding-top:6px;flex-shrink:0">انتخاب دستی</label>
                            <div style="flex:1;position:relative;min-width:0">
                                <div @click="open=true; fetch(loopGridSearchEndpoint(selected.content) + '?q=' + encodeURIComponent(search)).then(r=>r.json()).then(d=>options=d)"
                                     style="min-height:30px;border:1px solid #e5e7eb;border-radius:6px;padding:4px 6px;display:flex;flex-wrap:wrap;gap:4px;align-items:center;cursor:pointer">
                                    <template x-for="item in selected.content.excludeItems" :key="item.id">
                                        <span style="display:inline-flex;align-items:center;gap:4px;background:#eef2ff;color:#1967d2;border-radius:4px;padding:2px 6px;font-size:11px">
                                            <span x-text="item.label"></span>
                                            <button type="button" @click.stop="selected.content.excludeItems = selected.content.excludeItems.filter(i => i.id!==item.id)" style="background:none;border:none;color:#1967d2;cursor:pointer;padding:0;font-size:12px;line-height:1">✕</button>
                                        </span>
                                    </template>
                                    <template x-if="!selected.content.excludeItems.length"><span style="font-size:11px;color:#94a3b8">انتخاب کنید...</span></template>
                                </div>
                                <div x-show="open" x-cloak @click.stop style="position:absolute;top:34px;right:0;left:0;background:#fff;border:1px solid #e5e7eb;border-radius:6px;box-shadow:0 4px 12px rgba(0,0,0,.08);z-index:20;max-height:220px;overflow:auto">
                                    <input type="text" x-model="search" @input="fetch(loopGridSearchEndpoint(selected.content) + '?q=' + encodeURIComponent(search)).then(r=>r.json()).then(d=>options=d)" placeholder="جستجو..." class="pb-input" style="margin:6px;width:calc(100% - 12px)">
                                    <template x-for="opt in options" :key="opt.id">
                                        <div @click="if(!selected.content.excludeItems.some(i=>i.id===opt.id)) selected.content.excludeItems.push({id:opt.id, label:opt.label}); open=false"
                                             style="padding:7px 10px;font-size:12px;color:#374151;cursor:pointer"><span x-text="opt.label"></span></div>
                                    </template>
                                    <template x-if="!options.length"><div style="padding:10px;text-align:center;color:#94a3b8;font-size:11px">موردی یافت نشد</div></template>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.dateFilter', 'label' => 'تاریخ', 'width' => $w, 'options' => $lb['date']])
                <template x-if="selected.content.dateFilter === 'custom'">
                    <div>
                        <div class="pb-field"><div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                            <label class="pb-label" style="margin:0">از تاریخ</label>
                            <input type="date" class="pb-input" style="width:{{ $w }};flex:none" x-model="selected.content.dateFrom">
                        </div></div>
                        <div class="pb-field"><div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                            <label class="pb-label" style="margin:0">تا تاریخ</label>
                            <input type="date" class="pb-input" style="width:{{ $w }};flex:none" x-model="selected.content.dateTo">
                        </div></div>
                    </div>
                </template>
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                        <label class="pb-label" style="margin:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis" title="مرتب سازی بر اساس">مرتب سازی بر اساس</label>
                        <select class="pb-input" style="width:{{ $w }};flex:none" @change="selected.content.orderBy = $event.target.value; isDirty = true">
                            <template x-for="o in swOrderOptions(selected)" :key="o.value">
                                <option :value="o.value" :selected="o.value === (selected.content.orderBy || 'date')" x-text="o.label"></option>
                            </template>
                        </select>
                    </div>
                </div>
                @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.order', 'label' => 'ترتیب', 'width' => $w, 'options' => $lb['order']])
                <div class="pb-field">
                    <div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                        <label class="pb-label" style="margin:0">شناسه کوئری</label>
                        <input type="text" class="pb-input" style="width:{{ $w }};flex:none;direction:ltr;text-align:left" x-model="selected.content.queryId" placeholder="my-query">
                    </div>
                    <p style="{{ $hint }}">به کوئری خود یک شناسه سفارشی منحصربفرد بدهید تا بتواند فیلترینگ را در سمت سرور ایجاد کند.</p>
                </div>
            </div>
        </template>

        {{-- ══ تنظیمات اضافی ══ --}}
        @include($fx . '_product_acc', ['key' => 'swExtra', 'title' => 'تنظیمات اضافی'])
        <template x-if="activeSidebarSections.swExtra">
            <div class="pb-accordion-body">
                <p style="{{ $sub }};margin-top:0">صفحه‌گذاری</p>
                @include($fx . '_fx_row', ['type' => 'select', 'path' => 'content.paginationType', 'label' => 'نوع', 'width' => $w, 'options' => $lb['pagination']])
                <template x-if="(selected.content.paginationType || 'none') !== 'none'">
                    <div>
                        @include($fx . '_fx_row', ['type' => 'number', 'path' => 'content.pageLimit', 'label' => 'محدودیت صفحه', 'min' => 1, 'max' => 50, 'step' => 1, 'width' => '80px', 'placeholder' => '5'])
                        <template x-if="['numbers','numbers_prev_next'].includes(selected.content.paginationType)">
                            <div>@include($fx . '_fx_row', ['type' => 'toggle', 'path' => 'content.shorten', 'label' => 'کوتاه شدن'])</div>
                        </template>
                        <template x-if="['prev_next','numbers_prev_next'].includes(selected.content.paginationType)">
                            <div>
                                @include($fx . '_fx_row', ['type' => 'text', 'path' => 'content.prevLabel', 'label' => 'برچسب قبلی', 'width' => $w, 'placeholder' => 'قبلی'])
                                @include($fx . '_fx_row', ['type' => 'text', 'path' => 'content.nextLabel', 'label' => 'برچسب بعدی', 'width' => $w, 'placeholder' => 'بعدی'])
                            </div>
                        </template>
                    </div>
                </template>
                <p style="{{ $hint }}">صفحه‌های نتایج زنده، داخل همان کشوی زیر فیلد (بدون رفتن به صفحه‌ی دیگر).</p>
            </div>
        </template>
    </div>
@else
    <div>
        {{-- ══ فیلد جستجو ══ --}}
        @include($fx . '_product_acc', ['key' => 'swStyleField', 'title' => 'فیلد جستجو'])
        <template x-if="activeSidebarSections.swStyleField">
            <div class="pb-accordion-body">
                @include($fx . '_size_field', ['path' => $ss . 'widgetWidth', 'label' => 'عرض ویجت', 'responsive' => true, 'units' => ['px', '%', 'vw'], 'max' => 1200])
                @include($fx . '_typography_field', ['path' => $ss . 'fieldTypo'])
                @include($fx . '_color_field', ['path' => $ss . 'placeholderColor', 'label' => 'رنگ نگهدارنده'])
                {!! $stateTabs('swField', 'focus', 'کانون') !!}
                @foreach (['normal' => '', 'focus' => 'Focus'] as $state => $sfx)
                    <template x-if="(stateTab.swField || 'normal') === '{{ $state }}'">
                        <div>
                            @include($fx . '_mm_bg', ['p' => $ss . 'fieldBg' . $sfx])
                            @include($fx . '_color_field', ['path' => $ss . 'fieldColor' . $sfx, 'label' => 'رنگ متن'])
                            @include($fx . '_color_field', ['path' => $ss . 'fieldIconColor' . $sfx, 'label' => 'رنگ آیکون'])
                            @include($fx . '_mm_border', ['p' => $ss . 'fieldBorder' . $sfx])
                            @include($fx . '_mm_shadow', ['p' => $ss . 'fieldShadow' . $sfx])
                            @if ($sfx === 'Focus')
                                @include($fx . '_fx_row', ['type' => 'number', 'path' => $ss . 'fieldTransition', 'label' => 'مدت انتقال (ms)', 'min' => 0, 'max' => 5000, 'step' => 50, 'width' => '80px', 'placeholder' => '300'])
                            @endif
                        </div>
                    </template>
                @endforeach
                <div style="border-top:1px solid #f1f5f9;margin-top:6px;padding-top:6px">
                    @include($fx . '_spacing_field', ['path' => $ss . 'fieldRadius', 'label' => 'حاشیه گرد'])
                    @include($fx . '_spacing_field', ['path' => $ss . 'fieldPadding', 'label' => 'فاصله داخلی'])
                    <template x-if="selected.content.trigger !== 'enter'">
                        <div>@include($fx . '_size_field', ['path' => $ss . 'gap', 'label' => 'فاصله ورودی و دکمه', 'responsive' => true, 'units' => ['px', 'em', 'rem']])</div>
                    </template>
                </div>
            </div>
        </template>

        {{-- ══ پاک کردن ══ --}}
        @include($fx . '_product_acc', ['key' => 'swStyleClear', 'title' => 'پاک کردن'])
        <template x-if="activeSidebarSections.swStyleClear">
            <div class="pb-accordion-body">
                @include($fx . '_size_field', ['path' => $ss . 'clearSize', 'label' => 'اندازه آیکون', 'responsive' => true, 'units' => ['px', 'em', 'rem']])
                {!! $stateTabs('swClear', 'hover', 'هاور') !!}
                <template x-if="(stateTab.swClear || 'normal') === 'normal'">
                    <div>@include($fx . '_color_field', ['path' => $ss . 'clearColor', 'label' => 'رنگ آیکون'])</div>
                </template>
                <template x-if="stateTab.swClear === 'hover'">
                    <div>
                        @include($fx . '_color_field', ['path' => $ss . 'clearColorHover', 'label' => 'رنگ آیکون'])
                        @include($fx . '_fx_row', ['type' => 'number', 'path' => $ss . 'clearTransition', 'label' => 'مدت انتقال (ms)', 'min' => 0, 'max' => 5000, 'step' => 50, 'width' => '80px', 'placeholder' => '300'])
                    </div>
                </template>
            </div>
        </template>

        {{-- ══ دکمه ثبت ══ (ارسال با «کلید Enter» ⇒ دکمه‌ای نیست) --}}
        <template x-if="selected.content.trigger !== 'enter'">
            <div>
                @include($fx . '_product_acc', ['key' => 'swStyleButton', 'title' => 'دکمه ثبت'])
                <template x-if="activeSidebarSections.swStyleButton">
                    <div class="pb-accordion-body">
                        @include($fx . '_typography_field', ['path' => $ss . 'btnTypo'])
                        {!! $stateTabs('swBtn', 'hover', 'هاور') !!}
                        @foreach (['normal' => '', 'hover' => 'Hover'] as $state => $sfx)
                            <template x-if="(stateTab.swBtn || 'normal') === '{{ $state }}'">
                                <div>
                                    @include($fx . '_color_field', ['path' => $ss . 'btnColor' . $sfx, 'label' => 'رنگ متن'])
                                    @include($fx . '_mm_bg', ['p' => $ss . 'btnBg' . $sfx])
                                    @include($fx . '_mm_border', ['p' => $ss . 'btnBorder' . $sfx])
                                    @include($fx . '_mm_shadow', ['p' => $ss . 'btnShadow' . $sfx])
                                    @if ($sfx === 'Hover')
                                        @include($fx . '_fx_row', ['type' => 'select', 'path' => $ss . 'btnHoverAnim', 'label' => 'انیمیشن هاور', 'width' => $w, 'options' => MMW::hoverAnimations()])
                                        @include($fx . '_fx_row', ['type' => 'number', 'path' => $ss . 'btnTransition', 'label' => 'مدت انتقال (ms)', 'min' => 0, 'max' => 5000, 'step' => 50, 'width' => '80px', 'placeholder' => '300'])
                                    @endif
                                </div>
                            </template>
                        @endforeach
                        <div style="border-top:1px solid #f1f5f9;margin-top:6px;padding-top:6px">
                            @include($fx . '_spacing_field', ['path' => $ss . 'btnRadius', 'label' => 'حاشیه گرد'])
                            @include($fx . '_spacing_field', ['path' => $ss . 'btnPadding', 'label' => 'فاصله داخلی'])
                        </div>
                    </div>
                </template>
            </div>
        </template>

        {{-- ══ نتایج ══ --}}
        @include($fx . '_product_acc', ['key' => 'swStyleResults', 'title' => 'نتایج'])
        <template x-if="activeSidebarSections.swStyleResults">
            <div class="pb-accordion-body">
                <template x-if="!selected.content.liveResults">
                    <p style="{{ $hint }};margin-top:0">نتایج زنده خاموش است (تب محتوا ‹ نتایج)؛ این تنظیمات بعد از روشن کردنش دیده می‌شوند.</p>
                </template>
                @include($fx . '_mm_bg', ['p' => $ss . 'resBg'])
                @include($fx . '_mm_border', ['p' => $ss . 'resBorder'])
                @include($fx . '_mm_shadow', ['p' => $ss . 'resShadow'])
                @include($fx . '_spacing_field', ['path' => $ss . 'resRadius', 'label' => 'حاشیه گرد'])
                @include($fx . '_spacing_field', ['path' => $ss . 'resPadding', 'label' => 'فاصله داخلی'])
                @include($fx . '_size_field', ['path' => $ss . 'resDistance', 'label' => 'فاصله از فیلد جستجو', 'responsive' => true, 'units' => ['px', 'em', 'rem']])
                @include($fx . '_fx_row', ['type' => 'select', 'path' => $ss . 'dropdownWidth', 'label' => 'عرض کشو', 'width' => $w, 'options' => $lb['dropdownWidth']])
                @include($fx . '_fx_row', ['type' => 'toggle', 'path' => $ss . 'resCustomWidth', 'label' => 'عرض سفارشی'])
                <template x-if="selected.content.swStyle.resCustomWidth">
                    <div>@include($fx . '_size_field', ['path' => $ss . 'resWidth', 'label' => 'عرض', 'responsive' => true, 'units' => ['px', '%', 'vw'], 'max' => 1200])</div>
                </template>
                @include($fx . '_size_field', ['path' => $ss . 'resMaxHeight', 'label' => 'حداکثر ارتفاع', 'responsive' => true, 'units' => ['px', 'vh'], 'max' => 1000])
                @include($fx . '_size_field', ['path' => $ss . 'colGap', 'label' => 'فاصله بین ستون‌ها', 'responsive' => true, 'units' => ['px', 'em', 'rem']])
                @include($fx . '_size_field', ['path' => $ss . 'rowGap', 'label' => 'فاصله بین ردیف‌ها', 'responsive' => true, 'units' => ['px', 'em', 'rem']])
            </div>
        </template>
    </div>
@endif
</template>
