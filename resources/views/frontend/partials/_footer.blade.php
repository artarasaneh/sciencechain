@php
/**
 * اگر صفحه __footer__ در builder ساخته شده، آن را رندر کن؛
 * وگرنه فوتر استاتیک پیش‌فرض نمایش داده می‌شود.
 */
try {
    $footerBuilderPage = \App\Models\Page::where('slug', '__footer__')->first();
    $hasBuilderFooter  = !empty($footerBuilderPage?->config['containers']) && module_active('art-mentor');
} catch (\Throwable $e) {
    $hasBuilderFooter  = false;
    $footerBuilderPage = null;
}
@endphp

@if($hasBuilderFooter)
{{-- ═══ فوتر داینامیک — ساخته‌شده با ArtMentor ═══ --}}
@include('artmentor::partials._render_functions')
@php
$fbContainers = $footerBuilderPage->config['containers'];
$fbRespCss    = pbBuildResponsiveCss($fbContainers);
$fbCustomCss  = pbBuildCustomCss($fbContainers);
@endphp
<style>
    {!! $fbRespCss !!}
    {!! $fbCustomCss !!}
</style>
<footer class="site__footer">
    @foreach($fbContainers as $container)
        {!! renderContainer($container) !!}
    @endforeach
</footer>
<script src="https://cdn.jsdelivr.net/npm/tsparticles@2/tsparticles.bundle.min.js"></script>
<script>
/* Builder animations runtime (footer) */
document.querySelectorAll('[data-entrance]').forEach(function(el){
    var obs=new IntersectionObserver(function(entries){entries.forEach(function(entry){if(entry.isIntersecting){el.style.animationDuration=(el.dataset.entranceDuration||1000)+'ms';el.style.animationDelay=(el.dataset.entranceDelay||0)+'ms';el.classList.add('pb-anim-'+el.dataset.entrance);obs.disconnect();}});},{threshold:0.2});
    obs.observe(el);
});
document.querySelectorAll('[data-particles]').forEach(function(el){
    var cfg=JSON.parse(el.dataset.particles);
    tsParticles.load(el.id,{particles:{number:{value:cfg.density},color:{value:cfg.color},move:{speed:cfg.speed},opacity:{value:cfg.opacity??1},shape:{type:cfg.shape||'circle'},size:{value:{min:cfg.sizeMin??2,max:cfg.sizeMax??5}}},background:{color:'transparent'}});
});
function pbSwitchTab(uid,idx,btn){var tc=btn.parentElement,cw=tc.nextElementSibling;if(!cw)return;tc.querySelectorAll('button[data-tab]').forEach(function(b){b.style.fontWeight=b.dataset.inactiveWeight||'500';b.style.background=b.dataset.inactiveBg||'#f1f5f9';b.style.color=b.dataset.inactiveColor||'#374151';});btn.style.fontWeight=btn.dataset.activeWeight||'700';btn.style.background=btn.dataset.activeBg||'#6366f1';btn.style.color=btn.dataset.activeColor||'#ffffff';cw.querySelectorAll('[id^="'+uid+'_content_"]').forEach(function(el){el.style.display='none';});var a=document.getElementById(uid+'_content_'+idx);if(a)a.style.display='block';}
function pbToggleAcc(id,h){var c=document.getElementById(id);if(!c)return;var o=c.style.display!=='none';c.style.display=o?'none':'block';var i=h.querySelector('i[data-icon-open]');if(i)i.className=o?i.dataset.iconClose:i.dataset.iconOpen;}
</script>
@else
    <!-- site__footer -->
    <style>
        /* ===== فوتر اختصاصی آرتاوان ===== */
        .arta-footer-features { background: #f9f5ff; border-top: 3px solid #ede9fe; padding: 28px 0; direction: rtl; }
        .arta-footer-feature-item { display:flex; flex-direction:column; align-items:center; gap:8px; padding: 8px 0; text-align: center; }
        .arta-footer-feature-icon { font-size: 2rem; color: #7c3aed; }
        .arta-footer-feature-title { font-weight: 700; font-size: 0.9rem; color: #1e1b2e; }
        .arta-footer-feature-sub { font-size: 0.78rem; color: #9ca3af; }

        .arta-footer-main { background: #f3ebff; padding: 44px 0 30px; direction: rtl; }
        .arta-footer-main h5.arta-footer-heading {
            font-size: 1rem; font-weight: 700; color: #1e1b2e;
            margin-bottom: 18px; padding-bottom: 10px;
            border-bottom: 2px solid #7c3aed; display: inline-block;
        }
        .arta-footer-links { list-style: none; padding: 0; margin: 0; }
        .arta-footer-links li { margin-bottom: 9px; }
        .arta-footer-links a {
            color: #4b5563; text-decoration: none; font-size: 0.875rem;
            display: flex; align-items: center; gap: 6px; justify-content: flex-end;
            transition: color 0.2s;
        }
        .arta-footer-links a:hover { color: #7c3aed; }
        .arta-footer-links a i { color: #7c3aed; font-size: 0.65rem; flex-shrink: 0; }

        .arta-footer-social { display: flex; gap: 8px; flex-wrap: wrap; }
        .arta-footer-social a {
            display: inline-flex; align-items: center; justify-content: center;
            width: 38px; height: 38px; border-radius: 50%;
            background: #7c3aed; color: #fff;
            font-size: 1rem; text-decoration: none;
            transition: background 0.2s, transform 0.2s;
        }
        .arta-footer-social a:hover { background: #6d28d9; transform: translateY(-2px); }

        .arta-footer-bottom {
            background: #1e1b2e; padding: 14px 0;
            border-top: 1px solid rgba(255,255,255,0.08);
        }
        .arta-footer-bottom-row {
            display: flex; justify-content: space-between; align-items: center;
            flex-wrap: wrap; gap: 8px; direction: rtl;
        }
        .arta-footer-copyright, .arta-footer-credits { color: #9ca3af; font-size: 0.82rem; }
        .arta-footer-credits a { color: #a78bfa; text-decoration: none; }
        .arta-footer-credits a:hover { color: #c4b5fd; }

        @@media (max-width: 767px) {
            .arta-footer-col { margin-bottom: 28px; }
            .arta-footer-bottom-row { justify-content: center; text-align: center; }
        }
    </style>

    <footer class="site__footer">
        <div class="site-footer">

            {{-- آرایش دکوری بالای فوتر --}}
            <div class="decor site-footer__decor decor--type--bottom">
                <div class="decor__body">
                    <div class="decor__start"></div>
                    <div class="decor__end"></div>
                    <div class="decor__center"></div>
                </div>
            </div>

            {{-- ردیف ویژگی‌های فروشگاه --}}
            <div class="arta-footer-features">
                <div class="container">
                    <div class="row text-center">
                        <div class="col-6 col-md-3 arta-footer-col">
                            <div class="arta-footer-feature-item">
                                <i class="fa-solid fa-truck-fast arta-footer-feature-icon"></i>
                                <span class="arta-footer-feature-title">ارسال رایگان</span>
                                <span class="arta-footer-feature-sub">Free Shipping</span>
                            </div>
                        </div>
                        <div class="col-6 col-md-3 arta-footer-col">
                            <div class="arta-footer-feature-item">
                                <i class="fa-solid fa-box-open arta-footer-feature-icon"></i>
                                <span class="arta-footer-feature-title">بسته بندی ویژه</span>
                                <span class="arta-footer-feature-sub">Special Packing</span>
                            </div>
                        </div>
                        <div class="col-6 col-md-3 arta-footer-col">
                            <div class="arta-footer-feature-item">
                                <i class="fa-solid fa-shield-halved arta-footer-feature-icon"></i>
                                <span class="arta-footer-feature-title">ضمانت اصالت</span>
                                <span class="arta-footer-feature-sub">Warranty</span>
                            </div>
                        </div>
                        <div class="col-6 col-md-3 arta-footer-col">
                            <div class="arta-footer-feature-item">
                                <i class="fa-solid fa-rotate-left arta-footer-feature-icon"></i>
                                <span class="arta-footer-feature-title">بازگشت وجه</span>
                                <span class="arta-footer-feature-sub">Money Back</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ردیف اصلی فوتر — ۳ ستون --}}
            <div class="arta-footer-main">
                <div class="container">
                    <div class="row">

                        {{-- ستون اول: لوگو + توضیحات + شبکه‌های اجتماعی --}}
                        <div class="col-12 col-md-4 arta-footer-col" style="text-align:right;">

                            {{-- لوگو داینامیک --}}
                            @if(!empty($footerSettings['logo']))
                                <div class="mb-3">
                                    <img src="{{ asset('uploads/branding/' . $footerSettings['logo']) }}"
                                         alt="{{ config('app.name') }}"
                                         style="max-height:65px; object-fit:contain;">
                                </div>
                            @else
                                <div class="mb-3" style="font-size:1.5rem; font-weight:700; color:#7c3aed;">
                                    {{ config('app.name') }}
                                </div>
                            @endif

                            {{-- توضیحات --}}
                            <p style="color:#4b5563; font-size:0.875rem; line-height:1.9; margin-bottom:18px;">
                                {{ $footerSettings['description'] ?? 'هر رایحه داستانی برای گفتن دارد. ما با ارائه محصولات اصل، قیمت‌گذاری شفاف و ارسال مطمئن، تجربه‌ای متفاوت از خرید آنلاین برایتان فراهم می‌کنیم.' }}
                            </p>

                            {{-- آیکون‌های شبکه‌های اجتماعی --}}
                            <div class="arta-footer-social">
                                @if(!empty($footerSettings['telegram']))
                                    <a href="{{ $footerSettings['telegram'] }}" target="_blank" rel="noopener" title="تلگرام">
                                        <i class="fa-brands fa-telegram"></i>
                                    </a>
                                @endif
                                @if(!empty($footerSettings['instagram']))
                                    <a href="{{ $footerSettings['instagram'] }}" target="_blank" rel="noopener" title="اینستاگرام">
                                        <i class="fa-brands fa-instagram"></i>
                                    </a>
                                @endif
                                @if(!empty($footerSettings['linkedin']))
                                    <a href="{{ $footerSettings['linkedin'] }}" target="_blank" rel="noopener" title="لینکدین">
                                        <i class="fa-brands fa-linkedin-in"></i>
                                    </a>
                                @endif
                                @if(!empty($footerSettings['aparat']))
                                    <a href="{{ $footerSettings['aparat'] }}" target="_blank" rel="noopener" title="آپارات">
                                        <i class="fa-solid fa-film"></i>
                                    </a>
                                @endif
                                @if(!empty($footerSettings['youtube']))
                                    <a href="{{ $footerSettings['youtube'] }}" target="_blank" rel="noopener" title="یوتیوب">
                                        <i class="fa-brands fa-youtube"></i>
                                    </a>
                                @endif
                                {{-- آیکون‌های پیش‌فرض اگر هیچ کدام تنظیم نشده --}}
                                @if(empty($footerSettings['telegram']) && empty($footerSettings['instagram']) && empty($footerSettings['linkedin']) && empty($footerSettings['youtube']) && empty($footerSettings['aparat']))
                                    <a href="#" title="تلگرام"><i class="fa-brands fa-telegram"></i></a>
                                    <a href="#" title="اینستاگرام"><i class="fa-brands fa-instagram"></i></a>
                                    <a href="#" title="لینکدین"><i class="fa-brands fa-linkedin-in"></i></a>
                                    <a href="#" title="آپارات"><i class="fa-solid fa-film"></i></a>
                                    <a href="#" title="یوتیوب"><i class="fa-brands fa-youtube"></i></a>
                                @endif
                            </div>
                        </div>

                        {{-- ستون دوم: دسته‌بندی‌ها --}}
                        <div class="col-12 col-md-4 arta-footer-col" style="text-align:right;">
                            <h5 class="arta-footer-heading">دسته بندی ها</h5>
                            <ul class="arta-footer-links">
                                @php
                                    /**
                                     * دسته‌بندی‌های محصولات برای فوتر
                                     * order_column برای مرتب‌سازی — به جای order
                                     */
                                    try {
                                        $footerProductCats = \App\Models\ProductCategory::whereNull('parent_id')
                                            ->orderBy('name')
                                            ->take(6)
                                            ->get();
                                    } catch (\Throwable $e) {
                                        $footerProductCats = collect();
                                    }
                                @endphp
                                @forelse($footerProductCats as $cat)
                                    <li>
                                        <a href="{{ route('shop.index', ['category' => $cat->slug]) }}">
                                            {{ $cat->name }}
                                            <i class="fa-solid fa-chevron-left"></i>
                                        </a>
                                    </li>
                                @empty
                                    <li><a href="{{ route('shop.index') }}">همه محصولات <i class="fa-solid fa-chevron-left"></i></a></li>
                                @endforelse
                            </ul>
                        </div>

                        {{-- ستون سوم: دسترسی آسان --}}
                        <div class="col-12 col-md-4 arta-footer-col" style="text-align:right;">
                            <h5 class="arta-footer-heading">دسترسی آسان</h5>
                            <ul class="arta-footer-links">
                                @php
                                    /** لینک‌های ثابت دسترسی سریع */
                                    $quickLinks = [
                                        ['label' => 'مجله و بلاگ',        'url' => route('blog.index')],
                                        ['label' => 'فروشگاه',            'url' => route('shop.index')],
                                        ['label' => 'درباره ما',          'url' => url('/about')],
                                        ['label' => 'تماس با ما',         'url' => url('/contact')],
                                        ['label' => 'ضمانت محصول',       'url' => '#'],
                                        ['label' => 'شرایط بازگشت کالا', 'url' => '#'],
                                    ];
                                @endphp
                                @foreach($quickLinks as $ql)
                                    <li>
                                        <a href="{{ $ql['url'] }}">
                                            {{ $ql['label'] }}
                                            <i class="fa-solid fa-chevron-left"></i>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                    </div>{{-- /.row --}}
                </div>{{-- /.container --}}
            </div>{{-- /.arta-footer-main --}}

            {{-- نوار کپی رایت --}}
            <div class="arta-footer-bottom">
                <div class="container">
                    <div class="arta-footer-bottom-row">
                        <div class="arta-footer-credits">
                            طراحی شده با 💜 توسط <a href="#">آرتا رسانه</a>
                        </div>
                        <div class="arta-footer-copyright">
                            &copy; کپی رایت {{ date('Y') }} کلیه حقوق مادی و معنوی این سایت برای {{ config('app.name') }} محفوظ می باشد
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </footer>
@endif
    <!-- site__footer / end -->
</div>
<!-- site / end -->

    <!-- mobile-menu -->
    <div class="mobile-menu">
        <div class="mobile-menu__backdrop"></div>
        <div class="mobile-menu__body">
            <button class="mobile-menu__close" type="button"><svg width="12" height="12">
                    <path d="M10.8,10.8L10.8,10.8c-0.4,0.4-1,0.4-1.4,0L6,7.4l-3.4,3.4c-0.4,0.4-1,0.4-1.4,0l0,0c-0.4-0.4-0.4-1,0-1.4L4.6,6L1.2,2.6
	c-0.4-0.4-0.4-1,0-1.4l0,0c0.4-0.4,1-0.4,1.4,0L6,4.6l3.4-3.4c0.4-0.4,1-0.4,1.4,0l0,0c0.4,0.4,0.4,1,0,1.4L7.4,6l3.4,3.4
	C11.2,9.8,11.2,10.4,10.8,10.8z" />
                </svg>
            </button>
            <div class="mobile-menu__panel">
                <div class="mobile-menu__panel-header">
                    <div class="mobile-menu__panel-title">Menu</div>
                </div>
                <div class="mobile-menu__panel-body">
                    <div class="mobile-menu__settings-list">
                        <div class="mobile-menu__setting" data-mobile-menu-item>
                            <button class="mobile-menu__setting-button" title="Language" data-mobile-menu-trigger>
                                <span class="mobile-menu__setting-icon">
                                    <img src="{{ theme_asset('images/languages/language-5.png') }}" alt="">
                                </span>
                                <span class="mobile-menu__setting-title">Italian</span>
                                <span class="mobile-menu__setting-arrow"><svg width="6px" height="9px">
                                        <path d="M0.3,7.4l3-2.9l-3-2.9c-0.4-0.3-0.4-0.9,0-1.3l0,0c0.4-0.3,0.9-0.4,1.3,0L6,4.5L1.6,8.7c-0.4,0.4-0.9,0.4-1.3,0l0,0C-0.1,8.4-0.1,7.8,0.3,7.4z" />
                                    </svg>
                                </span>
                            </button>
                            <div class="mobile-menu__setting-panel" data-mobile-menu-panel>
                                <div class="mobile-menu__panel mobile-menu__panel--hidden">
                                    <div class="mobile-menu__panel-header">
                                        <button class="mobile-menu__panel-back" type="button">
                                            <svg width="7" height="11">
                                                <path d="M6.7,0.3L6.7,0.3c-0.4-0.4-0.9-0.4-1.3,0L0,5.5l5.4,5.2c0.4,0.4,0.9,0.3,1.3,0l0,0c0.4-0.4,0.4-1,0-1.3l-4-3.9l4-3.9C7.1,1.2,7.1,0.6,6.7,0.3z" />
                                            </svg>
                                        </button>
                                        <div class="mobile-menu__panel-title">Language</div>
                                    </div>
                                    <div class="mobile-menu__panel-body">
                                        <ul class="mobile-menu__links">
                                            <li data-mobile-menu-item>
                                                <button type="button" class="" data-mobile-menu-trigger>
                                                    <div class="mobile-menu__links-image">
                                                        <img src="{{ theme_asset('images/languages/language-1.png') }}" alt="">
                                                    </div>
                                                    English
                                                </button>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <button type="button" class="" data-mobile-menu-trigger>
                                                    <div class="mobile-menu__links-image">
                                                        <img src="{{ theme_asset('images/languages/language-2.png') }}" alt="">
                                                    </div>
                                                    French
                                                </button>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <button type="button" class="" data-mobile-menu-trigger>
                                                    <div class="mobile-menu__links-image">
                                                        <img src="{{ theme_asset('images/languages/language-3.png') }}" alt="">
                                                    </div>
                                                    German
                                                </button>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <button type="button" class="" data-mobile-menu-trigger>
                                                    <div class="mobile-menu__links-image">
                                                        <img src="{{ theme_asset('images/languages/language-4.png') }}" alt="">
                                                    </div>
                                                    Russian
                                                </button>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <button type="button" class="" data-mobile-menu-trigger>
                                                    <div class="mobile-menu__links-image">
                                                        <img src="{{ theme_asset('images/languages/language-5.png') }}" alt="">
                                                    </div>
                                                    Italian
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="mobile-menu__setting" data-mobile-menu-item>
                            <button class="mobile-menu__setting-button" title="Currency" data-mobile-menu-trigger>
                                <span class="mobile-menu__setting-icon mobile-menu__setting-icon--currency">
                                    $
                                </span>
                                <span class="mobile-menu__setting-title">US Dollar</span>
                                <span class="mobile-menu__setting-arrow"><svg width="6px" height="9px">
                                        <path d="M0.3,7.4l3-2.9l-3-2.9c-0.4-0.3-0.4-0.9,0-1.3l0,0c0.4-0.3,0.9-0.4,1.3,0L6,4.5L1.6,8.7c-0.4,0.4-0.9,0.4-1.3,0l0,0C-0.1,8.4-0.1,7.8,0.3,7.4z" />
                                    </svg>
                                </span>
                            </button>
                            <div class="mobile-menu__setting-panel" data-mobile-menu-panel>
                                <div class="mobile-menu__panel mobile-menu__panel--hidden">
                                    <div class="mobile-menu__panel-header">
                                        <button class="mobile-menu__panel-back" type="button">
                                            <svg width="7" height="11">
                                                <path d="M6.7,0.3L6.7,0.3c-0.4-0.4-0.9-0.4-1.3,0L0,5.5l5.4,5.2c0.4,0.4,0.9,0.3,1.3,0l0,0c0.4-0.4,0.4-1,0-1.3l-4-3.9l4-3.9C7.1,1.2,7.1,0.6,6.7,0.3z" />
                                            </svg>
                                        </button>
                                        <div class="mobile-menu__panel-title">Currency</div>
                                    </div>
                                    <div class="mobile-menu__panel-body">
                                        <ul class="mobile-menu__links">
                                            <li data-mobile-menu-item>
                                                <button type="button" class="" data-mobile-menu-trigger>
                                                    € Euro
                                                </button>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <button type="button" class="" data-mobile-menu-trigger>
                                                    £ Pound Sterling
                                                </button>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <button type="button" class="" data-mobile-menu-trigger>
                                                    $ US Dollar
                                                </button>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <button type="button" class="" data-mobile-menu-trigger>
                                                    ₽ Russian Ruble
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mobile-menu__divider"></div>
                    <div class="mobile-menu__indicators">
                        <a class="mobile-menu__indicator" href="wishlist.html">
                            <span class="mobile-menu__indicator-icon">
                                <svg width="20" height="20">
                                    <path d="M14,3c2.2,0,4,1.8,4,4c0,4-5.2,10-8,10S2,11,2,7c0-2.2,1.8-4,4-4c1,0,1.9,0.4,2.7,1L10,5.2L11.3,4C12.1,3.4,13,3,14,3 M14,1
	c-1.5,0-2.9,0.6-4,1.5C8.9,1.6,7.5,1,6,1C2.7,1,0,3.7,0,7c0,5,6,12,10,12s10-7,10-12C20,3.7,17.3,1,14,1L14,1z" />
                                </svg>
                            </span>
                            <span class="mobile-menu__indicator-title">Wishlist</span>
                        </a>
                        <a class="mobile-menu__indicator" href="account-dashboard.html">
                            <span class="mobile-menu__indicator-icon">
                                <svg width="20" height="20">
                                    <path d="M20,20h-2c0-4.4-3.6-8-8-8s-8,3.6-8,8H0c0-4.2,2.6-7.8,6.3-9.3C4.9,9.6,4,7.9,4,6c0-3.3,2.7-6,6-6s6,2.7,6,6
	c0,1.9-0.9,3.6-2.3,4.7C17.4,12.2,20,15.8,20,20z M14,6c0-2.2-1.8-4-4-4S6,3.8,6,6s1.8,4,4,4S14,8.2,14,6z" />
                                </svg>
                            </span>
                            <span class="mobile-menu__indicator-title">Account</span>
                        </a>
                        <a class="mobile-menu__indicator" href="cart.html">
                            <span class="mobile-menu__indicator-icon">
                                <svg width="20" height="20">
                                    <circle cx="7" cy="17" r="2" />
                                    <circle cx="15" cy="17" r="2" />
                                    <path d="M20,4.4V5l-1.8,6.3c-0.1,0.4-0.5,0.7-1,0.7H6.7c-0.4,0-0.8-0.3-1-0.7L3.3,3.9C3.1,3.3,2.6,3,2.1,3H0.4C0.2,3,0,2.8,0,2.6
	V1.4C0,1.2,0.2,1,0.4,1h2.5c1,0,1.8,0.6,2.1,1.6L5.1,3l2.3,6.8c0,0.1,0.2,0.2,0.3,0.2h8.6c0.1,0,0.3-0.1,0.3-0.2l1.3-4.4
	C17.9,5.2,17.7,5,17.5,5H9.4C9.2,5,9,4.8,9,4.6V3.4C9,3.2,9.2,3,9.4,3h9.2C19.4,3,20,3.6,20,4.4z" />
                                </svg>
                                <span class="mobile-menu__indicator-counter">3</span>
                            </span>
                            <span class="mobile-menu__indicator-title">Cart</span>
                        </a>
                        <a class="mobile-menu__indicator" href="account-garage.html">
                            <span class="mobile-menu__indicator-icon">
                                <svg width="20" height="20">
                                    <path d="M6.6,2c2,0,4.8,0,6.8,0c1,0,2.9,0.8,3.6,2.2C17.7,5.7,17.9,7,18.4,7C20,7,20,8,20,8v1h-1v7.5c0,0.8-0.7,1.5-1.5,1.5h-1
	c-0.8,0-1.5-0.7-1.5-1.5V16H5v0.5C5,17.3,4.3,18,3.5,18h-1C1.7,18,1,17.3,1,16.5V16V9H0V8c0,0,0.1-1,1.6-1C2.1,7,2.3,5.7,3,4.2
	C3.7,2.8,5.6,2,6.6,2z M13.3,4H6.7c-0.8,0-1.4,0-2,0.7c-0.5,0.6-0.8,1.5-1,2C3.6,7.1,3.5,7.9,3.7,8C4.5,8.4,6.1,9,10,9
	c4,0,5.4-0.6,6.3-1c0.2-0.1,0.2-0.8,0-1.2c-0.2-0.4-0.5-1.5-1-2C14.7,4,14.1,4,13.3,4z M4,10c-0.4-0.3-1.5-0.5-2,0
	c-0.4,0.4-0.4,1.6,0,2c0.5,0.5,4,0.4,4,0C6,11.2,4.5,10.3,4,10z M14,12c0,0.4,3.5,0.5,4,0c0.4-0.4,0.4-1.6,0-2c-0.5-0.5-1.3-0.3-2,0
	C15.5,10.2,14,11.3,14,12z" />
                                </svg>
                            </span>
                            <span class="mobile-menu__indicator-title">Garage</span>
                        </a>
                    </div>
                    <div class="mobile-menu__divider"></div>
                    <ul class="mobile-menu__links">
                        <li data-mobile-menu-item>
                            <a href="index.html" class="" data-mobile-menu-trigger>
                                Home
                                <svg width="7" height="11">
                                    <path d="M0.3,10.7L0.3,10.7c0.4,0.4,0.9,0.4,1.3,0L7,5.5L1.6,0.3C1.2-0.1,0.7,0,0.3,0.3l0,0c-0.4,0.4-0.4,1,0,1.3l4,3.9l-4,3.9
	C-0.1,9.8-0.1,10.4,0.3,10.7z" />
                                </svg>
                            </a>
                            <div class="mobile-menu__links-panel" data-mobile-menu-panel>
                                <div class="mobile-menu__panel mobile-menu__panel--hidden">
                                    <div class="mobile-menu__panel-header">
                                        <button class="mobile-menu__panel-back" type="button">
                                            <svg width="7" height="11">
                                                <path d="M6.7,0.3L6.7,0.3c-0.4-0.4-0.9-0.4-1.3,0L0,5.5l5.4,5.2c0.4,0.4,0.9,0.3,1.3,0l0,0c0.4-0.4,0.4-1,0-1.3l-4-3.9l4-3.9C7.1,1.2,7.1,0.6,6.7,0.3z" />
                                            </svg>
                                        </button>
                                        <div class="mobile-menu__panel-title">Home</div>
                                    </div>
                                    <div class="mobile-menu__panel-body">
                                        <ul class="mobile-menu__links">
                                            <li data-mobile-menu-item>
                                                <a href="index.html" class="" data-mobile-menu-trigger>
                                                    Home One
                                                </a>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="index2.html" class="" data-mobile-menu-trigger>
                                                    Home Two
                                                </a>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="header-spaceship-variant-one.html" class="" data-mobile-menu-trigger>
                                                    Header Spaceship
                                                    <svg width="7" height="11">
                                                        <path d="M0.3,10.7L0.3,10.7c0.4,0.4,0.9,0.4,1.3,0L7,5.5L1.6,0.3C1.2-0.1,0.7,0,0.3,0.3l0,0c-0.4,0.4-0.4,1,0,1.3l4,3.9l-4,3.9
	C-0.1,9.8-0.1,10.4,0.3,10.7z" />
                                                    </svg>
                                                </a>
                                                <div class="mobile-menu__links-panel" data-mobile-menu-panel>
                                                    <div class="mobile-menu__panel mobile-menu__panel--hidden">
                                                        <div class="mobile-menu__panel-header">
                                                            <button class="mobile-menu__panel-back" type="button">
                                                                <svg width="7" height="11">
                                                                    <path d="M6.7,0.3L6.7,0.3c-0.4-0.4-0.9-0.4-1.3,0L0,5.5l5.4,5.2c0.4,0.4,0.9,0.3,1.3,0l0,0c0.4-0.4,0.4-1,0-1.3l-4-3.9l4-3.9C7.1,1.2,7.1,0.6,6.7,0.3z" />
                                                                </svg>
                                                            </button>
                                                            <div class="mobile-menu__panel-title">Header Spaceship</div>
                                                        </div>
                                                        <div class="mobile-menu__panel-body">
                                                            <ul class="mobile-menu__links">
                                                                <li data-mobile-menu-item>
                                                                    <a href="header-spaceship-variant-one.html" class="" data-mobile-menu-trigger>
                                                                        Variant One
                                                                    </a>
                                                                </li>
                                                                <li data-mobile-menu-item>
                                                                    <a href="header-spaceship-variant-two.html" class="" data-mobile-menu-trigger>
                                                                        Variant Two
                                                                    </a>
                                                                </li>
                                                                <li data-mobile-menu-item>
                                                                    <a href="header-spaceship-variant-three.html" class="" data-mobile-menu-trigger>
                                                                        Variant Three
                                                                    </a>
                                                                </li>
                                                            </ul>
                                                        </div>
                                                    </div>
                                                </div>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="header-classic-variant-one.html" class="" data-mobile-menu-trigger>
                                                    Header Classic
                                                    <svg width="7" height="11">
                                                        <path d="M0.3,10.7L0.3,10.7c0.4,0.4,0.9,0.4,1.3,0L7,5.5L1.6,0.3C1.2-0.1,0.7,0,0.3,0.3l0,0c-0.4,0.4-0.4,1,0,1.3l4,3.9l-4,3.9
	C-0.1,9.8-0.1,10.4,0.3,10.7z" />
                                                    </svg>
                                                </a>
                                                <div class="mobile-menu__links-panel" data-mobile-menu-panel>
                                                    <div class="mobile-menu__panel mobile-menu__panel--hidden">
                                                        <div class="mobile-menu__panel-header">
                                                            <button class="mobile-menu__panel-back" type="button">
                                                                <svg width="7" height="11">
                                                                    <path d="M6.7,0.3L6.7,0.3c-0.4-0.4-0.9-0.4-1.3,0L0,5.5l5.4,5.2c0.4,0.4,0.9,0.3,1.3,0l0,0c0.4-0.4,0.4-1,0-1.3l-4-3.9l4-3.9C7.1,1.2,7.1,0.6,6.7,0.3z" />
                                                                </svg>
                                                            </button>
                                                            <div class="mobile-menu__panel-title">Header Classic</div>
                                                        </div>
                                                        <div class="mobile-menu__panel-body">
                                                            <ul class="mobile-menu__links">
                                                                <li data-mobile-menu-item>
                                                                    <a href="header-classic-variant-one.html" class="" data-mobile-menu-trigger>
                                                                        Variant One
                                                                    </a>
                                                                </li>
                                                                <li data-mobile-menu-item>
                                                                    <a href="header-classic-variant-two.html" class="" data-mobile-menu-trigger>
                                                                        Variant Two
                                                                    </a>
                                                                </li>
                                                                <li data-mobile-menu-item>
                                                                    <a href="header-classic-variant-three.html" class="" data-mobile-menu-trigger>
                                                                        Variant Three
                                                                    </a>
                                                                </li>
                                                                <li data-mobile-menu-item>
                                                                    <a href="header-classic-variant-four.html" class="" data-mobile-menu-trigger>
                                                                        Variant Four
                                                                    </a>
                                                                </li>
                                                                <li data-mobile-menu-item>
                                                                    <a href="header-classic-variant-five.html" class="" data-mobile-menu-trigger>
                                                                        Variant Five
                                                                    </a>
                                                                </li>
                                                            </ul>
                                                        </div>
                                                    </div>
                                                </div>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="mobile-header-variant-one.html" class="" data-mobile-menu-trigger>
                                                    Mobile Header
                                                    <svg width="7" height="11">
                                                        <path d="M0.3,10.7L0.3,10.7c0.4,0.4,0.9,0.4,1.3,0L7,5.5L1.6,0.3C1.2-0.1,0.7,0,0.3,0.3l0,0c-0.4,0.4-0.4,1,0,1.3l4,3.9l-4,3.9
	C-0.1,9.8-0.1,10.4,0.3,10.7z" />
                                                    </svg>
                                                </a>
                                                <div class="mobile-menu__links-panel" data-mobile-menu-panel>
                                                    <div class="mobile-menu__panel mobile-menu__panel--hidden">
                                                        <div class="mobile-menu__panel-header">
                                                            <button class="mobile-menu__panel-back" type="button">
                                                                <svg width="7" height="11">
                                                                    <path d="M6.7,0.3L6.7,0.3c-0.4-0.4-0.9-0.4-1.3,0L0,5.5l5.4,5.2c0.4,0.4,0.9,0.3,1.3,0l0,0c0.4-0.4,0.4-1,0-1.3l-4-3.9l4-3.9C7.1,1.2,7.1,0.6,6.7,0.3z" />
                                                                </svg>
                                                            </button>
                                                            <div class="mobile-menu__panel-title">Mobile Header</div>
                                                        </div>
                                                        <div class="mobile-menu__panel-body">
                                                            <ul class="mobile-menu__links">
                                                                <li data-mobile-menu-item>
                                                                    <a href="mobile-header-variant-one.html" class="" data-mobile-menu-trigger>
                                                                        Variant One
                                                                    </a>
                                                                </li>
                                                                <li data-mobile-menu-item>
                                                                    <a href="mobile-header-variant-two.html" class="" data-mobile-menu-trigger>
                                                                        Variant Two
                                                                    </a>
                                                                </li>
                                                            </ul>
                                                        </div>
                                                    </div>
                                                </div>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </li>
                        <li data-mobile-menu-item>
                            <a href="shop-grid-4-columns-sidebar.html" class="" data-mobile-menu-trigger>
                                Shop
                                <svg width="7" height="11">
                                    <path d="M0.3,10.7L0.3,10.7c0.4,0.4,0.9,0.4,1.3,0L7,5.5L1.6,0.3C1.2-0.1,0.7,0,0.3,0.3l0,0c-0.4,0.4-0.4,1,0,1.3l4,3.9l-4,3.9
	C-0.1,9.8-0.1,10.4,0.3,10.7z" />
                                </svg>
                            </a>
                            <div class="mobile-menu__links-panel" data-mobile-menu-panel>
                                <div class="mobile-menu__panel mobile-menu__panel--hidden">
                                    <div class="mobile-menu__panel-header">
                                        <button class="mobile-menu__panel-back" type="button">
                                            <svg width="7" height="11">
                                                <path d="M6.7,0.3L6.7,0.3c-0.4-0.4-0.9-0.4-1.3,0L0,5.5l5.4,5.2c0.4,0.4,0.9,0.3,1.3,0l0,0c0.4-0.4,0.4-1,0-1.3l-4-3.9l4-3.9C7.1,1.2,7.1,0.6,6.7,0.3z" />
                                            </svg>
                                        </button>
                                        <div class="mobile-menu__panel-title">Shop</div>
                                    </div>
                                    <div class="mobile-menu__panel-body">
                                        <ul class="mobile-menu__links">
                                            <li data-mobile-menu-item>
                                                <a href="category.html" class="" data-mobile-menu-trigger>
                                                    Category
                                                    <svg width="7" height="11">
                                                        <path d="M0.3,10.7L0.3,10.7c0.4,0.4,0.9,0.4,1.3,0L7,5.5L1.6,0.3C1.2-0.1,0.7,0,0.3,0.3l0,0c-0.4,0.4-0.4,1,0,1.3l4,3.9l-4,3.9
	C-0.1,9.8-0.1,10.4,0.3,10.7z" />
                                                    </svg>
                                                </a>
                                                <div class="mobile-menu__links-panel" data-mobile-menu-panel>
                                                    <div class="mobile-menu__panel mobile-menu__panel--hidden">
                                                        <div class="mobile-menu__panel-header">
                                                            <button class="mobile-menu__panel-back" type="button">
                                                                <svg width="7" height="11">
                                                                    <path d="M6.7,0.3L6.7,0.3c-0.4-0.4-0.9-0.4-1.3,0L0,5.5l5.4,5.2c0.4,0.4,0.9,0.3,1.3,0l0,0c0.4-0.4,0.4-1,0-1.3l-4-3.9l4-3.9C7.1,1.2,7.1,0.6,6.7,0.3z" />
                                                                </svg>
                                                            </button>
                                                            <div class="mobile-menu__panel-title">Category</div>
                                                        </div>
                                                        <div class="mobile-menu__panel-body">
                                                            <ul class="mobile-menu__links">
                                                                <li data-mobile-menu-item>
                                                                    <a href="category-3-columns-sidebar.html" class="" data-mobile-menu-trigger>
                                                                        3 Columns Sidebar
                                                                    </a>
                                                                </li>
                                                                <li data-mobile-menu-item>
                                                                    <a href="category-4-columns-sidebar.html" class="" data-mobile-menu-trigger>
                                                                        4 Columns Sidebar
                                                                    </a>
                                                                </li>
                                                                <li data-mobile-menu-item>
                                                                    <a href="category-5-columns-sidebar.html" class="" data-mobile-menu-trigger>
                                                                        5 Columns Sidebar
                                                                    </a>
                                                                </li>
                                                                <li data-mobile-menu-item>
                                                                    <a href="category-4-columns-full.html" class="" data-mobile-menu-trigger>
                                                                        4 Columns Full
                                                                    </a>
                                                                </li>
                                                                <li data-mobile-menu-item>
                                                                    <a href="category-5-columns-full.html" class="" data-mobile-menu-trigger>
                                                                        5 Columns Full
                                                                    </a>
                                                                </li>
                                                                <li data-mobile-menu-item>
                                                                    <a href="category-6-columns-full.html" class="" data-mobile-menu-trigger>
                                                                        6 Columns Full
                                                                    </a>
                                                                </li>
                                                                <li data-mobile-menu-item>
                                                                    <a href="category-7-columns-full.html" class="" data-mobile-menu-trigger>
                                                                        7 Columns Full
                                                                    </a>
                                                                </li>
                                                                <li data-mobile-menu-item>
                                                                    <a href="category-right-sidebar.html" class="" data-mobile-menu-trigger>
                                                                        Right Sidebar
                                                                    </a>
                                                                </li>
                                                            </ul>
                                                        </div>
                                                    </div>
                                                </div>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="shop-grid-4-columns-sidebar.html" class="" data-mobile-menu-trigger>
                                                    Shop Grid
                                                    <svg width="7" height="11">
                                                        <path d="M0.3,10.7L0.3,10.7c0.4,0.4,0.9,0.4,1.3,0L7,5.5L1.6,0.3C1.2-0.1,0.7,0,0.3,0.3l0,0c-0.4,0.4-0.4,1,0,1.3l4,3.9l-4,3.9
	C-0.1,9.8-0.1,10.4,0.3,10.7z" />
                                                    </svg>
                                                </a>
                                                <div class="mobile-menu__links-panel" data-mobile-menu-panel>
                                                    <div class="mobile-menu__panel mobile-menu__panel--hidden">
                                                        <div class="mobile-menu__panel-header">
                                                            <button class="mobile-menu__panel-back" type="button">
                                                                <svg width="7" height="11">
                                                                    <path d="M6.7,0.3L6.7,0.3c-0.4-0.4-0.9-0.4-1.3,0L0,5.5l5.4,5.2c0.4,0.4,0.9,0.3,1.3,0l0,0c0.4-0.4,0.4-1,0-1.3l-4-3.9l4-3.9C7.1,1.2,7.1,0.6,6.7,0.3z" />
                                                                </svg>
                                                            </button>
                                                            <div class="mobile-menu__panel-title">Shop Grid</div>
                                                        </div>
                                                        <div class="mobile-menu__panel-body">
                                                            <ul class="mobile-menu__links">
                                                                <li data-mobile-menu-item>
                                                                    <a href="shop-grid-6-columns-full.html" class="" data-mobile-menu-trigger>
                                                                        6 Columns Full
                                                                    </a>
                                                                </li>
                                                                <li data-mobile-menu-item>
                                                                    <a href="shop-grid-5-columns-full.html" class="" data-mobile-menu-trigger>
                                                                        5 Columns Full
                                                                    </a>
                                                                </li>
                                                                <li data-mobile-menu-item>
                                                                    <a href="shop-grid-4-columns-full.html" class="" data-mobile-menu-trigger>
                                                                        4 Columns Full
                                                                    </a>
                                                                </li>
                                                                <li data-mobile-menu-item>
                                                                    <a href="shop-grid-4-columns-sidebar.html" class="" data-mobile-menu-trigger>
                                                                        4 Columns Sidebar
                                                                    </a>
                                                                </li>
                                                                <li data-mobile-menu-item>
                                                                    <a href="shop-grid-3-columns-sidebar.html" class="" data-mobile-menu-trigger>
                                                                        3 Columns Sidebar
                                                                    </a>
                                                                </li>
                                                            </ul>
                                                        </div>
                                                    </div>
                                                </div>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="shop-list.html" class="" data-mobile-menu-trigger>
                                                    Shop List
                                                </a>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="shop-table.html" class="" data-mobile-menu-trigger>
                                                    Shop Table
                                                </a>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="shop-right-sidebar.html" class="" data-mobile-menu-trigger>
                                                    Shop Right Sidebar
                                                </a>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="product-full.html" class="" data-mobile-menu-trigger>
                                                    Product
                                                    <svg width="7" height="11">
                                                        <path d="M0.3,10.7L0.3,10.7c0.4,0.4,0.9,0.4,1.3,0L7,5.5L1.6,0.3C1.2-0.1,0.7,0,0.3,0.3l0,0c-0.4,0.4-0.4,1,0,1.3l4,3.9l-4,3.9
	C-0.1,9.8-0.1,10.4,0.3,10.7z" />
                                                    </svg>
                                                </a>
                                                <div class="mobile-menu__links-panel" data-mobile-menu-panel>
                                                    <div class="mobile-menu__panel mobile-menu__panel--hidden">
                                                        <div class="mobile-menu__panel-header">
                                                            <button class="mobile-menu__panel-back" type="button">
                                                                <svg width="7" height="11">
                                                                    <path d="M6.7,0.3L6.7,0.3c-0.4-0.4-0.9-0.4-1.3,0L0,5.5l5.4,5.2c0.4,0.4,0.9,0.3,1.3,0l0,0c0.4-0.4,0.4-1,0-1.3l-4-3.9l4-3.9C7.1,1.2,7.1,0.6,6.7,0.3z" />
                                                                </svg>
                                                            </button>
                                                            <div class="mobile-menu__panel-title">Product</div>
                                                        </div>
                                                        <div class="mobile-menu__panel-body">
                                                            <ul class="mobile-menu__links">
                                                                <li data-mobile-menu-item>
                                                                    <a href="product-full.html" class="" data-mobile-menu-trigger>
                                                                        Full Width
                                                                    </a>
                                                                </li>
                                                                <li data-mobile-menu-item>
                                                                    <a href="product-sidebar.html" class="" data-mobile-menu-trigger>
                                                                        Left Sidebar
                                                                    </a>
                                                                </li>
                                                            </ul>
                                                        </div>
                                                    </div>
                                                </div>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="cart.html" class="" data-mobile-menu-trigger>
                                                    Cart
                                                </a>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="checkout.html" class="" data-mobile-menu-trigger>
                                                    Checkout
                                                </a>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="order-success.html" class="" data-mobile-menu-trigger>
                                                    Order Success
                                                </a>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="wishlist.html" class="" data-mobile-menu-trigger>
                                                    Wishlist
                                                </a>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="compare.html" class="" data-mobile-menu-trigger>
                                                    Compare
                                                </a>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="track-order.html" class="" data-mobile-menu-trigger>
                                                    Track Order
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </li>
                        <li data-mobile-menu-item>
                            <a href="blog-classic-right-sidebar.html" class="" data-mobile-menu-trigger>
                                Blog
                                <svg width="7" height="11">
                                    <path d="M0.3,10.7L0.3,10.7c0.4,0.4,0.9,0.4,1.3,0L7,5.5L1.6,0.3C1.2-0.1,0.7,0,0.3,0.3l0,0c-0.4,0.4-0.4,1,0,1.3l4,3.9l-4,3.9
	C-0.1,9.8-0.1,10.4,0.3,10.7z" />
                                </svg>
                            </a>
                            <div class="mobile-menu__links-panel" data-mobile-menu-panel>
                                <div class="mobile-menu__panel mobile-menu__panel--hidden">
                                    <div class="mobile-menu__panel-header">
                                        <button class="mobile-menu__panel-back" type="button">
                                            <svg width="7" height="11">
                                                <path d="M6.7,0.3L6.7,0.3c-0.4-0.4-0.9-0.4-1.3,0L0,5.5l5.4,5.2c0.4,0.4,0.9,0.3,1.3,0l0,0c0.4-0.4,0.4-1,0-1.3l-4-3.9l4-3.9C7.1,1.2,7.1,0.6,6.7,0.3z" />
                                            </svg>
                                        </button>
                                        <div class="mobile-menu__panel-title">Blog</div>
                                    </div>
                                    <div class="mobile-menu__panel-body">
                                        <ul class="mobile-menu__links">
                                            <li data-mobile-menu-item>
                                                <a href="blog-classic-right-sidebar.html" class="" data-mobile-menu-trigger>
                                                    Blog Classic
                                                    <svg width="7" height="11">
                                                        <path d="M0.3,10.7L0.3,10.7c0.4,0.4,0.9,0.4,1.3,0L7,5.5L1.6,0.3C1.2-0.1,0.7,0,0.3,0.3l0,0c-0.4,0.4-0.4,1,0,1.3l4,3.9l-4,3.9
	C-0.1,9.8-0.1,10.4,0.3,10.7z" />
                                                    </svg>
                                                </a>
                                                <div class="mobile-menu__links-panel" data-mobile-menu-panel>
                                                    <div class="mobile-menu__panel mobile-menu__panel--hidden">
                                                        <div class="mobile-menu__panel-header">
                                                            <button class="mobile-menu__panel-back" type="button">
                                                                <svg width="7" height="11">
                                                                    <path d="M6.7,0.3L6.7,0.3c-0.4-0.4-0.9-0.4-1.3,0L0,5.5l5.4,5.2c0.4,0.4,0.9,0.3,1.3,0l0,0c0.4-0.4,0.4-1,0-1.3l-4-3.9l4-3.9C7.1,1.2,7.1,0.6,6.7,0.3z" />
                                                                </svg>
                                                            </button>
                                                            <div class="mobile-menu__panel-title">Blog Classic</div>
                                                        </div>
                                                        <div class="mobile-menu__panel-body">
                                                            <ul class="mobile-menu__links">
                                                                <li data-mobile-menu-item>
                                                                    <a href="blog-classic-left-sidebar.html" class="" data-mobile-menu-trigger>
                                                                        Left Sidebar
                                                                    </a>
                                                                </li>
                                                                <li data-mobile-menu-item>
                                                                    <a href="blog-classic-right-sidebar.html" class="" data-mobile-menu-trigger>
                                                                        Right Sidebar
                                                                    </a>
                                                                </li>
                                                            </ul>
                                                        </div>
                                                    </div>
                                                </div>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="blog-list-right-sidebar.html" class="" data-mobile-menu-trigger>
                                                    Blog List
                                                    <svg width="7" height="11">
                                                        <path d="M0.3,10.7L0.3,10.7c0.4,0.4,0.9,0.4,1.3,0L7,5.5L1.6,0.3C1.2-0.1,0.7,0,0.3,0.3l0,0c-0.4,0.4-0.4,1,0,1.3l4,3.9l-4,3.9
	C-0.1,9.8-0.1,10.4,0.3,10.7z" />
                                                    </svg>
                                                </a>
                                                <div class="mobile-menu__links-panel" data-mobile-menu-panel>
                                                    <div class="mobile-menu__panel mobile-menu__panel--hidden">
                                                        <div class="mobile-menu__panel-header">
                                                            <button class="mobile-menu__panel-back" type="button">
                                                                <svg width="7" height="11">
                                                                    <path d="M6.7,0.3L6.7,0.3c-0.4-0.4-0.9-0.4-1.3,0L0,5.5l5.4,5.2c0.4,0.4,0.9,0.3,1.3,0l0,0c0.4-0.4,0.4-1,0-1.3l-4-3.9l4-3.9C7.1,1.2,7.1,0.6,6.7,0.3z" />
                                                                </svg>
                                                            </button>
                                                            <div class="mobile-menu__panel-title">Blog List</div>
                                                        </div>
                                                        <div class="mobile-menu__panel-body">
                                                            <ul class="mobile-menu__links">
                                                                <li data-mobile-menu-item>
                                                                    <a href="blog-list-left-sidebar.html" class="" data-mobile-menu-trigger>
                                                                        Left Sidebar
                                                                    </a>
                                                                </li>
                                                                <li data-mobile-menu-item>
                                                                    <a href="blog-list-right-sidebar.html" class="" data-mobile-menu-trigger>
                                                                        Right Sidebar
                                                                    </a>
                                                                </li>
                                                            </ul>
                                                        </div>
                                                    </div>
                                                </div>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="blog-grid-right-sidebar.html" class="" data-mobile-menu-trigger>
                                                    Blog Grid
                                                    <svg width="7" height="11">
                                                        <path d="M0.3,10.7L0.3,10.7c0.4,0.4,0.9,0.4,1.3,0L7,5.5L1.6,0.3C1.2-0.1,0.7,0,0.3,0.3l0,0c-0.4,0.4-0.4,1,0,1.3l4,3.9l-4,3.9
	C-0.1,9.8-0.1,10.4,0.3,10.7z" />
                                                    </svg>
                                                </a>
                                                <div class="mobile-menu__links-panel" data-mobile-menu-panel>
                                                    <div class="mobile-menu__panel mobile-menu__panel--hidden">
                                                        <div class="mobile-menu__panel-header">
                                                            <button class="mobile-menu__panel-back" type="button">
                                                                <svg width="7" height="11">
                                                                    <path d="M6.7,0.3L6.7,0.3c-0.4-0.4-0.9-0.4-1.3,0L0,5.5l5.4,5.2c0.4,0.4,0.9,0.3,1.3,0l0,0c0.4-0.4,0.4-1,0-1.3l-4-3.9l4-3.9C7.1,1.2,7.1,0.6,6.7,0.3z" />
                                                                </svg>
                                                            </button>
                                                            <div class="mobile-menu__panel-title">Blog Grid</div>
                                                        </div>
                                                        <div class="mobile-menu__panel-body">
                                                            <ul class="mobile-menu__links">
                                                                <li data-mobile-menu-item>
                                                                    <a href="blog-grid-left-sidebar.html" class="" data-mobile-menu-trigger>
                                                                        Left Sidebar
                                                                    </a>
                                                                </li>
                                                                <li data-mobile-menu-item>
                                                                    <a href="blog-grid-right-sidebar.html" class="" data-mobile-menu-trigger>
                                                                        Right Sidebar
                                                                    </a>
                                                                </li>
                                                            </ul>
                                                        </div>
                                                    </div>
                                                </div>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="post-full-width.html" class="" data-mobile-menu-trigger>
                                                    Post Page
                                                    <svg width="7" height="11">
                                                        <path d="M0.3,10.7L0.3,10.7c0.4,0.4,0.9,0.4,1.3,0L7,5.5L1.6,0.3C1.2-0.1,0.7,0,0.3,0.3l0,0c-0.4,0.4-0.4,1,0,1.3l4,3.9l-4,3.9
	C-0.1,9.8-0.1,10.4,0.3,10.7z" />
                                                    </svg>
                                                </a>
                                                <div class="mobile-menu__links-panel" data-mobile-menu-panel>
                                                    <div class="mobile-menu__panel mobile-menu__panel--hidden">
                                                        <div class="mobile-menu__panel-header">
                                                            <button class="mobile-menu__panel-back" type="button">
                                                                <svg width="7" height="11">
                                                                    <path d="M6.7,0.3L6.7,0.3c-0.4-0.4-0.9-0.4-1.3,0L0,5.5l5.4,5.2c0.4,0.4,0.9,0.3,1.3,0l0,0c0.4-0.4,0.4-1,0-1.3l-4-3.9l4-3.9C7.1,1.2,7.1,0.6,6.7,0.3z" />
                                                                </svg>
                                                            </button>
                                                            <div class="mobile-menu__panel-title">Post Page</div>
                                                        </div>
                                                        <div class="mobile-menu__panel-body">
                                                            <ul class="mobile-menu__links">
                                                                <li data-mobile-menu-item>
                                                                    <a href="post-full-width.html" class="" data-mobile-menu-trigger>
                                                                        Full Width
                                                                    </a>
                                                                </li>
                                                                <li data-mobile-menu-item>
                                                                    <a href="post-left-sidebar.html" class="" data-mobile-menu-trigger>
                                                                        Left Sidebar
                                                                    </a>
                                                                </li>
                                                                <li data-mobile-menu-item>
                                                                    <a href="post-right-sidebar.html" class="" data-mobile-menu-trigger>
                                                                        Right Sidebar
                                                                    </a>
                                                                </li>
                                                            </ul>
                                                        </div>
                                                    </div>
                                                </div>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="post-without-image.html" class="" data-mobile-menu-trigger>
                                                    Post Without Image
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </li>
                        <li data-mobile-menu-item>
                            <a href="account-login.html" class="" data-mobile-menu-trigger>
                                Account
                                <svg width="7" height="11">
                                    <path d="M0.3,10.7L0.3,10.7c0.4,0.4,0.9,0.4,1.3,0L7,5.5L1.6,0.3C1.2-0.1,0.7,0,0.3,0.3l0,0c-0.4,0.4-0.4,1,0,1.3l4,3.9l-4,3.9
	C-0.1,9.8-0.1,10.4,0.3,10.7z" />
                                </svg>
                            </a>
                            <div class="mobile-menu__links-panel" data-mobile-menu-panel>
                                <div class="mobile-menu__panel mobile-menu__panel--hidden">
                                    <div class="mobile-menu__panel-header">
                                        <button class="mobile-menu__panel-back" type="button">
                                            <svg width="7" height="11">
                                                <path d="M6.7,0.3L6.7,0.3c-0.4-0.4-0.9-0.4-1.3,0L0,5.5l5.4,5.2c0.4,0.4,0.9,0.3,1.3,0l0,0c0.4-0.4,0.4-1,0-1.3l-4-3.9l4-3.9C7.1,1.2,7.1,0.6,6.7,0.3z" />
                                            </svg>
                                        </button>
                                        <div class="mobile-menu__panel-title">Account</div>
                                    </div>
                                    <div class="mobile-menu__panel-body">
                                        <ul class="mobile-menu__links">
                                            <li data-mobile-menu-item>
                                                <a href="account-login.html" class="" data-mobile-menu-trigger>
                                                    Login & Register
                                                </a>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="account-dashboard.html" class="" data-mobile-menu-trigger>
                                                    Dashboard
                                                </a>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="account-garage.html" class="" data-mobile-menu-trigger>
                                                    Garage
                                                </a>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="account-profile.html" class="" data-mobile-menu-trigger>
                                                    Edit Profile
                                                </a>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="account-orders.html" class="" data-mobile-menu-trigger>
                                                    Order History
                                                </a>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="account-order-details.html" class="" data-mobile-menu-trigger>
                                                    Order Details
                                                </a>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="account-addresses.html" class="" data-mobile-menu-trigger>
                                                    Address Book
                                                </a>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="account-edit-address.html" class="" data-mobile-menu-trigger>
                                                    Edit Address
                                                </a>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="account-password.html" class="" data-mobile-menu-trigger>
                                                    Change Password
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </li>
                        <li data-mobile-menu-item>
                            <a href="about-us.html" class="" data-mobile-menu-trigger>
                                Pages
                                <svg width="7" height="11">
                                    <path d="M0.3,10.7L0.3,10.7c0.4,0.4,0.9,0.4,1.3,0L7,5.5L1.6,0.3C1.2-0.1,0.7,0,0.3,0.3l0,0c-0.4,0.4-0.4,1,0,1.3l4,3.9l-4,3.9
	C-0.1,9.8-0.1,10.4,0.3,10.7z" />
                                </svg>
                            </a>
                            <div class="mobile-menu__links-panel" data-mobile-menu-panel>
                                <div class="mobile-menu__panel mobile-menu__panel--hidden">
                                    <div class="mobile-menu__panel-header">
                                        <button class="mobile-menu__panel-back" type="button">
                                            <svg width="7" height="11">
                                                <path d="M6.7,0.3L6.7,0.3c-0.4-0.4-0.9-0.4-1.3,0L0,5.5l5.4,5.2c0.4,0.4,0.9,0.3,1.3,0l0,0c0.4-0.4,0.4-1,0-1.3l-4-3.9l4-3.9C7.1,1.2,7.1,0.6,6.7,0.3z" />
                                            </svg>
                                        </button>
                                        <div class="mobile-menu__panel-title">Pages</div>
                                    </div>
                                    <div class="mobile-menu__panel-body">
                                        <ul class="mobile-menu__links">
                                            <li data-mobile-menu-item>
                                                <a href="about-us.html" class="" data-mobile-menu-trigger>
                                                    About Us
                                                </a>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="contact-us-v1.html" class="" data-mobile-menu-trigger>
                                                    Contact Us v1
                                                </a>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="contact-us-v2.html" class="" data-mobile-menu-trigger>
                                                    Contact Us v2
                                                </a>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="404.html" class="" data-mobile-menu-trigger>
                                                    404
                                                </a>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="terms.html" class="" data-mobile-menu-trigger>
                                                    Terms And Conditions
                                                </a>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="faq.html" class="" data-mobile-menu-trigger>
                                                    FAQ
                                                </a>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="components.html" class="" data-mobile-menu-trigger>
                                                    Components
                                                </a>
                                            </li>
                                            <li data-mobile-menu-item>
                                                <a href="typography.html" class="" data-mobile-menu-trigger>
                                                    Typography
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </li>
                        <li data-mobile-menu-item>
                            <a href="https://themeforest.net/item/redparts-auto-parts-html-template/24735474" class="highlight" target="_blank" data-mobile-menu-trigger>
                                Buy Theme
                            </a>
                        </li>
                    </ul>
                    <div class="mobile-menu__spring"></div>
                    <div class="mobile-menu__divider"></div>
                    <a class="mobile-menu__contacts" href="">
                        <div class="mobile-menu__contacts-subtitle">Free call 24/7</div>
                        <div class="mobile-menu__contacts-title">800 060-0730</div>
                    </a>
                </div>
            </div>
        </div>
    </div>
    <!-- mobile-menu / end -->
    <!-- quickview-modal -->
    <div id="quickview-modal" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true"></div>
    <!-- quickview-modal / end -->
    <!-- add-vehicle-modal -->
    <div id="add-vehicle-modal" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="vehicle-picker-modal modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <button type="button" class="vehicle-picker-modal__close"><svg width="12" height="12">
                        <path d="M10.8,10.8L10.8,10.8c-0.4,0.4-1,0.4-1.4,0L6,7.4l-3.4,3.4c-0.4,0.4-1,0.4-1.4,0l0,0c-0.4-0.4-0.4-1,0-1.4L4.6,6L1.2,2.6
	c-0.4-0.4-0.4-1,0-1.4l0,0c0.4-0.4,1-0.4,1.4,0L6,4.6l3.4-3.4c0.4-0.4,1-0.4,1.4,0l0,0c0.4,0.4,0.4,1,0,1.4L7.4,6l3.4,3.4
	C11.2,9.8,11.2,10.4,10.8,10.8z" />
                    </svg>
                </button>
                <div class="vehicle-picker-modal__panel vehicle-picker-modal__panel--active">
                    <div class="vehicle-picker-modal__title card-title">Add A Vehicle</div>
                    <div class="vehicle-form vehicle-form--layout--modal">
                        <div class="vehicle-form__item vehicle-form__item--select">
                            <select class="form-control form-control-select2" aria-label="Year">
                                <option value="none">Select Year</option>
                                <option>2010</option>
                                <option>2011</option>
                                <option>2012</option>
                                <option>2013</option>
                                <option>2014</option>
                                <option>2015</option>
                                <option>2016</option>
                                <option>2017</option>
                                <option>2018</option>
                                <option>2019</option>
                                <option>2020</option>
                            </select>
                        </div>
                        <div class="vehicle-form__item vehicle-form__item--select">
                            <select class="form-control form-control-select2" aria-label="Brand" disabled>
                                <option value="none">Select Brand</option>
                                <option>Audi</option>
                                <option>BMW</option>
                                <option>Ferrari</option>
                                <option>Ford</option>
                                <option>KIA</option>
                                <option>Nissan</option>
                                <option>Tesla</option>
                                <option>Toyota</option>
                            </select>
                        </div>
                        <div class="vehicle-form__item vehicle-form__item--select">
                            <select class="form-control form-control-select2" aria-label="Model" disabled>
                                <option value="none">Select Model</option>
                                <option>Explorer</option>
                                <option>Focus S</option>
                                <option>Fusion SE</option>
                                <option>Mustang</option>
                            </select>
                        </div>
                        <div class="vehicle-form__item vehicle-form__item--select">
                            <select class="form-control form-control-select2" aria-label="Engine" disabled>
                                <option value="none">Select Engine</option>
                                <option>Gas 1.6L 125 hp AT/L4</option>
                                <option>Diesel 2.5L 200 hp AT/L5</option>
                                <option>Diesel 3.0L 250 hp MT/L5</option>
                            </select>
                        </div>
                        <div class="vehicle-form__divider">Or</div>
                        <div class="vehicle-form__item">
                            <input type="text" class="form-control" placeholder="Enter VIN number" aria-label="VIN number">
                        </div>
                    </div>
                    <div class="vehicle-picker-modal__actions">
                        <button type="button" class="btn btn-sm btn-secondary vehicle-picker-modal__close-button">Cancel</button>
                        <button type="button" class="btn btn-sm btn-primary">Add A Vehicle</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- add-vehicle-modal / end -->
    <!-- vehicle-picker-modal -->
    <div id="vehicle-picker-modal" class="modal fade" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="vehicle-picker-modal modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <button type="button" class="vehicle-picker-modal__close"><svg width="12" height="12">
                        <path d="M10.8,10.8L10.8,10.8c-0.4,0.4-1,0.4-1.4,0L6,7.4l-3.4,3.4c-0.4,0.4-1,0.4-1.4,0l0,0c-0.4-0.4-0.4-1,0-1.4L4.6,6L1.2,2.6
	c-0.4-0.4-0.4-1,0-1.4l0,0c0.4-0.4,1-0.4,1.4,0L6,4.6l3.4-3.4c0.4-0.4,1-0.4,1.4,0l0,0c0.4,0.4,0.4,1,0,1.4L7.4,6l3.4,3.4
	C11.2,9.8,11.2,10.4,10.8,10.8z" />
                    </svg>
                </button>
                <div class="vehicle-picker-modal__panel vehicle-picker-modal__panel--active" data-panel="list">
                    <div class="vehicle-picker-modal__title card-title">Select Vehicle</div>
                    <div class="vehicle-picker-modal__text">
                        Select a vehicle to find exact fit parts
                    </div>
                    <div class="vehicles-list">
                        <div class="vehicles-list__body">
                            <label class="vehicles-list__item">
                                <span class="vehicles-list__item-radio input-radio">
                                    <span class="input-radio__body">
                                        <input class="input-radio__input" name="header-vehicle" type="radio">
                                        <span class="input-radio__circle"></span>
                                    </span>
                                </span>
                                <span class="vehicles-list__item-info">
                                    <span class="vehicles-list__item-name">2011 Ford Focus S</span>
                                    <span class="vehicles-list__item-details">Engine 2.0L 1742DA L4 FI Turbo</span>
                                </span>
                                <button type="button" class="vehicles-list__item-remove">
                                    <svg width="16" height="16">
                                        <path d="M2,4V2h3V1h6v1h3v2H2z M13,13c0,1.1-0.9,2-2,2H5c-1.1,0-2-0.9-2-2V5h10V13z" />
                                    </svg>
                                </button>
                            </label>
                            <label class="vehicles-list__item">
                                <span class="vehicles-list__item-radio input-radio">
                                    <span class="input-radio__body">
                                        <input class="input-radio__input" name="header-vehicle" type="radio">
                                        <span class="input-radio__circle"></span>
                                    </span>
                                </span>
                                <span class="vehicles-list__item-info">
                                    <span class="vehicles-list__item-name">2019 Audi Q7 Premium</span>
                                    <span class="vehicles-list__item-details">Engine 3.0L 5626CC L6 QK</span>
                                </span>
                                <button type="button" class="vehicles-list__item-remove">
                                    <svg width="16" height="16">
                                        <path d="M2,4V2h3V1h6v1h3v2H2z M13,13c0,1.1-0.9,2-2,2H5c-1.1,0-2-0.9-2-2V5h10V13z" />
                                    </svg>
                                </button>
                            </label>
                        </div>
                    </div>
                    <div class="vehicle-picker-modal__actions">
                        <button type="button" class="btn btn-sm btn-secondary vehicle-picker-modal__close-button">Cancel</button>
                        <button type="button" class="btn btn-sm btn-primary" data-to-panel="form">Add A Vehicle</button>
                    </div>
                </div>
                <div class="vehicle-picker-modal__panel" data-panel="form">
                    <div class="vehicle-picker-modal__title card-title">Add A Vehicle</div>
                    <div class="vehicle-form vehicle-form--layout--modal">
                        <div class="vehicle-form__item vehicle-form__item--select">
                            <select class="form-control form-control-select2" aria-label="Year">
                                <option value="none">Select Year</option>
                                <option>2010</option>
                                <option>2011</option>
                                <option>2012</option>
                                <option>2013</option>
                                <option>2014</option>
                                <option>2015</option>
                                <option>2016</option>
                                <option>2017</option>
                                <option>2018</option>
                                <option>2019</option>
                                <option>2020</option>
                            </select>
                        </div>
                        <div class="vehicle-form__item vehicle-form__item--select">
                            <select class="form-control form-control-select2" aria-label="Brand" disabled>
                                <option value="none">Select Brand</option>
                                <option>Audi</option>
                                <option>BMW</option>
                                <option>Ferrari</option>
                                <option>Ford</option>
                                <option>KIA</option>
                                <option>Nissan</option>
                                <option>Tesla</option>
                                <option>Toyota</option>
                            </select>
                        </div>
                        <div class="vehicle-form__item vehicle-form__item--select">
                            <select class="form-control form-control-select2" aria-label="Model" disabled>
                                <option value="none">Select Model</option>
                                <option>Explorer</option>
                                <option>Focus S</option>
                                <option>Fusion SE</option>
                                <option>Mustang</option>
                            </select>
                        </div>
                        <div class="vehicle-form__item vehicle-form__item--select">
                            <select class="form-control form-control-select2" aria-label="Engine" disabled>
                                <option value="none">Select Engine</option>
                                <option>Gas 1.6L 125 hp AT/L4</option>
                                <option>Diesel 2.5L 200 hp AT/L5</option>
                                <option>Diesel 3.0L 250 hp MT/L5</option>
                            </select>
                        </div>
                        <div class="vehicle-form__divider">Or</div>
                        <div class="vehicle-form__item">
                            <input type="text" class="form-control" placeholder="Enter VIN number" aria-label="VIN number">
                        </div>
                    </div>
                    <div class="vehicle-picker-modal__actions">
                        <button type="button" class="btn btn-sm btn-secondary" data-to-panel="list">Back to list</button>
                        <button type="button" class="btn btn-sm btn-primary">Add A Vehicle</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- vehicle-picker-modal / end -->
    <!-- photoswipe -->
    <div class="pswp" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="pswp__bg"></div>
        <div class="pswp__scroll-wrap">
            <div class="pswp__container">
                <div class="pswp__item"></div>
                <div class="pswp__item"></div>
                <div class="pswp__item"></div>
            </div>
            <div class="pswp__ui pswp__ui--hidden">
                <div class="pswp__top-bar">
                    <div class="pswp__counter"></div>
                    <button class="pswp__button pswp__button--close" title="Close (Esc)"></button>
                    <!--<button class="pswp__button pswp__button&#45;&#45;share" title="Share"></button>-->
                    <button class="pswp__button pswp__button--fs" title="Toggle fullscreen"></button>
                    <button class="pswp__button pswp__button--zoom" title="Zoom in/out"></button>
                    <div class="pswp__preloader">
                        <div class="pswp__preloader__icn">
                            <div class="pswp__preloader__cut">
                                <div class="pswp__preloader__donut"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="pswp__share-modal pswp__share-modal--hidden pswp__single-tap">
                    <div class="pswp__share-tooltip"></div>
                </div>
                <button class="pswp__button pswp__button--arrow--left" title="Previous (arrow left)"></button>
                <button class="pswp__button pswp__button--arrow--right" title="Next (arrow right)"></button>
                <div class="pswp__caption">
                    <div class="pswp__caption__center"></div>
                </div>
            </div>
        </div>
    </div>
    <!-- photoswipe / end -->
    <!-- scripts -->
    <script src="{{ theme_asset('vendor/jquery/jquery.min.js') }}"></script>
    <script src="{{ theme_asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ theme_asset('vendor/owl-carousel/owl.carousel.min.js') }}"></script>
    <script src="{{ theme_asset('vendor/nouislider/nouislider.min.js') }}"></script>
    <script src="{{ theme_asset('vendor/photoswipe/photoswipe.min.js') }}"></script>
    <script src="{{ theme_asset('vendor/photoswipe/photoswipe-ui-default.min.js') }}"></script>
    <script src="{{ theme_asset('vendor/select2/js/select2.min.js') }}"></script>
    <script src="{{ theme_asset('js/number.js') }}"></script>
    <script src="{{ theme_asset('js/main.js') }}"></script>

    {{-- فاز ۰۸ — این فایل روی هر صفحه لود می‌شود؛ بدون این گارد، اگر Shop
         غیرفعال باشد، همین route('shop.cart.*') های زیر کل سایت را 500
         می‌کنند، نه فقط سبد خرید را خراب می‌کنند --}}
    @php $shopActive = module_active('shop'); @endphp

    <!-- cart AJAX -->
    <script>
    (function () {
        var CSRF         = document.querySelector('meta[name="csrf-token"]').content;
        var cartAddUrl   = '{{ $shopActive ? route("shop.cart.add") : "#" }}';
        var cartMiniUrl  = '{{ $shopActive ? route("shop.cart.mini") : "#" }}';
        var cartIndexUrl = '{{ $shopActive ? route("shop.cart.index") : "#" }}';
        var checkoutUrl  = '{{ $shopActive ? route("shop.checkout.address") : "#" }}';
        var cartBase     = '{{ url("cart") }}/';

        function updateCartUI(count, subtotal) {
            document.querySelectorAll('.js-cart-count').forEach(function(el) {
                el.textContent = count > 0 ? count : '';
            });
            var sv = document.querySelector('.js-cart-subtotal');
            if (sv) sv.textContent = count > 0 ? parseInt(subtotal).toLocaleString('fa-IR') + ' تومان' : 'خالی';
        }

        function refreshDropcart() {
            fetch(cartMiniUrl, { headers: { 'Accept': 'application/json' } })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    updateCartUI(data.count, data.subtotal);
                    renderDropcart(data);
                });
        }

        function renderDropcart(data) {
            var dc = document.getElementById('dropcart-container');
            if (!dc) return;
            var items = data.items || [];
            var html = '';
            if (items.length === 0) {
                html = '<div class="dropcart__empty" style="padding:20px;text-align:center;color:#888;">سبد خرید خالی است</div>';
                html += '<div class="dropcart__actions"><a href="' + cartIndexUrl + '" class="btn btn-secondary btn-sm">مشاهده سبد</a></div>';
            } else {
                html += '<ul class="dropcart__list">';
                items.forEach(function(item, i) {
                    if (i > 0) html += '<li class="dropcart__divider" role="presentation"></li>';
                    var img = item.image
                        ? '<img class="image__tag" src="' + item.image + '" alt="' + esc(item.title) + '">' 
                        : '<div style="width:70px;height:70px;background:#f5f5f5;border-radius:4px;"></div>';
                    html += '<li class="dropcart__item">';
                    html += '<div class="dropcart__item-image image image--type--product"><a class="image__body" href="#">' + img + '</a></div>';
                    html += '<div class="dropcart__item-info">';
                    html += '<div class="dropcart__item-name">' + esc(item.title) + '</div>';
                    html += '<div class="dropcart__item-meta"><div class="dropcart__item-quantity">' + item.quantity + '</div><div class="dropcart__item-price">' + fmt(item.line_total) + ' تومان</div></div>';
                    html += '</div>';
                    html += '<button type="button" class="dropcart__item-remove js-dropcart-remove" data-item-id="' + item.id + '">';
                    html += '<svg width="10" height="10"><path d="M8.8,8.8L8.8,8.8c-0.4,0.4-1,0.4-1.4,0L5,6.4L2.6,8.8c-0.4,0.4-1,0.4-1.4,0l0,0c-0.4-0.4-0.4-1,0-1.4L3.6,5L1.2,2.6c-0.4-0.4-0.4-1,0-1.4l0,0c0.4-0.4,1-0.4,1.4,0L5,3.6l2.4-2.4c0.4-0.4,1-0.4,1.4,0l0,0c0.4,0.4,0.4,1,0,1.4L6.4,5l2.4,2.4C9.2,7.8,9.2,8.4,8.8,8.8z"/></svg>';
                    html += '</button></li>';
                });
                html += '</ul>';
                html += '<div class="dropcart__totals"><table><tr><th>جمع کل</th><td>' + fmt(data.subtotal) + ' تومان</td></tr></table></div>';
                html += '<div class="dropcart__actions"><a href="' + cartIndexUrl + '" class="btn btn-secondary">مشاهده سبد</a><a href="' + checkoutUrl + '" class="btn btn-primary">تسویه‌حساب</a></div>';
            }
            dc.innerHTML = html;
        }

        function fmt(n) { return parseInt(n).toLocaleString('fa-IR'); }
        function esc(s) { return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

        document.addEventListener('click', function(e) {
            var btn = e.target.closest('.js-add-to-cart');
            if (!btn) return;
            e.preventDefault();
            btn.disabled = true;
            fetch(cartAddUrl, {
                method: 'POST',
                headers: {'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},
                body: JSON.stringify({product_id: btn.dataset.productId, quantity: 1})
            })
            .then(function(r){return r.json();})
            .then(function(d){
                if (d.success) { updateCartUI(d.count, 0); refreshDropcart(); }
                else alert(d.message||'خطا در افزودن');
            })
            .catch(function(){alert('خطا در ارتباط');})
            .finally(function(){btn.disabled=false;});
        });

        document.addEventListener('click', function(e) {
            var btn = e.target.closest('.js-dropcart-remove');
            if (!btn) return;
            fetch(cartBase + btn.dataset.itemId + '/remove', {
                method: 'DELETE',
                headers: {'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json'}
            })
            .then(function(r){return r.json();})
            .then(function(d){ if(d.success){ updateCartUI(d.count,0); refreshDropcart(); } });
        });
    })();
    </script>

    <!-- cart AJAX -->
    <script>
    (function () {
        var CSRF         = document.querySelector('meta[name="csrf-token"]').content;
        var cartAddUrl   = '{{ $shopActive ? route("shop.cart.add") : "#" }}';
        var cartMiniUrl  = '{{ $shopActive ? route("shop.cart.mini") : "#" }}';
        var cartIndexUrl = '{{ $shopActive ? route("shop.cart.index") : "#" }}';
        var checkoutUrl  = '{{ $shopActive ? route("shop.checkout.address") : "#" }}';
        var cartBase     = '{{ url("cart") }}/';

        function updateCartUI(count, subtotal) {
            document.querySelectorAll('.js-cart-count').forEach(function(el) {
                el.textContent = count > 0 ? count : '';
            });
            var sv = document.querySelector('.js-cart-subtotal');
            if (sv) sv.textContent = count > 0 ? parseInt(subtotal).toLocaleString('fa-IR') + ' تومان' : 'خالی';
        }

        function refreshDropcart() {
            fetch(cartMiniUrl, { headers: { 'Accept': 'application/json' } })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    updateCartUI(data.count, data.subtotal);
                    renderDropcart(data);
                });
        }

        function renderDropcart(data) {
            var dc = document.getElementById('dropcart-container');
            if (!dc) return;
            var items = data.items || [];
            var html = '';
            if (items.length === 0) {
                html = '<div class="dropcart__empty" style="padding:20px;text-align:center;color:#888;">سبد خرید خالی است</div>';
                html += '<div class="dropcart__actions"><a href="' + cartIndexUrl + '" class="btn btn-secondary btn-sm">مشاهده سبد</a></div>';
            } else {
                html += '<ul class="dropcart__list">';
                items.forEach(function(item, i) {
                    if (i > 0) html += '<li class="dropcart__divider" role="presentation"></li>';
                    var img = item.image
                        ? '<img class="image__tag" src="' + item.image + '" alt="' + esc(item.title) + '">' 
                        : '<div style="width:70px;height:70px;background:#f5f5f5;border-radius:4px;"></div>';
                    html += '<li class="dropcart__item">';
                    html += '<div class="dropcart__item-image image image--type--product"><a class="image__body" href="#">' + img + '</a></div>';
                    html += '<div class="dropcart__item-info">';
                    html += '<div class="dropcart__item-name">' + esc(item.title) + '</div>';
                    html += '<div class="dropcart__item-meta"><div class="dropcart__item-quantity">' + item.quantity + '</div><div class="dropcart__item-price">' + fmt(item.line_total) + ' تومان</div></div>';
                    html += '</div>';
                    html += '<button type="button" class="dropcart__item-remove js-dropcart-remove" data-item-id="' + item.id + '">';
                    html += '<svg width="10" height="10"><path d="M8.8,8.8L8.8,8.8c-0.4,0.4-1,0.4-1.4,0L5,6.4L2.6,8.8c-0.4,0.4-1,0.4-1.4,0l0,0c-0.4-0.4-0.4-1,0-1.4L3.6,5L1.2,2.6c-0.4-0.4-0.4-1,0-1.4l0,0c0.4-0.4,1-0.4,1.4,0L5,3.6l2.4-2.4c0.4-0.4,1-0.4,1.4,0l0,0c0.4,0.4,0.4,1,0,1.4L6.4,5l2.4,2.4C9.2,7.8,9.2,8.4,8.8,8.8z"/></svg>';
                    html += '</button></li>';
                });
                html += '</ul>';
                html += '<div class="dropcart__totals"><table><tr><th>جمع کل</th><td>' + fmt(data.subtotal) + ' تومان</td></tr></table></div>';
                html += '<div class="dropcart__actions"><a href="' + cartIndexUrl + '" class="btn btn-secondary">مشاهده سبد</a><a href="' + checkoutUrl + '" class="btn btn-primary">تسویه‌حساب</a></div>';
            }
            dc.innerHTML = html;
        }

        function fmt(n) { return parseInt(n).toLocaleString('fa-IR'); }
        function esc(s) { return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

        document.addEventListener('click', function(e) {
            var btn = e.target.closest('.js-add-to-cart');
            if (!btn) return;
            e.preventDefault();
            btn.disabled = true;
            fetch(cartAddUrl, {
                method: 'POST',
                headers: {'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},
                body: JSON.stringify({product_id: btn.dataset.productId, quantity: 1})
            })
            .then(function(r){return r.json();})
            .then(function(d){
                if (d.success) { updateCartUI(d.count, 0); refreshDropcart(); }
                else alert(d.message||'خطا در افزودن');
            })
            .catch(function(){alert('خطا در ارتباط');})
            .finally(function(){btn.disabled=false;});
        });

        document.addEventListener('click', function(e) {
            var btn = e.target.closest('.js-dropcart-remove');
            if (!btn) return;
            fetch(cartBase + btn.dataset.itemId + '/remove', {
                method: 'DELETE',
                headers: {'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json'}
            })
            .then(function(r){return r.json();})
            .then(function(d){ if(d.success){ updateCartUI(d.count,0); refreshDropcart(); } });
        });
    })();
    </script>
    @stack('scripts')
</body>
</html>
