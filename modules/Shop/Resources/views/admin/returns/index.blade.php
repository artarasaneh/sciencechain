@extends('admin.layouts.app')
@section('title', 'درخواست‌های مرجوعی')
@section('page-title', 'مدیریت مرجوعی‌ها')

@section('content')

<div class="flex items-center gap-2 mb-4">
    @foreach(['' => 'همه', 'pending' => 'در انتظار', 'approved' => 'تأیید', 'rejected' => 'رد', 'received' => 'دریافت‌شده', 'refunded' => 'استرداد'] as $s => $label)
    <a href="{{ route('admin.shop.returns.index', $s ? ['status' => $s] : []) }}"
       class="text-xs px-3 py-1.5 rounded-full {{ request('status', '') === $s ? 'bg-blue-600 text-white' : 'bg-white border border-gray-200 text-gray-600 hover:bg-gray-50' }}">
        {{ $label }}
    </a>
    @endforeach
</div>

@if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 mb-4 text-sm">{{ session('success') }}</div>
@endif

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <table class="min-w-full divide-y divide-gray-100 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-3 text-right font-medium text-gray-600">شماره / کاربر</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">سفارش</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">دلیل</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">وضعیت</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">تاریخ</th>
                <th class="px-4 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            @forelse($returns as $r)
            @php $color = \Modules\Shop\Models\ReturnRequest::statusColor($r->status) @endphp
            <tr class="hover:bg-gray-50">
                <td class="px-4 py-3">
                    <p class="font-mono text-xs font-semibold text-gray-800">{{ $r->return_number }}</p>
                    <p class="text-xs text-gray-400">{{ $r->user?->name }}</p>
                </td>
                <td class="px-4 py-3 text-gray-600 text-xs font-mono">{{ $r->order?->order_number }}</td>
                <td class="px-4 py-3 text-gray-600 text-xs">{{ \Modules\Shop\Models\ReturnRequest::reasonLabel($r->reason) }}</td>
                <td class="px-4 py-3">
                    <span class="text-xs px-2 py-0.5 rounded-full bg-{{ $color }}-100 text-{{ $color }}-700">
                        {{ \Modules\Shop\Models\ReturnRequest::statusLabel($r->status) }}
                    </span>
                </td>
                <td class="px-4 py-3 text-gray-400 text-xs">{{ $r->created_at->diffForHumans() }}</td>
                <td class="px-4 py-3">
                    <a href="{{ route('admin.shop.returns.show', $r) }}" class="text-xs text-blue-600 hover:underline">بررسی</a>
                </td>
            </tr>
            @empty
            <tr><td colspan="6" class="px-4 py-10 text-center text-gray-400">درخواستی یافت نشد.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $returns->links() }}</div>
@endsection
