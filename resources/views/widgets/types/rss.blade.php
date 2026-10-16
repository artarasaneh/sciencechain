@php
    // برای type=rss، `content` دقیقاً همون الگوی content-JSON است.
    $rc = json_decode($widget->content ?? '{}', true) ?: [];
    $feedUrl = trim($rc['feedUrl'] ?? '');
    $itemsCount = (int) ($rc['itemsCount'] ?? 10);
    if ($itemsCount < 1 || $itemsCount > 20) $itemsCount = 10;
    $showContent = (bool) ($rc['showContent'] ?? false);
    $showAuthor = (bool) ($rc['showAuthor'] ?? false);
    $showDate = (bool) ($rc['showDate'] ?? false);

    $items = \App\Support\RssFeed::items($feedUrl, $itemsCount);

    $pbcClasses = ['site-footer__widget', 'footer-rss'];
    if ($pbcRemoveContainer ?? false) $pbcClasses[] = 'pbc-widget-bare';
    if ($pbcCenterMobile ?? false) $pbcClasses[] = 'pbc-widget-center-mobile';
    if ($pbcHideMobile ?? false) $pbcClasses[] = 'pbc-widget-hide-mobile';
@endphp
<div class="{{ implode(' ', $pbcClasses) }}" data-widget-id="{{ $widget->id }}" data-widget-type="rss">
    <{{ $pbcTitleTag ?? 'h5' }} class="footer-contacts__title pbc-widget-title h5" @if($pbcHideTitle ?? false) style="display:none" @endif>{{ $widget->title }}</{{ $pbcTitleTag ?? 'h5' }}>

    <div data-widget-content>
        @if($items->isNotEmpty())
            <ul class="pbc-rss-list">
                @foreach($items as $item)
                    <li class="pbc-rss-item">
                        @if(! empty($item['link']))
                            <a href="{{ $item['link'] }}" target="_blank" rel="noopener noreferrer" class="pbc-rss-title">{{ $item['title'] }}</a>
                        @else
                            <span class="pbc-rss-title">{{ $item['title'] }}</span>
                        @endif
                        @if($showDate || $showAuthor)
                            <div class="pbc-rss-meta">
                                @if($showDate && ! empty($item['date']))
                                    <span class="pbc-rss-date">{{ \Illuminate\Support\Carbon::parse($item['date'])->translatedFormat('j F Y') }}</span>
                                @endif
                                @if($showAuthor && ! empty($item['author']))
                                    <span class="pbc-rss-author">{{ $item['author'] }}</span>
                                @endif
                            </div>
                        @endif
                        {{-- «نمایش محتوای گزینه؟» — محتوای خوراک از یک منبع بیرونی/غیرقابل‌اعتماد
                             می‌آد، پس هرگز با {!! !!} خام رندر نمی‌شه (ریسک XSS واقعی) — فقط متن
                             ساده‌ی strip_tags‌شده و کوتاه‌شده. --}}
                        @if($showContent && ! empty($item['content']))
                            <p class="pbc-rss-excerpt">{{ \Illuminate\Support\Str::limit(trim(strip_tags($item['content'])), 200) }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@if(! empty($pbcContainerCss))
    <style>{!! $pbcContainerCss !!}</style>
@endif
