@extends('admin.layouts.app')
@section('title', 'برندها')
@section('page-title', 'مدیریت برندها')

@section('content')

<div class="flex items-center justify-between mb-4">
    <p class="text-sm text-gray-500">برند محصولات (نام، لوگو، توضیح) — در تب «برند» و زیرعنوان کارت‌های فروشگاه نمایش داده می‌شود.</p>
    <a href="{{ route('admin.shop.brands.create') }}" class="text-sm bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">+ برند جدید</a>
</div>

@if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 mb-4 text-sm">{{ session('success') }}</div>
@endif

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <table class="min-w-full divide-y divide-gray-100 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-4 py-3 text-right font-medium text-gray-600">لوگو</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">نام</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">محصولات</th>
                <th class="px-4 py-3 text-right font-medium text-gray-600">وضعیت</th>
                <th class="px-4 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            @forelse($brands as $brand)
            <tr class="hover:bg-gray-50">
                <td class="px-4 py-3">@if($brand->logo_url)<img src="{{ $brand->logo_url }}" alt="" class="h-9 w-auto rounded">@else<span class="text-gray-300">—</span>@endif</td>
                <td class="px-4 py-3"><p class="font-medium text-gray-800">{{ $brand->name }}</p><p class="text-xs text-gray-400 font-mono">{{ $brand->slug }}</p></td>
                <td class="px-4 py-3 text-gray-600">{{ $brand->products_count }}</td>
                <td class="px-4 py-3"><span class="text-xs px-2 py-0.5 rounded-full {{ $brand->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">{{ $brand->is_active ? 'فعال' : 'غیرفعال' }}</span></td>
                <td class="px-4 py-3">
                    <div class="flex gap-1.5">
                        <a href="{{ route('admin.shop.brands.edit', $brand) }}" class="text-xs bg-blue-100 text-blue-700 hover:bg-blue-200 px-2 py-1 rounded-lg">ویرایش</a>
                        <form method="POST" action="{{ route('admin.shop.brands.destroy', $brand) }}" onsubmit="return confirm('حذف شود؟ محصولات این برند بدون برند می‌شوند.')">
                            @csrf @method('DELETE')
                            <button class="text-xs text-gray-400 hover:text-red-500 px-1">✕</button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="5" class="px-4 py-10 text-center text-gray-400">هنوز برندی ثبت نشده است.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $brands->links() }}</div>
@endsection
