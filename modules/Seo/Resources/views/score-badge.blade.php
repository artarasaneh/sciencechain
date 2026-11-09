{{-- امتیاز سئو در ستون لیست نوشته‌ها/برگه‌ها (ماژول سئو). ورودی: $score (int|null). رنگ: SeoMetaService::scoreLevel --}}
@php $seoLv = \Modules\Seo\Support\SeoMetaService::scoreLevel($score); @endphp
<span class="inline-block text-xs font-semibold px-2 py-0.5 rounded-full whitespace-nowrap {{ ['good' => 'bg-green-100 text-green-700', 'ok' => 'bg-amber-100 text-amber-700', 'bad' => 'bg-red-100 text-red-700', 'none' => 'bg-gray-100 text-gray-400'][$seoLv] }}"
      title="امتیاز سئو">{{ $score === null ? '—' : \Modules\Seo\Support\SeoAnalyzer::fa($score) }}</span>
