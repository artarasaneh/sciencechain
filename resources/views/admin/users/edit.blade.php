@extends('admin.layouts.app')

@section('title', 'ویرایش: ' . $user->name)
@section('page-title', 'ویرایش کاربر')

@section('content')

<div class="flex items-center gap-2 text-sm text-gray-500 mb-5">
    <a href="{{ route('admin.users.index') }}" class="hover:text-blue-600">کاربران</a>
    <span>/</span>
    <a href="{{ route('admin.users.show', $user) }}" class="hover:text-blue-600">{{ $user->name }}</a>
    <span>/</span>
    <span class="text-gray-700">ویرایش</span>
</div>

<form method="POST" action="{{ route('admin.users.update', $user) }}" enctype="multipart/form-data" id="edit-user-form">
    @csrf @method('PUT')

    <div class="flex gap-5 items-start">

        {{-- ستون اصلی --}}
        <div class="flex-1 space-y-4">

            {{-- اطلاعات اصلی --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-4">اطلاعات اصلی</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">نام <span class="text-red-500">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                               required>
                        @error('name')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">نام نمایشی</label>
                        <input type="text" name="display_name" value="{{ old('display_name', $user->display_name) }}"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">ایمیل <span class="text-red-500">*</span></label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 ltr"
                               required>
                        @error('email')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">شماره تلفن</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 ltr">
                    </div>
                </div>
            </div>

            {{-- رمز عبور (اختیاری) --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-1">رمز عبور</h3>
                <p class="text-xs text-gray-400 mb-4">اگر نمی‌خواهید رمز را تغییر دهید، این بخش را خالی بگذارید.</p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">رمز عبور جدید</label>
                        <input type="password" name="password"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 ltr">
                        @error('password')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-gray-400 mt-1">حداقل ۸ کاراکتر، شامل حرف و عدد</p>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">تکرار رمز عبور جدید</label>
                        <input type="password" name="password_confirmation"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 ltr">
                    </div>
                </div>
            </div>

            {{-- آواتار --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">تصویر پروفایل</h3>
                <div class="flex items-center gap-4">
                    <img id="avatarPreview" src="{{ $user->avatar_url }}" alt="{{ $user->name }}"
                         onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($user->name) }}&background=random&color=fff&size=128'"
                         class="w-16 h-16 rounded-full object-cover border-2 border-gray-100 flex-shrink-0">
                    <div>
                        <input type="file" name="avatar" id="avatarInput"
                               accept="image/jpeg,image/png,image/webp"
                               class="hidden">
                        <button type="button"
                                onclick="document.getElementById('avatarInput').click()"
                                class="border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm px-4 py-2 rounded-lg transition">
                            انتخاب تصویر
                        </button>
                        <p class="text-xs text-gray-400 mt-1">JPG، PNG، WebP — حداکثر ۲ مگابایت</p>
                        @error('avatar')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- بیوگرافی --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <label class="block text-sm font-medium text-gray-700 mb-2">بیوگرافی</label>
                <textarea name="bio" rows="4"
                          class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('bio', $user->bio) }}</textarea>
            </div>

            {{-- اطلاعات --}}
            <div class="bg-gray-50 rounded-xl border border-gray-100 p-4 text-xs text-gray-500 flex flex-wrap gap-4">
                <span>عضویت: {{ $user->created_at->format('Y/m/d H:i') }}</span>
                <span>آخرین ورود: {{ $user->last_login_at ? $user->last_login_at->format('Y/m/d H:i') : 'هرگز' }}</span>
                <span>تعداد پست: {{ $user->posts_count }}</span>
                <span>تعداد دیدگاه: {{ $user->comments_count }}</span>
            </div>

        </div>

        {{-- سایدبار --}}
        <div class="w-72 flex-shrink-0 space-y-4">

            {{-- ذخیره --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 space-y-2">
                <button type="submit" form="edit-user-form"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium py-2.5 rounded-lg transition">
                    ذخیره تغییرات
                </button>
                <a href="{{ route('admin.users.show', $user) }}"
                   class="block w-full text-center border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm font-medium py-2 rounded-lg transition">
                    انصراف
                </a>
                @unless($user->id === auth()->id() || $user->hasRole('super-admin'))
                    <button type="submit" form="delete-user-form"
                            class="w-full text-red-500 hover:bg-red-50 text-sm py-2 rounded-lg transition">
                        حذف کاربر
                    </button>
                @endunless
            </div>

            {{-- نقش --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">نقش کاربر <span class="text-red-500">*</span></h3>
                <select name="role"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @foreach($roles as $role)
                        <option value="{{ $role->name }}"
                                {{ old('role', $currentRole) === $role->name ? 'selected' : '' }}>
                            {{ $role->name }}
                        </option>
                    @endforeach
                </select>
                @error('role')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- تنظیمات --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                <h3 class="text-sm font-semibold text-gray-700 mb-3">تنظیمات</h3>
                <label class="flex items-center gap-2 cursor-pointer select-none">
                    {{-- چک‌باکس تیک‌نخورده چیزی نمی‌فرستد؛ بدون این فیلد «غیرفعال» هرگز به کنترلر نمی‌رسید --}}
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1"
                           class="w-4 h-4 text-blue-600 rounded border-gray-300"
                           {{ old('is_active', $user->is_active) ? 'checked' : '' }}>
                    <span class="text-sm text-gray-700">حساب کاربری فعال باشد</span>
                </label>
                @error('is_active')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </div>
</form>

{{-- فرم حذف — خارج از فرم ویرایش تا nested form نشود --}}
@unless($user->id === auth()->id() || $user->hasRole('super-admin'))
    <form id="delete-user-form" method="POST" action="{{ route('admin.users.destroy', $user) }}"
          onsubmit="return confirm('کاربر «{{ $user->name }}» حذف شود؟')">
        @csrf @method('DELETE')
    </form>
@endunless

@endsection

@push('scripts')
<script>
    document.getElementById('avatarInput').addEventListener('change', function (e) {
        const file = e.target.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = ev => document.getElementById('avatarPreview').src = ev.target.result;
        reader.readAsDataURL(file);
    });
</script>
@endpush
