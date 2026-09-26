@extends('admin.layouts.app')

@section('title', 'مشترکین خبرنامه')
@section('page-title', 'مشترکین خبرنامه')

@section('content')

@if(session('success'))
    <div class="mb-4 flex items-center gap-2 bg-green-50 border border-green-200 text-green-700 rounded-xl px-4 py-3 text-sm">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        {{ session('success') }}
    </div>
@endif

<div class="mb-5 text-sm text-gray-500">
    مجموع {{ $subscribers->total() }} ایمیل — از فرم عضویت در خبرنامه (پایین فوتر سایت) جمع‌آوری شده‌اند.
</div>

<div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-gray-500 text-xs">
            <tr>
                <th class="px-5 py-3 text-right font-medium">ایمیل</th>
                <th class="px-5 py-3 text-right font-medium">آدرس IP</th>
                <th class="px-5 py-3 text-right font-medium">تاریخ عضویت</th>
                <th class="px-5 py-3 text-right font-medium"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($subscribers as $subscriber)
                <tr>
                    <td class="px-5 py-3 font-medium text-gray-800">{{ $subscriber->email }}</td>
                    <td class="px-5 py-3 text-gray-400">{{ $subscriber->ip_address ?? '—' }}</td>
                    <td class="px-5 py-3 text-gray-400">{{ $subscriber->created_at->format('Y/m/d H:i') }}</td>
                    <td class="px-5 py-3 text-left">
                        <form action="{{ route('admin.newsletter.destroy', $subscriber) }}" method="POST"
                              onsubmit="return confirm('این ایمیل حذف شود؟')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-xs px-3 py-1 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 transition">
                                حذف
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="px-5 py-8 text-center text-gray-400">هنوز هیچ ایمیلی ثبت نشده است.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $subscribers->links() }}
</div>

@endsection
