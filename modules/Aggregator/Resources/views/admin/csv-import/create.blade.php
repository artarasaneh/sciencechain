@extends('admin.layouts.app')
@section('title', 'افزودن محصول گروهی (CSV) — ' . $site->site_name)

@section('content')
<div class="p-6 space-y-5 max-w-3xl">
    <h1 class="text-xl font-bold text-gray-900">افزودن محصول گروهی (CSV) — {{ $site->site_name }}</h1>

    {{-- session('error') و خطاهای اعتبارسنجی قبلاً به‌صورت سراسری توسط
    admin.layouts.app نمایش داده می‌شوند --}}

    <div class="bg-white rounded-xl shadow-sm p-6 space-y-4">
        <div>
            <h2 class="font-semibold text-gray-800 mb-2">ستون‌های فایل CSV</h2>
            <p class="text-sm text-gray-500 mb-3">
                سطر اول فایل باید هدر ستون‌ها باشد. ستون‌های <b>title</b>، <b>price</b>،
                <b>stock_status</b> و <b>sku</b> الزامی‌اند — بقیه اختیاری. <b>sku</b> کلید
                یکتای هر محصول است: اگر sku از قبل موجود باشد محصول به‌روزرسانی
                می‌شود، در غیر این‌صورت محصول جدید ساخته می‌شود. ستون <b>category</b>
                اختیاری است — نام دقیق یک دسته‌بندی موجود یا شناسه عددی آن را وارد کنید؛
                اگر خالی بماند دسته‌بندی محصول دست‌نخورده می‌ماند، و اگر نامی وارد کنید
                که در دسته‌بندی‌ها پیدا نشود، آن ردیف به‌عنوان خطا در پیش‌نمایش گزارش
                می‌شود (بدون ساخت خودکار دسته جدید).
            </p>
            <div class="overflow-x-auto">
                <table class="w-full text-xs border border-gray-200 rounded-lg">
                    <thead class="bg-gray-50">
                        <tr>
                            @foreach ($columns as $column)
                                <th class="px-2 py-2 text-right font-medium text-gray-600 border-b border-gray-200">{{ $column }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="px-2 py-2">کفش ورزشی نمونه</td>
                            <td class="px-2 py-2">توضیح کوتاه محصول</td>
                            <td class="px-2 py-2">590000</td>
                            <td class="px-2 py-2">25</td>
                            <td class="px-2 py-2">instock</td>
                            <td class="px-2 py-2">https://example.com/image.jpg</td>
                            <td class="px-2 py-2">—</td>
                            <td class="px-2 py-2">SKU-0001</td>
                            <td class="px-2 py-2">لوازم آرایش</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <a href="{{ route('admin.aggregator.primary-store.csv-import.sample') }}"
               class="inline-block mt-3 text-sm text-indigo-600">↓ دانلود نمونه CSV</a>
        </div>

        <div class="border-t border-gray-100 pt-4">
            <p class="text-sm text-gray-500 mb-3">
                <b>image_url</b> باید لینک مستقیم یک تصویر از قبل میزبانی‌شده باشد —
                در این مرحله امکان آپلود فایل تصویر وجود ندارد. پس از آپلود، فایل شما
                پیش‌نمایش می‌شود (چند ردیف ساخته/به‌روزرسانی می‌شوند، چه ردیف‌هایی خطا
                دارند) و فقط بعد از تأیید شما اعمال می‌شود.
            </p>

            <form method="POST" action="{{ route('admin.aggregator.primary-store.csv-import.preview') }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <input type="file" name="csv_file" accept=".csv,text/csv" required
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <button type="submit" class="px-5 py-2 bg-indigo-600 text-white rounded-lg text-sm">پیش‌نمایش</button>
            </form>
        </div>
    </div>
</div>
@endsection
