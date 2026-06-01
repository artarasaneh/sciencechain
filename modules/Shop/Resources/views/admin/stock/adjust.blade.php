@extends('admin.layouts.app')

@section('title', 'تعدیل موجودی')
@section('page-title', 'تعدیل دستی موجودی')

@section('content')

<div class="max-w-lg">
    @if(session('error'))
        <div class="bg-red-50 border border-red-200 text-red-800 rounded-lg px-4 py-3 mb-4 text-sm">{{ session('error') }}</div>
    @endif

    <form method="POST" action="{{ route('admin.shop.stock.adjust.post') }}" class="space-y-5">
        @csrf

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">محصول <span class="text-red-500">*</span></label>
                <select name="product_id" required
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    <option value="">انتخاب محصول...</option>
                    @foreach($products as $p)
                        <option value="{{ $p->id }}" {{ old('product_id') == $p->id ? 'selected' : '' }}>
                            {{ $p->title }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">انبار <span class="text-red-500">*</span></label>
                <select name="warehouse_id" required
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    @foreach($warehouses as $wh)
                        <option value="{{ $wh->id }}">{{ $wh->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">موجودی جدید <span class="text-red-500">*</span></label>
                <input type="number" name="new_quantity" value="{{ old('new_quantity', 0) }}" min="0" required
                       class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                <p class="text-xs text-gray-400 mt-1">مقدار جدید موجودی را وارد کنید (نه تفاوت)</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">دلیل تعدیل</label>
                <textarea name="note" rows="2"
                          class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"
                          placeholder="مثلاً: شمارش فیزیکی انبار">{{ old('note') }}</textarea>
            </div>
        </div>

        <div class="flex gap-3">
            <button type="submit"
                    class="bg-yellow-500 hover:bg-yellow-600 text-white text-sm px-6 py-2 rounded-lg transition">
                ثبت تعدیل
            </button>
            <a href="{{ route('admin.shop.stock.movements') }}"
               class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm px-6 py-2 rounded-lg transition">انصراف</a>
        </div>
    </form>
</div>

@endsection
