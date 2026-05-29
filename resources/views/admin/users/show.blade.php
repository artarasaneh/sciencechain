@extends('admin.layouts.app')

@section('title', $user->name)
@section('page-title', 'جزئیات کاربر')

@section('content')

<div class="flex items-center justify-between mb-5">
    <div class="flex items-center gap-2 text-sm text-gray-500">
        <a href="{{ route('admin.users.index') }}" class="hover:text-blue-600">کاربران</a>
        <span>/</span>
        <span class="text-gray-700">{{ $user->name }}</span>
    </div>
    <a href="{{ route('admin.users.edit', $user) }}"
       class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
        </svg>
        ویرایش
    </a>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-5">

    {{-- کارت پروفایل --}}
    <div class="xl:col-span-1 space-y-4">

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 text-center">
            <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}"
                 class="w-20 h-20 rounded-full object-cover mx-auto mb-4 border-4 border-gray-100">
            <h2 class="font-bold text-gray-800 text-lg">
                {{ $user->display_name ?? $user->name }}
            </h2>
            @if($user->display_name && $user->display_name !== $user->name)
                <p class="text-sm text-gray-500">{{ $user->name }}</p>
            @endif
            <p class="text-sm text-gray-400 mt-1">{{ $user->email }}</p>

            @php
                $roleName  = $user->roles->first()?->name;
                $roleColor = match($roleName) {
                    'super-admin' => 'bg-purple-100 text-purple-700',
                    'admin'       => 'bg-red-100 text-red-700',
                    'editor'      => 'bg-blue-100 text-blue-700',
                    'author'      => 'bg-green-100 text-green-700',
                    'subscriber'  => 'bg-gray-100 text-gray-600',
                    default       => 'bg-gray-100 text-gray-600',
                };
            @endphp
            @if($roleName)
                <span class="inline-block mt-3 text-xs font-medium px-3 py-1 rounded-full {{ $roleColor }}">
                    {{ $roleName }}
                </span>
            @endif

            @if($user->is_active)
                <span class="inline-block mt-2 text-xs font-medium px-3 py-1 rounded-full bg-green-100 text-green-700">فعال</span>
            @else
                <span class="inline-block mt-2 text-xs font-medium px-3 py-1 rounded-full bg-gray-100 text-gray-500">غیرفعال</span>
            @endif
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 space-y-3">
            @if($user->phone)
                <div class="flex items-center gap-3 text-sm">
                    <svg class="w-4 h-4 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                    </svg>
                    <span class="font-mono">{{ $user->phone }}</span>
                </div>
            @endif
            <div class="flex items-center gap-3 text-sm text-gray-500">
                <svg class="w-4 h-4 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                عضویت: {{ $user->created_at->format('Y/m/d') }}
            </div>
            <div class="flex items-center gap-3 text-sm text-gray-500">
                <svg class="w-4 h-4 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                </svg>
                آخرین ورود: {{ $user->last_login_at ? $user->last_login_at->diffForHumans() : 'هرگز' }}
            </div>
        </div>

    </div>

    {{-- بیو + آمار --}}
    <div class="xl:col-span-2 space-y-4">

        @if($user->bio)
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">بیوگرافی</h3>
                <p class="text-sm text-gray-600 leading-relaxed">{{ $user->bio }}</p>
            </div>
        @endif

        {{-- آمار --}}
        <div class="grid grid-cols-2 gap-4">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 text-center">
                <p class="text-3xl font-bold text-gray-800">{{ number_format($user->posts_count) }}</p>
                <p class="text-sm text-gray-500 mt-1">پست</p>
                @if($user->posts_count > 0)
                    <a href="{{ route('admin.posts.index', ['author_id' => $user->id]) }}"
                       class="text-xs text-blue-600 hover:underline mt-1 block">مشاهده پست‌ها</a>
                @endif
            </div>
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 text-center">
                <p class="text-3xl font-bold text-gray-800">{{ number_format($user->comments_count) }}</p>
                <p class="text-sm text-gray-500 mt-1">دیدگاه</p>
            </div>
        </div>

        {{-- عملیات --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
            <h3 class="text-sm font-semibold text-gray-700 mb-4">عملیات</h3>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.users.edit', $user) }}"
                   class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
                    ویرایش کاربر
                </a>
                @unless($user->id === auth()->id() || $user->hasRole('super-admin'))
                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                          onsubmit="return confirm('کاربر «{{ $user->name }}» حذف شود؟')">
                        @csrf @method('DELETE')
                        <button type="submit"
                                class="border border-red-200 hover:bg-red-50 text-red-600 text-sm font-medium px-4 py-2 rounded-lg transition">
                            حذف کاربر
                        </button>
                    </form>
                @endunless
            </div>
        </div>

    </div>

</div>

@endsection
