@extends('admin.layouts.app')

@section('title', 'کاربران')
@section('page-title', 'کاربران')

@section('content')

<div class="flex items-center justify-between mb-5">
    <p class="text-sm text-gray-500">مجموع {{ $users->total() }} کاربر</p>
    <a href="{{ route('admin.users.create') }}"
       class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        کاربر جدید
    </a>
</div>

@if($errors->has('delete'))
    <div class="mb-4 bg-red-50 border border-red-200 text-red-800 rounded-lg px-4 py-3 text-sm">
        {{ $errors->first('delete') }}
    </div>
@endif

{{-- فیلترها --}}
<div class="bg-white rounded-xl shadow-sm border border-gray-100 mb-4">
    <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap gap-3 p-4">
        <input type="text" name="search" value="{{ request('search') }}"
               placeholder="جستجو بر اساس نام یا ایمیل..."
               class="flex-1 min-w-[180px] border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">

        <select name="role"
                class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            <option value="">همه نقش‌ها</option>
            @foreach($roles as $role)
                <option value="{{ $role->name }}" {{ request('role') === $role->name ? 'selected' : '' }}>
                    {{ $role->name }}
                </option>
            @endforeach
        </select>

        <select name="status"
                class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            <option value="">همه وضعیت‌ها</option>
            <option value="active"   {{ request('status') === 'active'   ? 'selected' : '' }}>فعال</option>
            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>غیرفعال</option>
        </select>

        <button type="submit"
                class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg transition">
            فیلتر
        </button>
        <a href="{{ route('admin.users.index') }}"
           class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm px-4 py-2 rounded-lg transition">
            پاک کردن
        </a>
    </form>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b border-gray-100 bg-gray-50 text-right">
                <th class="px-4 py-3">کاربر</th>
                <th class="px-4 py-3 hidden md:table-cell">نقش</th>
                <th class="px-4 py-3 hidden lg:table-cell">پست‌ها</th>
                <th class="px-4 py-3 hidden lg:table-cell">کامنت‌ها</th>
                <th class="px-4 py-3 hidden xl:table-cell">آخرین ورود</th>
                <th class="px-4 py-3">وضعیت</th>
                <th class="px-4 py-3 w-20">عملیات</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            @forelse($users as $user)
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-3">
                            <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}"
                                 class="w-9 h-9 rounded-full object-cover flex-shrink-0">
                            <div class="min-w-0">
                                <a href="{{ route('admin.users.show', $user) }}"
                                   class="font-medium text-gray-800 hover:text-blue-600 block truncate">
                                    {{ $user->display_name ?? $user->name }}
                                </a>
                                <p class="text-xs text-gray-400 truncate">{{ $user->email }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3 hidden md:table-cell">
                        @php
                            $roleName = $user->roles->first()?->name;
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
                            <span class="text-xs font-medium px-2 py-1 rounded-full {{ $roleColor }}">
                                {{ $roleName }}
                            </span>
                        @else
                            <span class="text-gray-400">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 hidden lg:table-cell text-gray-600">
                        {{ number_format($user->posts_count) }}
                    </td>
                    <td class="px-4 py-3 hidden lg:table-cell text-gray-600">
                        {{ number_format($user->comments_count) }}
                    </td>
                    <td class="px-4 py-3 hidden xl:table-cell text-gray-500 text-xs">
                        {{ $user->last_login_at ? $user->last_login_at->diffForHumans() : 'هرگز' }}
                    </td>
                    <td class="px-4 py-3">
                        @if($user->is_active)
                            <span class="text-xs font-medium px-2 py-1 rounded-full bg-green-100 text-green-700">فعال</span>
                        @else
                            <span class="text-xs font-medium px-2 py-1 rounded-full bg-gray-100 text-gray-500">غیرفعال</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-1">
                            <a href="{{ route('admin.users.edit', $user) }}"
                               class="p-1.5 text-gray-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition"
                               title="ویرایش">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                            </a>
                            @unless($user->id === auth()->id() || $user->hasRole('super-admin'))
                                <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                                      onsubmit="return confirm('کاربر «{{ $user->name }}» حذف شود؟')">
                                    @csrf @method('DELETE')
                                    <button type="submit"
                                            class="p-1.5 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition"
                                            title="حذف">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </form>
                            @endunless
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="px-4 py-12 text-center text-gray-400">
                        <svg class="w-12 h-12 mx-auto mb-3 text-gray-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                        کاربری یافت نشد
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($users->hasPages())
    <div class="mt-4">
        {{ $users->links() }}
    </div>
@endif

@endsection
