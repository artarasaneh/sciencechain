@extends('admin.layouts.app')

@section('title', 'ویرایش پروفایل')
@section('page-title', 'پروفایل من')

@section('content')

<form method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data">
    @csrf @method('PUT')

    <div class="flex gap-5 items-start">

        {{-- ستون اصلی --}}
        <div class="flex-1 space-y-4">

            {{-- تصویر و اطلاعات کاربر --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-4">تصویر پروفایل</h3>
                <div class="flex items-center gap-5">
                    <img id="avatarPreview" src="{{ $user->avatar_url }}" alt="{{ $user->name }}"
                         onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($user->name) }}&background=random&color=fff&size=128'"
                         class="w-20 h-20 rounded-full object-cover border-2 border-gray-100 flex-shrink-0">
                    <div>
                        <input type="file" name="avatar" id="avatarInput"
                               accept="image/jpeg,image/png,image/webp"
                               class="hidden">
                        <button type="button"
                                onclick="document.getElementById('avatarInput').click()"
                                class="border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm px-4 py-2 rounded-lg transition">
                            انتخاب تصویر جدید
                        </button>
                        <p class="text-xs text-gray-400 mt-1">JPG، PNG، WebP — حداکثر ۲ مگابایت</p>
                        @error('avatar')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- اطلاعات شخصی --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-4">اطلاعات شخصی</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                    <div>
                        <label class="block text-xs text-gray-500 mb-1">نام کاربری</label>
                        <input type="text" value="{{ $user->name }}"
                               class="w-full border border-gray-100 bg-gray-50 rounded-lg px-3 py-2 text-sm text-gray-400 cursor-not-allowed"
                               disabled>
                        <p class="text-xs text-gray-400 mt-1">نام کاربری قابل تغییر نیست</p>
                    </div>

                    <div>
                        <label class="block text-xs text-gray-500 mb-1">ایمیل</label>
                        <input type="email" value="{{ $user->email }}"
                               class="w-full border border-gray-100 bg-gray-50 rounded-lg px-3 py-2 text-sm text-gray-400 cursor-not-allowed ltr"
                               disabled>
                    </div>

                    <div>
                        <label class="block text-xs text-gray-500 mb-1">نام نمایشی</label>
                        <input type="text" name="display_name"
                               value="{{ old('display_name', $user->display_name) }}"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        @error('display_name')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs text-gray-500 mb-1">شماره تلفن</label>
                        <input type="text" name="phone"
                               value="{{ old('phone', $user->phone) }}"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 ltr">
                        @error('phone')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                </div>

                <div class="mt-4">
                    <label class="block text-xs text-gray-500 mb-1">
                        بیوگرافی
                        <span id="bioCount" class="text-gray-400 mr-1">{{ strlen(old('bio', $user->bio ?? '')) }}/500</span>
                    </label>
                    <textarea name="bio" id="bioTextarea" rows="4" maxlength="500"
                              class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none">{{ old('bio', $user->bio) }}</textarea>
                    @error('bio')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- تغییر رمز عبور --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-1">تغییر رمز عبور</h3>
                <p class="text-xs text-gray-400 mb-4">اگر نمی‌خواهید رمز را تغییر دهید، این بخش را خالی بگذارید.</p>

                <div class="space-y-3">
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">رمز عبور فعلی</label>
                        <input type="password" name="current_password"
                               class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 ltr"
                               autocomplete="current-password">
                        @error('current_password')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">رمز عبور جدید</label>
                            <input type="password" name="new_password"
                                   class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 ltr"
                                   autocomplete="new-password">
                            @error('new_password')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                            <p class="text-xs text-gray-400 mt-1">حداقل ۸ کاراکتر، شامل حرف و عدد</p>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">تکرار رمز عبور جدید</label>
                            <input type="password" name="new_password_confirmation"
                                   class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 ltr"
                                   autocomplete="new-password">
                        </div>
                    </div>
                </div>
            </div>

            {{-- اطلاعات حساب --}}
            <div class="bg-gray-50 rounded-xl border border-gray-100 p-4 text-xs text-gray-500 flex flex-wrap gap-4">
                <span>نقش: <span class="font-medium text-gray-700">{{ $user->roles->first()?->name ?? '—' }}</span></span>
                <span>عضویت: {{ $user->created_at->format('Y/m/d H:i') }}</span>
                <span>آخرین ورود: {{ $user->last_login_at ? $user->last_login_at->format('Y/m/d H:i') : 'هرگز' }}</span>
            </div>

        </div>

        {{-- سایدبار --}}
        <div class="w-72 flex-shrink-0 space-y-4">

            {{-- ذخیره --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 space-y-2">
                <button type="submit"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium py-2.5 rounded-lg transition">
                    ذخیره تغییرات
                </button>
                <a href="{{ route('admin.dashboard') }}"
                   class="block w-full text-center border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm font-medium py-2 rounded-lg transition">
                    انصراف
                </a>
            </div>

            {{-- راهنما --}}
            <div class="bg-blue-50 rounded-xl border border-blue-100 p-4">
                <p class="text-xs text-blue-700 leading-relaxed">
                    نام نمایشی در مطالب منتشرشده به‌جای نام کاربری نمایش داده می‌شود.
                    برای تغییر رمز عبور، ابتدا رمز فعلی را وارد کنید.
                </p>
            </div>

        </div>
    </div>
</form>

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

    const bioTextarea = document.getElementById('bioTextarea');
    bioTextarea.addEventListener('input', () => {
        document.getElementById('bioCount').textContent = bioTextarea.value.length + '/500';
    });
</script>
@endpush
