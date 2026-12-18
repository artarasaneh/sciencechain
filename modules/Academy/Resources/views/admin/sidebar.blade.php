@php($academyOpen = request()->routeIs('admin.academy.*'))
<div x-data="{ open: @js($academyOpen) }">
    <button type="button" @click="open = !open" :aria-expanded="open" aria-controls="arta-academy-sidebar"
            class="w-full sidebar-link flex items-center justify-between gap-3 px-3 py-2 rounded-lg text-sm font-medium transition {{ $academyOpen ? 'active' : 'text-blue-100' }}">
        <span class="flex items-center gap-3">
            <i class="mdi mdi-school text-xl" aria-hidden="true"></i>
            آرتاآکادمی
        </span>
        <i class="mdi mdi-chevron-down transition-transform" :class="open ? 'rotate-180' : ''" aria-hidden="true"></i>
    </button>
    <div id="arta-academy-sidebar" x-show="open" class="mr-8 mt-1 space-y-0.5">
        @foreach([
            'courses' => 'دوره‌ها',
            'instructors' => 'مربیان',
            'users' => 'کاربران',
            'orders' => 'سفارش‌های دوره',
            'comments' => 'نظرات دوره‌ها',
        ] as $key => $label)
            <a href="{{ route('admin.academy.'.$key.'.index') }}" @if(request()->routeIs('admin.academy.'.$key.'.*')) aria-current="page" @endif
               class="sidebar-link block px-3 py-1.5 rounded-lg text-xs font-medium transition {{ request()->routeIs('admin.academy.'.$key.'.*') ? 'active' : 'text-blue-200' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>
</div>
