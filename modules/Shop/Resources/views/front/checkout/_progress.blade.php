@php
    $steps = [
        1 => 'آدرس تحویل',
        2 => 'روش ارسال',
        3 => 'کد تخفیف',
        4 => 'مرور و پرداخت',
    ];
    // سبد مجازی (دوره، فایل) از آدرس و ارسال رد می‌شود (۲۰۲۶-۱۲-۰۸): فقط دو گام آخر، با شماره‌ی ۱ و ۲
    if (! ($needsShipping ?? true)) {
        unset($steps[1], $steps[2]);
    }
@endphp

<div class="d-flex align-items-center justify-content-center flex-wrap mb-4" style="gap:.25rem">
    @foreach($steps as $num => $label)
        <div class="d-flex align-items-center">
            <div class="d-flex flex-column align-items-center" style="min-width:84px">
                <div class="d-flex align-items-center justify-content-center rounded-circle fw-bold"
                     style="width:34px;height:34px;font-size:.85rem;
                     {{ $num < $step
                        ? 'background:#e52727;color:#fff;'
                        : ($num === $step ? 'background:#333;color:#fff;' : 'background:#f0f0f0;color:#999;') }}">
                    @if($num < $step)
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                    @else
                        {{ $loop->iteration }}
                    @endif
                </div>
                <span class="mt-1 text-center" style="font-size:.75rem;{{ $num === $step ? 'color:#333;font-weight:600;' : 'color:#999;' }}">
                    {{ $label }}
                </span>
            </div>
            @if(! $loop->last)
                <div style="width:40px;height:2px;margin:0 4px 20px;{{ $num < $step ? 'background:#e52727;' : 'background:#eee;' }}"></div>
            @endif
        </div>
    @endforeach
</div>
