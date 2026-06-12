@extends('admin.layouts.app')
@section('title', 'مدیریت اسلایدشو')

@section('content')
<div class="p-6 space-y-5">

    {{-- هدر --}}
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">اسلایدشو</h1>
        <div class="flex gap-3">
            <a href="{{ route('admin.slideshow.settings') }}"
               class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg text-sm border border-gray-200 hover:bg-gray-200 transition">
                تنظیمات ماژول
            </a>
            <a href="{{ route('admin.slideshow.create') }}"
               class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700 transition">
                + افزودن اسلاید جدید
            </a>
        </div>
    </div>

    {{-- پیام موفقیت --}}
    @if(session('success'))
    <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 text-sm">
        {{ session('success') }}
    </div>
    @endif

    {{-- جدول اسلایدها --}}
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        @if($slides->isEmpty())
        <div class="p-12 text-center text-gray-400">
            <svg class="w-12 h-12 mx-auto mb-3 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
            <p>هیچ اسلایدی وجود ندارد.</p>
            <a href="{{ route('admin.slideshow.create') }}" class="mt-3 inline-block text-indigo-600 text-sm hover:underline">اولین اسلاید را اضافه کنید</a>
        </div>
        @else
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase">تصویر</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase">عنوان</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase">ریزتیتر</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase">ترتیب</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase">وضعیت</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase">عملیات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($slides as $slide)
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3">
                        @if($slide->background_image)
                        <img src="{{ $slide->getImageUrl() }}"
                             alt="{{ $slide->title }}"
                             class="w-20 h-12 object-cover rounded-md border border-gray-200">
                        @else
                        <div class="w-20 h-12 bg-gray-100 rounded-md flex items-center justify-center text-gray-300 text-xs">بدون تصویر</div>
                        @endif
                    </td>
                    <td class="px-4 py-3 font-medium text-gray-900">{{ $slide->title }}</td>
                    <td class="px-4 py-3 text-gray-500">{{ $slide->subtitle ?? '—' }}</td>
                    <td class="px-4 py-3 text-gray-500">{{ $slide->sort_order }}</td>
                    <td class="px-4 py-3">
                        @if($slide->is_active)
                        <span class="inline-flex items-center gap-1 px-2 py-1 bg-green-100 text-green-700 rounded-full text-xs font-medium">
                            <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span> فعال
                        </span>
                        @else
                        <span class="inline-flex items-center gap-1 px-2 py-1 bg-gray-100 text-gray-500 rounded-full text-xs font-medium">
                            <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span> غیرفعال
                        </span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-2">
                            <a href="{{ route('admin.slideshow.edit', $slide) }}"
                               class="px-3 py-1.5 bg-indigo-50 text-indigo-700 rounded-lg text-xs hover:bg-indigo-100 transition">
                                ویرایش
                            </a>
                            <form action="{{ route('admin.slideshow.destroy', $slide) }}" method="POST"
                                  onsubmit="return confirm('آیا از حذف این اسلاید مطمئن هستید؟')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="px-3 py-1.5 bg-red-50 text-red-600 rounded-lg text-xs hover:bg-red-100 transition">
                                    حذف
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
    </div>

</div>
@endsection
