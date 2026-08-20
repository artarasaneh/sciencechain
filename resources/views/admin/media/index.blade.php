@extends('admin.layouts.app')

@section('title', 'کتابخانه رسانه‌ها')
@section('page-title', 'کتابخانه رسانه‌ها')

@section('content')
<div x-data="mediaManager()" x-init="init()">

    {{-- ===================== هدر اصلی ===================== --}}
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <div class="flex items-center gap-2 flex-wrap">
            {{-- دکمه آپلود --}}
            <button @click="showUpload = !showUpload"
                    class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                </svg>
                افزودن رسانه
            </button>

            {{-- نوار عملیات دسته‌جمعی --}}
            <div x-show="bulkMode" x-transition class="flex items-center gap-2">
                <span class="text-sm text-gray-600"
                      x-text="selected.length + ' مورد انتخاب شده'"></span>
                <button @click="confirmBulkDelete()"
                        x-show="selected.length > 0"
                        class="inline-flex items-center gap-1 bg-red-600 hover:bg-red-700 text-white text-sm px-3 py-1.5 rounded-lg transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    حذف انتخاب‌شده‌ها
                </button>
                <button @click="bulkMode = false; selected = []"
                        class="text-sm text-gray-600 hover:text-gray-800 border border-gray-300 px-3 py-1.5 rounded-lg hover:bg-gray-50 transition">
                    لغو
                </button>
            </div>
        </div>

        {{-- دکمه انتخاب دسته‌جمعی --}}
        <button @click="bulkMode = !bulkMode; selected = []"
                :class="bulkMode ? 'bg-blue-100 text-blue-700 border-blue-300' : 'bg-white text-gray-600 border-gray-300 hover:bg-gray-50'"
                class="inline-flex items-center gap-2 border text-sm px-3 py-2 rounded-lg transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
            </svg>
            انتخاب دسته‌جمعی
        </button>
    </div>

    {{-- ===================== پنل آپلود ===================== --}}
    <div x-show="showUpload" x-transition
         class="bg-white rounded-xl shadow-sm border border-gray-100 p-5 mb-5">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-semibold text-gray-700">آپلود رسانه جدید</h3>
            <button @click="showUpload = false" class="text-gray-400 hover:text-gray-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Drop zone --}}
        <div class="border-2 border-dashed border-gray-200 rounded-xl p-8 text-center
                    hover:border-blue-400 transition cursor-pointer mb-4"
             @click="$refs.fileInput.click()"
             @dragover.prevent="dragOver = true"
             @dragleave.prevent="dragOver = false"
             @drop.prevent="handleDrop($event)"
             :class="dragOver ? 'border-blue-400 bg-blue-50' : ''">
            <svg class="w-12 h-12 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                      d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
            <p class="text-sm text-gray-500">فایل را اینجا رها کنید یا کلیک کنید</p>
            <p class="text-xs text-gray-400 mt-1">JPG، PNG، GIF، WebP — حداکثر ۵ مگابایت</p>
            <input type="file" x-ref="fileInput" accept="image/*" multiple class="hidden"
                   @change="handleFiles($event.target.files)">
        </div>

        {{-- انتخاب پوشه --}}
        <div class="flex items-center gap-3 mb-4">
            <label class="text-sm text-gray-600 flex-shrink-0">پوشه مقصد:</label>
            <input type="text" x-model="uploadFolder" placeholder="general"
                   class="w-48 border border-gray-200 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 ltr">
            <p class="text-xs text-gray-400">فقط حروف کوچک، اعداد، - و _</p>
        </div>

        {{-- صف آپلود --}}
        <template x-if="queue.length > 0">
            <div class="space-y-2">
                <template x-for="(item, index) in queue" :key="index">
                    <div class="flex items-center gap-3 p-2 bg-gray-50 rounded-lg">
                        <img :src="item.preview" class="w-10 h-10 rounded object-cover flex-shrink-0" alt="">
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-medium text-gray-700 truncate" x-text="item.name"></p>
                            <div class="w-full bg-gray-200 rounded-full h-1.5 mt-1">
                                <div class="bg-blue-600 h-1.5 rounded-full transition-all"
                                     :style="{ width: item.progress + '%' }"></div>
                            </div>
                        </div>
                        <div class="flex-shrink-0 text-xs"
                             :class="{
                                 'text-gray-400': item.status === 'waiting',
                                 'text-blue-600': item.status === 'uploading',
                                 'text-green-600': item.status === 'done',
                                 'text-red-600':  item.status === 'error',
                             }">
                            <span x-show="item.status === 'waiting'">در انتظار</span>
                            <span x-show="item.status === 'uploading'">در حال آپلود...</span>
                            <span x-show="item.status === 'done'">✓ آپلود شد</span>
                            <span x-show="item.status === 'error'" x-text="item.error"></span>
                        </div>
                    </div>
                </template>

                <div class="flex gap-2 pt-2">
                    <button type="button" @click="uploadAll()" :disabled="uploading"
                            class="bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
                        <span x-show="!uploading">آپلود همه</span>
                        <span x-show="uploading">در حال آپلود...</span>
                    </button>
                    <button type="button" @click="queue = []"
                            class="border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm px-4 py-2 rounded-lg transition">
                        پاک کردن
                    </button>
                </div>
            </div>
        </template>

        <div x-show="uploadSuccess" x-transition
             class="mt-3 flex items-center gap-2 text-green-700 bg-green-50 border border-green-200 rounded-lg px-4 py-2 text-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            فایل‌ها با موفقیت آپلود شدند.
            <a href="{{ route('admin.media.index') }}" class="font-medium underline">بارگذاری مجدد</a>
        </div>
    </div>

    {{-- ===================== نوار فیلتر + جستجو + نمایش ===================== --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-5">
        <form method="GET" action="{{ route('admin.media.index') }}"
              class="flex flex-wrap items-center gap-3">

            {{-- فیلتر نوع رسانه --}}
            <select name="type"
                    class="border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="" {{ $type === '' ? 'selected' : '' }}>همه رسانه‌ها</option>
                <option value="image"    {{ $type === 'image'    ? 'selected' : '' }}>تصاویر</option>
                <option value="video"    {{ $type === 'video'    ? 'selected' : '' }}>ویدیو</option>
                <option value="audio"    {{ $type === 'audio'    ? 'selected' : '' }}>صوت</option>
                <option value="document" {{ $type === 'document' ? 'selected' : '' }}>اسناد</option>
            </select>

            {{-- فیلتر تاریخ --}}
            <select name="date"
                    class="border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="">همه تاریخ‌ها</option>
                @foreach($dates as $d)
                    <option value="{{ $d }}" {{ $date === $d ? 'selected' : '' }}>
                        {{ $d }}
                    </option>
                @endforeach
            </select>

            {{-- فیلتر پوشه --}}
            @if($folders->isNotEmpty())
                <select name="folder"
                        class="border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">همه پوشه‌ها</option>
                    @foreach($folders as $f)
                        <option value="{{ $f }}" {{ $folder === $f ? 'selected' : '' }}>
                            {{ $f }}
                        </option>
                    @endforeach
                </select>
            @endif

            {{-- جستجو --}}
            <div class="flex items-center gap-2 flex-1 min-w-48">
                <div class="relative flex-1">
                    <input type="text" name="search" value="{{ $search }}"
                           placeholder="جستجوی رسانه..."
                           class="w-full border border-gray-200 rounded-lg px-3 py-2 pr-9 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <svg class="w-4 h-4 text-gray-400 absolute right-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
                <button type="submit"
                        class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm px-3 py-2 rounded-lg transition">
                    صافی
                </button>
                @if($search || $type || $date || $folder)
                    <a href="{{ route('admin.media.index') }}"
                       class="text-sm text-red-500 hover:text-red-700 px-2 py-2">پاک کردن</a>
                @endif
            </div>

            {{-- حفظ view mode در فرم --}}
            <input type="hidden" name="view" value="{{ $viewMode }}">

            {{-- نمایش گرید / لیست --}}
            <div class="flex items-center gap-1 mr-auto border border-gray-200 rounded-lg overflow-hidden">
                <a href="{{ request()->fullUrlWithQuery(['view' => 'grid', 'page' => 1]) }}"
                   class="p-2 transition {{ $viewMode === 'grid' ? 'bg-blue-600 text-white' : 'text-gray-500 hover:bg-gray-100' }}"
                   title="نمایش شبکه‌ای">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                    </svg>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['view' => 'list', 'page' => 1]) }}"
                   class="p-2 transition {{ $viewMode === 'list' ? 'bg-blue-600 text-white' : 'text-gray-500 hover:bg-gray-100' }}"
                   title="نمایش لیستی">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                    </svg>
                </a>
            </div>
        </form>
    </div>

    {{-- ===================== تعداد نتایج ===================== --}}
    <div class="flex items-center justify-between mb-3">
        <p class="text-sm text-gray-500">
            @if($total === 0)
                هیچ فایلی یافت نشد
            @else
                {{ number_format($total) }} فایل
                @if($search || $type || $date || $folder)
                    <span class="text-gray-400">(فیلتر شده)</span>
                @endif
            @endif
        </p>
        @if($total > 0)
            <p class="text-sm text-gray-400">
                صفحه {{ $currentPage }} از {{ ceil($total / $perPage) }}
            </p>
        @endif
    </div>

    {{-- ===================== محتوا: گرید یا لیست ===================== --}}
    @if($paginated->isEmpty())
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 py-20 text-center">
            <svg class="w-16 h-16 text-gray-200 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                      d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
            <p class="text-gray-400 text-sm mb-2">
                {{ $search || $type || $date || $folder ? 'هیچ فایلی با این فیلترها یافت نشد' : 'فایلی آپلود نشده است' }}
            </p>
            @if(!$search && !$type && !$date && !$folder)
                <button @click="showUpload = true"
                        class="text-blue-600 hover:underline text-sm">اولین فایل را آپلود کنید</button>
            @else
                <a href="{{ route('admin.media.index') }}" class="text-blue-600 hover:underline text-sm">
                    حذف فیلترها
                </a>
            @endif
        </div>

    @elseif($viewMode === 'grid')
    {{-- ===================== نمایش گرید ===================== --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-3">
        @foreach($paginated as $file)
            @php $fileJson = json_encode($file, JSON_UNESCAPED_UNICODE | JSON_HEX_QUOT); @endphp
            <div class="group relative bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden
                        hover:shadow-md hover:border-blue-200 transition cursor-pointer"
                 @click="bulkMode ? toggleSelect('{{ $file['path'] }}') : openDetail({{ $fileJson }})">

                {{-- چک‌باکس دسته‌جمعی --}}
                <div x-show="bulkMode"
                     class="absolute top-2 right-2 z-10"
                     @click.stop>
                    <input type="checkbox"
                           :checked="selected.includes('{{ $file['path'] }}')"
                           @change="toggleSelect('{{ $file['path'] }}')"
                           class="w-4 h-4 rounded border-gray-300 text-blue-600 cursor-pointer">
                </div>

                {{-- حاشیه انتخاب --}}
                <div x-show="selected.includes('{{ $file['path'] }}')"
                     class="absolute inset-0 ring-2 ring-blue-500 rounded-xl pointer-events-none z-10"></div>

                {{-- تصویر / آیکون --}}
                <div class="relative aspect-square bg-gray-50 overflow-hidden">
                    @if(in_array($file['extension'], ['jpg','jpeg','png','gif','webp']))
                        <img src="{{ $file['url'] }}"
                             alt="{{ $file['name'] }}"
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                             loading="lazy">
                    @elseif($file['type'] === 'video')
                        <div class="w-full h-full flex items-center justify-center bg-gray-800">
                            <svg class="w-10 h-10 text-white opacity-70" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M8 5v14l11-7z"/>
                            </svg>
                        </div>
                    @elseif($file['type'] === 'audio')
                        <div class="w-full h-full flex items-center justify-center bg-purple-50">
                            <svg class="w-10 h-10 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                      d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3"/>
                            </svg>
                        </div>
                    @elseif($file['type'] === 'document')
                        <div class="w-full h-full flex flex-col items-center justify-center bg-blue-50">
                            <svg class="w-10 h-10 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                      d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                            </svg>
                            <span class="text-xs font-bold text-blue-500 mt-1 uppercase">{{ $file['extension'] }}</span>
                        </div>
                    @else
                        <div class="w-full h-full flex items-center justify-center bg-gray-50">
                            <svg class="w-10 h-10 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                      d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                            </svg>
                        </div>
                    @endif

                    {{-- overlay عملیات (هنگام hover) --}}
                    <div x-show="!bulkMode"
                         class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-50 transition
                                flex items-center justify-center gap-1.5 opacity-0 group-hover:opacity-100">
                        {{-- کپی URL --}}
                        <button type="button"
                                @click.stop="copyUrl('{{ $file['url'] }}')"
                                title="کپی لینک"
                                class="w-8 h-8 rounded-lg bg-white text-gray-700 hover:bg-blue-600 hover:text-white
                                       flex items-center justify-center transition shadow-sm">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                            </svg>
                        </button>
                        {{-- باز کردن در تب جدید --}}
                        <a href="{{ $file['url'] }}" target="_blank"
                           @click.stop
                           title="مشاهده"
                           class="w-8 h-8 rounded-lg bg-white text-gray-700 hover:bg-blue-600 hover:text-white
                                  flex items-center justify-center transition shadow-sm">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                            </svg>
                        </a>
                        {{-- حذف --}}
                        <button type="button"
                                @click.stop="confirmDelete('{{ $file['path'] }}', '{{ $file['name'] }}')"
                                title="حذف"
                                class="w-8 h-8 rounded-lg bg-white text-gray-700 hover:bg-red-600 hover:text-white
                                       flex items-center justify-center transition shadow-sm">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                        </button>
                    </div>
                </div>

                {{-- اطلاعات زیر تصویر --}}
                <div class="p-2">
                    <p class="text-xs text-gray-700 truncate font-medium" title="{{ $file['name'] }}">
                        {{ $file['name'] }}
                    </p>
                    <p class="text-xs text-gray-400">{{ $file['size_human'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    @else
    {{-- ===================== نمایش لیست ===================== --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50 border-b border-gray-100">
                    <th class="text-right px-4 py-3 font-medium text-gray-600 w-8">
                        <input type="checkbox"
                               @change="$event.target.checked ? selectAll() : clearAll()"
                               class="w-4 h-4 rounded border-gray-300 text-blue-600 cursor-pointer">
                    </th>
                    <th class="text-right px-4 py-3 font-medium text-gray-600">پرونده</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-600 hidden md:table-cell">نوع</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-600 hidden md:table-cell">اندازه</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-600 hidden lg:table-cell">پوشه</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-600">تاریخ</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-600 w-28">عملیات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                @foreach($paginated as $file)
                    <tr class="hover:bg-gray-50 transition cursor-pointer"
                        @click="bulkMode ? toggleSelect('{{ $file['path'] }}') : openDetail({{ json_encode($file, JSON_UNESCAPED_UNICODE | JSON_HEX_QUOT) }})"
                        :class="selected.includes('{{ $file['path'] }}') ? 'bg-blue-50' : ''">

                        {{-- چک‌باکس --}}
                        <td class="px-4 py-3" @click.stop>
                            <input type="checkbox"
                                   :checked="selected.includes('{{ $file['path'] }}')"
                                   @change="toggleSelect('{{ $file['path'] }}')"
                                   class="w-4 h-4 rounded border-gray-300 text-blue-600 cursor-pointer">
                        </td>

                        {{-- تصویر + نام --}}
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-lg overflow-hidden bg-gray-100 flex-shrink-0">
                                    @if(in_array($file['extension'], ['jpg','jpeg','png','gif','webp']))
                                        <img src="{{ $file['url'] }}" alt="{{ $file['name'] }}"
                                             class="w-full h-full object-cover" loading="lazy">
                                    @elseif($file['type'] === 'video')
                                        <div class="w-full h-full flex items-center justify-center bg-gray-800">
                                            <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24">
                                                <path d="M8 5v14l11-7z"/>
                                            </svg>
                                        </div>
                                    @else
                                        <div class="w-full h-full flex items-center justify-center">
                                            <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                      d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                            </svg>
                                        </div>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <p class="font-medium text-gray-800 truncate max-w-xs" title="{{ $file['name'] }}">
                                        {{ $file['name'] }}
                                    </p>
                                    <p class="text-xs text-gray-400">{{ strtoupper($file['extension']) }}</p>
                                </div>
                            </div>
                        </td>

                        {{-- نوع --}}
                        <td class="px-4 py-3 hidden md:table-cell">
                            @php
                                $typeLabel = match($file['type']) {
                                    'image'    => ['label' => 'تصویر',  'class' => 'bg-green-100 text-green-700'],
                                    'video'    => ['label' => 'ویدیو',  'class' => 'bg-purple-100 text-purple-700'],
                                    'audio'    => ['label' => 'صوت',    'class' => 'bg-blue-100 text-blue-700'],
                                    'document' => ['label' => 'سند',    'class' => 'bg-yellow-100 text-yellow-700'],
                                    default    => ['label' => 'سایر',   'class' => 'bg-gray-100 text-gray-600'],
                                };
                            @endphp
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $typeLabel['class'] }}">
                                {{ $typeLabel['label'] }}
                            </span>
                        </td>

                        {{-- اندازه --}}
                        <td class="px-4 py-3 text-gray-500 hidden md:table-cell whitespace-nowrap">
                            {{ $file['size_human'] }}
                        </td>

                        {{-- پوشه --}}
                        <td class="px-4 py-3 text-gray-400 hidden lg:table-cell">
                            {{ $file['folder'] ?: '—' }}
                        </td>

                        {{-- تاریخ --}}
                        <td class="px-4 py-3 text-gray-500 whitespace-nowrap">
                            {{ $file['date_human'] }}
                        </td>

                        {{-- عملیات --}}
                        <td class="px-4 py-3" @click.stop>
                            <div class="flex items-center gap-1">
                                <button type="button"
                                        @click="copyUrl('{{ $file['url'] }}')"
                                        title="کپی لینک"
                                        class="p-1.5 rounded-lg text-gray-500 hover:bg-blue-50 hover:text-blue-600 transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                                    </svg>
                                </button>
                                <a href="{{ $file['url'] }}" target="_blank"
                                   title="مشاهده"
                                   class="p-1.5 rounded-lg text-gray-500 hover:bg-blue-50 hover:text-blue-600 transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                    </svg>
                                </a>
                                <button type="button"
                                        @click="confirmDelete('{{ $file['path'] }}', '{{ $file['name'] }}')"
                                        title="حذف"
                                        class="p-1.5 rounded-lg text-gray-500 hover:bg-red-50 hover:text-red-600 transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    {{-- ===================== صفحه‌بندی ===================== --}}
    @php $totalPages = (int) ceil($total / $perPage); @endphp
    @if($totalPages > 1)
        <div class="flex items-center justify-between mt-6">
            <p class="text-sm text-gray-500">
                نمایش {{ ($currentPage - 1) * $perPage + 1 }} تا {{ min($currentPage * $perPage, $total) }} از {{ $total }} مورد
            </p>
            <div class="flex items-center gap-1">
                @if($currentPage > 1)
                    <a href="{{ request()->fullUrlWithQuery(['page' => 1]) }}"
                       class="p-2 text-sm border border-gray-200 rounded-lg hover:bg-gray-50 transition" title="اول">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/>
                        </svg>
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['page' => $currentPage - 1]) }}"
                       class="px-3 py-2 text-sm border border-gray-200 rounded-lg hover:bg-gray-50 transition">
                        قبلی
                    </a>
                @endif

                @for($i = max(1, $currentPage - 2); $i <= min($totalPages, $currentPage + 2); $i++)
                    <a href="{{ request()->fullUrlWithQuery(['page' => $i]) }}"
                       class="px-3 py-2 text-sm border rounded-lg transition
                              {{ $i === $currentPage ? 'bg-blue-600 text-white border-blue-600' : 'border-gray-200 hover:bg-gray-50' }}">
                        {{ $i }}
                    </a>
                @endfor

                @if($currentPage < $totalPages)
                    <a href="{{ request()->fullUrlWithQuery(['page' => $currentPage + 1]) }}"
                       class="px-3 py-2 text-sm border border-gray-200 rounded-lg hover:bg-gray-50 transition">
                        بعدی
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['page' => $totalPages]) }}"
                       class="p-2 text-sm border border-gray-200 rounded-lg hover:bg-gray-50 transition" title="آخر">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7"/>
                        </svg>
                    </a>
                @endif
            </div>
        </div>
    @endif

</div>

{{-- ===================== پنل جزئیات فایل (slide-in از راست) ===================== --}}
<div x-data="mediaDetail()"
     x-show="detail !== null"
     x-transition:enter="transition ease-out duration-300"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-200"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="fixed inset-0 z-50 flex"
     @keydown.escape.window="closeDetail()"
     style="display:none;">

    {{-- Backdrop --}}
    <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="closeDetail()"></div>

    {{-- پنل کناری --}}
    <div class="absolute left-0 top-0 h-full w-full max-w-sm bg-white shadow-2xl flex flex-col"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="-translate-x-full"
         x-transition:enter-end="translate-x-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="translate-x-0"
         x-transition:leave-end="-translate-x-full">

        {{-- هدر پنل --}}
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
            <h3 class="font-semibold text-gray-800 text-sm">جزئیات پرونده</h3>
            <button @click="closeDetail()"
                    class="text-gray-400 hover:text-gray-600 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- محتوای پنل --}}
        <div class="flex-1 overflow-y-auto p-5 space-y-5">

            {{-- پیش‌نمایش --}}
            <div class="bg-gray-50 rounded-xl overflow-hidden flex items-center justify-center min-h-48 max-h-64">
                <template x-if="detail && ['jpg','jpeg','png','gif','webp'].includes(detail.extension)">
                    <img :src="detail?.url" :alt="detail?.name"
                         class="max-w-full max-h-64 object-contain">
                </template>
                <template x-if="detail && detail.type === 'video'">
                    <div class="flex flex-col items-center gap-2 text-gray-400 py-8">
                        <svg class="w-12 h-12" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M8 5v14l11-7z"/>
                        </svg>
                        <span class="text-xs">فایل ویدیویی</span>
                    </div>
                </template>
                <template x-if="detail && detail.type === 'document'">
                    <div class="flex flex-col items-center gap-2 text-gray-400 py-8">
                        <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                  d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                        </svg>
                        <span class="text-xs uppercase font-bold" x-text="detail?.extension"></span>
                    </div>
                </template>
            </div>

            {{-- اطلاعات فایل --}}
            <div class="space-y-3">
                <div class="flex flex-col gap-0.5">
                    <span class="text-xs text-gray-400 font-medium uppercase tracking-wide">نام پرونده</span>
                    <span class="text-sm text-gray-800 font-medium break-all" x-text="detail?.name"></span>
                </div>
                <div class="flex flex-col gap-0.5">
                    <span class="text-xs text-gray-400 font-medium uppercase tracking-wide">نوع</span>
                    <span class="text-sm text-gray-700" x-text="detail?.type"></span>
                </div>
                <div class="flex flex-col gap-0.5">
                    <span class="text-xs text-gray-400 font-medium uppercase tracking-wide">اندازه</span>
                    <span class="text-sm text-gray-700" x-text="detail?.size_human"></span>
                </div>
                <div class="flex flex-col gap-0.5">
                    <span class="text-xs text-gray-400 font-medium uppercase tracking-wide">تاریخ آپلود</span>
                    <span class="text-sm text-gray-700" x-text="detail?.date_human"></span>
                </div>
                <div class="flex flex-col gap-0.5" x-show="detail?.folder">
                    <span class="text-xs text-gray-400 font-medium uppercase tracking-wide">پوشه</span>
                    <span class="text-sm text-gray-700" x-text="detail?.folder"></span>
                </div>

                {{-- آدرس URL --}}
                <div class="flex flex-col gap-1.5">
                    <span class="text-xs text-gray-400 font-medium uppercase tracking-wide">آدرس URL</span>
                    <div class="flex items-center gap-2">
                        <input type="text" :value="detail?.url" readonly
                               class="flex-1 text-xs border border-gray-200 rounded-lg px-3 py-2 bg-gray-50 ltr truncate focus:outline-none focus:ring-1 focus:ring-blue-300">
                        <button @click="copyUrl(detail?.url)"
                                class="flex-shrink-0 p-2 bg-gray-100 hover:bg-blue-100 hover:text-blue-600 rounded-lg transition"
                                title="کپی">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- پاورقی پنل --}}
        <div class="px-5 py-4 border-t border-gray-100 flex gap-2">
            <a :href="detail?.url" target="_blank"
               class="flex-1 inline-flex items-center justify-center gap-2 border border-gray-200 hover:bg-gray-50 text-gray-700 text-sm py-2 rounded-lg transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                </svg>
                مشاهده
            </a>
            <button @click="confirmDelete(detail?.path, detail?.name); closeDetail()"
                    class="flex-1 inline-flex items-center justify-center gap-2 bg-red-50 hover:bg-red-100 text-red-600 text-sm py-2 rounded-lg transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
                حذف
            </button>
        </div>
    </div>
</div>

{{-- ===================== اعلان کپی ===================== --}}
<div x-data="copyNotify()"
     x-show="show"
     x-transition
     style="display:none;"
     class="fixed bottom-6 right-6 z-50 flex items-center gap-2 bg-gray-900 text-white text-sm px-4 py-2.5 rounded-lg shadow-lg">
    <svg class="w-4 h-4 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
    </svg>
    لینک کپی شد
</div>

{{-- ===================== فرم‌های مخفی برای حذف ===================== --}}
<form id="deleteForm" method="POST" style="display:none;">
    @csrf @method('DELETE')
    <input type="hidden" name="path" id="deleteFormPath">
</form>

<form id="bulkDeleteForm" method="POST"
      action="{{ route('admin.media.destroy', ['medium' => '__bulk__']) }}"
      style="display:none;">
    @csrf @method('DELETE')
    <input type="hidden" name="bulk" value="1">
    <div id="bulkDeletePaths"></div>
</form>

@endsection

@push('scripts')
<script>
// ===================== Alpine: Media Manager =====================
function mediaManager() {
    return {
        // آپلود
        showUpload:    false,
        dragOver:      false,
        uploading:     false,
        uploadSuccess: false,
        uploadFolder:  '{{ request('folder', 'general') }}',
        queue:         [],

        // دسته‌جمعی
        bulkMode: false,
        selected: [],

        init() {},

        // ===================== آپلود =====================
        handleFiles(files) {
            Array.from(files).forEach(file => {
                const reader = new FileReader();
                reader.onload = e => {
                    this.queue.push({
                        file,
                        name: file.name,
                        preview: file.type.startsWith('image/') ? e.target.result : null,
                        progress: 0,
                        status: 'waiting',
                        error: '',
                    });
                };
                reader.readAsDataURL(file);
            });
            this.showUpload = true;
        },

        handleDrop(event) {
            this.dragOver = false;
            this.handleFiles(event.dataTransfer.files);
        },

        async uploadAll() {
            this.uploading = true;
            this.uploadSuccess = false;

            for (let item of this.queue) {
                if (item.status === 'done') continue;
                item.status = 'uploading';

                const formData = new FormData();
                formData.append('file', item.file);
                formData.append('folder', this.uploadFolder || 'general');
                formData.append('_token', '{{ csrf_token() }}');

                try {
                    const response = await fetch('{{ route('admin.media.store') }}', {
                        method: 'POST',
                        body: formData,
                    });
                    const result = await response.json();

                    if (result.success) {
                        item.status   = 'done';
                        item.progress = 100;
                    } else {
                        item.status = 'error';
                        item.error  = result.message || 'خطا در آپلود';
                    }
                } catch {
                    item.status = 'error';
                    item.error  = 'خطای شبکه';
                }
            }

            this.uploading = false;
            if (this.queue.every(i => i.status === 'done')) {
                this.uploadSuccess = true;
                setTimeout(() => location.reload(), 1500);
            }
        },

        // ===================== انتخاب دسته‌جمعی =====================
        toggleSelect(path) {
            const idx = this.selected.indexOf(path);
            if (idx === -1) this.selected.push(path);
            else this.selected.splice(idx, 1);
        },

        selectAll() {
            this.selected = @json($paginated->pluck('path')->values());
        },

        clearAll() {
            this.selected = [];
        },

        // ===================== جزئیات فایل =====================
        openDetail(file) {
            document.dispatchEvent(new CustomEvent('media:openDetail', { detail: file }));
        },

        // ===================== حذف =====================
        confirmDelete(path, name) {
            if (!confirm('فایل «' + name + '» حذف شود؟')) return;
            const form = document.getElementById('deleteForm');
            form.action = '{{ url('admin/media') }}/' + encodeURIComponent(name.replace(/\.[^.]+$/, ''));
            document.getElementById('deleteFormPath').value = path;
            form.submit();
        },

        confirmBulkDelete() {
            if (this.selected.length === 0) return;
            if (!confirm(this.selected.length + ' فایل حذف شود؟')) return;

            const container = document.getElementById('bulkDeletePaths');
            container.innerHTML = '';
            this.selected.forEach(path => {
                const input = document.createElement('input');
                input.type  = 'hidden';
                input.name  = 'paths[]';
                input.value = path;
                container.appendChild(input);
            });
            document.getElementById('bulkDeleteForm').submit();
        },

        // ===================== کپی URL =====================
        copyUrl(url) {
            navigator.clipboard.writeText(url).then(() => {
                document.dispatchEvent(new CustomEvent('media:copied'));
            });
        },
    };
}

// ===================== Alpine: جزئیات پنل =====================
function mediaDetail() {
    return {
        detail: null,

        init() {
            document.addEventListener('media:openDetail', (e) => {
                this.detail = e.detail;
            });
        },

        closeDetail() {
            this.detail = null;
        },

        copyUrl(url) {
            if (!url) return;
            navigator.clipboard.writeText(url).then(() => {
                document.dispatchEvent(new CustomEvent('media:copied'));
            });
        },

        confirmDelete(path, name) {
            if (!path || !name) return;
            if (!confirm('فایل «' + name + '» حذف شود؟')) return;
            const form = document.getElementById('deleteForm');
            form.action = '{{ url('admin/media') }}/' + encodeURIComponent(name.replace(/\.[^.]+$/, ''));
            document.getElementById('deleteFormPath').value = path;
            form.submit();
        },
    };
}

// ===================== Alpine: اعلان کپی =====================
function copyNotify() {
    return {
        show: false,
        init() {
            document.addEventListener('media:copied', () => {
                this.show = true;
                setTimeout(() => { this.show = false; }, 2000);
            });
        },
    };
}
</script>
@endpush
