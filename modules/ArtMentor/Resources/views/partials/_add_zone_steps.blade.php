{{-- مرحله‌ی ۲ و ۳ ناحیه‌ی «افزودن کانتینر»: نوع چیدمان (فلکس/شبکه‌ای) ← ۱۸ ساختار، ۶ در هر ردیف.
     پیش‌تر سه نسخه‌ی یکسان در index.blade.php بود (برگه‌ی خالی، پایین صفحه، «افزودن قبل»)؛ حالا
     هر پنج ناحیه (همان سه در کانواس قدیمی + دو ناحیه‌ی شناور کانواس نسخه‌ی ۲) همین partial را
     می‌گیرند و فقط نام state/متدها فرق دارد. منطق (dropZone*/beforeCanvas* در pagebuilder.js)
     دست‌نخورده است.
     ورودی‌ها (عبارت JS):
       $step  — مرحله‌ی فعلی، مثل 'dropZoneStep' یا 'beforeCanvas.step'
       $back  — فراخوانی بازگشت، مثل 'dropZoneBack()'
       $close — فراخوانی بستن، مثل 'dropZoneReset()'
       $next  — نام متد انتخاب نوع چیدمان (با آرگومان 'flex'|'grid')
       $flex  — نام متد انتخاب ساختار فلکس (با presetId)
       $grid  — نام متد انتخاب ساختار شبکه‌ای (با preset) --}}
<div class="pb-dropzone-state-layout" x-show="{{ $step }} === 'layout-type'" x-cloak>
    <div class="pb-chooser-header">
        <button class="pb-chooser-back" @click.stop="{{ $back }}" title="{{ __('builder.back') }}" aria-label="{{ __('builder.back') }}">
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </button>
        <div class="pb-chooser-title">از کدام چیدمان می‌خواهید استفاده کنید؟</div>
        <button class="pb-chooser-close" @click.stop="{{ $close }}" title="{{ __('builder.close') }}" aria-label="{{ __('builder.close') }}">
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        </button>
    </div>
    <div class="pb-layout-type-options">
        <button type="button" class="pb-layout-type-option" data-layout-type="flex" @click.stop="{{ $next }}('flex')">
            <svg width="48" height="32" viewBox="0 0 48 32" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <rect x="2" y="4" width="16" height="24" rx="2" fill="#D5DADE"></rect>
                <rect x="22" y="4" width="24" height="24" rx="2" fill="#D5DADE"></rect>
            </svg>
            <span>فلکس باکس</span>
        </button>
        <button type="button" class="pb-layout-type-option" data-layout-type="grid" @click.stop="{{ $next }}('grid')">
            <svg width="48" height="32" viewBox="0 0 48 32" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <rect x="2" y="2" width="20" height="13" rx="1.5" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="2,2"></rect>
                <rect x="26" y="2" width="20" height="13" rx="1.5" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="2,2"></rect>
                <rect x="2" y="17" width="20" height="13" rx="1.5" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="2,2"></rect>
                <rect x="26" y="17" width="20" height="13" rx="1.5" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="2,2"></rect>
            </svg>
            <span>شبکه‌ای</span>
        </button>
    </div>
</div>

<div class="pb-dropzone-state-presets" x-show="{{ $step }} === 'flex-presets' || {{ $step }} === 'grid-presets'" x-cloak>
    <div class="pb-chooser-header">
        <button class="pb-chooser-back" @click.stop="{{ $back }}" title="{{ __('builder.back') }}" aria-label="{{ __('builder.back') }}">
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </button>
        <div class="pb-chooser-title">{{ __('builder.choose_structure') }}</div>
        <button class="pb-chooser-close" @click.stop="{{ $close }}" title="{{ __('builder.close') }}" aria-label="{{ __('builder.close') }}">
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        </button>
    </div>
    <div class="pb-chooser-grid">
        <template x-if="{{ $step }} === 'flex-presets'">
            <template x-for="presetId in FLEX_PRESETS" :key="presetId">
                <button class="pb-chooser-preset"
                        :data-preset-id="presetId"
                        @click.stop="{{ $flex }}(presetId)"
                        x-html="presetThumbnailSvg(presetId)"
                        :title="presetId"
                        :aria-label="presetId"></button>
            </template>
        </template>
        <template x-if="{{ $step }} === 'grid-presets'">
            <template x-for="preset in GRID_PRESETS" :key="preset.id">
                <button class="pb-chooser-preset"
                        :data-preset-id="preset.id"
                        @click.stop="{{ $grid }}(preset)"
                        x-html="gridPresetThumbnailSvg(preset)"
                        :title="preset.label"
                        :aria-label="preset.label"></button>
            </template>
        </template>
    </div>
</div>
