@extends('admin.layouts.app')

@section('title', 'دسترسی مربی · '.$member->name)
@section('page-title', 'دسترسی مربی · '.$member->name)

@section('content')
    <a class="text-sm text-blue-700 hover:underline" href="{{ route('admin.academy.instructors.index') }}">همهٔ مربیان</a>
    <section class="mt-4 rounded-xl border border-gray-200 bg-white p-5">
        <form method="POST" action="{{ route('admin.academy.instructors.update', $member) }}" class="space-y-4">
            @csrf
            @method('PATCH')
            <label for="instructor-email" class="flex items-center gap-3 text-sm text-gray-700">
                <span class="w-28 shrink-0">ایمیل حساب مدرس</span>
                <input type="email" name="email" id="instructor-email" dir="ltr" value="{{ old('email', $email) }}" required class="min-w-0 w-full max-w-xl rounded-lg border-gray-300 text-sm">
            </label>
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">ذخیرهٔ دسترسی</button>
        </form>
        @if($email)
            <form method="POST" action="{{ route('admin.academy.instructors.update', $member) }}" class="mt-4 border-t border-gray-200 pt-4">
                @csrf
                @method('PATCH')
                <button type="submit" class="rounded-lg border border-red-200 px-4 py-2 text-sm text-red-700 hover:bg-red-50">قطع دسترسی این حساب</button>
            </form>
        @endif
        @if($canImpersonate)
            <form method="POST" action="{{ route('admin.academy.instructors.impersonate', $member) }}" class="mt-4 border-t border-gray-200 pt-4">
                @csrf
                <button type="submit" class="rounded-lg border border-blue-200 px-4 py-2 text-sm font-medium text-blue-700 hover:bg-blue-50">ورود به جای مدرس</button>
            </form>
        @endif
    </section>
@endsection
