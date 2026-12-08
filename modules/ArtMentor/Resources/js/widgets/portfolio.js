// ── ویجت «نمونه کار» (portfolio) — بازسازی ویجت Portfolio المنتور پرو ───────────
// قانون ۴.۷ RULES.md: دیتای پیش‌فرض این ویجت در همین ماژول است، نه در pagebuilder.js.
// رندرر (سایت + پیش‌نمایش کانواس): modules/ArtMentor/Resources/views/widgets/portfolio.blade.php
// runtime (فیلتر متحرک، Masonry): public/js/artmentor/portfolio.js
//
// شکل کلیدهای «کوئری» عیناً selected.loopGrid (شبکه حلقه) و ویجت «نوشته‌ها» است تا
// pbLoopGridQuery() بدون هیچ تغییری روی همین content کار کند.
// پیش‌فرض‌های طرح‌بندی = پیش‌فرض کنترل‌های المنتور: ستون ۳/۲/۱، ۶ آیتم، نسبت ۰٫۶۶، عنوان h3.

function typographyDefault() {
    return {
        _open: false,
        fontFamily: '', fontWeight: '', textTransform: '', fontStyle: '', textDecoration: '',
        fontSize: { value: '', unit: 'px' },
        lineHeight: { value: '', unit: 'px' },
        letterSpacing: { value: '', unit: 'px' },
        wordSpacing: { value: '', unit: 'px' },
    };
}

/**
 * دیتای پیش‌فرض یک ویجت «نمونه کار» تازه.
 *
 * @returns {object}
 */
export function defaultContent() {
    return {
        // ── محتوا ‹ طرح‌بندی ──
        columns: 3,
        columns_tablet: 2,
        columns_mobile: 1,
        postsPerPage: 6,
        imageResolution: 'medium',
        masonry: false,
        itemRatio: 0.66,
        showTitle: true,
        titleTag: 'h3',

        // ── محتوا ‹ کوئری (شکل selected.loopGrid) ──
        source: 'posts',
        itemType: 'posts',
        manualItems: [],
        relatedRefId: null,
        relatedRefLabel: '',
        includeExclude: 'include',
        includeBy: [],
        dateFilter: 'all',
        dateFrom: '',
        dateTo: '',
        orderBy: 'date',
        order: 'desc',
        offset: 0,
        ignoreSticky: true,
        queryId: '',

        // ── محتوا ‹ نوار فیلتر ──
        showFilterBar: false,
        taxonomy: '',

        // ── استایل ──
        // مقادیر طبق عکس 05/06 کاربر: فاصله‌ها خالی (= بدون فاصله)، «رنگ» عنوان خالی (CSS پایه‌ی المنتور:
        // سفید). رنگ‌هایی که المنتور از «رنگ‌های سراسری» کیت پیش‌فرض می‌گیرد اینجا مقدار ثابت همان کیت‌اند
        // (آرت‌منتور رنگ سراسری ندارد): پس‌زمینه‌ی روکش = Accent ‏#61CE70، فیلتر = Text ‏#7A7A7A،
        // فیلتر فعال = Primary ‏#6EC1E4 (عکس 08 همین خاکستری/آبی را نشان می‌دهد). تایپوگرافی سراسری عمداً
        // خالی است تا فونت سایت (وزیرمتن) بماند.
        portfolioStyle: {
            // آیتم‌ها
            columnGap: { value: '', unit: 'px' },
            rowGap: { value: '', unit: 'px' },
            borderRadius: { top: '', right: '', bottom: '', left: '', unit: 'px', linked: true },
            // پوشش مورد
            overlayBg: '#61CE70',
            titleColor: '',
            titleTypography: typographyDefault(),
            // نوار فیلتر (عکس 08)
            filterColor: '#7A7A7A',
            filterActiveColor: '#6EC1E4',
            filterTypography: typographyDefault(),
            filterItemSpacing: { value: 10, unit: 'px' },
            filterSpacing: { value: 10, unit: 'px' },
        },
    };
}

/**
 * کلیدهای جاافتاده‌ی ویجت قدیمی را پر می‌کند (RULES.md ۴.۴: backfill با ??=، نه ?. در binding).
 *
 * @param {object} widget
 */
export function backfill(widget) {
    const def = defaultContent();
    widget.content ??= {};
    for (const [k, v] of Object.entries(def)) {
        if (k === 'portfolioStyle') continue;
        widget.content[k] ??= v;
    }
    widget.content.portfolioStyle ??= {};
    for (const [k, v] of Object.entries(def.portfolioStyle)) {
        widget.content.portfolioStyle[k] ??= v;
    }
}
