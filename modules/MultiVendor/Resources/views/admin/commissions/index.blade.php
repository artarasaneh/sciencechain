@extends('admin.layouts.app')
@section('title', 'کمیسیون‌ها')

@section('content')
<div class="p-6 space-y-6">

    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900">مدیریت کمیسیون‌ها</h1>
        <form method="POST" action="{{ route('admin.commissions.clear-due') }}">
            @csrf
            <button class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">
                آزادسازی کمیسیون‌های سررسید
            </button>
        </form>
    </div>

    @if(session('success'))
    <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-lg px-4 py-3 text-sm">
        {{ session('success') }}
    </div>
    @endif

    {{-- قوانین کمیسیون --}}
    <div class="bg-white rounded-xl shadow-sm p-5 space-y-4">
        <h2 class="font-semibold text-gray-700">قوانین کمیسیون</h2>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-right font-medium text-gray-600">نام</th>
                        <th class="px-4 py-2 text-right font-medium text-gray-600">نوع</th>
                        <th class="px-4 py-2 text-right font-medium text-gray-600">نرخ (%)</th>
                        <th class="px-4 py-2 text-right font-medium text-gray-600">اولویت</th>
                        <th class="px-4 py-2 text-right font-medium text-gray-600">وضعیت</th>
                        <th class="px-4 py-2"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($rules as $rule)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-2 font-medium text-gray-900">{{ $rule->name }}</td>
                        <td class="px-4 py-2 text-gray-500 text-xs">
                            @php $typeLabels = ['global'=>'جهانی','vendor'=>'فروشنده','category'=>'دسته‌بندی','product'=>'محصول']; @endphp
                            {{ $typeLabels[$rule->type] ?? $rule->type }}
                        </td>
                        <td class="px-4 py-2 font-semibold text-indigo-600">{{ $rule->rate }}%</td>
                        <td class="px-4 py-2 text-gray-500">{{ $rule->priority }}</td>
                        <td class="px-4 py-2">
                            <span class="px-2 py-0.5 rounded-full text-xs {{ $rule->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">
                                {{ $rule->is_active ? 'فعال' : 'غیرفعال' }}
                            </span>
                        </td>
                        <td class="px-4 py-2">
                            <form method="POST" action="{{ route('admin.commissions.rules.destroy', $rule) }}"
                                  onsubmit="return confirm('قانون حذف شود؟')">
                                @csrf @method('DELETE')
                                <button class="text-xs text-rose-600 hover:underline">حذف</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-gray-400">قانونی تعریف نشده</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- فرم افزودن قانون جدید --}}
        <details class="border border-gray-200 rounded-lg">
            <summary class="px-4 py-3 text-sm font-medium text-gray-700 cursor-pointer">+ افزودن قانون جدید</summary>
            <form method="POST" action="{{ route('admin.commissions.rules.store') }}"
                  class="p-4 grid grid-cols-2 md:grid-cols-3 gap-3 border-t border-gray-100">
                @csrf
                <div>
                    <label class="block text-xs text-gray-500 mb-1">نام</label>
                    <input type="text" name="name" required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">نوع</label>
                    <select name="type" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        <option value="global">جهانی</option>
                        <option value="vendor">فروشنده</option>
                        <option value="category">دسته‌بندی</option>
                        <option value="product">محصول</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">نرخ (%)</label>
                    <input type="number" name="rate" min="0" max="100" step="0.01" required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">شناسه مرجع (اختیاری)</label>
                    <input type="number" name="reference_id"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">اولویت</label>
                    <input type="number" name="priority" value="0" min="0" max="100" required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div class="flex items-end">
                    <button class="w-full px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">
                        ذخیره
                    </button>
                </div>
            </form>
        </details>
    </div>

    {{-- لیست کمیسیون‌های تراکنش‌ها --}}
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 flex flex-wrap gap-3 items-center">
            <h2 class="font-semibold text-gray-700 ml-auto">تراکنش‌های کمیسیون</h2>

            <form method="GET" class="flex gap-2">
                <select name="vendor_id" class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm">
                    <option value="">همه فروشندگان</option>
                    @foreach($vendors as $vendor)
                    <option value="{{ $vendor->id }}" {{ request('vendor_id') == $vendor->id ? 'selected' : '' }}>
                        {{ $vendor->shop_name }}
                    </option>
                    @endforeach
                </select>
                <select name="status" class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm">
                    <option value="">همه وضعیت‌ها</option>
                    @foreach(['pending'=>'در انتظار','cleared'=>'آزاد شده','paid'=>'پرداخت شده','refunded'=>'مرجوع'] as $val => $label)
                    <option value="{{ $val }}" {{ request('status') === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="px-3 py-1.5 bg-gray-100 text-gray-700 text-sm rounded-lg hover:bg-gray-200">فیلتر</button>
            </form>
        </div>

        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">فروشنده</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">سفارش</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">مبلغ ناخالص</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">نرخ</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">کمیسیون</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">سهم فروشنده</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-600">وضعیت</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($commissions as $commission)
                @php
                    $statusColors = ['pending'=>'amber','cleared'=>'sky','paid'=>'emerald','refunded'=>'rose'];
                    $color = $statusColors[$commission->status] ?? 'gray';
                @endphp
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-medium text-gray-900">{{ $commission->vendor?->shop_name ?? '—' }}</td>
                    <td class="px-4 py-3 text-gray-500 text-xs">#{{ $commission->order_id }}</td>
                    <td class="px-4 py-3">{{ number_format($commission->gross_amount) }}</td>
                    <td class="px-4 py-3 text-gray-500">{{ $commission->commission_rate }}%</td>
                    <td class="px-4 py-3 text-rose-600 font-medium">{{ number_format($commission->commission_amount) }}</td>
                    <td class="px-4 py-3 text-emerald-600 font-semibold">{{ number_format($commission->net_amount) }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded-full text-xs bg-{{ $color }}-100 text-{{ $color }}-700">
                            {{ $commission->statusLabel() }}
                        </span>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center text-gray-400">کمیسیونی ثبت نشده</td>
                </tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-4 py-3">{{ $commissions->links() }}</div>
    </div>

</div>
@endsection
