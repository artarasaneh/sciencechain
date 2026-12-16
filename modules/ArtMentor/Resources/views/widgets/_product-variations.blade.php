{{--
    انتخاب متغیر محصول داخل ویجت «افزودن به سبد خرید» — قالب تک‌محصول (بازنویسی ۲۰۲۶-۱۲-۰۸).
    فراخوان: pbRenderAddToCartInner() وقتی محصول متغیر فعال دارد و «انتخاب متغیر» روشن است.

    دو شکل (تنظیم «شکل انتخاب» = content.variationStyle):
    - select (پیش‌فرض، الگوی ووکامرس و Baymard): برای هر ویژگی یک <label> + <select> بومی با «یک گزینه را
      انتخاب کنید». ده‌ها مقدار بلند (مثل «۱۶ در ۲۱ شونیزی افقی ۴۰ عکس») فقط در دراپ‌داون خوانا می‌مانند؛
      صفحه‌کلید، صفحه‌خوان و فهرست بومی موبایل رایگان‌اند.
    - buttons: هر ویژگی یک <fieldset> با رادیوهای بومی؛ ویژگی رنگ‌دار ⇒ نمونه‌رنگ گرد، بقیه ⇒ دکمه‌ی متنی
      (فقط برای چند مقدار کوتاه مثل رنگ/سایز لباس منطقی است).

    - گزینه‌ای که با انتخاب ویژگی‌های دیگر هیچ متغیری ندارد غیرفعال است (ProductTemplate::optionStates، هم‌ارز
      refresh() در product.js)؛ گزینه‌ای که فقط متغیر ناموجود دارد انتخاب‌پذیر است با «(ناموجود)».
    - متغیرِ «پیش‌فرض» از قبل انتخاب است (قیمت/موجودی/تصویر همان سمت سرور ⇒ بدون پرش).
    - دکمه‌ی سبد با انتخاب ناقص غیرفعال نمی‌شود: کلیک ⇒ پیام «لطفاً … را انتخاب کنید» زیر همان ویژگی و فوکوس
      روی آن (Baymard: دکمه‌ی غیرفعالِ بی‌توضیح کاربر را گیج می‌کند).
    - داده‌ی متغیرها JSON در همین بلوک؛ product.js با هر تغییر رویداد pb:product-variation می‌فرستد و قیمت،
      موجودی، شناسه‌ی کالا و تصویر گالری همین محصول به‌روز می‌شوند.
    ورودی: $product، $uid (پیشوند id/name)، $selected (متغیر پیش‌فرض یا null)، $style ('select'|'buttons')
--}}
@php
    $groups = \Modules\ArtMentor\Support\ProductTemplate::variationGroups($product);
    $data = \Modules\ArtMentor\Support\ProductTemplate::variationsData($product);
    $selAttrs = $selected ? array_map('strval', (array) $selected->attributes) : [];
    $states = \Modules\ArtMentor\Support\ProductTemplate::optionStates($data, $groups, $selAttrs);
    $style = ($style ?? 'select') === 'buttons' ? 'buttons' : 'select';
@endphp
<div class="pb-pv pb-pv--{{ $style }}" data-pb-variations data-product-id="{{ $product->id }}">
    <script type="application/json" class="pb-pv__data">@json($data)</script>
    @foreach ($groups as $name => $values)
        @php($gi = $loop->index)
        @php($fid = $uid . '-' . $gi)
        @if ($style === 'select')
            <div class="pb-pv__field" data-attr="{{ $name }}">
                <label class="pb-pv__label" for="{{ $fid }}">{{ $name }}</label>
                <div class="pb-pv__control">
                    <select class="pb-pv__select pb-pv__input" id="{{ $fid }}" name="{{ $fid }}" aria-describedby="{{ $fid }}-err">
                        <option value="">یک گزینه را انتخاب کنید</option>
                        @foreach ($values as $value => $color)
                            @php($st = $states[$name][(string) $value] ?? ['exists' => true, 'inStock' => true])
                            <option value="{{ $value }}" data-label="{{ $value }}" @selected(($selAttrs[$name] ?? null) === (string) $value) @disabled(!$st['exists'])>{{ $value }}{{ $st['exists'] && !$st['inStock'] ? ' (ناموجود)' : '' }}</option>
                        @endforeach
                    </select>
                    <svg class="pb-pv__chevron" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 9l6 6l6 -6"/></svg>
                </div>
                <p class="pb-pv__error" id="{{ $fid }}-err" hidden></p>
            </div>
        @else
            @php($isColor = count(array_filter($values)) === count($values))
            <fieldset class="pb-pv__group" data-attr="{{ $name }}" aria-describedby="{{ $fid }}-err">
                <legend class="pb-pv__label">{{ $name }}@if($isColor)<span class="pb-pv__current" data-pb-pv-current>{{ isset($selAttrs[$name]) ? ': ' . $selAttrs[$name] : '' }}</span>@endif</legend>
                <div class="pb-pv__options">
                    @foreach ($values as $value => $color)
                        @php($st = $states[$name][(string) $value] ?? ['exists' => true, 'inStock' => true])
                        <label class="pb-pv__opt {{ $isColor ? 'pb-pv__opt--swatch' : 'pb-pv__opt--pill' }}{{ $st['inStock'] ? '' : ' is-oos' }}" title="{{ $value }}{{ $st['exists'] && !$st['inStock'] ? ' (ناموجود)' : '' }}">
                            <input type="radio" class="pb-pv__input" name="{{ $fid }}" value="{{ $value }}" @checked(($selAttrs[$name] ?? null) === (string) $value) @disabled(!$st['exists'])>
                            @if ($isColor)
                                <span class="pb-pv__swatch" style="--pb-swatch:{{ preg_match('/^#[0-9a-fA-F]{3,8}$/', (string) $color) ? $color : '#ccc' }}" aria-hidden="true"></span><span class="pb-sr">{{ $value }}</span>
                            @else
                                <span class="pb-pv__pill"><span class="pb-pv__pill-text">{{ $value }}</span></span>
                            @endif
                        </label>
                    @endforeach
                </div>
                <p class="pb-pv__error" id="{{ $fid }}-err" hidden></p>
            </fieldset>
        @endif
    @endforeach
    <button type="button" class="pb-pv__reset" data-pb-pv-reset @if(!$selAttrs) hidden @endif>پاک کردن انتخاب</button>
</div>
