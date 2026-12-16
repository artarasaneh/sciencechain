{{--
    ویجت «زبانه‌های محصول» (product-tabs) — هم‌ارز Product Data Tabs؛ رندرر PHP سایت و کانواس (قانون ۴.۷).
    هم‌ارز JS: js/widgets/product-tabs.js — رفتار: public/js/artmentor/product.js ‹ Tabs

    زبانه‌ها: توضیحات (description محصول) · اطلاعات تکمیلی (ProductTemplate::attributeRows) · دیدگاه‌ها (خلاصه‌ی
    امتیاز + توزیع ستاره‌ها + فهرست دیدگاه‌های تأییدشده + دعوت به ثبت دیدگاه) · و زبانه‌های سراسری کاستومایزر
    «فروشگاه ‹ تنظیمات برای هر نوشته» (ارسال و بازگشت، راهنمای اندازه، سوالات متداول) وقتی آنجا محتوا دارند.
    زبانه‌ی بی‌محتوا رندر نمی‌شود. حالت «پرسش‌های مشتریان» (faq_content=questions، فرم پرسش و پاسخ) هنوز پشتیبانی
    نمی‌شود ⇒ در آن حالت زبانه‌ی سوالات نمی‌آید (Honest Gap، قانون ۴.۵).

    دسترس‌پذیری (WAI-ARIA APG «Tabs», فعال‌سازی خودکار): tablist/tab/tabpanel، aria-selected، roving tabindex،
    ←/→/Home/End. پنل‌های غیرفعال hidden="until-found" ⇒ متن در HTML (موتور جست‌وجو) و جست‌وجوی مرورگر
    (Ctrl+F) زبانه را باز می‌کند.

    موبایل (۲۰۲۶-۱۲-۰۸، Baymard): «چیدمان در موبایل» (content.mobileLayout) پیش‌فرض «آکاردئون» ⇒ زیر ۷۶۸px فهرست
    زبانه‌ها پنهان و پیش از هر پنل یک سرتیتر دکمه‌ای (الگوی APG «Accordion»: heading > button[aria-expanded]) دیده
    می‌شود؛ چند بخش هم‌زمان باز می‌مانند و پنل اول باز است. product.js نقش پنل‌ها را بین tabpanel و region عوض
    می‌کند و انتخاب را بین دو حالت (چرخش گوشی/تغییر عرض) نگه می‌دارد. «زبانه» = رفتار قبلی در همه‌ی عرض‌ها. دعوت به دیدگاه برای همه یکسان است (بدون شرط کاربر) ⇒ کش صفحه و برابری
    کانواس/سایت امن؛ خودِ صفحه‌ی ثبت دیدگاه شرط «خریدار بودن» را بررسی می‌کند (ReviewService::canReview).
--}}
@include('artmentor::widgets._product-helpers')
@php
    $c  = is_array($content ?? null) ? $content : [];
    $ps = is_array($c['ptStyle'] ?? null) ? $c['ptStyle'] : [];
    $product = \Modules\ArtMentor\Support\ProductTemplate::product($loopRecord ?? null);
    $uid = pbProductWid($widget ?? [], 'pb-pt-');
    $sel = '#' . $uid;
    $title = fn ($k, $d) => trim((string) ($c[$k] ?? '')) ?: $d;
    $S = fn (string $k, $d) => \App\Models\Setting::get('bootstrap_theme_shop_single_' . $k, $d);
    $on = fn ($v) => filter_var($v, FILTER_VALIDATE_BOOLEAN);
    $mobileAcc = ($c['mobileLayout'] ?? 'accordion') !== 'tabs';

    $tabs = [];
    $reviews = collect();
    $rating = ['avg' => 0, 'count' => 0];
    $dist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
    if ($product) {
        if (($c['showDescription'] ?? true) !== false && trim(strip_tags((string) $product->description, '<img><video><iframe>')) !== '') {
            $tabs[] = ['description', $title('descriptionTitle', 'توضیحات')];
        }
        $attrRows = ($c['showAdditional'] ?? true) !== false ? \Modules\ArtMentor\Support\ProductTemplate::attributeRows($product) : [];
        if ($attrRows) $tabs[] = ['additional', $title('additionalTitle', 'اطلاعات تکمیلی')];
        if (($c['showReviews'] ?? true) !== false) {
            $rating = \Modules\ArtMentor\Support\ProductTemplate::rating($product);
            $limit = max(1, min(50, (int) ($c['reviewsLimit'] ?? 10)));
            $reviews = $product->reviews()->where('status', 'approved')->with('user')->latest()->limit($limit)->get();
            foreach ($product->reviews()->where('status', 'approved')->selectRaw('rating, COUNT(*) as c')->groupBy('rating')->get() as $r) {
                if (isset($dist[(int) $r->rating])) $dist[(int) $r->rating] = (int) $r->c;
            }
            $tabs[] = ['reviews', $title('reviewsTitle', 'دیدگاه‌ها') . ($rating['count'] > 0 ? ' (' . pbProductFa($rating['count']) . ')' : '')];
        }
        // زبانه‌های سراسری کاستومایزر — همان شرط‌های صفحه‌ی محصول پیش‌فرض قالب
        $shipHtml = (string) $S('shipping_returns_content', '');
        if (($c['showShipping'] ?? true) !== false && $on($S('shipping_returns_tab', true)) && trim($shipHtml) !== '') {
            $tabs[] = ['shipping', trim((string) $S('shipping_returns_tab_title', '')) ?: 'ارسال و بازگشت'];
        }
        $sizeHtml = (string) $S('size_guide_html', '');
        if (($c['showSizeGuide'] ?? true) !== false && $on($S('size_guide_tab', true)) && $S('size_guide_content', 'size-guide-purchase') !== 'disabled' && trim($sizeHtml) !== '') {
            $tabs[] = ['size', trim((string) $S('size_guide_tab_title', '')) ?: 'راهنمای اندازه گیری'];
        }
        $faqItems = array_values(array_filter((array) json_decode((string) $S('faq_items', '[]'), true), fn ($i) => is_array($i) && trim((string) ($i['q'] ?? '')) !== ''));
        if (($c['showFaq'] ?? true) !== false && $on($S('faq_tab', true)) && !in_array($S('faq_content', 'faq-purchase'), ['disabled', 'questions'], true) && $faqItems) {
            $tabs[] = ['faq', trim((string) $S('faq_tab_title', '')) ?: 'سوالات متداول'];
        }
    }
    // فقط یک id="reviews" در صفحه (هدف لینک «امتیاز محصول»)
    $reviewsAnchor = !request()->attributes->get('pb_reviews_anchor');
    if ($reviewsAnchor && in_array('reviews', array_column($tabs, 0), true)) request()->attributes->set('pb_reviews_anchor', true);

    $bp = [[], [], []];
    // تراز زبانه‌ها (۳.۴ RULES.md): «کشیده» = زبانه‌ها کل عرض را مساوی پر می‌کنند؛ هر breakpoint هر دو ویژگی را
    // صریح می‌نویسد تا «کشیده»ی دسکتاپ روی تبلتِ «وسط» نماند.
    $alignMap = ['right' => 'flex-start', 'center' => 'safe center', 'left' => 'flex-end', 'justify' => 'flex-start'];
    foreach (pbProductAlign($c, 'tabsAlign') as $i => $a) {
        if ($a === '') continue;
        $bp[$i][] = [$sel . ' .pb-pt__list', ['justify-content:' . $alignMap[$a]]];
        $bp[$i][] = [$sel . ' .pb-pt__tab', $a === 'justify' ? ['flex:1 1 0', 'justify-content:center'] : ['flex:0 0 auto']];
    }
    if ($v = pbProductColor($ps['tabColor'] ?? null)) $bp[0][] = [$sel . ' .pb-pt__tab', ['color:' . $v]];
    if ($v = pbProductColor($ps['tabActiveColor'] ?? null)) $bp[0][] = [$sel . ' .pb-pt__tab[aria-selected="true"]', ['color:' . $v]];
    if ($v = pbProductColor($ps['indicatorColor'] ?? null)) $bp[0][] = [$sel, ['--pb-pt-indicator:' . $v]];
    if ($v = pbProductColor($ps['borderColor'] ?? null)) $bp[0][] = [$sel, ['--pb-pt-border:' . $v]];
    pbProductTypoRules($bp, $sel . ' .pb-pt__tab,' . $sel . ' .pb-pt__acc', $ps['tabTypography'] ?? null);
    // سرتیتر آکاردئون موبایل همیشه خواناست (رنگ «فعال»)؛ بسته/باز را چِورون نشان می‌دهد
    if ($v = pbProductColor($ps['tabActiveColor'] ?? null)) $bp[0][] = [$sel . ' .pb-pt__acc', ['color:' . $v]];
    if ($v = pbProductColor($ps['panelColor'] ?? null)) $bp[0][] = [$sel . ' .pb-pt__panel', ['color:' . $v]];
    pbProductTypoRules($bp, $sel . ' .pb-pt__panel', $ps['panelTypography'] ?? null);
    foreach (['' => 0, '_tablet' => 1, '_mobile' => 2] as $sfx => $i) {
        if (($v = pbProductSize($ps['panelPadding' . $sfx] ?? null)) !== null) $bp[$i][] = [$sel, ['--pb-pt-pad:' . $v]];
    }
    if ($v = pbProductColor($ps['starColor'] ?? null)) $bp[0][] = [$sel, ['--pb-star:' . $v]];
    $reviewUrl = \Illuminate\Support\Facades\Route::has('shop.account.reviews.create') && $product ? route('shop.account.reviews.create', $product->id) : null;
@endphp
{!! pbProductAssets() !!}
@if (!$product)
    {!! pbProductEmpty('زبانه‌های محصول') !!}
@elseif ($tabs)
{!! pbProductStyle($bp) !!}
<div class="pb-pt{{ $mobileAcc ? ' pb-pt--acc' : '' }}" id="{{ $uid }}" data-pb-product-tabs>
    <div class="pb-pt__list" role="tablist" aria-label="اطلاعات محصول">
        @foreach ($tabs as $i => [$key, $label])
            <button type="button" class="pb-pt__tab" role="tab" id="{{ $uid }}-tab-{{ $key }}" aria-controls="{{ $uid }}-panel-{{ $key }}"
                    aria-selected="{{ $i === 0 ? 'true' : 'false' }}" tabindex="{{ $i === 0 ? '0' : '-1' }}" data-pb-tab="{{ $key }}"><span>{{ $label }}</span></button>
        @endforeach
    </div>
    @foreach ($tabs as $i => [$key, $label])
        @if ($mobileAcc)
            <div class="pb-pt__acc-h" role="heading" aria-level="2"><button type="button" class="pb-pt__acc" id="{{ $uid }}-acc-{{ $key }}" aria-controls="{{ $uid }}-panel-{{ $key }}"
                    aria-expanded="{{ $i === 0 ? 'true' : 'false' }}" data-pb-acc="{{ $key }}"><span>{{ $label }}</span><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 9l6 6l6 -6"/></svg></button></div>
        @endif
        <div class="pb-pt__panel pb-pt__panel--{{ $key }}" role="tabpanel" id="{{ $uid }}-panel-{{ $key }}" aria-labelledby="{{ $uid }}-tab-{{ $key }}" tabindex="0" @if($i) hidden="until-found" @endif>
            @switch($key)
                @case('description')
                    <div class="pb-pt__rich">{!! $product->description !!}</div>
                    @break
                @case('additional')
                    @include('artmentor::widgets._product-attributes-table', ['rows' => $attrRows, 'uid' => null, 'striped' => true])
                    @break
                @case('reviews')
                    <div class="pb-rv" @if($reviewsAnchor) id="reviews" @endif>
                        <div class="pb-rv__summary">
                            <div class="pb-rv__score">
                                <span class="pb-rv__avg">{{ $rating['count'] ? pbProductFa(rtrim(rtrim(number_format($rating['avg'], 1, '٫', ''), '0'), '٫')) : '–' }}</span>
                                <div class="pb-rv__score-meta">
                                    {!! pbProductStars((float) $rating['avg']) !!}
                                    <span class="pb-rv__based">{{ $rating['count'] ? 'از ' . pbProductFa($rating['count']) . ' دیدگاه' : 'بدون دیدگاه' }}</span>
                                </div>
                            </div>
                            <ul class="pb-rv__bars">
                                @foreach ($dist as $star => $n)
                                    @php($pct = $rating['count'] ? round($n / $rating['count'] * 100) : 0)
                                    <li>
                                        <span class="pb-rv__bar-label">{{ pbProductFa($star) }} ستاره</span>
                                        <span class="pb-rv__bar" aria-hidden="true"><span style="width:{{ $pct }}%"></span></span>
                                        <span class="pb-rv__bar-count"><span class="pb-sr">{{ pbProductFa($star) }} ستاره: </span>{{ pbProductFa($n) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                            <div class="pb-rv__cta">
                                <p>{{ trim((string) ($c['reviewsCtaText'] ?? '')) ?: 'دیدگاه خود را درباره‌ی این کالا بنویسید. ثبت دیدگاه برای خریداران این محصول فعال است.' }}</p>
                                @if ($reviewUrl)
                                    <a class="pb-rv__btn" href="{{ $reviewUrl }}" rel="nofollow">نوشتن دیدگاه</a>
                                @endif
                            </div>
                        </div>
                        @if ($reviews->isEmpty())
                            <p class="pb-rv__empty">هنوز دیدگاهی برای این محصول ثبت نشده است.</p>
                        @else
                            <ol class="pb-rv__list">
                                @foreach ($reviews as $rv)
                                    @php($rvName = trim((string) ($rv->user?->display_name ?: $rv->user?->name)) ?: 'کاربر')
                                    <li class="pb-rv__item">
                                        <div class="pb-rv__head">
                                            <span class="pb-rv__author">{{ $rvName }}</span>
                                            @if ($rv->is_verified_purchase)<span class="pb-rv__verified">خریدار</span>@endif
                                            @if ($rv->created_at)<time class="pb-rv__date" datetime="{{ $rv->created_at->toAtomString() }}">{{ \App\Support\JalaliDate::formatLong($rv->created_at) }}</time>@endif
                                            {!! pbProductStars((float) $rv->rating, 'pb-stars--sm') !!}
                                        </div>
                                        @if (trim((string) $rv->title) !== '')<p class="pb-rv__title">{{ $rv->title }}</p>@endif
                                        @if (trim((string) $rv->body) !== '')<p class="pb-rv__body">{!! nl2br(e($rv->body)) !!}</p>@endif
                                        @php($rvPros = array_filter((array) $rv->pros, fn ($x) => is_string($x) && trim($x) !== ''))
                                        @php($rvCons = array_filter((array) $rv->cons, fn ($x) => is_string($x) && trim($x) !== ''))
                                        @if ($rvPros || $rvCons)
                                            <div class="pb-rv__pc">
                                                @if ($rvPros)<ul class="pb-rv__pros" aria-label="نقاط قوت">@foreach ($rvPros as $x)<li>{{ $x }}</li>@endforeach</ul>@endif
                                                @if ($rvCons)<ul class="pb-rv__cons" aria-label="نقاط ضعف">@foreach ($rvCons as $x)<li>{{ $x }}</li>@endforeach</ul>@endif
                                            </div>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </div>
                    @break
                @case('shipping')
                    <div class="pb-pt__rich">{!! $shipHtml !!}</div>
                    @break
                @case('size')
                    <div class="pb-pt__rich">{!! $sizeHtml !!}</div>
                    @break
                @case('faq')
                    <div class="pb-pt__faq">
                        @foreach ($faqItems as $q)
                            <details><summary>{{ $q['q'] }}</summary><div>{!! nl2br(e((string) ($q['a'] ?? ''))) !!}</div></details>
                        @endforeach
                    </div>
                    @break
            @endswitch
        </div>
    @endforeach
</div>
@endif
