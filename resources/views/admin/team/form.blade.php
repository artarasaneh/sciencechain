@extends('admin.layouts.app')

@php $isNew = ! $member->exists; $socials = (array) ($member->socials ?? []); @endphp
@php
    $academyProfile = request()->routeIs('admin.academy.instructors.*');
    $profileRoutes = $academyProfile ? 'admin.academy.instructors.' : 'admin.teams.';
    $profileTitle = $academyProfile
        ? ($isNew ? 'مدرس جدید' : 'ویرایش پروفایل مدرس')
        : ($isNew ? 'عضو جدید تیم' : 'ویرایش عضو تیم');
@endphp
@section('title', $profileTitle)
@section('page-title', $profileTitle)

@section('content')
@if(session('success'))<div class="mb-4 p-3 bg-green-50 text-green-700 rounded-lg text-sm">{{ session('success') }}</div>@endif
@if($errors->any())<div class="mb-4 p-3 bg-red-50 text-red-700 rounded-lg text-sm">{{ $errors->first() }}</div>@endif
@unless($isNew)
    @if($member->status === 'published')
        <p class="mb-3 text-sm text-gray-500">آدرس صفحه: <a href="{{ route('teams.show', $member->slug) }}" target="_blank" dir="ltr" class="text-blue-600">{{ urldecode(route('teams.show', $member->slug)) }}</a></p>
    @endif
@endunless
<form method="POST" enctype="multipart/form-data" action="{{ $isNew ? route($profileRoutes.'store') : route($profileRoutes.($academyProfile ? 'profile' : 'update'), $member) }}" class="space-y-5 max-w-3xl">
    @csrf @unless($isNew) @method('PUT') @endunless

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
        <div class="grid grid-cols-2 gap-4">
            <div><label class="block text-sm mb-1">نام</label><input name="name" value="{{ old('name', $member->name) }}" required class="w-full border rounded-lg px-3 py-2 text-sm"></div>
            <div><label class="block text-sm mb-1">سمت</label><input name="position" value="{{ old('position', $member->position) }}" class="w-full border rounded-lg px-3 py-2 text-sm"></div>
        </div>
        <div><label class="block text-sm mb-1">نامک (اختیاری)</label><input name="slug" dir="ltr" value="{{ old('slug', $member->slug) }}" class="w-full border rounded-lg px-3 py-2 text-sm"></div>
        <div><label class="block text-sm mb-1">معرفی کوتاه (جعبه‌ی نویسنده‌ی پایین نوشته‌ها؛ حداکثر ۳۰۰ حرف)</label><textarea name="short_bio" rows="3" maxlength="300" class="w-full border rounded-lg px-3 py-2 text-sm" style="min-height:76px">{{ old('short_bio', $member->short_bio) }}</textarea></div>
        <div><label class="block text-sm mb-1">معرفی پروفایل (کنار عکس؛ بدون محدودیت طول، هر خط = یک بند)</label><textarea name="description" rows="6" class="w-full border rounded-lg px-3 py-2 text-sm" style="min-height:140px">{{ old('description', $member->description) }}</textarea></div>
        <div><label class="block text-sm mb-1">درباره (HTML)</label><textarea name="content" rows="8" class="w-full border rounded-lg px-3 py-2 text-sm" style="min-height:160px">{{ old('content', $member->content) }}</textarea></div>
        <div>
            <label class="block text-sm mb-1">تصویر</label>
            @if($member->photoUrl())<img src="{{ $member->photoUrl() }}" class="h-24 rounded mb-2" alt="">@endif
            <input type="file" name="photo" accept="image/*" class="text-sm">
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
        <h3 class="text-sm font-bold text-gray-700">اطلاعات تماس</h3>
        <div class="grid grid-cols-2 gap-4">
            <div><label class="block text-sm mb-1">تلفن</label><input name="phone" dir="ltr" value="{{ old('phone', $member->phone) }}" class="w-full border rounded-lg px-3 py-2 text-sm"></div>
            <div><label class="block text-sm mb-1">ایمیل</label><input name="email" type="email" dir="ltr" value="{{ old('email', $member->email) }}" class="w-full border rounded-lg px-3 py-2 text-sm"></div>
            <div><label class="block text-sm mb-1">نشانی</label><input name="address" value="{{ old('address', $member->address) }}" class="w-full border rounded-lg px-3 py-2 text-sm"></div>
            <div><label class="block text-sm mb-1">شهر</label><input name="location" value="{{ old('location', $member->location) }}" class="w-full border rounded-lg px-3 py-2 text-sm"></div>
            <div class="col-span-2"><label class="block text-sm mb-1">وب‌سایت</label><input name="website" type="url" dir="ltr" value="{{ old('website', $member->website) }}" class="w-full border rounded-lg px-3 py-2 text-sm"></div>
        </div>
        <div class="grid grid-cols-2 gap-4">
            @foreach(\App\Models\TeamMember::SOCIALS as $key => [$label, $icon])
                <div><label class="block text-sm mb-1"><i class="{{ $icon }} ml-1"></i>{{ $label }}</label><input name="socials[{{ $key }}]" type="url" dir="ltr" value="{{ old('socials.' . $key, $socials[$key] ?? '') }}" class="w-full border rounded-lg px-3 py-2 text-sm"></div>
            @endforeach
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
        <h3 class="text-sm font-bold text-gray-700">سئو</h3>
        <div><label class="block text-sm mb-1">ایمیل حساب نویسنده — نوشته‌های کاربری با این ایمیل به این صفحه وصل می‌شوند (نمایش داده نمی‌شود)</label><input name="user_email" type="email" dir="ltr" value="{{ old('user_email', $member->user_email) }}" class="w-full border rounded-lg px-3 py-2 text-sm"></div>
        <div><label class="block text-sm mb-1">عنوان سئو (خالی = نام)</label><input name="seo_title" value="{{ old('seo_title', $member->seo_title) }}" class="w-full border rounded-lg px-3 py-2 text-sm"></div>
        <div><label class="block text-sm mb-1">توضیحات متا (خالی = معرفی کوتاه)</label><textarea name="seo_description" rows="2" maxlength="400" class="w-full border rounded-lg px-3 py-2 text-sm" style="min-height:60px">{{ old('seo_description', $member->seo_description) }}</textarea></div>
        <div>
            <label class="block text-sm mb-1">ایندکس در موتورهای جستجو</label>
            @php $robots = old('robots', $member->noindex ? 'noindex' : 'index'); @endphp
            <select name="robots" class="w-full border rounded-lg px-3 py-2 text-sm">
                <option value="index" @selected($robots === 'index')>ایندکس (index) — در نتایج گوگل و نقشه‌ی سایت</option>
                <option value="noindex" @selected($robots === 'noindex')>نوایندکس (noindex) — خارج از نتایج گوگل و نقشه‌ی سایت</option>
            </select>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="grid grid-cols-2 gap-4">
            <div><label class="block text-sm mb-1">وضعیت</label><select name="status" class="w-full border rounded-lg px-3 py-2 text-sm"><option value="published" @selected(old('status', $member->status) === 'published')>منتشرشده</option><option value="draft" @selected(old('status', $member->status) === 'draft')>پیش‌نویس</option></select></div>
            <div><label class="block text-sm mb-1">ترتیب</label><input type="number" name="sort_order" min="0" value="{{ old('sort_order', $member->sort_order ?? 0) }}" class="w-full border rounded-lg px-3 py-2 text-sm"></div>
        </div>
    </div>

    <button class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2 rounded-lg">ذخیره</button>
</form>
@endsection
