{{-- «سربرگ ‹ سربرگ (موبایل)» — منوی کشویی موبایل (#bsMobileMenu)، بخش زیرین (شبکه‌های اجتماعی + متن دلخواه). متغیرهای $bsMm* از بلوک php
     همون‌جا در components/theme/header.blade.php (مقدارها از App\Support\HeaderMobile)؛ $bsMmNets/$bsMmModeCls از App\Support\HeaderSocial (بخش «شبکه‌های اجتماعی»).
     فهرست همه‌ی فایل‌های این بخش: بالای resources/views/admin/themes/bootstrap-customizer/header-mobile.blade.php --}}
        <div class="bs-mm-below">
            <div class="bs-mm-social-wrap" @if(! $bsMmSocial) style="display:none" @endif>
                <div class="bs-mm-social d-flex flex-wrap gap-2 bs-share-mode-{{ $bsMmModeCls }} {{ $bsMmMode === 'disabled' ? 'bs-mm-plain' : '' }}">
                    @foreach(is_array($bsMmNets) ? $bsMmNets : [] as $n)
                        <a @if(($n['link'] ?? '') !== '') href="{{ $n['link'] }}" target="_blank" rel="noopener" @endif class="bs-share-icon" title="{{ $n['title'] ?? '' }}" @if(($n['title'] ?? '') !== '') aria-label="{{ $n['title'] }}" @endif style="--bs-share-brand:#6c757d">
                            @if(($n['type'] ?? 'icon') === 'image' && ! empty($n['image']))<img src="{{ $n['image'] }}" alt="" style="height:1.2em">@else<i class="{{ $n['icon'] ?? 'fa-brands fa-facebook-f' }}"></i>@endif
                        </a>
                    @endforeach
                </div>
            </div>
            <div class="bs-mm-below-text small text-center mt-3">{{ $bsMmText }}</div>
        </div>
