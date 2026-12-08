@extends('admin.layouts.app')

@section('title', 'پست‌ها')
@section('page-title', 'پست‌ها')

@section('content')

@php
    /* ستون‌های زبان (مثل Polylang/Botble): هر نوشته یک ردیف به زبان انتخاب‌شده‌ی فهرست
       (کنترلر با AdminListLanguage محدودش می‌کند) و یک ستون به ازای هر زبان: ✓ / ✎ ویرایش
       نسخه‌ی موجود / + افزودن ترجمه. خانواده‌ها یک‌بار برای کل صفحه خوانده می‌شوند
       (`familiesFor()` سه کوئری، نه دو کوئری به ازای هر ردیف). */
    $trxOn = module_active('translation')
        && view()->exists('translation::list-head')
        && \Modules\Translation\Support\Locales::all()->count() > 1;
    $trxFamilies = $trxOn
        ? \Modules\Translation\Support\TranslationLinks::familiesFor($posts->getCollection())
        : [];
@endphp

{{-- Header bar --}}
<div class="flex items-center justify-between mb-5">
    <div class="flex flex-wrap items-center gap-3">
        <p class="text-sm text-gray-500">مجموع {{ $posts->total() }} پست</p>
        @if($trxOn && view()->exists('translation::list-locale-tabs'))
            @include('translation::list-locale-tabs')
        @endif
    </div>
    <a href="{{ route('admin.posts.create') }}"
       class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        پست جدید
    </a>
</div>

{{-- فیلترها --}}
<div class="bg-white rounded-xl shadow-sm border border-gray-100 mb-4">

    {{-- تب‌های status --}}
    @php
        $statuses = [
            ''          => 'همه',
            'published' => 'منتشرشده',
            'draft'     => 'پیش‌نویس',
            'scheduled' => 'زمان‌بندی',
            'archived'  => 'آرشیو',
        ];
    @endphp
    <div class="flex border-b border-gray-100 overflow-x-auto">
        @foreach($statuses as $value => $label)
            <a href="{{ request()->fullUrlWithQuery(['status' => $value, 'page' => 1]) }}"
               class="px-5 py-3.5 text-sm font-medium whitespace-nowrap border-b-2 transition
                      {{ ($filters['status'] ?? '') === $value
                         ? 'border-blue-600 text-blue-600'
                         : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    {{-- فیلتر جستجو و دسته --}}
    <form method="GET" action="{{ route('admin.posts.index') }}" class="flex flex-wrap gap-3 p-4">
        @if(!empty($filters['status']))
            <input type="hidden" name="status" value="{{ $filters['status'] }}">
        @endif
        {{-- زبان فهرست (ماژول چندزبانگی) با «فیلتر» گم نشود --}}
        @if($trxOn && request()->filled('lang'))
            <input type="hidden" name="lang" value="{{ request('lang') }}">
        @endif

        <input type="text" name="search" value="{{ $filters['search'] ?? '' }}"
               placeholder="جستجو در عنوان..."
               class="flex-1 min-w-[160px] border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">

        <select name="category_id"
                class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            <option value="">همه دسته‌ها</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" {{ ($filters['category_id'] ?? '') == $cat->id ? 'selected' : '' }}>
                    {{ $cat->name }}
                </option>
            @endforeach
        </select>

        <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"
               class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
        <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"
               class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">

        <button type="submit"
                class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg transition">
            فیلتر
        </button>
        <a href="{{ route('admin.posts.index') }}"
           class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm px-4 py-2 rounded-lg transition">
            پاک کردن
        </a>
    </form>
</div>

{{-- فرم مستقل حذف تکی — عمداً بیرون از bulkForm است چون HTML اجازه‌ی
     تودرتو کردن <form> را نمی‌دهد؛ اگر این فرم داخل bulkForm نوشته می‌شد،
     مرورگر تگ‌های <form> داخلی را نادیده می‌گرفت و ورودی‌های آن (از جمله
     _method=DELETE) را به فرم بیرونی bulkForm منتقل می‌کرد — دقیقاً همان
     الگویی که در Shop برای فرم‌های تودرتوی تصویر باعث تبدیل Save به Delete
     شده بود (کامیت f49b67c). --}}
<form id="singleDeleteForm" method="POST" action="" class="hidden">
    @csrf
    @method('DELETE')
</form>

{{-- Bulk actions --}}
<form id="bulkForm" method="POST" action="{{ route('admin.posts.bulk-action') }}">
    @csrf

    <div id="bulkBar" class="hidden items-center gap-3 bg-blue-50 border border-blue-200 rounded-lg px-4 py-2 mb-3">
        <span id="selectedCount" class="text-sm text-blue-700 font-medium"></span>
        <select name="action"
                class="border border-blue-300 rounded-lg px-3 py-1.5 text-sm focus:outline-none">
            <option value="">انتخاب عملیات</option>
            <option value="publish">انتشار</option>
            <option value="draft">پیش‌نویس</option>
            <option value="archive">آرشیو</option>
            <option value="delete">حذف</option>
        </select>
        <button type="submit"
                onclick="return confirm('آیا مطمئن هستید؟')"
                class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-3 py-1.5 rounded-lg transition">
            اعمال
        </button>
    </div>

    {{-- جدول --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full text-sm table-fixed">
            <thead>
                <tr class="border-b border-gray-100 bg-gray-50 text-right">
                    <th class="px-4 py-3 w-10">
                        <input type="checkbox" id="selectAll"
                               class="w-4 h-4 text-blue-600 rounded border-gray-300">
                    </th>
                    <th class="px-4 py-3 w-14">تصویر</th>
                    <th class="px-4 py-3">
                        <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'title', 'sort_dir' => ($filters['sort_dir'] ?? 'asc') === 'asc' ? 'desc' : 'asc']) }}"
                           class="flex items-center gap-1 hover:text-blue-600">
                            عنوان
                        </a>
                    </th>
                    {{-- table-fixed: ستون بی‌عرض سهم مساوی می‌گیرد؛ با افزودن ستون‌های زبان عنوان
                         خیلی باریک می‌شد ⇒ بقیه عرض ثابت دارند و باقی‌مانده مال عنوان است --}}
                    <th class="px-4 py-3 hidden md:table-cell w-32">نویسنده</th>
                    <th class="px-4 py-3 hidden lg:table-cell w-28">دسته</th>
                    <th class="px-4 py-3 w-24">وضعیت</th>
                    <th class="px-4 py-3 hidden xl:table-cell w-20">
                        <a href="{{ request()->fullUrlWithQuery(['sort_by' => 'view_count', 'sort_dir' => ($filters['sort_dir'] ?? 'asc') === 'asc' ? 'desc' : 'asc']) }}"
                           class="hover:text-blue-600">بازدید</a>
                    </th>
                    <th class="px-4 py-3 hidden xl:table-cell w-24">تاریخ</th>
                    @if($trxOn)
                        @include('translation::list-head')
                    @endif
                    @if(module_active('seo'))<th class="px-4 py-3 w-16" title="امتیاز سئو">سئو</th>@endif
                <th class="px-4 py-3 w-20">عملیات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @php $seoScores = module_active('seo') ? \Modules\Seo\Support\SeoMetaService::scores((new \App\Models\Post)->getMorphClass(), collect($posts->items())->pluck('id')->all()) : []; @endphp
@forelse($posts as $post)
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-4 py-3">
                            <input type="checkbox" name="post_ids[]" value="{{ $post->id }}"
                                   class="post-checkbox w-4 h-4 text-blue-600 rounded border-gray-300">
                        </td>
                        <td class="px-4 py-3 w-14">
                            @if($post->featured_image)
                                <div class="w-10 h-10 rounded-lg overflow-hidden flex-shrink-0">
                                    <img src="{{ Storage::url($post->featured_image) }}"
                                         alt="{{ $post->title }}"
                                         class="w-full h-full object-cover">
                                </div>
                            @else
                                <div class="w-10 h-10 rounded-lg bg-gray-100 flex items-center justify-center flex-shrink-0">
                                    <svg class="w-5 h-5 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.posts.edit', $post) }}" dir="auto"
                               class="font-medium text-gray-800 hover:text-blue-600 line-clamp-1 text-right">
                                {{ $post->title }}
                            </a>
                            @if($post->is_featured)
                                <span class="inline-block mt-0.5 text-xs bg-yellow-100 text-yellow-700 px-1.5 py-0.5 rounded">ویژه</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 hidden md:table-cell text-gray-600">
                            {{ $post->user?->display_name ?? $post->user?->name }}
                        </td>
                        <td class="px-4 py-3 hidden lg:table-cell text-gray-600">
                            {{ $post->category?->name ?? '—' }}
                        </td>
                        <td class="px-4 py-3">
                            @php
                                $badge = match($post->status) {
                                    'published' => ['bg-green-100 text-green-700', 'منتشر'],
                                    'draft'     => ['bg-gray-100 text-gray-600', 'پیش‌نویس'],
                                    'scheduled' => ['bg-blue-100 text-blue-700', 'زمان‌بندی'],
                                    'archived'  => ['bg-orange-100 text-orange-700', 'آرشیو'],
                                    default     => ['bg-gray-100 text-gray-600', $post->status],
                                };
                            @endphp
                            <span class="text-xs font-medium px-2 py-1 rounded-full {{ $badge[0] }}">
                                {{ $badge[1] }}
                            </span>
                        </td>
                        <td class="px-4 py-3 hidden xl:table-cell text-gray-500">
                            {{ number_format($post->view_count) }}
                        </td>
                        <td class="px-4 py-3 hidden xl:table-cell text-gray-500 text-xs">
                            {{ $post->created_at->format('Y/m/d') }}
                        </td>
                        @if($trxOn)
                            @include('translation::list-cells', ['model' => $post, 'type' => 'post', 'families' => $trxFamilies])
                        @endif
                        @if(module_active('seo'))<td class="px-4 py-3">@include('seo::score-badge', ['score' => $seoScores[$post->id] ?? null])</td>@endif
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-1">
                                <a href="{{ route('admin.posts.edit', $post) }}"
                                   class="p-1.5 text-gray-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition"
                                   title="ویرایش">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </a>
                                @if(module_active('art-mentor'))
                                <a href="{{ route('post-builder.edit', $post) }}" target="_blank"
                                   class="p-1.5 text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition"
                                   title="ویرایش با آرت‌منتور">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM14 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zM14 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z"/>
                                    </svg>
                                </a>
                                @endif
                                <button type="button"
                                        onclick="if(confirm('پست حذف شود؟')){var f=document.getElementById('singleDeleteForm');f.action='{{ route('admin.posts.destroy', $post) }}';f.submit();}"
                                        class="p-1.5 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition"
                                        title="حذف">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="20" class="px-4 py-12 text-center text-gray-400">
                            <svg class="w-12 h-12 mx-auto mb-3 text-gray-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            پستی یافت نشد
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</form>

{{-- Pagination --}}
@if($posts->hasPages())
    <div class="mt-4">
        {{ $posts->links() }}
    </div>
@endif

@endsection

@push('scripts')
<script>
    const selectAll = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.post-checkbox');
    const bulkBar = document.getElementById('bulkBar');
    const selectedCount = document.getElementById('selectedCount');

    function updateBulkBar() {
        const checked = document.querySelectorAll('.post-checkbox:checked');
        if (checked.length > 0) {
            bulkBar.classList.remove('hidden');
            bulkBar.classList.add('flex');
            selectedCount.textContent = checked.length + ' پست انتخاب شده';
        } else {
            bulkBar.classList.add('hidden');
            bulkBar.classList.remove('flex');
        }
    }

    selectAll.addEventListener('change', function () {
        checkboxes.forEach(cb => cb.checked = this.checked);
        updateBulkBar();
    });

    checkboxes.forEach(cb => cb.addEventListener('change', updateBulkBar));
</script>
@endpush
