@extends('admin.layouts.app')

@section('title', 'استادان آکادمی')
@section('page-title', 'استادان آکادمی')
@section('content')
    <a class="text-sm text-blue-700" href="{{ route('admin.academy.instructors.create') }}">افزودن پروفایل مدرس</a>
    @error('email') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
    <ul class="mt-4 divide-y rounded-xl border border-gray-200 bg-white">
        @foreach($members as $member)
            <li class="p-4">
                <a class="font-medium text-blue-700" href="{{ route('admin.academy.instructors.edit', $member) }}">{{ $member->name }}</a>
                <span class="ms-2 text-sm text-gray-600">{{ $counts[$member->id] ?? 0 }} دوره</span>
                <form method="POST" action="{{ route('admin.academy.instructors.update', $member) }}" class="mt-3 flex flex-wrap items-center gap-3">
                    @csrf @method('PATCH')
                    <label class="text-sm" for="account-{{ $member->id }}">ایمیل حساب مدرس</label>
                    <input type="email" name="email" id="account-{{ $member->id }}" dir="ltr"
                           value="{{ $accounts[$member->id] ?? '' }}" class="rounded-lg border-gray-300 text-sm">
                    <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white">ذخیرهٔ دسترسی</button>
                </form>
            </li>
        @endforeach
    </ul>
    <div class="mt-4">{{ $members->links() }}</div>
@endsection
