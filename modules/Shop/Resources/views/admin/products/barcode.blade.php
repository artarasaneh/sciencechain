@extends('admin.layouts.app')

@section('title', 'بارکد محصول')
@section('page-title', 'بارکد و QR: ' . $product->title)

@section('content')

<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-8">

        <div class="text-center mb-6">
            <h2 class="font-bold text-gray-800 text-lg">{{ $product->title }}</h2>
            <p class="text-sm text-gray-500 mt-1">کد: <span class="font-mono">{{ $data['code'] }}</span></p>
        </div>

        <div class="grid grid-cols-2 gap-8">
            {{-- بارکد --}}
            <div class="text-center">
                <h3 class="text-sm font-medium text-gray-600 mb-4">بارکد (Code-128)</h3>
                <div class="border border-gray-100 rounded-xl p-4 inline-block bg-white">
                    {!! $data['barcode_svg'] !!}
                </div>
                <div class="mt-3">
                    <a href="{{ route('admin.shop.products.barcode.download', $product) }}"
                       class="text-xs text-blue-600 hover:underline">دانلود SVG</a>
                </div>
            </div>

            {{-- QR Code --}}
            <div class="text-center">
                <h3 class="text-sm font-medium text-gray-600 mb-4">QR Code</h3>
                <div class="border border-gray-100 rounded-xl p-4 inline-block bg-white">
                    {!! $data['qr_svg'] !!}
                </div>
                <div class="mt-3">
                    <a href="{{ route('admin.shop.products.qr.download', $product) }}"
                       class="text-xs text-blue-600 hover:underline">دانلود SVG</a>
                </div>
            </div>
        </div>

        <div class="mt-8 flex justify-center gap-3">
            <button onclick="window.print()"
                    class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm px-5 py-2 rounded-lg transition">
                چاپ
            </button>
            <a href="{{ route('admin.shop.products.edit', $product) }}"
               class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-5 py-2 rounded-lg transition">
                بازگشت به محصول
            </a>
        </div>
    </div>
</div>

@push('styles')
<style>
@media print {
    nav, header, .sidebar, .topbar, button, a.back-link { display: none !important; }
    .print-area { width: 100%; }
}
</style>
@endpush

@endsection
