@extends('admin.layouts.app')

@section('title', 'انتقال موجودی')
@section('page-title', 'انتقال موجودی بین انبارها')

@section('content')

<div class="max-w-lg">
    @if(session('error'))
        <div class="bg-red-50 border border-red-200 text-red-800 rounded-lg px-4 py-3 mb-4 text-sm">{{ session('error') }}</div>
    @endif

    <form method="POST" action="{{ route('admin.shop.stock.transfer.post') }}" class="space-y-5">
        @csrf

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">محصول <span class="text-red-500">*</span></label>
                <select name="product_id" required
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    <option value="">انتخاب محصول...</option>
                    @foreach($products as $p)
                        <option value="{{ $p->id }}">{{ $p->title }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">از انبار <span class="text-red-500">*</span></label>
                    <select name="from_warehouse_id" required
                            class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        @foreach($warehouses as $wh)
                            <option value="{{ $wh->id }}">{{ $wh->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">به انبار <span class="text-red-500">*</span></label>
                    <select name="to_warehouse_id" required
                            class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                        @foreach($warehouses as $wh)
                            <option value="{{ $wh->id }}">{{ $wh->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">تعداد <span class="text-red-500">*</span></label>
                <input type="number" name="quantity" value="{{ old('quantity', 1) }}" min="1" required
                       class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">یادداشت</label>
                <textarea name="note" rows="2"
                          class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"></textarea>
            </div>
        </div>

        <div class="flex gap-3">
            <button type="submit"
                    class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm px-6 py-2 rounded-lg transition">
                ثبت انتقال
            </button>
            <a href="{{ route('admin.shop.stock.movements') }}"
               class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm px-6 py-2 rounded-lg transition">انصراف</a>
        </div>
    </form>
</div>

@endsection
