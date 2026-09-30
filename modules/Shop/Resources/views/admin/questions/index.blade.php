@extends('admin.layouts.app')
@section('title', 'پرسش و پاسخ محصولات')
@section('page-title', 'مدیریت پرسش و پاسخ')

@section('content')

<div class="flex items-center gap-2 mb-4">
    @foreach(['' => 'همه', 'pending' => 'در انتظار', 'approved' => 'تأیید‌شده', 'rejected' => 'رد‌شده'] as $s => $label)
    <a href="{{ route('admin.shop.questions.index', $s ? ['status' => $s] : []) }}"
       class="text-xs px-3 py-1.5 rounded-full {{ request('status', '') === $s ? 'bg-blue-600 text-white' : 'bg-white border border-gray-200 text-gray-600 hover:bg-gray-50' }}">
        {{ $label }}
    </a>
    @endforeach
</div>

@if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 mb-4 text-sm">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="bg-red-50 border border-red-200 text-red-800 rounded-lg px-4 py-3 mb-4 text-sm">{{ $errors->first() }}</div>
@endif

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <table class="min-w-full divide-y divide-gray-100 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-3 text-right font-medium text-gray-600">محصول / پرسنده</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">پرسش و پاسخ</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">وضعیت</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">تاریخ</th>
                <th class="px-4 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            @forelse($questions as $q)
            <tr class="hover:bg-gray-50 align-top">
                <td class="px-4 py-3">
                    <p class="font-medium text-gray-800 text-xs">{{ $q->product?->title }}</p>
                    <p class="text-xs text-gray-400">{{ $q->name }}{{ $q->user_id ? ' (کاربر)' : ' (مهمان)' }}</p>
                </td>
                <td class="px-4 py-3 text-gray-600 text-xs" style="min-width:320px">
                    <p class="font-medium text-gray-800 mb-2">{{ $q->question }}</p>
                    <form method="POST" action="{{ route('admin.shop.questions.answer', $q) }}" class="flex flex-col gap-1">
                        @csrf
                        <textarea name="answer" rows="2" required maxlength="2000" placeholder="پاسخ شما…"
                                  class="border border-gray-200 rounded-lg px-2 py-1 text-xs w-full">{{ $q->answer }}</textarea>
                        <button class="self-start text-xs bg-blue-100 text-blue-700 hover:bg-blue-200 px-2 py-1 rounded-lg">
                            {{ $q->answer ? 'ویرایش پاسخ' : 'ثبت پاسخ و تأیید' }}
                        </button>
                    </form>
                </td>
                <td class="px-4 py-3">
                    <span class="text-xs px-2 py-0.5 rounded-full
                        {{ $q->status === 'approved' ? 'bg-green-100 text-green-700' : ($q->status === 'pending' ? 'bg-yellow-100 text-yellow-700' : 'bg-red-100 text-red-700') }}">
                        {{ $q->status === 'approved' ? 'تأیید' : ($q->status === 'pending' ? 'در انتظار' : 'رد') }}
                    </span>
                </td>
                <td class="px-4 py-3 text-gray-400 text-xs">{{ $q->created_at->diffForHumans() }}</td>
                <td class="px-4 py-3">
                    <div class="flex gap-1.5">
                        @if($q->status !== 'approved')
                        <form method="POST" action="{{ route('admin.shop.questions.approve', $q) }}">
                            @csrf
                            <button class="text-xs bg-green-100 text-green-700 hover:bg-green-200 px-2 py-1 rounded-lg">تأیید</button>
                        </form>
                        @endif
                        @if($q->status !== 'rejected')
                        <form method="POST" action="{{ route('admin.shop.questions.reject', $q) }}">
                            @csrf
                            <button class="text-xs bg-red-100 text-red-600 hover:bg-red-200 px-2 py-1 rounded-lg">رد</button>
                        </form>
                        @endif
                        <form method="POST" action="{{ route('admin.shop.questions.destroy', $q) }}" onsubmit="return confirm('حذف شود؟')">
                            @csrf @method('DELETE')
                            <button class="text-xs text-gray-400 hover:text-red-500 px-1">✕</button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="5" class="px-4 py-10 text-center text-gray-400">پرسشی یافت نشد.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $questions->links() }}</div>
@endsection
