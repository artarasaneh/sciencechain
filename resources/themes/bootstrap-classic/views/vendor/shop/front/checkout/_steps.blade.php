@php
    $bsCheckoutSteps = [
        1 => 'آدرس تحویل',
        2 => 'روش ارسال',
        3 => 'کد تخفیف',
        4 => 'مرور و پرداخت',
    ];
    // سبد مجازی (دوره، فایل) از آدرس و ارسال رد می‌شود (۲۰۲۶-۱۲-۰۸): فقط دو گام آخر، با شماره‌ی ۱ و ۲
    if (! ($needsShipping ?? true)) {
        unset($bsCheckoutSteps[1], $bsCheckoutSteps[2]);
    }
    // «مراحل تسویه‌حساب»: disabled / horizontal / vertical (هر دو طرح در DOM؛ فقط انتخاب‌شده دیده می‌شود تا پیش‌نمایش زنده ممکن باشد)
    $bsStepsMode = \App\Models\Setting::get('bootstrap_theme_shop_archive_checkout_steps', 'horizontal');
    $bsStepsMode = in_array($bsStepsMode, ['disabled', 'horizontal', 'vertical'], true) ? $bsStepsMode : 'horizontal';
@endphp
<div id="bsCheckoutSteps">
<ol data-bs-steps="vertical" class="list-unstyled mb-4" @if($bsStepsMode !== 'vertical') style="display:none" @endif>
    @foreach($bsCheckoutSteps as $num => $label)
        <li class="d-flex align-items-center gap-2 mb-2 {{ $num <= $bsCurrentStep ? 'fw-bold' : 'text-muted' }}">
            <span class="rounded-circle d-inline-flex align-items-center justify-content-center {{ $num <= $bsCurrentStep ? 'bg-primary text-white' : 'bg-light border' }}" style="width:28px;height:28px;">{{ $loop->iteration }}</span>{{ $label }}
        </li>
    @endforeach
</ol>
<div data-bs-steps="horizontal" class="d-flex justify-content-center mb-5" @if($bsStepsMode !== 'horizontal') style="display:none !important" @endif>
    <div class="d-flex align-items-center">
        @foreach($bsCheckoutSteps as $num => $label)
            <div class="d-flex align-items-center">
                <div class="d-flex flex-column align-items-center" style="width:100px;">
                    <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold
                                {{ $num <= $bsCurrentStep ? 'bg-primary text-white' : 'bg-light text-muted border' }}"
                         style="width:36px;height:36px;">
                        {{ $loop->iteration }}
                    </div>
                    <div class="small mt-1 text-center {{ $num <= $bsCurrentStep ? 'fw-bold' : 'text-muted' }}">{{ $label }}</div>
                </div>
                @if(! $loop->last)
                    <div class="flex-grow-1" style="height:2px;width:40px;background:{{ $num < $bsCurrentStep ? 'var(--bs-primary)' : '#dee2e6' }};margin:0 -4px 20px;"></div>
                @endif
            </div>
        @endforeach
    </div>
</div>
</div>
