{{--
    «عملیات» لینک — معادل تگ پویای Actions ‹ Off-Canvas / Popup المنتور (۲۰۲۶-۱۲-۰۹، گام ۶). آرت‌منتور تگ پویای لینک
    ندارد؛ این دکمه‌ی ⚡ کنار فیلد لینک ویجت‌ها پنل‌های کناری و پاپ‌آپ‌های همین برگه را با عملیاتشان فهرست می‌کند و
    همان لنگر ساده را در فیلد می‌نویسد (‎#نام‎، ‎#نام:open‎، ‎#نام:close‎، ‎#نام:toggle‎) — پس داده یک آدرس معمولی
    می‌ماند و در منوها هم کار می‌کند. runtime: public/js/artmentor/popup.js ‹ linkAction؛ فهرست/برچسب:
    js/widgets/off-canvas.js ‹ overlaysIn/actionLabel.
      $path — دات‌پث فیلد لینک نسبت به selected (مثلاً 'content.url')
      $part — 'button' (دکمه‌ی ⚡ و منو، کنار فیلد) | 'note' (یک خط زیر فیلد: عملیات انتخاب‌شده به فارسی)
--}}
@if (($part ?? 'button') === 'note')
    <template x-if="linkActionLabel(selected.{{ $path }})">
        <p class="pb-link-action__note"><i class="ti ti-bolt" aria-hidden="true"></i> <span x-text="linkActionLabel(selected.{{ $path }})"></span></p>
    </template>
@else
    <span class="pb-link-action" x-data="{ laOpen: false }" @click.outside="laOpen = false">
        <button type="button" class="pb-link-action__btn" :class="{ 'is-set': !!linkActionLabel(selected.{{ $path }}) }" @click.stop="laOpen = !laOpen"
                title="عملیات: باز/بستن پنل کناری یا پاپ‌آپ"><i class="ti ti-bolt" aria-hidden="true"></i></button>
        <div class="pb-link-action__menu" x-show="laOpen" x-cloak>
            <template x-if="!linkOverlays().length">
                <p class="pb-link-action__empty">هنوز پنل کناری یا پاپ‌آپی در این برگه نیست. اول ویجت «پنل کناری» یا «پاپ‌آپ» را به برگه اضافه کنید.</p>
            </template>
            <template x-for="o in linkOverlays()" :key="o.kind + ':' + o.name">
                <div>
                    <div class="pb-link-action__title"><span x-text="o.label"></span><bdi dir="ltr" x-text="o.name"></bdi></div>
                    <template x-for="a in o.actions" :key="a.suffix">
                        <button type="button" class="pb-link-action__item" :class="{ active: selected.{{ $path }} === '#' + o.name + a.suffix }"
                                :title="a.label + ' ' + o.label + ' ' + o.name"
                                @click="selected.{{ $path }} = '#' + o.name + a.suffix; laOpen = false" x-text="a.label"></button>
                    </template>
                </div>
            </template>
        </div>
    </span>
@endif
