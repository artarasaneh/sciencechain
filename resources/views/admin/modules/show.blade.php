@extends('admin.layouts.app')

@section('title', $module->name)
@section('page-title', 'جزئیات ماژول')

@section('content')

<div class="flex items-center gap-2 text-sm text-gray-500 mb-5">
    <a href="{{ route('admin.modules.index') }}" class="hover:text-blue-600">ماژول‌ها</a>
    <span>/</span>
    <span class="text-gray-700">{{ $module->name }}</span>
</div>

<div class="flex gap-5 items-start">

    <div class="flex-1 space-y-4">

        {{-- اطلاعات اصلی --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <div class="flex items-center gap-4 mb-4">
                <div class="w-12 h-12 bg-blue-50 rounded-xl flex items-center justify-center">
                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-semibold text-gray-800">{{ $module->name }}</h2>
                    <p class="text-sm text-gray-400 font-mono">{{ $module->slug }} — v{{ $module->version }}</p>
                </div>
            </div>

            @if($module->description)
                <p class="text-sm text-gray-600 leading-relaxed">{{ $module->description }}</p>
            @endif
        </div>

        {{-- اطلاعات فنی --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <h3 class="text-sm font-semibold text-gray-700 mb-3">اطلاعات فنی</h3>
            <dl class="grid grid-cols-2 gap-3 text-sm">
                <div>
                    <dt class="text-xs text-gray-400">مسیر</dt>
                    <dd class="font-mono text-xs text-gray-600 mt-0.5">{{ $module->path }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-400">سازنده</dt>
                    <dd class="text-gray-600 mt-0.5">{{ $module->author ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-400">تاریخ نصب</dt>
                    <dd class="text-gray-600 mt-0.5">{{ $module->installed_at?->format('Y/m/d H:i') ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-400">تاریخ فعال‌سازی</dt>
                    <dd class="text-gray-600 mt-0.5">{{ $module->activated_at?->format('Y/m/d H:i') ?? '—' }}</dd>
                </div>
            </dl>
        </div>

        @if(!empty($module->dependencies))
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">وابستگی‌ها</h3>
                <div class="flex flex-wrap gap-2">
                    @foreach($module->dependencies as $dep => $version)
                        <span class="bg-gray-100 text-gray-600 text-xs font-mono px-2.5 py-1 rounded-full">{{ $dep }}: {{ $version }}</span>
                    @endforeach
                </div>
            </div>
        @endif

    </div>

    {{-- سایدبار --}}
    <div class="w-64 flex-shrink-0 space-y-4">

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 space-y-2">

            <div class="text-center py-2">
                @if($module->isActive())
                    <span class="inline-flex items-center gap-1.5 bg-green-50 text-green-700 text-sm font-medium px-3 py-1.5 rounded-full">
                        <span class="w-2 h-2 bg-green-500 rounded-full"></span>
                        فعال
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 bg-yellow-50 text-yellow-700 text-sm font-medium px-3 py-1.5 rounded-full">
                        <span class="w-2 h-2 bg-yellow-400 rounded-full"></span>
                        غیرفعال
                    </span>
                @endif
            </div>

            @if($module->isActive())
                <form method="POST" action="{{ route('admin.modules.deactivate', $module->slug) }}">
                    @csrf
                    <button type="submit"
                            class="w-full border border-yellow-300 hover:bg-yellow-50 text-yellow-700 text-sm font-medium py-2 rounded-lg transition">
                        غیرفعال‌سازی
                    </button>
                </form>
            @else
                <form method="POST" action="{{ route('admin.modules.activate', $module->slug) }}">
                    @csrf
                    <button type="submit"
                            class="w-full bg-green-600 hover:bg-green-700 text-white text-sm font-medium py-2 rounded-lg transition">
                        فعال‌سازی
                    </button>
                </form>
            @endif

            <a href="{{ route('admin.modules.index') }}"
               class="block w-full text-center border border-gray-200 hover:bg-gray-50 text-gray-600 text-sm font-medium py-2 rounded-lg transition">
                بازگشت
            </a>

            <form method="POST" action="{{ route('admin.modules.uninstall', $module->slug) }}"
                  id="uninstall-module-form"
                  onsubmit="return confirm('ماژول «{{ $module->name }}» حذف شود؟')">
                @csrf
            </form>
            <button type="submit" form="uninstall-module-form"
                    class="w-full text-red-500 hover:bg-red-50 text-sm py-2 rounded-lg transition">
                حذف ماژول
            </button>
        </div>
    </div>
</div>

@endsection
