{{--
    انتخاب «زبان فهرست» بالای فهرست‌های ادمین (فارسی | انگلیسی | همه).

    جفت `AdminListLocale::run()` در کنترلر: فهرست پیش‌فرض فقط زبان پیش‌فرض را نشان
    می‌دهد و نسخه‌های دیگر در ستون‌های زبان (`translation::list-cells`) همان ردیف
    می‌آیند — هر محتوا یک ردیف (مثل Polylang/Botble). سایت تک‌زبانه/ماژول خاموش ⇒ هیچ.

    زبان پیش‌فرض بدون پارامتر لینک می‌شود (آدرس تمیز، همان حالت پیش‌فرض)؛ `page` حذف
    می‌شود چون صفحه‌ی ۵ یک زبان، در زبان دیگر شاید وجود نداشته باشد.
--}}
@php
    use Modules\Translation\Support\AdminListLocale;
    use Modules\Translation\Support\Locales;
@endphp
@if(AdminListLocale::enabled())
    @php
        $trxListSelected = AdminListLocale::selected();
        $trxListDefault  = Locales::defaultCode();
        // مثل `fullUrlWithQuery()` ولی بدون «?» آویزان وقتی پارامتری نمی‌ماند (لینک زبان پیش‌فرض)
        $trxListUrl = function (?string $value) {
            $query = array_filter(
                array_merge(request()->query(), [AdminListLocale::PARAM => $value, 'page' => null]),
                fn ($v) => $v !== null && $v !== ''
            );

            return request()->url() . ($query !== [] ? '?' . \Illuminate\Support\Arr::query($query) : '');
        };
        $trxListTab = fn (bool $active) => $active
            ? 'bg-blue-600 text-white'
            : 'text-gray-600 hover:bg-gray-100';
    @endphp
    <div class="inline-flex items-center gap-0.5 rounded-lg border border-gray-200 bg-white p-0.5 text-xs"
         aria-label="زبان فهرست">
        @foreach(Locales::all() as $trxListLang)
            <a href="{{ $trxListUrl($trxListLang->code === $trxListDefault ? null : $trxListLang->code) }}"
               class="px-3 py-1.5 rounded-md font-medium transition {{ $trxListTab($trxListSelected === $trxListLang->code) }}"
               @if($trxListSelected === $trxListLang->code) aria-current="true" @endif>
                {{ $trxListLang->flag }} {{ $trxListLang->name }}
            </a>
        @endforeach
        <a href="{{ $trxListUrl(AdminListLocale::ALL) }}"
           class="px-3 py-1.5 rounded-md font-medium transition {{ $trxListTab($trxListSelected === null) }}"
           @if($trxListSelected === null) aria-current="true" @endif>
            همه‌ی زبان‌ها
        </a>
    </div>
@endif
