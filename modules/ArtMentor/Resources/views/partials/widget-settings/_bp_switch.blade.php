{{--
    آیکون ریسپانسیو کنار لیبل (قانون ۲.۱ RULES.md) — همان دراپ‌داون دسکتاپ/تبلت/موبایل فیلدهای اندازه‌ای
    (_typography_field). فقط کنار فیلدی بیاید که واقعاً per-breakpoint ذخیره و رندر می‌شود
    (getResponsiveField/setResponsiveField ⇒ کلیدهای `_tablet`/`_mobile`).
--}}
<div class="pb-bp-dropdown" x-data="{ bpOpen: false }" @click.outside="bpOpen = false">
    <button type="button" class="pb-bp-dropdown-btn" @click.stop="bpOpen = !bpOpen" :title="activeBreakpoint === 'desktop' ? 'دسکتاپ' : activeBreakpoint === 'tablet' ? 'تبلت' : 'موبایل'">
        <i :class="activeBreakpoint === 'desktop' ? 'ti ti-device-desktop' : activeBreakpoint === 'tablet' ? 'ti ti-device-ipad-horizontal' : 'ti ti-device-mobile'" aria-hidden="true"></i>
    </button>
    <div class="pb-bp-dropdown-menu" x-show="bpOpen" x-cloak>
        <button type="button" :class="{active: activeBreakpoint==='desktop'}" @click.stop="activeBreakpoint='desktop'; bpOpen=false" title="دسکتاپ"><i class="ti ti-device-desktop"></i></button>
        <button type="button" :class="{active: activeBreakpoint==='tablet'}" @click.stop="activeBreakpoint='tablet'; bpOpen=false" title="تبلت"><i class="ti ti-device-ipad-horizontal"></i></button>
        <button type="button" :class="{active: activeBreakpoint==='mobile'}" @click.stop="activeBreakpoint='mobile'; bpOpen=false" title="موبایل"><i class="ti ti-device-mobile"></i></button>
    </div>
</div>
