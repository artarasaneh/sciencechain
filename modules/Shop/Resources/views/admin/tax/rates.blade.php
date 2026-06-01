@extends('admin.layouts.app')

@section('title', 'نرخ‌های مالیاتی')
@section('page-title', 'نرخ‌های مالیاتی: ' . $taxClass->name)

@section('content')

@if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 mb-4 text-sm">{{ session('success') }}</div>
@endif

<div class="grid grid-cols-2 gap-6">
    {{-- لیست نرخ‌ها --}}
    <div>
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-sm font-semibold text-gray-700">نرخ‌های تعریف‌شده</h2>
            <a href="{{ route('admin.shop.tax.index') }}" class="text-xs text-gray-500 hover:underline">بازگشت</a>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <table class="min-w-full divide-y divide-gray-100 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-right font-medium text-gray-600">نام</th>
                        <th class="px-4 py-3 text-right font-medium text-gray-600">نرخ %</th>
                        <th class="px-4 py-3 text-right font-medium text-gray-600">استان</th>
                        <th class="px-4 py-3 text-right font-medium text-gray-600">اولویت</th>
                        <th class="px-4 py-3 text-right font-medium text-gray-600">وضعیت</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($taxClass->rates as $rate)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 font-medium text-gray-800">{{ $rate->name }}</td>
                        <td class="px-4 py-3 font-mono text-blue-700">{{ $rate->rate }}%</td>
                        <td class="px-4 py-3 text-gray-500 text-xs">{{ $rate->province ?: 'همه' }}</td>
                        <td class="px-4 py-3 text-gray-500">{{ $rate->priority }}</td>
                        <td class="px-4 py-3">
                            <span class="text-xs px-2 py-0.5 rounded-full {{ $rate->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                                {{ $rate->is_active ? 'فعال' : 'غیرفعال' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-left">
                            <form method="POST" action="{{ route('admin.shop.tax.rates.destroy', [$taxClass, $rate]) }}"
                                  onsubmit="return confirm('حذف شود؟')">
                                @csrf @method('DELETE')
                                <button class="text-xs text-red-500 hover:underline">حذف</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-400">هیچ نرخی ثبت نشده.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- فرم افزودن نرخ --}}
    <div>
        <h2 class="text-sm font-semibold text-gray-700 mb-3">افزودن نرخ مالیاتی</h2>
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <form method="POST" action="{{ route('admin.shop.tax.rates.store', $taxClass) }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">نام <span class="text-red-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"
                           placeholder="مثلاً: ارزش افزوده ۹٪">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">نرخ (%) <span class="text-red-500">*</span></label>
                        <input type="number" name="rate" value="{{ old('rate', 9) }}" min="0" max="100" step="0.01" required
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">اولویت</label>
                        <input type="number" name="priority" value="{{ old('priority', 1) }}" min="1" max="99"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">استان (خالی = همه)</label>
                    <input type="text" name="province" value="{{ old('province') }}"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
                <div class="flex gap-4 pt-1">
                    <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                        <input type="checkbox" name="is_compound" value="1" {{ old('is_compound') ? 'checked' : '' }} class="rounded text-blue-600">
                        مالیات مرکب
                    </label>
                    <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" checked class="rounded text-blue-600">
                        فعال
                    </label>
                </div>
                <button type="submit"
                        class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg transition">
                    افزودن نرخ
                </button>
            </form>
        </div>
    </div>
</div>

@endsection
