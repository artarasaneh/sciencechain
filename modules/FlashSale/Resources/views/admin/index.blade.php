@extends('admin.layouts.app')
@section('title', 'مدیریت حراج ویژه')

@section('content')
<div class="p-6 space-y-5">

    {{-- هدر --}}
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">حراج ویژه (Flash Sale)</h1>
        <div class="flex gap-3">
            @if(\Modules\FlashSale\Models\FlashSale::isModuleInstalled())
                <form method="POST" action="{{ route('admin.flash-sale.uninstall') }}">
                    @csrf
                    <button type="submit" onclick="return confirm('ماژول غیرفعال شود؟')"
                        class="px-4 py-2 bg-red-100 text-red-700 rounded-lg text-sm border border-red-200 hover:bg-red-200 transition">
                        غیرفعال‌سازی ماژول
                    </button>
                </form>
                <a href="{{ route('admin.flash-sale.create') }}"
                   class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700 transition">
                    + حراج جدید
                </a>
            @else
                <form method="POST" action="{{ route('admin.flash-sale.install') }}">
                    @csrf
                    <button type="submit"
                        class="px-4 py-2 bg-green-600 text-white rounded-lg text-sm hover:bg-green-700 transition">
                        نصب و فعال‌سازی ماژول
                    </button>
                </form>
            @endif
        </div>
    </div>

    @if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 text-sm">
        {{ session('success') }}
    </div>
    @endif

    @if(!\Modules\FlashSale\Models\FlashSale::isModuleInstalled())
    <div class="bg-yellow-50 border border-yellow-200 text-yellow-800 rounded-lg px-4 py-4 text-sm">
        <strong>ماژول نصب نشده است.</strong> برای نمایش بخش حراج در صفحه اصلی، ابتدا ماژول را نصب کنید.
    </div>
    @endif

    {{-- جدول حراج‌ها --}}
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        @if($sales->isEmpty())
        <div class="p-12 text-center text-gray-400">
            <svg class="w-12 h-12 mx-auto mb-3 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                    d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z"/>
            </svg>
            <p>هیچ حراجی ثبت نشده است.</p>
        </div>
        @else
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                <tr>
                    <th class="px-4 py-3 text-right">عنوان</th>
                    <th class="px-4 py-3 text-right">شروع</th>
                    <th class="px-4 py-3 text-right">پایان</th>
                    <th class="px-4 py-3 text-right">محصولات</th>
                    <th class="px-4 py-3 text-right">وضعیت</th>
                    <th class="px-4 py-3 text-right">عملیات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($sales as $sale)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-medium text-gray-900">{{ $sale->title }}</td>
                    <td class="px-4 py-3 text-gray-600 text-xs">{{ $sale->starts_at->format('Y/m/d H:i') }}</td>
                    <td class="px-4 py-3 text-gray-600 text-xs">{{ $sale->ends_at->format('Y/m/d H:i') }}</td>
                    <td class="px-4 py-3 text-gray-600">{{ $sale->items()->count() }} محصول</td>
                    <td class="px-4 py-3">
                        @if($sale->isRunning())
                            <span class="px-2 py-1 bg-green-100 text-green-700 rounded-full text-xs">در حال اجرا</span>
                        @elseif($sale->ends_at->isPast())
                            <span class="px-2 py-1 bg-gray-100 text-gray-500 rounded-full text-xs">پایان یافته</span>
                        @elseif(!$sale->is_active)
                            <span class="px-2 py-1 bg-red-100 text-red-600 rounded-full text-xs">غیرفعال</span>
                        @else
                            <span class="px-2 py-1 bg-blue-100 text-blue-700 rounded-full text-xs">برنامه‌ریزی شده</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 flex items-center gap-2">
                        <a href="{{ route('admin.flash-sale.edit', $sale) }}"
                           class="text-indigo-600 hover:underline text-xs">ویرایش</a>
                        <form method="POST" action="{{ route('admin.flash-sale.destroy', $sale) }}"
                              onsubmit="return confirm('این حراج حذف شود؟')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-red-500 hover:underline text-xs">حذف</button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
    </div>
</div>
@endsection
