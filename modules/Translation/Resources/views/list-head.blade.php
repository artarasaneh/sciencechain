{{--
    سرستون‌های «ستون‌های زبان» فهرست‌های ادمین — یک ستون باریک به ازای هر زبان،
    با پرچم همان زبان (همان چیدمان Polylang/Botble).

    جفتش: `translation::list-cells` برای سلول هر ردیف.
    اگر ماژول خاموش باشد یا سایت تک‌زبانه، هیچ ستونی اضافه نمی‌شود ⇒ جدول
    دقیقاً همان قبلی می‌ماند.
--}}
@php use Modules\Translation\Support\Locales; @endphp
@foreach(Locales::all() as $trxHeadLang)
    <th class="text-center px-2 py-3 font-medium w-10" title="{{ $trxHeadLang->name }}">{{ $trxHeadLang->flag }}</th>
@endforeach
