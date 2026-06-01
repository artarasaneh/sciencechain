@extends('admin.layouts.app')

@section('title', 'ویرایش منطقه ارسال')
@section('page-title', 'ویرایش: ' . $zone->name)

@section('content')

<div class="max-w-xl">
    <form method="POST" action="{{ route('admin.shop.shipping.zones.update', $zone) }}" class="space-y-5">
        @csrf @method('PATCH')

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">نام منطقه <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $zone->name) }}" required
                       class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">استان‌ها</label>
                <textarea name="provinces_text" rows="4"
                          class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">{{ old('provinces_text', implode("\n", $zone->provinces ?? [])) }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">شهرها</label>
                <textarea name="cities_text" rows="3"
                          class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">{{ old('cities_text', implode("\n", $zone->cities ?? [])) }}</textarea>
            </div>

            <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" {{ $zone->is_active ? 'checked' : '' }} class="rounded text-blue-600">
                فعال
            </label>
        </div>

        {{-- روش‌های ارسال این منطقه --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-sm font-semibold text-gray-700">روش‌های ارسال این منطقه</h3>
                <a href="{{ route('admin.shop.shipping.methods.create') }}"
                   class="text-xs text-blue-600 hover:underline">+ افزودن روش</a>
            </div>
            @forelse($zone->methods as $method)
                <div class="flex items-center justify-between py-2 border-b border-gray-50 last:border-0">
                    <span class="text-sm text-gray-700">{{ $method->name }}</span>
                    <div class="flex gap-2">
                        <span class="text-xs text-gray-400">{{ number_format($method->cost) }} تومان</span>
                        <a href="{{ route('admin.shop.shipping.methods.edit', $method) }}"
                           class="text-xs text-blue-600 hover:underline">ویرایش</a>
                    </div>
                </div>
            @empty
                <p class="text-xs text-gray-400">هیچ روش ارسالی تعریف نشده است.</p>
            @endforelse
        </div>

        <div class="flex gap-3">
            <button type="submit"
                    class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-6 py-2 rounded-lg transition">ذخیره</button>
            <a href="{{ route('admin.shop.shipping.zones.index') }}"
               class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm px-6 py-2 rounded-lg transition">انصراف</a>
        </div>
    </form>
</div>

@endsection
