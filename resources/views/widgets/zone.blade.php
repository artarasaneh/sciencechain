@foreach($widgets as $widget)
    @php
        $pbcSettings = $widget->settings ?? [];
        $pbcHideTitle = (bool) ($pbcSettings['hideTitle'] ?? false);
        $pbcRemoveContainer = (bool) ($pbcSettings['removeContainer'] ?? false);
        $pbcCenterMobile = (bool) ($pbcSettings['centerMobile'] ?? false);
        $pbcHideMobile = (bool) ($pbcSettings['hideMobile'] ?? false);
        $pbcContainerCss = ! empty($pbcSettings['containerStyle'])
            ? bs_global_style_css($pbcSettings['containerStyle'], '[data-widget-id="' . $widget->id . '"]')
            : '';
    @endphp
    @includeIf('widgets.types.' . $widget->type, [
        'widget' => $widget,
        'pbcHideTitle' => $pbcHideTitle,
        'pbcRemoveContainer' => $pbcRemoveContainer,
        'pbcCenterMobile' => $pbcCenterMobile,
        'pbcHideMobile' => $pbcHideMobile,
        'pbcContainerCss' => $pbcContainerCss,
        // «عمومی ‹ برچسب‌های سئو و عنوان» — تگ عنوان (App\Support\SeoLabels::widgetTitleTag، از فراخواننده)
        'pbcTitleTag' => $pbcTitleTag ?? 'h5',
    ])
@endforeach
