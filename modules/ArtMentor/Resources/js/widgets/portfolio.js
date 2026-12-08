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
        // taxonomy خالی = «پیش‌فرض نوع آیتم» (اولین طبقه‌بندیِ همان نوع، مثلاً دسته‌ها برای نوشته‌ها)؛
        // با روشن کردن «نمایش» یا عوض کردن «منبع» مقدار واقعی گذاشته می‌شود (syncTaxonomy).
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
 * طبقه‌بندی‌های هر نوع آیتم — آینه‌ی pbPortfolioTaxonomies() در widgets/portfolio.blade.php.
 * اولین مورد هر فهرست = پیش‌فرض همان نوع. برگه‌ها طبقه‌بندی ندارند.
 */
const TAXONOMIES = {
    posts: [['category', 'دسته‌ها'], ['post_tag', 'برچسب‌ها']],
    projects: [['project_category', 'دسته‌بندی پروژه‌ها'], ['project_tag', 'برچسب پروژه‌ها']],
    products: [['product_cat', 'دسته‌های محصولات'], ['product_tag', 'برچسب محصولات'], ['product_brand', 'برندهای محصول']],
    pages: [],
};

/**
 * نوع واقعی آیتم‌ها — آینه‌ی pbLoopGridResolvedSource().
 *
 * @param {object} content
 * @returns {string}
 */
function resolvedType(content) {
    const source = content.source ?? 'posts';
    if (source === 'manual' || source === 'related') return content.itemType ?? 'posts';
    if (source === 'current_query') return 'posts';
    return source;
}

/**
 * گزینه‌های «طبقه‌بندی» که با منبع فعلی جور درمی‌آیند: [[value, label], ...].
 *
 * @param {object} content
 * @returns {Array<[string, string]>}
 */
export function taxonomyOptions(content) {
    return TAXONOMIES[resolvedType(content)] ?? [];
}

/**
 * اگر طبقه‌بندی فعلی خالی است یا به منبع فعلی نمی‌خورد، پیش‌فرض همان نوع را می‌گذارد
 * (برای برگه‌ها: خالی). نوار فیلتر با یک کلید «نمایش» باید واقعاً ظاهر شود.
 *
 * @param {object} content
 */
export function syncTaxonomy(content) {
    const opts = taxonomyOptions(content);
    if (!opts.some(([v]) => v === content.taxonomy)) content.taxonomy = opts.length ? opts[0][0] : '';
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
    if (widget.content.showFilterBar) syncTaxonomy(widget.content);
    widget.content.portfolioStyle ??= {};
    for (const [k, v] of Object.entries(def.portfolioStyle)) {
        widget.content.portfolioStyle[k] ??= v;
    }
}
