@extends('admin.layouts.app')

@section('title', 'مدیریت ویجت‌ها')
@section('page-title', 'مدیریت ویجت‌ها')

@section('content')

@if(session('success'))
    <div class="mb-4 flex items-center gap-2 bg-green-50 border border-green-200 text-green-700 rounded-xl px-4 py-3 text-sm">
        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        {{ session('success') }}
    </div>
@endif

<div class="flex items-center justify-between mb-5">
    <div class="flex gap-2">
        <a href="{{ route('admin.widgets.create') }}"
           class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            ویجت جدید
        </a>
        <a href="{{ route('admin.widget-assignments.index') }}"
           class="inline-flex items-center gap-2 bg-purple-600 hover:bg-purple-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h8m-8 6h16"/>
            </svg>
            اختصاص به Zone
        </a>
        <a href="{{ route('admin.widget-zones.index') }}"
           class="inline-flex items-center gap-2 bg-gray-600 hover:bg-gray-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
            مدیریت Zone ها
        </a>
    </div>
</div>

<div class="space-y-3" x-data="{}">
    @forelse($widgets as $widget)
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden"
             x-data="{ open: false }">
            <div class="flex items-center gap-3 px-5 py-4 cursor-pointer" @click="open = !open">
                {{-- وضعیت --}}
                <span class="w-2 h-2 rounded-full flex-shrink-0 {{ $widget->is_active ? 'bg-green-400' : 'bg-gray-300' }}"></span>

                <div class="flex-1 min-w-0">
                    <p class="text-sm font-semibold text-gray-800 flex items-center gap-2">
                        <span>{{ $widget->title }}</span>
                        {{-- ۲۰۲۶-۱۰-۲۰ (تصمیم کاربر «ج»): ویجتی که با «حذف از این ناحیه» در پنل customizer
                             از همه‌ی zoneها detach شده (عمداً حذف نشده، RULES.md ۴.۵) این‌جا گم نمی‌شود. --}}
                        @if($widget->zones_count === 0)
                            <span class="text-[10px] px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-700 flex-shrink-0">بدون ناحیه</span>
                        @endif
                    </p>
                    <p class="text-xs text-gray-400">{{ $widget->items_count }} آیتم &nbsp;·&nbsp; نوع: {{ $widget->type }}</p>
                </div>

                <div class="flex items-center gap-2">
                    {{-- toggle active --}}
                    <button type="button"
                            onclick="toggleWidget({{ $widget->id }}, this)"
                            data-active="{{ $widget->is_active ? '1' : '0' }}"
                            class="text-xs px-3 py-1 rounded-full border {{ $widget->is_active ? 'bg-green-50 border-green-200 text-green-700' : 'bg-gray-50 border-gray-200 text-gray-500' }} transition">
                        {{ $widget->is_active ? 'فعال' : 'غیرفعال' }}
                    </button>

                    <a href="{{ route('admin.widgets.edit', $widget) }}"
                       class="text-xs px-3 py-1 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 transition"
                       onclick="event.stopPropagation()">
                        ویرایش
                    </a>

                    <form action="{{ route('admin.widgets.destroy', $widget) }}" method="POST"
                          onsubmit="return confirm('حذف شود؟')" onclick="event.stopPropagation()">
                        @csrf @method('DELETE')
                        <button type="submit"
                                class="text-xs px-3 py-1 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 transition">
                            حذف
                        </button>
                    </form>

                    <svg class="w-4 h-4 text-gray-400 transition-transform" :class="{ 'rotate-180': open }"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </div>
            </div>

            {{-- آیتم‌های ویجت --}}
            <div x-show="open" x-collapse class="border-t border-gray-100 px-5 py-4 bg-gray-50">
                <p class="text-xs font-medium text-gray-500 mb-3">آیتم‌ها:</p>
                @if($widget->items->isEmpty())
                    <p class="text-xs text-gray-400">هنوز آیتمی اضافه نشده. از صفحه ویرایش اضافه کنید.</p>
                @else
                    <ul class="space-y-1.5">
                        @foreach($widget->items as $item)
                            <li class="flex items-center gap-2 text-sm">
                                <span class="w-1.5 h-1.5 rounded-full {{ $item->is_active ? 'bg-green-400' : 'bg-gray-300' }} flex-shrink-0"></span>
                                <span class="text-gray-700">{{ $item->title }}</span>
                                @if($item->url)
                                    <span class="text-gray-400 text-xs truncate">{{ $item->url }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
                <a href="{{ route('admin.widgets.edit', $widget) }}"
                   class="inline-block mt-3 text-xs text-blue-600 hover:underline">
                    مدیریت آیتم‌ها →
                </a>
            </div>
        </div>
    @empty
        <div class="bg-white rounded-xl border border-dashed border-gray-200 p-10 text-center">
            <p class="text-gray-400 text-sm">هنوز ویجتی ساخته نشده.</p>
            <a href="{{ route('admin.widgets.create') }}" class="mt-3 inline-block text-sm text-blue-600 hover:underline">
                اولین ویجت را بسازید
            </a>
        </div>
    @endforelse
</div>

@push('scripts')
<script>
function toggleWidget(id, btn) {
    event.stopPropagation();
    fetch(`/admin/widgets/${id}/toggle-active`, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const isActive = data.is_active;
            btn.dataset.active = isActive ? '1' : '0';
            btn.textContent = isActive ? 'فعال' : 'غیرفعال';
            btn.className = `text-xs px-3 py-1 rounded-full border transition ${
                isActive ? 'bg-green-50 border-green-200 text-green-700' : 'bg-gray-50 border-gray-200 text-gray-500'
            }`;
            const dot = btn.closest('[x-data]').querySelector('span.w-2');
            dot.className = `w-2 h-2 rounded-full flex-shrink-0 ${isActive ? 'bg-green-400' : 'bg-gray-300'}`;
        }
    });
}
</script>
@endpush

@endsection
