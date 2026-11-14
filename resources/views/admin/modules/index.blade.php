@extends('admin.layouts.app')

@section('title', 'ماژول‌ها')
@section('page-title', 'مدیریت ماژول‌ها')

@section('content')

<div class="mb-5">
    <p class="text-sm text-gray-500">ماژول‌های موجود در پوشه <code class="bg-gray-100 px-1.5 py-0.5 rounded font-mono text-xs">/modules</code> را از اینجا نصب و مدیریت کنید.</p>
</div>

@if($modules->isEmpty())
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-12 text-center">
        <svg class="w-12 h-12 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                  d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
        </svg>
        <p class="text-gray-400 text-sm">هیچ ماژولی در پوشه <code class="font-mono">/modules</code> یافت نشد.</p>
    </div>
@else
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        @foreach($modules as $item)
            @php
                $manifest = $item['manifest'];
                $record   = $item['record'];
                $isInstalled = $item['is_installed'];
                $isActive    = $item['is_active'];
            @endphp

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 flex flex-col gap-4">

                {{-- هدر کارت --}}
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-blue-50 rounded-lg flex items-center justify-center flex-shrink-0">
                            <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-semibold text-gray-800 text-sm">{{ $manifest['name'] }}</h3>
                            <span class="text-xs text-gray-400 font-mono">{{ $manifest['slug'] }} v{{ $manifest['version'] ?? '1.0.0' }}</span>
                        </div>
                    </div>

                    {{-- نشان وضعیت --}}
                    @if($isActive)
                        <span class="flex-shrink-0 inline-flex items-center gap-1 bg-green-50 text-green-700 text-xs font-medium px-2.5 py-1 rounded-full">
                            <span class="w-1.5 h-1.5 bg-green-500 rounded-full"></span>
                            فعال
                        </span>
                    @elseif($isInstalled)
                        <span class="flex-shrink-0 inline-flex items-center gap-1 bg-yellow-50 text-yellow-700 text-xs font-medium px-2.5 py-1 rounded-full">
                            <span class="w-1.5 h-1.5 bg-yellow-400 rounded-full"></span>
                            نصب‌شده
                        </span>
                    @else
                        <span class="flex-shrink-0 inline-flex items-center gap-1 bg-gray-50 text-gray-500 text-xs font-medium px-2.5 py-1 rounded-full">
                            <span class="w-1.5 h-1.5 bg-gray-300 rounded-full"></span>
                            نصب‌نشده
                        </span>
                    @endif
                </div>

                {{-- توضیحات --}}
                @if(!empty($manifest['description']))
                    <p class="text-xs text-gray-500 leading-relaxed">{{ $manifest['description'] }}</p>
                @endif

                {{-- اطلاعات --}}
                <div class="flex flex-wrap gap-3 text-xs text-gray-400">
                    @if(!empty($manifest['author']))
                        <span>سازنده: {{ $manifest['author'] }}</span>
                    @endif
                    @if($record?->installed_at)
                        <span>نصب: {{ $record->installed_at->format('Y/m/d') }}</span>
                    @endif
                    @if($isInstalled && $record)
                        <span>نسخه: {{ $record->version }}</span>
                        @if(($manifest['version'] ?? $record->version) !== $record->version)
                            {{-- فایل‌های روی دیسک نسخه‌ی تازه‌تری دارند ⇒ «به‌روزرسانی» بزنید --}}
                            <span class="text-blue-600">نسخه‌ی جدید روی سرور: {{ $manifest['version'] }} — «به‌روزرسانی» را بزنید</span>
                        @endif
                    @endif
                </div>

                {{-- دکمه‌های عملیات --}}
                <div class="flex flex-wrap gap-2 pt-1 border-t border-gray-50">
                    @if(! $isInstalled)
                        {{-- نصب --}}
                        <form method="POST" action="{{ route('admin.modules.install', $manifest['slug']) }}">
                            @csrf
                            <button type="submit"
                                    class="flex items-center gap-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium px-3 py-1.5 rounded-lg transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                </svg>
                                نصب
                            </button>
                        </form>
                    @elseif(! $isActive)
                        {{-- فعال‌سازی --}}
                        <form method="POST" action="{{ route('admin.modules.activate', $manifest['slug']) }}">
                            @csrf
                            <button type="submit"
                                    class="flex items-center gap-1.5 bg-green-600 hover:bg-green-700 text-white text-xs font-medium px-3 py-1.5 rounded-lg transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                فعال‌سازی
                            </button>
                        </form>

                        {{-- به‌روزرسانی: فقط migrationهای جدید را اجرا می‌کند؛ هیچ جدولی drop نمی‌شود --}}
                        <form method="POST" action="{{ route('admin.modules.refresh', $manifest['slug']) }}">
                            @csrf
                            <button type="submit"
                                    class="flex items-center gap-1.5 border border-blue-200 hover:bg-blue-50 text-blue-600 text-xs font-medium px-3 py-1.5 rounded-lg transition"
                                    title="بعد از جایگزینی فایل‌های ماژول: migrationهای جدید اجرا می‌شوند و داده‌ی قبلی دست‌نخورده می‌ماند">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                </svg>
                                به‌روزرسانی
                            </button>
                        </form>

                        {{-- حذف --}}
                        <form method="POST" action="{{ route('admin.modules.uninstall', $manifest['slug']) }}"
                              onsubmit="return confirm('ماژول «{{ $manifest['name'] }}» حذف شود؟ migration‌های آن rollback می‌شوند.')">
                            @csrf
                            <button type="submit"
                                    class="flex items-center gap-1.5 border border-red-200 hover:bg-red-50 text-red-600 text-xs font-medium px-3 py-1.5 rounded-lg transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                                حذف
                            </button>
                        </form>
                    @else
                        {{-- غیرفعال‌سازی --}}
                        <form method="POST" action="{{ route('admin.modules.deactivate', $manifest['slug']) }}">
                            @csrf
                            <button type="submit"
                                    class="flex items-center gap-1.5 border border-yellow-300 hover:bg-yellow-50 text-yellow-700 text-xs font-medium px-3 py-1.5 rounded-lg transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                غیرفعال
                            </button>
                        </form>

                        {{-- به‌روزرسانی: فقط migrationهای جدید را اجرا می‌کند؛ هیچ جدولی drop نمی‌شود --}}
                        <form method="POST" action="{{ route('admin.modules.refresh', $manifest['slug']) }}">
                            @csrf
                            <button type="submit"
                                    class="flex items-center gap-1.5 border border-blue-200 hover:bg-blue-50 text-blue-600 text-xs font-medium px-3 py-1.5 rounded-lg transition"
                                    title="بعد از جایگزینی فایل‌های ماژول: migrationهای جدید اجرا می‌شوند و داده‌ی قبلی دست‌نخورده می‌ماند">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                </svg>
                                به‌روزرسانی
                            </button>
                        </form>

                        {{-- جزئیات --}}
                        <a href="{{ route('admin.modules.show', $manifest['slug']) }}"
                           class="flex items-center gap-1.5 border border-gray-200 hover:bg-gray-50 text-gray-600 text-xs font-medium px-3 py-1.5 rounded-lg transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            جزئیات
                        </a>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endif

@endsection
