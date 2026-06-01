@php
    $steps = [
        1 => ['label' => 'آدرس', 'icon' => 'M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z M15 11a3 3 0 11-6 0 3 3 0 016 0z'],
        2 => ['label' => 'ارسال',  'icon' => 'M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4'],
        3 => ['label' => 'تخفیف', 'icon' => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z'],
        4 => ['label' => 'پرداخت', 'icon' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z'],
    ];
@endphp

<div class="flex items-center justify-center mb-8">
    @foreach($steps as $num => $info)
        <div class="flex items-center">
            <div class="flex flex-col items-center">
                <div class="w-10 h-10 rounded-full flex items-center justify-center border-2 transition
                    {{ $num < $step ? 'bg-green-500 border-green-500 text-white' :
                       ($num === $step ? 'bg-blue-600 border-blue-600 text-white' : 'bg-white border-gray-200 text-gray-400') }}">
                    @if($num < $step)
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                    @else
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="{{ $info['icon'] }}"/>
                        </svg>
                    @endif
                </div>
                <span class="text-xs mt-1 {{ $num === $step ? 'text-blue-600 font-semibold' : 'text-gray-400' }}">
                    {{ $info['label'] }}
                </span>
            </div>
            @if(! $loop->last)
                <div class="w-16 h-0.5 mb-4 mx-1 {{ $num < $step ? 'bg-green-400' : 'bg-gray-200' }}"></div>
            @endif
        </div>
    @endforeach
</div>
