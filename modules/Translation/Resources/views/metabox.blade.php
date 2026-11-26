{{--
    «جعبه‌ی زبان‌ها» — داخل فرم ویرایش هر محتوا (نوشته/برگه/محصول/دسته/…).
    ورودی‌ها: $model (رکورد محتوا یا null در فرم ساخت)، $type (کلید نوع در
    Modules\Translation\Support\Translatable::TYPES).

    ⚠️ این پارشال داخل <form> اصلی رندر می‌شود و HTML تودرتو کردن <form> را نمی‌دهد
    (همان دام «deletePostForm» در فرم نوشته)؛ پس دکمه‌ها با یک فرم موقت در سطح <body>
    ارسال می‌شوند، نه با <form> تودرتو.
--}}
@php
    use Modules\Translation\Support\Locales;
    use Modules\Translation\Support\Translatable;
    use Modules\Translation\Support\TranslationLinks;

    $trxLanguages = Locales::all();
    $trxType = $type ?? null;
    $trxModel = $model ?? null;
    $trxCurrent = $trxModel ? TranslationLinks::localeOf($trxModel) : Locales::defaultCode();
    $trxFamily = $trxModel ? TranslationLinks::family($trxModel) : [];
@endphp

@if($trxLanguages->count() > 1 && $trxType !== null)
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
    <h3 class="text-sm font-semibold text-gray-700 mb-3">زبان‌ها و ترجمه‌ها</h3>

    @if($trxModel === null)
        <p class="text-xs text-gray-500">ابتدا این محتوا را ذخیره کنید؛ بعد می‌توانید نسخه‌ی زبان‌های دیگرش را بسازید.</p>
    @else
        <div class="space-y-2">
            @foreach($trxLanguages as $trxLang)
                @php
                    $trxRow = $trxFamily[$trxLang->code] ?? null;
                    $trxIsSelf = $trxLang->code === $trxCurrent;
                    $trxEditUrl = $trxRow && ! $trxIsSelf ? Translatable::adminUrlOf($trxRow) : null;
                    $trxViewUrl = $trxRow ? Translatable::urlOf($trxRow, $trxLang) : null;
                @endphp
                <div class="flex items-center justify-between gap-3 text-sm">
                    <span class="flex items-center gap-2 min-w-0">
                        <span>{{ $trxLang->flag }}</span>
                        <span class="truncate" title="{{ $trxLang->name }}">{{ $trxLang->name }}</span>
                        @if($trxIsSelf)
                            <span class="text-xs text-blue-700 bg-blue-50 rounded px-2 py-0.5 shrink-0">زبان همین محتوا</span>
                        @endif
                    </span>

                    <span class="flex items-center gap-3 shrink-0">
                        @if($trxIsSelf)
                            @if($trxViewUrl)
                                <a href="{{ $trxViewUrl }}" target="_blank" rel="noopener"
                                   class="text-xs text-gray-500 hover:underline" dir="ltr"
                                   title="{{ $trxViewUrl }}">{{ \Illuminate\Support\Str::limit(parse_url($trxViewUrl, PHP_URL_PATH) ?: '/', 34) }}</a>
                            @endif
                        @elseif($trxRow !== null)
                            @if($trxEditUrl)
                                <a href="{{ $trxEditUrl }}" class="text-xs text-blue-600 hover:underline" title="ویرایش نسخه‌ی {{ $trxLang->name }}">ویرایش</a>
                            @endif
                            <button type="button" class="text-xs text-red-600 hover:underline"
                                    title="جدا کردن نسخه‌ی {{ $trxLang->name }} از این گروه ترجمه (محتوا پاک نمی‌شود)"
                                    onclick="if (confirm('این نسخه از گروه ترجمه جدا شود؟ محتوایش پاک نمی‌شود.')) artaTranslationPost('{{ route('admin.translations.detach', [$trxType, $trxRow->getKey()]) }}', 'DELETE')">جدا کردن</button>
                        @else
                            <button type="button" class="text-xs text-blue-600 hover:underline"
                                    title="ساخت نسخه‌ی {{ $trxLang->name }} (کپی پیش‌نویس برای ترجمه)"
                                    onclick="artaTranslationPost('{{ route('admin.translations.store', [$trxType, $trxModel->getKey(), $trxLang->code]) }}')">افزودن ترجمه</button>
                        @endif
                    </span>
                </div>
            @endforeach
        </div>

        <p class="text-xs text-gray-400 mt-3 leading-6">
            «افزودن ترجمه» یک کپی کامل (شامل چیدمان آرت‌منتور و تنظیمات سئو) به‌صورت <b>پیش‌نویس</b> می‌سازد؛
            متن‌ها و نامک را در همان زبان بنویسید و منتشرش کنید. نامک هر زبان مستقل است.
        </p>
    @endif
</div>

@once
@push('scripts')
<script>
    /**
     * ارسال یک درخواست POST/DELETE با فرمی موقت در سطح body — چون این جعبه داخل فرم
     * اصلیِ محتوا رندر می‌شود و <form> تودرتو در HTML معتبر نیست.
     */
    function artaTranslationPost(url, method) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = url;
        form.style.display = 'none';

        const token = document.createElement('input');
        token.type = 'hidden';
        token.name = '_token';
        token.value = document.querySelector('meta[name="csrf-token"]')?.content
            || document.querySelector('input[name="_token"]')?.value || '';
        form.appendChild(token);

        if (method) {
            const spoof = document.createElement('input');
            spoof.type = 'hidden';
            spoof.name = '_method';
            spoof.value = method;
            form.appendChild(spoof);
        }

        document.body.appendChild(form);
        form.submit();
    }
</script>
@endpush
@endonce
@endif
