{{--
    ویجت «منوی ناوبری» ‹ «حالت موبایل» (کشویی زیر سربرگ | کشوی کناری) — ۲۰۲۶-۱۱-۰۸ (قانون ۴.۷، ۲.۱).
    رندر: widgets/nav-menu-drawer.blade.php. داده‌ی قدیمی بدون mobileMode ⇒ همان «کشویی» قبلی.
--}}
<div style="border-top:1px solid #f1f5f9;padding-top:8px;margin-top:8px">
    @include('artmentor::partials.widget-settings._fx_row', ['type' => 'select', 'path' => 'content.mobileMode', 'label' => 'حالت منوی موبایل', 'options' => ['dropdown' => 'کشویی زیر سربرگ', 'drawer' => 'کشوی کناری'], 'width' => '150px'])
    <template x-if="selected.content.mobileMode === 'drawer'">
        <div>
            @include('artmentor::partials.widget-settings._fx_row', ['type' => 'select', 'path' => 'content.drawerSide', 'label' => 'سمت کشو', 'options' => ['right' => 'راست', 'left' => 'چپ']])
            <div class="pb-field"><div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                <label class="pb-label" style="margin:0">نشان لوگو</label>
                <span style="display:flex;gap:6px;align-items:center">
                    <img :src="selected.content.drawerLogo" x-show="selected.content.drawerLogo" style="width:28px;height:28px;object-fit:contain;border:1px solid #e5e7eb;border-radius:4px">
                    <button type="button" @click="openMediaPicker(selected,'drawerLogo','image')" style="background:#f0f4ff;border:1px solid #c7d2fe;border-radius:6px;padding:4px 8px;color:#1967d2;cursor:pointer;font-size:12px"><i class="fa-solid fa-photo-film"></i></button>
                    <button type="button" x-show="selected.content.drawerLogo" @click="selected.content.drawerLogo=''" style="background:#fef2f2;border:1px solid #fecaca;border-radius:6px;padding:4px 8px;color:#dc2626;cursor:pointer;font-size:12px">✕</button>
                </span>
            </div></div>
            <div class="pb-field"><div class="pb-row" style="justify-content:space-between;align-items:center;gap:8px">
                <label class="pb-label" style="margin:0">نوشته‌ی لوگو</label>
                <span style="display:flex;gap:6px;align-items:center">
                    <img :src="selected.content.drawerLogo2" x-show="selected.content.drawerLogo2" style="width:60px;height:20px;object-fit:contain;border:1px solid #e5e7eb;border-radius:4px;background:#1e293b">
                    <button type="button" @click="openMediaPicker(selected,'drawerLogo2','image')" style="background:#f0f4ff;border:1px solid #c7d2fe;border-radius:6px;padding:4px 8px;color:#1967d2;cursor:pointer;font-size:12px"><i class="fa-solid fa-photo-film"></i></button>
                    <button type="button" x-show="selected.content.drawerLogo2" @click="selected.content.drawerLogo2=''" style="background:#fef2f2;border:1px solid #fecaca;border-radius:6px;padding:4px 8px;color:#dc2626;cursor:pointer;font-size:12px">✕</button>
                </span>
            </div></div>
            @include('artmentor::partials.widget-settings._fx_row', ['type' => 'text', 'path' => 'content.drawerLogoLink', 'label' => 'لینک لوگو'])
            @include('artmentor::partials.widget-settings._fx_row', ['type' => 'text', 'path' => 'content.drawerCtaText', 'label' => 'متن دکمه‌ی پایین'])
            @include('artmentor::partials.widget-settings._fx_row', ['type' => 'text', 'path' => 'content.drawerCtaUrl', 'label' => 'لینک دکمه‌ی پایین'])
            @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.drawerBg', 'label' => 'پس‌زمینه‌ی کشو'])
            @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.drawerAccent', 'label' => 'رنگ تأکید'])
            @include('artmentor::partials.widget-settings._color_field', ['path' => 'content.drawerLinkColor', 'label' => 'رنگ لینک‌ها'])
        </div>
    </template>
</div>
