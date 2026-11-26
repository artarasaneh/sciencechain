{{--
    کارت «زبان این …» — برای رکوردهایی که ترجمه نمی‌شوند و فقط به یک زبان تعلق می‌گیرند
    (منو، ابزارک). ورودی‌ها: $model، $type، و $label (مثل «منو»).

    پیش‌فرض «همه‌ی زبان‌ها» است: رکورد بدون زبان در هر زبانی دیده می‌شود، پس افزودن زبان دوم
    به سایت، منو/ابزارک فعلی را از صفحه‌های آن زبان حذف نمی‌کند.
--}}
@php
    use Modules\Translation\Support\Locales;
    use Modules\Translation\Support\TranslationLinks;

    $lbxLanguages = Locales::all();
    $lbxType = $type ?? null;
    $lbxModel = $model ?? null;
    $lbxLabel = $label ?? 'مورد';
    $lbxCurrent = ($lbxModel && TranslationLinks::linkOf($lbxModel)) ? TranslationLinks::localeOf($lbxModel) : '';
@endphp

@if($lbxLanguages->count() > 1 && $lbxType !== null && $lbxModel !== null)
@include('translation::_post-helper')
<div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
    <h3 class="text-sm font-semibold text-gray-700 mb-3">زبان این {{ $lbxLabel }}</h3>

    <div class="flex items-center justify-between gap-3">
        <label for="lbx-{{ $lbxModel->getKey() }}" class="text-sm text-gray-600 shrink-0">نمایش در</label>
        <span class="flex items-center gap-2">
            <select id="lbx-{{ $lbxModel->getKey() }}"
                    class="border border-gray-200 rounded-lg pr-3 pl-9 py-2 text-sm bg-[left_0.5rem_center] focus:outline-none focus:ring-2 focus:ring-blue-500 w-56">
                <option value="" @selected($lbxCurrent === '')>همه‌ی زبان‌ها</option>
                @foreach($lbxLanguages as $lbxLang)
                    <option value="{{ $lbxLang->code }}" @selected($lbxCurrent === $lbxLang->code)>فقط {{ $lbxLang->name }}</option>
                @endforeach
            </select>
            <button type="button"
                    class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg whitespace-nowrap"
                    title="ذخیره‌ی زبان این {{ $lbxLabel }}"
                    onclick="artaTranslationPost('{{ route('admin.translations.language', [$lbxType, $lbxModel->getKey()]) }}', null, { locale: document.getElementById('lbx-{{ $lbxModel->getKey() }}').value })">ذخیره</button>
        </span>
    </div>

    <p class="text-xs text-gray-400 mt-3 leading-6">
        «همه‌ی زبان‌ها» یعنی این {{ $lbxLabel }} در صفحه‌های هر زبانی دیده می‌شود. برای داشتن
        {{ $lbxLabel }}ِ جدا در هر زبان، یک نسخه‌ی تازه بسازید و زبانش را روی همان زبان بگذارید؛
        آن‌وقت نسخه‌ی مخصوص هر زبان جای نسخه‌ی عمومی را می‌گیرد.
        @if($lbxLabel === 'منو')
            <br>توجه: پیوندهای یک منو آدرس ثابت ذخیره می‌شوند، پس منوی «همه‌ی زبان‌ها» در صفحه‌های
            زبان دیگر هم به همان صفحه‌های زبان پیش‌فرض می‌رود — برای پیوندهای درستِ هر زبان،
            منوی مخصوص همان زبان بسازید.
        @endif
    </p>
</div>
@endif
