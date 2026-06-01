@extends('frontend.layouts.app')
@section('title', 'درخواست‌های مرجوعی')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-8 flex gap-6" dir="rtl">
    @include('shop::front.account._sidebar')

    <main class="flex-1 min-w-0">
        <div class="flex items-center justify-between mb-5">
            <h1 class="text-lg font-bold text-gray-800">مرجوعی‌ها</h1>
        </div>

        @if(session('success'))
            <div class="bg-green-50 border border-green-200 text-green-800 rounded-xl px-4 py-3 text-sm mb-4">{{ session('success') }}</div>
        @endif

        @if($returns->isEmpty())
            <div class="bg-white rounded-2xl border border-gray-100 p-12 text-center text-gray-400 text-sm">
                هیچ درخواست مرجوعی‌ای ثبت نشده است.
            </div>
        @else
        <div class="space-y-3">
            @foreach($returns as $r)
            @php $color = \Modules\Shop\Models\ReturnRequest::statusColor($r->status) @endphp
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-5">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="font-mono text-sm font-semibold text-gray-800">{{ $r->return_number }}</p>
                        <p class="text-xs text-gray-400 mt-0.5">سفارش {{ $r->order?->order_number }}</p>
                        <p class="text-xs text-gray-500 mt-1">{{ \Modules\Shop\Models\ReturnRequest::reasonLabel($r->reason) }}</p>
                    </div>
                    <div class="text-left">
                        <span class="text-xs px-2.5 py-1 rounded-full bg-{{ $color }}-100 text-{{ $color }}-700">
                            {{ \Modules\Shop\Models\ReturnRequest::statusLabel($r->status) }}
                        </span>
                        <p class="text-xs text-gray-400 mt-1">{{ $r->created_at->diffForHumans() }}</p>
                        <a href="{{ route('shop.account.returns.show', $r) }}"
                           class="block text-xs text-indigo-600 hover:underline mt-1">جزئیات</a>
                    </div>
                </div>
                @if($r->admin_note)
                    <div class="mt-3 text-xs bg-gray-50 rounded-lg p-2 text-gray-600">
                        <span class="font-medium">یادداشت ادمین: </span>{{ $r->admin_note }}
                    </div>
                @endif
            </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $returns->links() }}</div>
        @endif
    </main>
</div>
@endsection
