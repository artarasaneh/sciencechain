@extends('admin.layouts.app')

@section('title', 'اختصاص ویجت به Zone ها')
@section('page-title', 'اختصاص ویجت به Zone ها')

@section('content')

<div class="space-y-4" x-data="assignments(@json($widgets))">

    @foreach($zones as $zone)
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-50">
                <div>
                    <p class="text-sm font-semibold text-gray-800">{{ $zone->label }}</p>
                    <p class="text-xs text-gray-400 font-mono">{{ $zone->name }}</p>
                </div>
                <span class="text-xs bg-gray-100 text-gray-500 px-2 py-1 rounded-full">
                    {{ $zone->widgets->count() }} ویجت
                </span>
            </div>

            <div class="px-5 py-4">
                {{-- ویجت‌های اختصاص‌یافته --}}
                <div class="flex flex-wrap gap-2 mb-3" id="zone-{{ $zone->id }}">
                    @foreach($zone->widgets as $w)
                        <span class="inline-flex items-center gap-1.5 bg-blue-50 text-blue-700 text-xs px-3 py-1.5 rounded-full">
                            <span class="w-1.5 h-1.5 rounded-full {{ $w->is_active ? 'bg-blue-400' : 'bg-gray-300' }}"></span>
                            {{ $w->title }}
                            <button type="button"
                                    onclick="unassignWidget('{{ $zone->name }}', {{ $w->id }}, this)"
                                    class="mr-1 text-blue-400 hover:text-red-500 transition text-base leading-none">&times;</button>
                        </span>
                    @endforeach
                    @if($zone->widgets->isEmpty())
                        <p class="text-xs text-gray-400">هیچ ویجتی اختصاص داده نشده.</p>
                    @endif
                </div>

                {{-- انتخاب ویجت جدید --}}
                <div class="flex items-center gap-2">
                    <select class="rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300"
                            id="select-{{ $zone->name }}">
                        <option value="">ویجت را انتخاب کنید...</option>
                        @foreach($widgets as $w)
                            <option value="{{ $w->id }}">{{ $w->title }} ({{ $w->type }})</option>
                        @endforeach
                    </select>
                    <button type="button"
                            onclick="assignWidget('{{ $zone->name }}', this)"
                            class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium px-4 py-2 rounded-lg transition">
                        اختصاص
                    </button>
                </div>
            </div>
        </div>
    @endforeach

</div>

@push('scripts')
<script>
const csrf = document.querySelector('meta[name=csrf-token]').content;

async function assignWidget(zoneName, btn) {
    const select = document.getElementById(`select-${zoneName}`);
    const widgetId = select.value;
    if (!widgetId) return;

    const res = await fetch(`/admin/zones/${zoneName}/assign`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify({ widget_id: widgetId }),
    });
    const data = await res.json();
    if (data.success) location.reload();
}

async function unassignWidget(zoneName, widgetId, btn) {
    if (!confirm('این ویجت از zone حذف شود؟')) return;

    const res = await fetch(`/admin/zones/${zoneName}/unassign/${widgetId}`, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': csrf },
    });
    const data = await res.json();
    if (data.success) btn.closest('span').remove();
}

function assignments(widgets) { return { widgets }; }
</script>
@endpush

@endsection
