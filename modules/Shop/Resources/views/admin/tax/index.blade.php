@extends('admin.layouts.app')

@section('title', 'کلاس‌های مالیاتی')
@section('page-title', 'مدیریت مالیات')

@section('content')

@if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 mb-4 text-sm">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="bg-red-50 border border-red-200 text-red-800 rounded-lg px-4 py-3 mb-4 text-sm">{{ session('error') }}</div>
@endif

<div class="grid grid-cols-2 gap-6">
    {{-- لیست کلاس‌های مالیاتی --}}
    <div>
        <h2 class="text-sm font-semibold text-gray-700 mb-3">کلاس‌های مالیاتی</h2>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <table class="min-w-full divide-y divide-gray-100 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-right font-medium text-gray-600">نام</th>
                        <th class="px-4 py-3 text-right font-medium text-gray-600">نرخ‌ها</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($classes as $class)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 font-medium text-gray-800">
                            {{ $class->name }}
                            @if($class->description)
                                <span class="text-xs text-gray-400 block">{{ $class->description }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.shop.tax.rates', $class) }}"
                               class="text-xs bg-blue-100 text-blue-700 px-2 py-0.5 rounded-full hover:bg-blue-200">
                                {{ $class->rates_count }} نرخ
                            </a>
                        </td>
                        <td class="px-4 py-3 text-left">
                            <form method="POST" action="{{ route('admin.shop.tax.classes.destroy', $class) }}"
                                  onsubmit="return confirm('حذف شود؟')">
                                @csrf @method('DELETE')
                                <button class="text-xs text-red-500 hover:underline">حذف</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="3" class="px-4 py-8 text-center text-gray-400">هیچ کلاسی ثبت نشده.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- فرم ایجاد کلاس جدید --}}
    <div>
        <h2 class="text-sm font-semibold text-gray-700 mb-3">افزودن کلاس مالیاتی</h2>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <form method="POST" action="{{ route('admin.shop.tax.classes.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">نام کلاس <span class="text-red-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"
                           placeholder="مثلاً: ارزش افزوده استاندارد">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">توضیحات</label>
                    <input type="text" name="description" value="{{ old('description') }}"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
                <button type="submit"
                        class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg transition">
                    ذخیره کلاس
                </button>
            </form>
        </div>
    </div>
</div>

@endsection
