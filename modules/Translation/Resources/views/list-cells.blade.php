{{--
    سلول‌های «ستون‌های زبان» یک ردیف فهرست.

    ورودی‌های اجباری:
      $model    رکورد همین ردیف
      $type     کلید نوع در Translatable::TYPES (مثل 'product')
      $families خروجی TranslationLinks::familiesFor() برای کل صفحه

    ورودی‌های اختیاری (برای پنل‌هایی غیر از پنل مدیریت، مثل پنل فروشنده):
      $editUrl    closure($row): ?string   — آدرس ویرایش نسخه‌ی موجود
      $createUrl  closure($model, $code): ?string — آدرس ساخت نسخه‌ی تازه
                  (null یعنی آن فروشنده/کاربر اجازه‌ی ساخت ندارد ⇒ فقط «—»)

    ⚠️ `$families` اجباری است، نه اختیاری: `family()` به ازای هر ردیف دو کوئری
    می‌زند و روی فهرست ۲۰تایی ۴۰ کوئری اضافه می‌شود. `familiesFor()` همان را
    با سه کوئری برای کل صفحه می‌دهد.

    سه حالت هر سلول:
      ✓ زبان خود این ردیف
      ✎ ترجمه وجود دارد ⇒ لینک ویرایش همان نسخه
      + ترجمه ندارد ⇒ ساخت کپی پیش‌نویس برای ترجمه («+» نه مداد، تا «ندارد» با یک
        نگاه از «دارد» جدا شود)
--}}
@php
    use Modules\Translation\Support\Locales;
    use Modules\Translation\Support\Translatable;

    $trxRowFamily = $families[$model->getKey()] ?? [];

    // زبان خودِ این ردیف: با کلید اصلی پیدا می‌شود، نه با مقایسه‌ی شیء —
    // `familiesFor()` رکوردها را دوباره از دیتابیس می‌خواند، پس نمونه‌ها یکی
    // نیستند. سراغ `localeOf()` هم نمی‌رویم چون به ازای هر ردیف یک کوئری است.
    $trxRowCurrent = null;
    foreach ($trxRowFamily as $trxCode => $trxRow) {
        if ((string) $trxRow->getKey() === (string) $model->getKey()) {
            $trxRowCurrent = $trxCode;
            break;
        }
    }
    $trxRowCurrent ??= Locales::defaultCode();

    $trxEditUrl   = $editUrl   ?? fn ($row) => Translatable::adminUrlOf($row);
    $trxCreateUrl = $createUrl ?? fn ($m, $code) => route('admin.translations.store', [$type, $m->getKey(), $code]);
@endphp
@foreach(Locales::all() as $trxLang)
    @php
        $trxSibling = $trxRowFamily[$trxLang->code] ?? null;
        $trxIsSelf  = $trxLang->code === $trxRowCurrent;
    @endphp
    <td class="px-2 py-3 text-center">
        @if($trxIsSelf)
            <span class="text-green-600" title="این ردیف نسخه‌ی {{ $trxLang->name }} است">&#10003;</span>
        @elseif($trxSibling !== null)
            @php $trxUrl = $trxEditUrl($trxSibling); @endphp
            @if($trxUrl)
                <a href="{{ $trxUrl }}" class="text-blue-600 hover:text-blue-800"
                   title="ویرایش نسخه‌ی {{ $trxLang->name }}">&#9998;</a>
            @else
                <span class="text-green-600" title="نسخه‌ی {{ $trxLang->name }} وجود دارد">&#10003;</span>
            @endif
        @else
            @php $trxUrl = $trxCreateUrl($model, $trxLang->code); @endphp
            @if($trxUrl)
                <button type="button" class="text-gray-400 hover:text-blue-600 font-bold leading-none"
                        title="افزودن ترجمه‌ی {{ $trxLang->name }} (کپی پیش‌نویس برای ترجمه)"
                        aria-label="افزودن ترجمه‌ی {{ $trxLang->name }}"
                        onclick="artaTranslationPost('{{ $trxUrl }}')">&#43;</button>
            @else
                <span class="text-gray-300" title="نسخه‌ی {{ $trxLang->name }} ندارد">&mdash;</span>
            @endif
        @endif
    </td>
@endforeach
@include('translation::_post-helper')
