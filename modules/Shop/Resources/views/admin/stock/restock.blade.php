@extends('admin.layouts.app')

@section('title', 'ورود موجودی')
@section('page-title', 'ورود موجودی (خرید)')

@section('content')

<div class="max-w-lg">
    @if(session('error'))
        <div class="bg-red-50 border border-red-200 text-red-800 rounded-lg px-4 py-3 mb-4 text-sm">{{ session('error') }}</div>
    @endif

    <form method="POST" action="{{ route('admin.shop.stock.restock.post') }}" class="space-y-5">
        @csrf

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">محصول <span class="text-red-500">*</span></label>
                <select name="product_id" required
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    <option value="">انتخاب محصول...</option>
                    @foreach($products as $p)
                        <option value="{{ $p->id }}" {{ old('product_id') == $p->id ? 'selected' : '' }}>
                            {{ $p->title }} @if($p->sku)({{ $p->sku }})@endif
                        </option>
                    @endforeach
                </select>
                @error('product_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">انبار <span class="text-red-500">*</span></label>
                <select name="warehouse_id" required
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    @foreach($warehouses as $wh)
                        <option value="{{ $wh->id }}" {{ old('warehouse_id') == $wh->id ? 'selected' : '' }}>
                            {{ $wh->name }} @if($wh->is_default)(پیش‌فرض)@endif
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">تعداد <span class="text-red-500">*</span></label>
                    <input type="number" name="quantity" value="{{ old('quantity', 1) }}" min="1" required
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    @error('quantity') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">بهای واحد (تومان)</label>
                    <input type="number" name="unit_cost" value="{{ old('unit_cost', 0) }}" min="0"
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">یادداشت</label>
                <textarea name="note" rows="2"
                          class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"
                          placeholder="مثلاً: خرید از تأمین‌کننده X">{{ old('note') }}</textarea>
            </div>
        </div>

        <div class="flex gap-3">
            <button type="submit"
                    class="bg-green-600 hover:bg-green-700 text-white text-sm px-6 py-2 rounded-lg transition">
                ثبت ورود موجودی
            </button>
            <a href="{{ route('admin.shop.stock.movements') }}"
               class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm px-6 py-2 rounded-lg transition">انصراف</a>
        </div>
    </form>
</div>

@endsection
