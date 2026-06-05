@extends('admin.layouts.app')
@section('title', 'ویرایش حراج: ' . $sale->title)

@section('content')
<div class="p-6 space-y-6">

    {{-- هدر --}}
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.flash-sale.index') }}" class="text-gray-400 hover:text-gray-600">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <h1 class="text-xl font-bold text-gray-900">ویرایش: {{ $sale->title }}</h1>
        @if($sale->isRunning())
            <span class="px-2 py-1 bg-green-100 text-green-700 rounded-full text-xs">در حال اجرا</span>
        @endif
    </div>

    @if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 text-sm">
        {{ session('success') }}
    </div>
    @endif
    @if($errors->any())
    <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg px-4 py-3 text-sm space-y-1">
        @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {{-- ستون چپ: اطلاعات حراج --}}
        <div class="space-y-5">
            <form method="POST" action="{{ route('admin.flash-sale.update', $sale) }}"
                  enctype="multipart/form-data"
                  class="bg-white rounded-xl shadow-sm p-6 space-y-4">
                @csrf @method('PUT')

                <h2 class="font-semibold text-gray-800 text-sm border-b pb-2">اطلاعات حراج</h2>

                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">عنوان *</label>
                    <input type="text" name="title" value="{{ old('title', $sale->title) }}" required
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">زیرعنوان</label>
                    <input type="text" name="subtitle" value="{{ old('subtitle', $sale->subtitle) }}"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">شروع *</label>
                        <input type="datetime-local" name="starts_at" required
                            value="{{ old('starts_at', $sale->starts_at->format('Y-m-d\TH:i')) }}"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">پایان *</label>
                        <input type="datetime-local" name="ends_at" required
                            value="{{ old('ends_at', $sale->ends_at->format('Y-m-d\TH:i')) }}"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">تصویر پس‌زمینه</label>
                    @if($sale->background_image)
                    <div class="mb-2">
                        <img src="{{ $sale->background_url }}" alt="" class="h-16 rounded object-cover">
                        <p class="text-xs text-gray-400 mt-1">تصویر فعلی — آپلود جدید جایگزین می‌کند</p>
                    </div>
                    @endif
                    <input type="file" name="background_image" accept="image/*"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>

                <div class="flex items-center gap-2">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" id="is_active" value="1"
                        {{ $sale->is_active ? 'checked' : '' }}
                        class="rounded border-gray-300 text-indigo-600">
                    <label for="is_active" class="text-sm text-gray-700">فعال</label>
                </div>

                <button type="submit"
                    class="w-full px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700 transition">
                    ذخیره تغییرات
                </button>
            </form>
        </div>

        {{-- ستون راست: مدیریت محصولات --}}
        <div class="space-y-5">
            {{-- افزودن محصول --}}
            <div class="bg-white rounded-xl shadow-sm p-6 space-y-4">
                <h2 class="font-semibold text-gray-800 text-sm border-b pb-2">افزودن محصول به حراج</h2>
                <form method="POST" action="{{ route('admin.flash-sale.add-product', $sale) }}"
                      class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">انتخاب محصول</label>
                        <select name="product_id" required
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                            <option value="">— انتخاب کنید —</option>
                            @foreach($products as $p)
                            <option value="{{ $p->id }}">{{ $p->title }} ({{ number_format($p->price) }} ت)</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">قیمت حراج (تومان) *</label>
                        <input type="number" name="sale_price" min="1" required
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                            placeholder="مثال: 450000">
                    </div>
                    <button type="submit"
                        class="w-full px-4 py-2 bg-emerald-600 text-white rounded-lg text-sm hover:bg-emerald-700 transition">
                        + افزودن
                    </button>
                </form>
            </div>

            {{-- لیست محصولات فعلی --}}
            <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b">
                    <h2 class="font-semibold text-gray-800 text-sm">محصولات این حراج ({{ $sale->items->count() }})</h2>
                </div>
                @if($sale->items->isEmpty())
                <div class="p-8 text-center text-gray-400 text-sm">هیچ محصولی اضافه نشده.</div>
                @else
                <ul class="divide-y divide-gray-100">
                    @foreach($sale->items as $item)
                    <li class="flex items-center gap-3 px-4 py-3">
                        @if($item->product && $item->product->mainImage)
                        <img src="{{ asset('storage/' . $item->product->mainImage->image_path) }}"
                             class="w-10 h-10 rounded object-cover flex-shrink-0" alt="">
                        @else
                        <div class="w-10 h-10 rounded bg-gray-100 flex-shrink-0"></div>
                        @endif
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-800 truncate">
                                {{ $item->product?->title ?? 'محصول حذف‌شده' }}
                            </p>
                            <p class="text-xs text-gray-500">
                                قیمت اصلی: {{ number_format($item->product?->price ?? 0) }} ت
                                ← حراج: <span class="text-red-600 font-semibold">{{ number_format($item->sale_price) }} ت</span>
                                @if($item->discount_percent > 0)
                                <span class="text-green-600">({{ $item->discount_percent }}٪ تخفیف)</span>
                                @endif
                            </p>
                        </div>
                        <form method="POST"
                              action="{{ route('admin.flash-sale.remove-product', [$sale, $item]) }}"
                              onsubmit="return confirm('حذف شود؟')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-red-400 hover:text-red-600 text-xs">حذف</button>
                        </form>
                    </li>
                    @endforeach
                </ul>
                @endif
            </div>
        </div>

    </div>
</div>
@endsection
