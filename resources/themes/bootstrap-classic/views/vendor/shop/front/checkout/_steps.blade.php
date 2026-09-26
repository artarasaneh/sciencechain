@php
    $bsCheckoutSteps = [
        1 => 'آدرس تحویل',
        2 => 'روش ارسال',
        3 => 'کد تخفیف',
        4 => 'مرور و پرداخت',
    ];
@endphp
<div class="d-flex justify-content-center mb-5">
    <div class="d-flex align-items-center">
        @foreach($bsCheckoutSteps as $num => $label)
            <div class="d-flex align-items-center">
                <div class="d-flex flex-column align-items-center" style="width:100px;">
                    <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold
                                {{ $num <= $bsCurrentStep ? 'bg-primary text-white' : 'bg-light text-muted border' }}"
                         style="width:36px;height:36px;">
                        {{ $num }}
                    </div>
                    <div class="small mt-1 text-center {{ $num <= $bsCurrentStep ? 'fw-bold' : 'text-muted' }}">{{ $label }}</div>
                </div>
                @if($num < 4)
                    <div class="flex-grow-1" style="height:2px;width:40px;background:{{ $num < $bsCurrentStep ? 'var(--bs-primary)' : '#dee2e6' }};margin:0 -4px 20px;"></div>
                @endif
            </div>
        @endforeach
    </div>
</div>
