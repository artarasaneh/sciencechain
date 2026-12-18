@extends('admin.layouts.app')

@section('title', 'مربیان آکادمی')
@section('page-title', 'مربیان آکادمی')

@section('content')
    @php
        use App\Support\JalaliDate;
        use Modules\Academy\Support\CoursePrice;
        use Modules\Academy\Support\InstructorDirectory;

        $index = route('admin.academy.instructors.index');
        $control = 'min-w-0 w-full rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500';
        $states = InstructorDirectory::STATES;
        $statusColors = ['active' => 'text-green-700', 'unlinked' => 'text-amber-700', 'inactive' => 'text-red-700'];
    @endphp
    <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach([
            ['total', 'کل مربیان', 'mdi-account-group', 'bg-blue-100 text-blue-700'],
            ['active', $states['active'], 'mdi-account-check', 'bg-green-100 text-green-700'],
            ['unlinked', $states['unlinked'], 'mdi-account-question', 'bg-amber-100 text-amber-800'],
            ['inactive', $states['inactive'], 'mdi-account-off', 'bg-red-100 text-red-700'],
        ] as [$key, $label, $icon, $color])
            <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-white p-3 sm:p-4">
                <i class="mdi {{ $icon }} {{ $color }} flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-xl sm:h-12 sm:w-12" aria-hidden="true"></i>
                <div>
                    <dt class="text-sm text-gray-600">{{ $label }}</dt>
                    <dd class="text-xl font-semibold text-gray-900">{{ $counts[$key] }}</dd>
                </div>
            </div>
        @endforeach
    </dl>

    <form method="GET" action="{{ $index }}" class="mt-4 rounded-xl border border-gray-200 bg-white p-4">
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <span class="w-24 shrink-0">جست‌وجو</span>
                <input type="search" name="q" maxlength="120" value="{{ $filters['q'] ?? '' }}" placeholder="نام، ایمیل یا تلفن" class="{{ $control }}">
            </label>
            @foreach(['from' => 'تاریخ شروع', 'to' => 'تاریخ پایان'] as $name => $label)
                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <span class="w-24 shrink-0">{{ $label }}</span>
                    <input type="date" name="{{ $name }}" value="{{ $filters[$name] ?? '' }}" class="{{ $control }}">
                </label>
            @endforeach
            <div class="flex items-center gap-2 text-sm text-gray-700">
                <label class="w-24 shrink-0" for="instructor-filter-status">وضعیت</label>
                <select id="instructor-filter-status" name="status" class="{{ $control }}">
                    <option value="">همهٔ وضعیت‌ها</option>
                    @foreach($states as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2 text-sm text-gray-700">
                <label class="w-24 shrink-0" for="instructor-filter-sort">مرتب‌سازی</label>
                <select id="instructor-filter-sort" name="sort" class="{{ $control }}">
                    @foreach(InstructorDirectory::SORTS as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['sort'] ?? 'recent') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">نمایش نتایج</button>
                <a href="{{ $index }}" class="text-sm text-gray-700 hover:underline">پاک کردن فیلترها</a>
            </div>
        </div>
    </form>

    <div class="mt-4 rounded-xl border border-gray-200 bg-white">
        <div class="flex flex-wrap items-center justify-between gap-3 p-4">
            <a href="{{ route('admin.academy.instructors.export', $filters) }}" class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-blue-700 hover:bg-gray-50">
                <i class="mdi mdi-download" aria-hidden="true"></i>خروجی CSV برای Excel
            </a>
            <a href="{{ route('admin.academy.instructors.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">افزودن مربی</a>
        </div>
        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="جدول مربیان آکادمی">
            <table class="w-full min-w-[54rem] text-center text-sm text-gray-700">
                <thead class="bg-gray-100 text-gray-700">
                    <tr>
                        <th scope="col" class="p-3">شناسه</th>
                        <th scope="col" class="w-1/4 p-3 text-start">نام و تماس</th>
                        <th scope="col" class="p-3">دوره‌ها</th>
                        <th scope="col" class="p-3">فروش دوره</th>
                        <th scope="col" class="p-3">خرید دوره</th>
                        <th scope="col" class="p-3">تاریخ ثبت</th>
                        <th scope="col" class="p-3">وضعیت دسترسی</th>
                        <th scope="col" class="p-3">اقدامات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($members as $member)
                        @php
                            $state = InstructorDirectory::state($member);
                            $photo = $member->photoUrl();
                            $phone = $member->phone ?: $member->account_phone;
                            $contactEmail = $member->email ?: $member->account_email;
                        @endphp
                        <tr class="align-middle odd:bg-white even:bg-gray-50">
                            <td class="p-3"><bdi>{{ $member->id }}</bdi></td>
                            <td class="p-3 text-start">
                                <div class="flex items-center gap-3">
                                    @if($photo)
                                        <img src="{{ $photo }}" width="44" height="44" loading="lazy" alt="" class="h-11 w-11 shrink-0 rounded-full object-cover">
                                    @else
                                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-blue-100 font-semibold text-blue-800" aria-hidden="true">{{ mb_substr($member->name, 0, 1) }}</span>
                                    @endif
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.academy.instructors.edit', $member) }}" class="font-semibold text-blue-700 hover:underline">{{ $member->name }}</a>
                                        @if($phone)
                                            <bdi class="block text-xs text-gray-600">{{ $phone }}</bdi>
                                        @endif
                                        @if($contactEmail)
                                            <bdi class="block break-all text-xs text-gray-600">{{ $contactEmail }}</bdi>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="p-3">{{ $member->courses_count }}</td>
                            <td class="whitespace-nowrap p-3">
                                <strong class="text-blue-700">{{ $member->sales_count }}</strong>
                                <span class="mt-1 block text-xs text-gray-600">{{ CoursePrice::format($member->sales_rials, 'IRR') }}</span>
                            </td>
                            <td class="whitespace-nowrap p-3">
                                @if($member->account_id)
                                    <strong class="text-blue-700">{{ $member->purchases_count }}</strong>
                                    <span class="mt-1 block text-xs text-gray-600">{{ CoursePrice::format($member->purchases_rials, 'IRR') }}</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="whitespace-nowrap p-3">
                                @if($member->registered_at)
                                    <time datetime="{{ $member->registered_at->toAtomString() }}">
                                        {{ JalaliDate::format($member->registered_at) }}
                                        <bdi class="mt-1 block text-xs text-gray-500">{{ JalaliDate::faDigits($member->registered_at->format('H:i')) }}</bdi>
                                    </time>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="whitespace-nowrap p-3 font-medium {{ $statusColors[$state] }}">{{ $states[$state] }}</td>
                            <td class="p-3">
                                <div class="flex items-center justify-center gap-2">
                                    <a class="rounded p-1.5 text-blue-700 hover:bg-blue-50" href="{{ route('admin.academy.instructors.edit', $member) }}" aria-label="ویرایش {{ $member->name }}" title="ویرایش پروفایل"><i class="mdi mdi-pencil text-lg" aria-hidden="true"></i></a>
                                    <a class="rounded p-1.5 text-blue-700 hover:bg-blue-50" href="{{ route('admin.academy.instructors.access', $member) }}" aria-label="مدیریت دسترسی {{ $member->name }}" title="مدیریت دسترسی"><i class="mdi mdi-account-key text-lg" aria-hidden="true"></i></a>
                                    @if($impersonationAccounts->has($member->account_id))
                                        <form method="POST" action="{{ route('admin.academy.instructors.impersonate', $member) }}">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1 whitespace-nowrap rounded p-1.5 text-xs font-medium text-blue-700 hover:bg-blue-50" aria-label="ورود به جای مدرس {{ $member->name }}">
                                                <i class="mdi mdi-login text-lg" aria-hidden="true"></i> ورود به جای مدرس
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="p-8 text-gray-600">مربی‌ای با این فیلترها پیدا نشد.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $members->links() }}</div>
@endsection
