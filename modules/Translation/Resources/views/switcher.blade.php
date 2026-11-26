{{--
    سوییچر زبان سایت — `<x-language-switcher />` (یا @include('translation::switcher')).

    قاعده‌ی سئو/تجربه‌ی کاربری: هر گزینه به **ترجمه‌ی همین صفحه** می‌رود، نه به صفحه‌ی خانه
    (توصیه‌ی صریح گوگل). اگر این صفحه در آن زبان ترجمه ندارد، آن زبان در لیست می‌آید ولی
    به خانه‌ی همان زبان لینک می‌شود و با `title` توضیح داده می‌شود — نه لینک به آدرسی که
    وجود ندارد.

    ویژگی‌ها: $style = 'inline' (پیش‌فرض، ردیفی) یا 'dropdown'؛ $showFlag (پیش‌فرض true)؛
    $labelMode = 'native' (پیش‌فرض، نام بومی) یا 'code' (کد زبان).
--}}
@php
    use Modules\Translation\Support\Locales;
    use Modules\Translation\Support\LocaleUrl;
    use Modules\Translation\Support\PageContext;

    $lsLanguages = Locales::all();
    $lsCurrent = Locales::current();
    $lsAlternates = PageContext::alternates();
    $lsStyle = $style ?? 'inline';
    $lsFlag = ($showFlag ?? true) ? true : false;
    $lsText = fn ($lang) => (($labelMode ?? 'native') === 'code') ? $lang->code : $lang->label();
@endphp

@if($lsLanguages->count() > 1 && $lsCurrent !== null)
    @if($lsStyle === 'dropdown')
        <div class="arta-lang-switcher arta-lang-switcher--dropdown" x-data="{ open: false }" @click.outside="open = false">
            <button type="button" class="arta-lang-switcher__toggle" @click="open = !open"
                    aria-haspopup="true" :aria-expanded="open ? 'true' : 'false'"
                    title="{{ $lsCurrent->label() }}">
                @if($lsFlag)<span>{{ $lsCurrent->flag }}</span>@endif
                <span>{{ $lsText($lsCurrent) }}</span>
            </button>
            <ul class="arta-lang-switcher__menu" x-show="open" x-cloak>
                @foreach($lsLanguages as $lsLang)
                    @continue($lsLang->code === $lsCurrent->code)
                    @php
                        $lsHasTranslation = isset($lsAlternates[$lsLang->code]);
                        $lsHref = $lsAlternates[$lsLang->code]['url'] ?? LocaleUrl::home($lsLang);
                    @endphp
                    <li>
                        <a href="{{ $lsHref }}" hreflang="{{ $lsLang->hreflangTag() }}" lang="{{ $lsLang->code }}"
                           rel="alternate" title="{{ $lsHasTranslation ? $lsLang->label() : $lsLang->label() . ' — این صفحه در این زبان ترجمه نشده؛ به خانه می‌روید' }}">
                            @if($lsFlag)<span>{{ $lsLang->flag }}</span>@endif
                            <span>{{ $lsText($lsLang) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @else
        <div class="arta-lang-switcher arta-lang-switcher--inline">
            @foreach($lsLanguages as $lsLang)
                @php
                    $lsIsCurrent = $lsLang->code === $lsCurrent->code;
                    $lsHasTranslation = isset($lsAlternates[$lsLang->code]);
                    $lsHref = $lsAlternates[$lsLang->code]['url'] ?? LocaleUrl::home($lsLang);
                @endphp
                @if($lsIsCurrent)
                    <span class="arta-lang-switcher__item is-active" aria-current="true" title="{{ $lsLang->label() }}">
                        @if($lsFlag)<span>{{ $lsLang->flag }}</span>@endif<span>{{ $lsText($lsLang) }}</span>
                    </span>
                @else
                    <a class="arta-lang-switcher__item" href="{{ $lsHref }}" hreflang="{{ $lsLang->hreflangTag() }}"
                       lang="{{ $lsLang->code }}" rel="alternate"
                       title="{{ $lsHasTranslation ? $lsLang->label() : $lsLang->label() . ' — این صفحه در این زبان ترجمه نشده؛ به خانه می‌روید' }}">
                        @if($lsFlag)<span>{{ $lsLang->flag }}</span>@endif<span>{{ $lsText($lsLang) }}</span>
                    </a>
                @endif
            @endforeach
        </div>
    @endif
@endif

@once
@push('styles')
<style>
    /* سوییچر زبان — حداقل استایل لازم، بدون وابستگی به CSS قالب (و بدون !important) */
    .arta-lang-switcher { display: inline-flex; align-items: center; gap: .5rem; }
    .arta-lang-switcher__item { display: inline-flex; align-items: center; gap: .35rem; font-size: .875rem; line-height: 1.6;
        padding: .15rem .5rem; border-radius: .375rem; text-decoration: none; white-space: nowrap; }
    .arta-lang-switcher__item.is-active { font-weight: 700; color: #1967d2; }
    .arta-lang-switcher--dropdown { position: relative; }
    .arta-lang-switcher__toggle { display: inline-flex; align-items: center; gap: .35rem; background: none; border: 0;
        font: inherit; cursor: pointer; padding: .15rem .5rem; }
    .arta-lang-switcher__menu { position: absolute; z-index: 60; inset-inline-start: 0; top: 100%; margin: .25rem 0 0;
        padding: .25rem; list-style: none; min-width: 9rem; background: #fff; border: 1px solid #e5e7eb;
        border-radius: .5rem; box-shadow: 0 6px 20px rgba(0,0,0,.08); }
    .arta-lang-switcher__menu a { display: flex; align-items: center; gap: .35rem; padding: .3rem .5rem;
        font-size: .875rem; text-decoration: none; border-radius: .375rem; white-space: nowrap; }
    .arta-lang-switcher__menu a:hover { background: #f3f4f6; }
</style>
@endpush
@endonce
