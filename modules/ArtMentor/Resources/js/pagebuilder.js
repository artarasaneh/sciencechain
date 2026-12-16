import Sortable from 'sortablejs';
import '@mdi/font/css/materialdesignicons.min.css';
// Tabler Icons (لایسنس MIT، کاملاً رایگان، خودمیزبان) وزن ۲۰۰ (نازک‌ترین
// وزن موجود، برخلاف MDI که فقط یک وزن ثابت داره). از ۲۰۲۶-۱۲-۰۸ همه‌ی
// آیکون‌های تب «المان‌ها» با همین وزن رندر می‌شن — override اسکوپ‌شده‌ی
// `.pb-el-icon i.ti` در index.blade.php (نه global؛ `.ti` سراسری ۴۰۰ می‌مونه).
// ادامه ۱۶۵ — وزن ۳۰۰ (کمی ضخیم‌تر از ۲۰۰) هم import شد، فقط برای فونت
// (نه CSS کامل .ti-* که پیش‌فرض رو global عوض می‌کنه) — قبل از وزن ۲۰۰
// import شد تا وزن ۲۰۰ همچنان روی قانون سراسری `.ti` غالب بمونه (آخرین
// import برنده‌ی cascade هست)؛ استفاده‌ی واقعی این وزن فقط از طریق یک
// override اسکوپ‌شده با specificity بالاتر در index.blade.php (روی آیکون
// ریسپانسیو دسکتاپ/تبلت/موبایل) اتفاق می‌افته، نه به‌صورت سراسری.
import '@tabler/icons-webfont/dist/tabler-icons-300.css';
import '@tabler/icons-webfont/dist/tabler-icons-200.css';
// وزن پیش‌فرض/معمولیِ Tabler («tabler-icons»، بدون پسوند) — کمی ضخیم‌تر و
// دیداری‌تر از ۲۰۰/۳۰۰ که بالا import شدن. فقط برای دکمه‌های ریسپانسیو
// افقیِ هدر پاپ‌آپ عمومیِ استایل اجزای ویجت «محصولات» استفاده می‌شه (کلاس
// اسکوپ‌شده‌ی `.pb-part-bp-btn` در index.blade.php)، طبق درخواست صریح
// کاربر برای آیکون‌های «کمی ضخیم‌تر و بزرگ‌تر» فقط همون‌جا — نه global،
// بقیه‌ی پروژه دست‌نخورده می‌مونه.
import '@tabler/icons-webfont/dist/tabler-icons.css';
// Raw SVG path data for the same MDI icon set, used to reskin TinyMCE's
// toolbar buttons (see _pbInitTinyMCE()) — TinyMCE's own default oxide-skin
// icons are noticeably heavier/thicker than MDI's, which is what the rest
// of ArtMentor uses everywhere else. @mdi/js exports exact, official path
// data per icon (verified against the installed package directly, not
// recalled from memory) so these render as pixel-accurate MDI glyphs, not
// an approximation.
import {
    mdiFormatBold, mdiFormatItalic, mdiFormatUnderline, mdiFormatListBulleted,
    mdiFormatListNumbered, mdiLink, mdiLinkOff, mdiFormatIndentIncrease,
    mdiFormatIndentDecrease, mdiOmega, mdiMinus, mdiFormatColorText,
    mdiFormatColorHighlight, mdiFormatQuoteClose, mdiEraser,
    mdiClipboardTextOutline, mdiFormatAlignJustify, mdiFormatAlignLeft,
    mdiFormatAlignCenter, mdiFormatAlignRight, mdiRedo, mdiUndo,
    mdiHelpCircleOutline, mdiMenuDown
} from '@mdi/js';
import interact from 'interactjs';
// طبق قانون ۴.۷ RULES.md — اولین ویجت آرت‌منتور که منطق JS‌ش به یک ماژول
// ES مستقل منتقل شده (به‌جای تلنبار شدن داخل همین فایل مونولیتیک).
import * as PriceTableWidget from './widgets/price-table.js';
// ویجت‌های «جلوه‌های تعاملی» (۲۰۲۶-۱۱-۰۷) — هر کدام ماژول مستقل (قانون ۴.۷).
import * as ScrollSequenceWidget from './widgets/scroll-sequence.js';
import * as Gallery3dWidget from './widgets/gallery-3d.js';
import * as StackedCardsWidget from './widgets/stacked-cards.js';
import * as DotGlobeWidget from './widgets/dot-globe.js';
import * as BackToTopWidget from './widgets/back-to-top.js';
import * as PostContentWidget from './widgets/post-content.js';
import * as ReadingProgressWidget from './widgets/reading-progress.js';
import * as CommentsWidget from './widgets/comments.js';
import * as AparatVideoWidget from './widgets/aparat-video.js';
import * as BreadcrumbWidget from './widgets/breadcrumb.js';
import * as LanguageSwitcherWidget from './widgets/language-switcher.js';
import * as PostMetaWidget from './widgets/post-meta.js';
// گام ۴ نقشه‌ی راه (۲۰۲۶-۱۲-۰۹): «دکمه‌های اشتراک‌گذاری» و «ناوبری نوشته» — ماژول مستقل (قانون ۴.۷)؛ رندر واقعی فقط PHP.
import * as ShareButtonsWidget from './widgets/share-buttons.js';
import * as PostNavigationWidget from './widgets/post-navigation.js';
// ویجت «نمونه کار» (Portfolio المنتور پرو، ۲۰۲۶-۱۲-۰۸) — ماژول مستقل (قانون ۴.۷).
import * as PortfolioWidget from './widgets/portfolio.js';
// تب‌بندی/آکاردئون/کاروسل تودرتو (۲۰۲۶-۱۲-۰۸): هر تب/آیتم/اسلاید یک کانتینر واقعی — js/widgets/nested.js
import * as NestedWidget from './widgets/nested.js';
// «پاپ‌آپ» (گام ۵ نقشه‌ی راه، ۲۰۲۶-۱۲-۰۹): همان مدل تودرتو با یک کانتینر محتوا — js/widgets/popup.js
import * as PopupWidget from './widgets/popup.js';
// «پنل کناری» (Off-Canvas المنتور؛ گام ۶ نقشه‌ی راه، ۲۰۲۶-۱۲-۰۹): همان مدل تک‌پنلی پاپ‌آپ — js/widgets/off-canvas.js
import * as OffCanvasWidget from './widgets/off-canvas.js';
// «کاروسل رسانه» (Media Carousel المنتور؛ گام ۶ نقشه‌ی راه، ویجت ۲ از ۱۱، ۲۰۲۶-۱۲-۰۹) — js/widgets/media-carousel.js
import * as MediaCarouselWidget from './widgets/media-carousel.js';
// «فیلتر طبقه‌بندی» (Taxonomy Filter المنتور؛ گام ۶ نقشه‌ی راه، ویجت ۴ از ۱۱، ۲۰۲۶-۱۲-۰۹) — js/widgets/taxonomy-filter.js
import * as TaxonomyFilterWidget from './widgets/taxonomy-filter.js';
import * as SearchBarWidget from './widgets/search-bar.js';
// ویجت‌های «محصول» (قالب تک‌محصول، ۲۰۲۶-۱۲-۰۸) — هر کدام ماژول مستقل (قانون ۴.۷)؛ رندر واقعی فقط PHP.
import * as ProductImagesWidget from './widgets/product-images.js';
import * as ProductPriceWidget from './widgets/product-price.js';
import * as ProductRatingWidget from './widgets/product-rating.js';
import * as ProductStockWidget from './widgets/product-stock.js';
import * as ProductMetaWidget from './widgets/product-meta.js';
import * as ProductTabsWidget from './widgets/product-tabs.js';
import * as ProductAttributesWidget from './widgets/product-attributes.js';
import { PRESETS as WIDGET_PRESETS, splitPreset } from './widgets/product-presets.js';
// کانواس نسخه‌ی ۲ (iframe + رندر واحد PHP، ۲۰۲۶-۱۲-۰۸) — ماژول مستقل (قانون ۴.۷).
import { canvasV2Mixin } from './canvas-v2.js';
const EFFECT_WIDGETS = { 'product-images': ProductImagesWidget, 'product-price': ProductPriceWidget, 'product-rating': ProductRatingWidget, 'product-stock': ProductStockWidget, 'product-meta': ProductMetaWidget, 'product-tabs': ProductTabsWidget, 'product-attributes': ProductAttributesWidget, 'post-content': PostContentWidget, 'reading-progress': ReadingProgressWidget, 'scroll-sequence': ScrollSequenceWidget, 'gallery-3d': Gallery3dWidget, 'stacked-cards': StackedCardsWidget, 'dot-globe': DotGlobeWidget, 'back-to-top': BackToTopWidget, 'comments': CommentsWidget, 'aparat-video': AparatVideoWidget, 'breadcrumb': BreadcrumbWidget, 'post-meta': PostMetaWidget, 'language-switcher': LanguageSwitcherWidget, 'share-buttons': ShareButtonsWidget, 'post-navigation': PostNavigationWidget, 'media-carousel': MediaCarouselWidget, 'taxonomy-filter': TaxonomyFilterWidget, 'search-bar': SearchBarWidget };

// RULES.md ۳.۵ (دستور کاربر ۲۰۲۶-۱۲-۰۹): «رنگ لینک‌ها» در تب استایل فقط برای ویجتی که مارک‌آپ خودش لینک دارد یا
// می‌تواند داشته باشد (لینک تیتر/تصویر/آیکون، فهرست نوشته‌ها، منو، …). ویجت تودرتو (زبانه/آکاردئون/کاروسل) و
// کاروسل حلقه خودشان لینکی ندارند؛ لینک‌های داخلشان مال ویجت‌های داخلی است. «متن» نسخه‌ی خودش را دارد.
// تست: tests/Feature/ArtMentorStyleTabRuleTest.php — ویجت تازه‌ی لینک‌دار را این‌جا اضافه کن.
// پیش‌فرض‌های بخش‌های مشترک تب استایل روی ویجت (همان شکل کانتینر). تا ۲۰۲۶-۱۲-۰۹ ویجت‌ها overlay/globalColors و
// background.image/video نداشتند ⇒ باز کردن «روکش پس‌زمینه»/«رنگ لینک‌ها» یا انتخاب «تصویر»/«ویدیو» خطا می‌داد.
const styleBgImageDefault = () => ({ src: '', position: 'center center', size: 'cover', repeat: 'no-repeat', attachment: 'scroll' });
const styleBgVideoDefault = () => ({ url: '', playOnMobile: false, fallbackImage: '' });
const styleOverlayDefault = () => ({
    enabled: false, type: 'color', color: 'rgba(0,0,0,0.5)',
    gradient: { type: 'linear', angle: 135, stops: [{ color: '#000000', position: 0 }, { color: '#000000', position: 100 }] },
    image: styleBgImageDefault(), opacity: 50,
});
const STYLE_LINK_WIDGETS = ['heading', 'richtext', 'image', 'button', 'icon', 'icon-box', 'image-box', 'nav-menu', 'breadcrumb', 'comments', 'cta', 'gallery', 'header-button', 'login', 'portfolio', 'post-meta', 'post-navigation', 'price-table', 'product-images', 'product-meta', 'product-rating', 'product-tabs', 'share-buttons', 'site-logo', 'slides', 'social-icons', 'toc', 'posts', 'products', 'product-categories', 'cart-menu', 'language-switcher', 'post-content', 'loop-grid', 'text', 'mega-menu'];
import { tsParticles } from 'tsparticles-engine';
import { loadFull } from 'tsparticles';
// ادامه ۱۶۹ — ویجت «HTML»: باکس کد با شماره‌خط/مکان‌نمای واقعی، دقیقاً
// مثل ویجت HTML خودِ المنتور (که خودش هم زیرِ پوسته از CodeMirror ۵
// استفاده می‌کنه — نسخه‌ی ۵، نه ۶، برای هم‌راستایی دقیق با API
// ساده‌ی textarea-replace که المنتور هم داره، نه پکیج‌بندی چندماژولی
// نسخه‌ی جدیدتر). لایسنس MIT، خودمیزبان از npm (بدون CDN) — تأییدشده
// مستقیم از node_modules/codemirror/package.json + LICENSE، نه از حافظه.
import CodeMirror from 'codemirror';
import 'codemirror/lib/codemirror.css';
import 'codemirror/mode/xml/xml.js';
import 'codemirror/mode/javascript/javascript.js';
import 'codemirror/mode/css/css.js';
import 'codemirror/mode/htmlmixed/htmlmixed.js';

// Font Awesome 7 Free — solid + regular + brands.
// fontawesome.css: shared glyph table & utility classes
// solid.css / regular.css / brands.css: each adds the @font-face for its weight.
import '@fortawesome/fontawesome-free/css/fontawesome.css';
import '@fortawesome/fontawesome-free/css/solid.css';
import '@fortawesome/fontawesome-free/css/regular.css';
import '@fortawesome/fontawesome-free/css/brands.css';

(async () => { await loadFull(tsParticles); })();

// ── RECURSIVE CANVAS RENDERING — clone a shared node-template, not
// Blade @include duplication ──────────────────────────────────────
// container-node.blade.php used to @include itself once per nested
// container/widget-with-children — Blade's @include textually
// duplicates the compiled view at every call site, so a real page
// with 27 such nodes produced an 80MB+ live DOM and stalled Alpine's
// own initialization (trailing <script> tags in the page never even
// parsed, despite document.readyState reporting "complete" — this is
// what broke the widget-edit pencil click entirely). Fixed: the
// partial's markup now renders exactly ONCE, as the content of
// #pb-node-tpl (index.blade.php). Real recursion happens here, at
// runtime — clone that one template's content, hand the clone its own
// {node, depth, parentNode} via Alpine.data('pbNodeScope', ...)
// (registered in resources/js/app.js, before Alpine.start()), and
// activate Alpine reactivity on it with Alpine.initTree(). This is the
// standard Alpine.js community pattern for recursive-tree UI — Alpine,
// unlike Vue, has no native self-referencing-component primitive, so
// clone+initTree is the accepted way to do this, not a workaround.
window._pbPendingNodeData = window._pbPendingNodeData || {};
window._pbMountSeq = window._pbMountSeq || 0;
window.pbMountNode = function (mountEl, node, depth, parentNode) {
    if (!mountEl || !node) return;
    const tpl = document.getElementById('pb-node-tpl');
    if (!tpl) { console.error('[pbMountNode] #pb-node-tpl not found'); return; }
    const clone = document.importNode(tpl.content, true);
    const rootEl = clone.firstElementChild;
    if (!rootEl) { console.error('[pbMountNode] shared template has no root element'); return; }

    const key = 'k' + (++window._pbMountSeq);
    window._pbPendingNodeData[key] = { node, depth, parentNode };
    rootEl.setAttribute('x-data', "pbNodeScope('" + key + "')");

    mountEl.appendChild(clone);
    // Recursively mounts this node's own children (via the shared
    // template's own x-init="window.pbMountNode(...)" mount-points)
    // synchronously, as part of walking rootEl's directive tree — by
    // the time this call returns, the ENTIRE subtree is mounted.
    window.Alpine.initTree(rootEl);
};

// ── FONT AWESOME ICON PICKER — icon library ───────────────────
// لیست آیکون‌های Font Awesome 6 Free برای Icon Picker
const FA_ICONS = [
    // ── Basic / UI ──────────────────────────────────────────────
    {cls:'fa-solid fa-star',          name:'star',            cat:'basic'},
    {cls:'fa-regular fa-star',        name:'star',            cat:'basic'},
    {cls:'fa-solid fa-heart',         name:'heart',           cat:'basic'},
    {cls:'fa-regular fa-heart',       name:'heart',           cat:'basic'},
    {cls:'fa-solid fa-check',         name:'check',           cat:'basic'},
    {cls:'fa-solid fa-xmark',         name:'xmark',           cat:'basic'},
    {cls:'fa-solid fa-plus',          name:'plus',            cat:'basic'},
    {cls:'fa-solid fa-minus',         name:'minus',           cat:'basic'},
    {cls:'fa-solid fa-circle-check',  name:'circle-check',    cat:'basic'},
    {cls:'fa-solid fa-circle-xmark',  name:'circle-xmark',    cat:'basic'},
    {cls:'fa-solid fa-circle-info',   name:'circle-info',     cat:'basic'},
    {cls:'fa-solid fa-circle-plus',   name:'circle-plus',     cat:'basic'},
    {cls:'fa-solid fa-circle-minus',  name:'circle-minus',    cat:'basic'},
    {cls:'fa-solid fa-circle',        name:'circle',          cat:'basic'},
    {cls:'fa-regular fa-circle',      name:'circle',          cat:'basic'},
    {cls:'fa-solid fa-square',        name:'square',          cat:'basic'},
    {cls:'fa-regular fa-square',      name:'square',          cat:'basic'},
    {cls:'fa-solid fa-square-check',  name:'square-check',    cat:'basic'},
    {cls:'fa-solid fa-ban',           name:'ban',             cat:'basic'},
    {cls:'fa-solid fa-bolt',          name:'bolt',            cat:'basic'},
    {cls:'fa-solid fa-fire',          name:'fire',            cat:'basic'},
    {cls:'fa-solid fa-gem',           name:'gem',             cat:'basic'},
    {cls:'fa-solid fa-crown',         name:'crown',           cat:'basic'},
    {cls:'fa-solid fa-flag',          name:'flag',            cat:'basic'},
    {cls:'fa-solid fa-bookmark',      name:'bookmark',        cat:'basic'},
    {cls:'fa-regular fa-bookmark',    name:'bookmark',        cat:'basic'},
    {cls:'fa-solid fa-tag',           name:'tag',             cat:'basic'},
    {cls:'fa-solid fa-tags',          name:'tags',            cat:'basic'},
    {cls:'fa-solid fa-bell',          name:'bell',            cat:'basic'},
    {cls:'fa-regular fa-bell',        name:'bell',            cat:'basic'},
    {cls:'fa-solid fa-thumbs-up',     name:'thumbs-up',       cat:'basic'},
    {cls:'fa-solid fa-thumbs-down',   name:'thumbs-down',     cat:'basic'},
    {cls:'fa-solid fa-hand-pointer',  name:'hand-pointer',    cat:'basic'},
    {cls:'fa-solid fa-eye',           name:'eye',             cat:'basic'},
    {cls:'fa-regular fa-eye',         name:'eye',             cat:'basic'},
    {cls:'fa-solid fa-eye-slash',     name:'eye-slash',       cat:'basic'},
    {cls:'fa-solid fa-lock',          name:'lock',            cat:'basic'},
    {cls:'fa-solid fa-lock-open',     name:'lock-open',       cat:'basic'},
    {cls:'fa-solid fa-key',           name:'key',             cat:'basic'},
    {cls:'fa-solid fa-shield',        name:'shield',          cat:'basic'},
    {cls:'fa-solid fa-shield-halved', name:'shield-halved',   cat:'basic'},
    {cls:'fa-solid fa-magnifying-glass',name:'search',        cat:'basic'},
    {cls:'fa-solid fa-filter',        name:'filter',          cat:'basic'},
    {cls:'fa-solid fa-sliders',       name:'sliders',         cat:'basic'},
    {cls:'fa-solid fa-gear',          name:'gear',            cat:'basic'},
    {cls:'fa-solid fa-gears',         name:'gears',           cat:'basic'},
    {cls:'fa-solid fa-wrench',        name:'wrench',          cat:'basic'},
    {cls:'fa-solid fa-screwdriver',   name:'screwdriver',     cat:'basic'},
    {cls:'fa-solid fa-hammer',        name:'hammer',          cat:'basic'},
    {cls:'fa-solid fa-trash',         name:'trash',           cat:'basic'},
    {cls:'fa-regular fa-trash-can',   name:'trash-can',       cat:'basic'},
    {cls:'fa-solid fa-pen',           name:'pen',             cat:'basic'},
    {cls:'fa-solid fa-pen-to-square', name:'pen-to-square',   cat:'basic'},
    {cls:'fa-solid fa-pencil',        name:'pencil',          cat:'basic'},
    {cls:'fa-solid fa-copy',          name:'copy',            cat:'basic'},
    {cls:'fa-solid fa-paste',         name:'paste',           cat:'basic'},
    {cls:'fa-solid fa-cut',           name:'scissors',        cat:'basic'},
    {cls:'fa-solid fa-share',         name:'share',           cat:'basic'},
    {cls:'fa-solid fa-upload',        name:'upload',          cat:'basic'},
    {cls:'fa-solid fa-download',      name:'download',        cat:'basic'},
    {cls:'fa-solid fa-link',          name:'link',            cat:'basic'},
    {cls:'fa-solid fa-ellipsis',      name:'ellipsis',        cat:'basic'},
    {cls:'fa-solid fa-ellipsis-vertical',name:'ellipsis-vertical',cat:'basic'},
    // ── Arrows / Navigation ────────────────────────────────────
    {cls:'fa-solid fa-arrow-right',   name:'arrow-right',     cat:'arrows'},
    {cls:'fa-solid fa-arrow-left',    name:'arrow-left',      cat:'arrows'},
    {cls:'fa-solid fa-arrow-up',      name:'arrow-up',        cat:'arrows'},
    {cls:'fa-solid fa-arrow-down',    name:'arrow-down',      cat:'arrows'},
    {cls:'fa-solid fa-arrows-left-right',name:'arrows-left-right',cat:'arrows'},
    {cls:'fa-solid fa-arrows-up-down',name:'arrows-up-down',  cat:'arrows'},
    {cls:'fa-solid fa-chevron-right', name:'chevron-right',   cat:'arrows'},
    {cls:'fa-solid fa-chevron-left',  name:'chevron-left',    cat:'arrows'},
    {cls:'fa-solid fa-chevron-up',    name:'chevron-up',      cat:'arrows'},
    {cls:'fa-solid fa-chevron-down',  name:'chevron-down',    cat:'arrows'},
    {cls:'fa-solid fa-angle-right',   name:'angle-right',     cat:'arrows'},
    {cls:'fa-solid fa-angle-left',    name:'angle-left',      cat:'arrows'},
    {cls:'fa-solid fa-angle-up',      name:'angle-up',        cat:'arrows'},
    {cls:'fa-solid fa-angle-down',    name:'angle-down',      cat:'arrows'},
    {cls:'fa-solid fa-angles-right',  name:'angles-right',    cat:'arrows'},
    {cls:'fa-solid fa-angles-left',   name:'angles-left',     cat:'arrows'},
    {cls:'fa-solid fa-rotate-right',  name:'rotate-right',    cat:'arrows'},
    {cls:'fa-solid fa-rotate-left',   name:'rotate-left',     cat:'arrows'},
    {cls:'fa-solid fa-turn-up',       name:'turn-up',         cat:'arrows'},
    {cls:'fa-solid fa-turn-down',     name:'turn-down',       cat:'arrows'},
    {cls:'fa-solid fa-reply',         name:'reply',           cat:'arrows'},
    {cls:'fa-solid fa-forward',       name:'forward',         cat:'arrows'},
    {cls:'fa-solid fa-backward',      name:'backward',        cat:'arrows'},
    {cls:'fa-solid fa-up-right-from-square',name:'external-link',cat:'arrows'},
    {cls:'fa-solid fa-house',         name:'house',           cat:'arrows'},
    {cls:'fa-solid fa-map',           name:'map',             cat:'arrows'},
    {cls:'fa-solid fa-location-dot',  name:'location-dot',    cat:'arrows'},
    {cls:'fa-solid fa-compass',       name:'compass',         cat:'arrows'},
    {cls:'fa-solid fa-route',         name:'route',           cat:'arrows'},
    // ── Communication ─────────────────────────────────────────
    {cls:'fa-solid fa-envelope',      name:'envelope',        cat:'comm'},
    {cls:'fa-regular fa-envelope',    name:'envelope',        cat:'comm'},
    {cls:'fa-solid fa-envelope-open', name:'envelope-open',   cat:'comm'},
    {cls:'fa-solid fa-phone',         name:'phone',           cat:'comm'},
    {cls:'fa-solid fa-phone-flip',    name:'phone-flip',      cat:'comm'},
    {cls:'fa-solid fa-mobile',        name:'mobile',          cat:'comm'},
    {cls:'fa-solid fa-mobile-screen', name:'mobile-screen',   cat:'comm'},
    {cls:'fa-solid fa-message',       name:'message',         cat:'comm'},
    {cls:'fa-regular fa-message',     name:'message',         cat:'comm'},
    {cls:'fa-solid fa-comments',      name:'comments',        cat:'comm'},
    {cls:'fa-regular fa-comments',    name:'comments',        cat:'comm'},
    {cls:'fa-solid fa-comment',       name:'comment',         cat:'comm'},
    {cls:'fa-solid fa-paper-plane',   name:'paper-plane',     cat:'comm'},
    {cls:'fa-regular fa-paper-plane', name:'paper-plane',     cat:'comm'},
    {cls:'fa-solid fa-at',            name:'at',              cat:'comm'},
    {cls:'fa-solid fa-hashtag',       name:'hashtag',         cat:'comm'},
    {cls:'fa-solid fa-share-nodes',   name:'share-nodes',     cat:'comm'},
    {cls:'fa-solid fa-rss',           name:'rss',             cat:'comm'},
    {cls:'fa-solid fa-satellite-dish',name:'satellite-dish',  cat:'comm'},
    // ── Media ─────────────────────────────────────────────────
    {cls:'fa-solid fa-play',          name:'play',            cat:'media'},
    {cls:'fa-solid fa-pause',         name:'pause',           cat:'media'},
    {cls:'fa-solid fa-stop',          name:'stop',            cat:'media'},
    {cls:'fa-solid fa-forward-step',  name:'forward-step',    cat:'media'},
    {cls:'fa-solid fa-backward-step', name:'backward-step',   cat:'media'},
    {cls:'fa-solid fa-volume-high',   name:'volume-high',     cat:'media'},
    {cls:'fa-solid fa-volume-low',    name:'volume-low',      cat:'media'},
    {cls:'fa-solid fa-volume-xmark',  name:'volume-xmark',    cat:'media'},
    {cls:'fa-solid fa-music',         name:'music',           cat:'media'},
    {cls:'fa-solid fa-headphones',    name:'headphones',      cat:'media'},
    {cls:'fa-solid fa-microphone',    name:'microphone',      cat:'media'},
    {cls:'fa-solid fa-video',         name:'video',           cat:'media'},
    {cls:'fa-solid fa-camera',        name:'camera',          cat:'media'},
    {cls:'fa-regular fa-image',       name:'image',           cat:'media'},
    {cls:'fa-solid fa-images',        name:'images',          cat:'media'},
    {cls:'fa-solid fa-film',          name:'film',            cat:'media'},
    {cls:'fa-solid fa-photo-film',    name:'photo-film',      cat:'media'},
    {cls:'fa-solid fa-podcast',       name:'podcast',         cat:'media'},
    {cls:'fa-solid fa-radio',         name:'radio',           cat:'media'},
    {cls:'fa-solid fa-tv',            name:'tv',              cat:'media'},
    // ── Commerce / Business ─────────────────────────────────────
    {cls:'fa-solid fa-cart-shopping', name:'cart-shopping',   cat:'commerce'},
    {cls:'fa-solid fa-cart-plus',     name:'cart-plus',       cat:'commerce'},
    {cls:'fa-solid fa-bag-shopping',  name:'bag-shopping',    cat:'commerce'},
    {cls:'fa-solid fa-store',         name:'store',           cat:'commerce'},
    {cls:'fa-solid fa-shop',          name:'shop',            cat:'commerce'},
    {cls:'fa-solid fa-credit-card',   name:'credit-card',     cat:'commerce'},
    {cls:'fa-solid fa-money-bill',    name:'money-bill',      cat:'commerce'},
    {cls:'fa-solid fa-dollar-sign',   name:'dollar-sign',     cat:'commerce'},
    {cls:'fa-solid fa-percent',       name:'percent',         cat:'commerce'},
    {cls:'fa-solid fa-receipt',       name:'receipt',         cat:'commerce'},
    {cls:'fa-solid fa-ticket',        name:'ticket',          cat:'commerce'},
    {cls:'fa-solid fa-gift',          name:'gift',            cat:'commerce'},
    {cls:'fa-solid fa-box',           name:'box',             cat:'commerce'},
    {cls:'fa-solid fa-boxes-stacked', name:'boxes',           cat:'commerce'},
    {cls:'fa-solid fa-truck',         name:'truck',           cat:'commerce'},
    {cls:'fa-solid fa-truck-fast',    name:'truck-fast',      cat:'commerce'},
    {cls:'fa-solid fa-warehouse',     name:'warehouse',       cat:'commerce'},
    {cls:'fa-solid fa-chart-line',    name:'chart-line',      cat:'commerce'},
    {cls:'fa-solid fa-chart-bar',     name:'chart-bar',       cat:'commerce'},
    {cls:'fa-solid fa-chart-pie',     name:'chart-pie',       cat:'commerce'},
    {cls:'fa-solid fa-trophy',        name:'trophy',          cat:'commerce'},
    {cls:'fa-solid fa-award',         name:'award',           cat:'commerce'},
    {cls:'fa-solid fa-medal',         name:'medal',           cat:'commerce'},
    {cls:'fa-solid fa-handshake',     name:'handshake',       cat:'commerce'},
    {cls:'fa-solid fa-briefcase',     name:'briefcase',       cat:'commerce'},
    {cls:'fa-solid fa-building',      name:'building',        cat:'commerce'},
    {cls:'fa-solid fa-industry',      name:'industry',        cat:'commerce'},
    // ── People ────────────────────────────────────────────────
    {cls:'fa-solid fa-user',          name:'user',            cat:'people'},
    {cls:'fa-regular fa-user',        name:'user',            cat:'people'},
    {cls:'fa-solid fa-users',         name:'users',           cat:'people'},
    {cls:'fa-solid fa-user-plus',     name:'user-plus',       cat:'people'},
    {cls:'fa-solid fa-user-check',    name:'user-check',      cat:'people'},
    {cls:'fa-solid fa-user-tie',      name:'user-tie',        cat:'people'},
    {cls:'fa-solid fa-user-circle',   name:'user-circle',     cat:'people'},
    {cls:'fa-solid fa-person',        name:'person',          cat:'people'},
    {cls:'fa-solid fa-child',         name:'child',           cat:'people'},
    {cls:'fa-solid fa-baby',          name:'baby',            cat:'people'},
    {cls:'fa-solid fa-address-card',  name:'address-card',    cat:'people'},
    {cls:'fa-solid fa-id-card',       name:'id-card',         cat:'people'},
    {cls:'fa-solid fa-id-badge',      name:'id-badge',        cat:'people'},
    {cls:'fa-solid fa-graduation-cap',name:'graduation-cap',  cat:'people'},
    {cls:'fa-solid fa-stethoscope',   name:'stethoscope',     cat:'people'},
    // ── Files / Documents ─────────────────────────────────────
    {cls:'fa-solid fa-file',          name:'file',            cat:'files'},
    {cls:'fa-regular fa-file',        name:'file',            cat:'files'},
    {cls:'fa-solid fa-file-lines',    name:'file-lines',      cat:'files'},
    {cls:'fa-solid fa-file-pdf',      name:'file-pdf',        cat:'files'},
    {cls:'fa-solid fa-file-image',    name:'file-image',      cat:'files'},
    {cls:'fa-solid fa-file-video',    name:'file-video',      cat:'files'},
    {cls:'fa-solid fa-file-audio',    name:'file-audio',      cat:'files'},
    {cls:'fa-solid fa-file-code',     name:'file-code',       cat:'files'},
    {cls:'fa-solid fa-file-zipper',   name:'file-zipper',     cat:'files'},
    {cls:'fa-solid fa-folder',        name:'folder',          cat:'files'},
    {cls:'fa-regular fa-folder',      name:'folder',          cat:'files'},
    {cls:'fa-solid fa-folder-open',   name:'folder-open',     cat:'files'},
    {cls:'fa-solid fa-paperclip',     name:'paperclip',       cat:'files'},
    {cls:'fa-solid fa-newspaper',     name:'newspaper',       cat:'files'},
    {cls:'fa-solid fa-book',          name:'book',            cat:'files'},
    {cls:'fa-solid fa-book-open',     name:'book-open',       cat:'files'},
    {cls:'fa-solid fa-bookmark',      name:'bookmark',        cat:'files'},
    {cls:'fa-solid fa-clipboard',     name:'clipboard',       cat:'files'},
    {cls:'fa-regular fa-clipboard',   name:'clipboard',       cat:'files'},
    {cls:'fa-solid fa-list',          name:'list',            cat:'files'},
    {cls:'fa-solid fa-list-ul',       name:'list-ul',         cat:'files'},
    {cls:'fa-solid fa-list-check',    name:'list-check',      cat:'files'},
    {cls:'fa-solid fa-table',         name:'table',           cat:'files'},
    // ── Technology ────────────────────────────────────────────
    {cls:'fa-solid fa-laptop',        name:'laptop',          cat:'tech'},
    {cls:'fa-solid fa-desktop',       name:'desktop',         cat:'tech'},
    {cls:'fa-solid fa-tablet',        name:'tablet',          cat:'tech'},
    {cls:'fa-solid fa-keyboard',      name:'keyboard',        cat:'tech'},
    {cls:'fa-solid fa-mouse',         name:'mouse',           cat:'tech'},
    {cls:'fa-solid fa-print',         name:'print',           cat:'tech'},
    {cls:'fa-solid fa-database',      name:'database',        cat:'tech'},
    {cls:'fa-solid fa-server',        name:'server',          cat:'tech'},
    {cls:'fa-solid fa-code',          name:'code',            cat:'tech'},
    {cls:'fa-solid fa-terminal',      name:'terminal',        cat:'tech'},
    {cls:'fa-solid fa-bug',           name:'bug',             cat:'tech'},
    {cls:'fa-solid fa-wifi',          name:'wifi',            cat:'tech'},
    {cls:'fa-solid fa-bluetooth',     name:'bluetooth',       cat:'tech'},
    {cls:'fa-solid fa-battery-full',  name:'battery-full',    cat:'tech'},
    {cls:'fa-solid fa-plug',          name:'plug',            cat:'tech'},
    {cls:'fa-solid fa-power-off',     name:'power-off',       cat:'tech'},
    {cls:'fa-solid fa-cloud',         name:'cloud',           cat:'tech'},
    {cls:'fa-solid fa-cloud-arrow-up',name:'cloud-upload',    cat:'tech'},
    {cls:'fa-solid fa-cloud-arrow-down',name:'cloud-download',cat:'tech'},
    {cls:'fa-solid fa-robot',         name:'robot',           cat:'tech'},
    {cls:'fa-solid fa-microchip',     name:'microchip',       cat:'tech'},
    {cls:'fa-solid fa-satellite',     name:'satellite',       cat:'tech'},
    // ── Nature / Travel ──────────────────────────────────────
    {cls:'fa-solid fa-sun',           name:'sun',             cat:'nature'},
    {cls:'fa-regular fa-sun',         name:'sun',             cat:'nature'},
    {cls:'fa-solid fa-moon',          name:'moon',            cat:'nature'},
    {cls:'fa-solid fa-snowflake',     name:'snowflake',       cat:'nature'},
    {cls:'fa-solid fa-cloud-sun',     name:'cloud-sun',       cat:'nature'},
    {cls:'fa-solid fa-cloud-rain',    name:'cloud-rain',      cat:'nature'},
    {cls:'fa-solid fa-wind',          name:'wind',            cat:'nature'},
    {cls:'fa-solid fa-tree',          name:'tree',            cat:'nature'},
    {cls:'fa-solid fa-leaf',          name:'leaf',            cat:'nature'},
    {cls:'fa-solid fa-seedling',      name:'seedling',        cat:'nature'},
    {cls:'fa-solid fa-spa',           name:'spa',             cat:'nature'},
    {cls:'fa-solid fa-earth-asia',    name:'earth-asia',      cat:'nature'},
    {cls:'fa-solid fa-earth-americas',name:'earth-americas',  cat:'nature'},
    {cls:'fa-solid fa-car',           name:'car',             cat:'nature'},
    {cls:'fa-solid fa-plane',         name:'plane',           cat:'nature'},
    {cls:'fa-solid fa-bicycle',       name:'bicycle',         cat:'nature'},
    {cls:'fa-solid fa-ship',          name:'ship',            cat:'nature'},
    {cls:'fa-solid fa-train',         name:'train',           cat:'nature'},
    // ── Health / Food ─────────────────────────────────────────
    {cls:'fa-solid fa-heart-pulse',   name:'heart-pulse',     cat:'health'},
    {cls:'fa-solid fa-pills',         name:'pills',           cat:'health'},
    {cls:'fa-solid fa-syringe',       name:'syringe',         cat:'health'},
    {cls:'fa-solid fa-hospital',      name:'hospital',        cat:'health'},
    {cls:'fa-solid fa-kit-medical',   name:'kit-medical',     cat:'health'},
    {cls:'fa-solid fa-dumbbell',      name:'dumbbell',        cat:'health'},
    {cls:'fa-solid fa-utensils',      name:'utensils',        cat:'health'},
    {cls:'fa-solid fa-mug-hot',       name:'mug-hot',         cat:'health'},
    {cls:'fa-solid fa-pizza-slice',   name:'pizza-slice',     cat:'health'},
    {cls:'fa-solid fa-burger',        name:'burger',          cat:'health'},
    {cls:'fa-solid fa-apple-whole',   name:'apple',           cat:'health'},
    {cls:'fa-solid fa-glass-water',   name:'glass-water',     cat:'health'},
    // ── Brands ────────────────────────────────────────────────
    {cls:'fa-brands fa-instagram',    name:'instagram',       cat:'brands'},
    {cls:'fa-brands fa-facebook',     name:'facebook',        cat:'brands'},
    {cls:'fa-brands fa-facebook-f',   name:'facebook-f',      cat:'brands'},
    {cls:'fa-brands fa-x-twitter',    name:'x-twitter',       cat:'brands'},
    {cls:'fa-brands fa-twitter',      name:'twitter',         cat:'brands'},
    {cls:'fa-brands fa-telegram',     name:'telegram',        cat:'brands'},
    {cls:'fa-brands fa-whatsapp',     name:'whatsapp',        cat:'brands'},
    {cls:'fa-brands fa-youtube',      name:'youtube',         cat:'brands'},
    {cls:'fa-brands fa-linkedin',     name:'linkedin',        cat:'brands'},
    {cls:'fa-brands fa-linkedin-in',  name:'linkedin-in',     cat:'brands'},
    {cls:'fa-brands fa-github',       name:'github',          cat:'brands'},
    {cls:'fa-brands fa-gitlab',       name:'gitlab',          cat:'brands'},
    {cls:'fa-brands fa-tiktok',       name:'tiktok',          cat:'brands'},
    {cls:'fa-brands fa-pinterest',    name:'pinterest',       cat:'brands'},
    {cls:'fa-brands fa-snapchat',     name:'snapchat',        cat:'brands'},
    {cls:'fa-brands fa-discord',      name:'discord',         cat:'brands'},
    {cls:'fa-brands fa-slack',        name:'slack',           cat:'brands'},
    {cls:'fa-brands fa-wordpress',    name:'wordpress',       cat:'brands'},
    {cls:'fa-brands fa-google',       name:'google',          cat:'brands'},
    {cls:'fa-brands fa-google-play',  name:'google-play',     cat:'brands'},
    {cls:'fa-brands fa-apple',        name:'apple',           cat:'brands'},
    {cls:'fa-brands fa-android',      name:'android',         cat:'brands'},
    {cls:'fa-brands fa-windows',      name:'windows',         cat:'brands'},
    {cls:'fa-brands fa-paypal',       name:'paypal',          cat:'brands'},
    {cls:'fa-brands fa-stripe',       name:'stripe',          cat:'brands'},
    {cls:'fa-brands fa-cc-visa',      name:'cc-visa',         cat:'brands'},
    {cls:'fa-brands fa-cc-mastercard',name:'cc-mastercard',   cat:'brands'},
    {cls:'fa-brands fa-spotify',      name:'spotify',         cat:'brands'},
    {cls:'fa-brands fa-amazon',       name:'amazon',          cat:'brands'},
    {cls:'fa-brands fa-dropbox',      name:'dropbox',         cat:'brands'},
    {cls:'fa-brands fa-sketch',       name:'sketch',          cat:'brands'},
    {cls:'fa-brands fa-figma',        name:'figma',           cat:'brands'},
    {cls:'fa-brands fa-npm',          name:'npm',             cat:'brands'},
];

// ── SHAPE DIVIDER PATHS (Part B — file 03) ────────────────────
const SHAPE_DIVIDERS = {
    none: null,
    wave: 'M0,50 C150,100 350,0 500,50 C650,100 850,0 1000,50 L1000,100 L0,100 Z',
    curve: 'M0,100 C250,0 750,0 1000,100 Z',
    drops: 'M0,100 L0,60 Q25,30 50,60 Q75,30 100,60 Q125,30 150,60 Q175,30 200,60 Q225,30 250,60 Q275,30 300,60 Q325,30 350,60 Q375,30 400,60 Q425,30 450,60 Q475,30 500,60 Q525,30 550,60 Q575,30 600,60 Q625,30 650,60 Q675,30 700,60 Q725,30 750,60 Q775,30 800,60 Q825,30 850,60 Q875,30 900,60 Q925,30 950,60 Q975,30 1000,60 L1000,100 Z',
    triangles: 'M0,100 L50,0 L100,100 L150,0 L200,100 L250,0 L300,100 L350,0 L400,100 L450,0 L500,100 L550,0 L600,100 L650,0 L700,100 L750,0 L800,100 L850,0 L900,100 L950,0 L1000,100 Z',
    clouds: 'M0,100 L0,70 Q50,30 100,70 Q150,30 200,70 Q250,30 300,70 Q350,30 400,70 Q450,30 500,70 Q550,30 600,70 Q650,30 700,70 Q750,30 800,70 Q850,30 900,70 Q950,30 1000,70 L1000,100 Z',
    mountains: 'M0,100 L0,80 L100,20 L200,65 L300,10 L400,55 L500,25 L600,70 L700,15 L800,50 L900,30 L1000,60 L1000,100 Z',
    split: 'M0,0 L1000,100 L0,100 Z',
    tilt: 'M0,100 L1000,0 L1000,100 Z',
    arrow: 'M0,0 L500,100 L1000,0 Z',
    pyramids: 'M0,100 L125,0 L250,100 L375,0 L500,100 L625,0 L750,100 L875,0 L1000,100 Z',
    'waves-pattern': 'M0,70 C200,100 400,40 600,70 C800,100 900,50 1000,70 L1000,100 L0,100 Z',
    zigzag: 'M0,100 L0,50 L50,80 L100,50 L150,80 L200,50 L250,80 L300,50 L350,80 L400,50 L450,80 L500,50 L550,80 L600,50 L650,80 L700,50 L750,80 L800,50 L850,80 L900,50 L950,80 L1000,50 L1000,100 Z',
    arc: 'M0,0 Q500,80 1000,0 L1000,100 L0,100 Z',
    book: 'M0,50 Q250,100 500,50 Q750,0 1000,50 L1000,100 L0,100 Z',
    asymmetrical: 'M0,30 C300,90 600,10 1000,70 L1000,100 L0,100 Z',
    dome: 'M0,100 L0,80 L250,80 Q500,-40 750,80 L1000,80 L1000,100 Z'
};

const SHAPE_DIVIDER_NAMES = {
    none: 'هیچکدام',
    wave: 'موج',
    curve: 'منحنی',
    drops: 'قطره',
    triangles: 'مثلثی',
    clouds: 'ابری',
    mountains: 'کوهستانی',
    split: 'شکاف',
    tilt: 'کج',
    arrow: 'پیکان',
    pyramids: 'هرمی',
    'waves-pattern': 'موج‌الگو',
    zigzag: 'زیگزاگ',
    arc: 'کمانی',
    book: 'کتابی',
    asymmetrical: 'نامتقارن',
    dome: 'گنبدی'
};

// ── NAV MENU — گزینه‌های «انیمیشن» Pointer، وابسته به نوع Pointer ──
// (ادامه ۱۵۴ — طبق تحقیق مستقیم روی رفتار واقعی المنتور؛ هر پوینتر
// مجموعه‌ی گزینه‌ی انیمیشن مستقل خودش رو داره، نه یک لیست مشترک)
const POINTER_ANIMATION_OPTIONS = {
    underline: [
        { value: 'fade', label: 'محو شدن' }, { value: 'slide', label: 'لغزش' },
        { value: 'grow', label: 'رشد' }, { value: 'drop-in', label: 'افتادن به داخل' },
        { value: 'drop-out', label: 'افتادن به بیرون' }, { value: 'none', label: 'هیچ' },
    ],
    overline: [
        { value: 'fade', label: 'محو شدن' }, { value: 'slide', label: 'لغزش' },
        { value: 'grow', label: 'رشد' }, { value: 'drop-in', label: 'افتادن به داخل' },
        { value: 'drop-out', label: 'افتادن به بیرون' }, { value: 'none', label: 'هیچ' },
    ],
    'double-line': [
        { value: 'fade', label: 'محو شدن' }, { value: 'slide', label: 'لغزش' },
        { value: 'grow', label: 'رشد' }, { value: 'drop-in', label: 'افتادن به داخل' },
        { value: 'drop-out', label: 'افتادن به بیرون' }, { value: 'none', label: 'هیچ' },
    ],
    framed: [
        { value: 'fade', label: 'محو شدن' }, { value: 'grow', label: 'رشد' },
        { value: 'shrink', label: 'کوچک شدن' }, { value: 'draw', label: 'ترسیم' },
        { value: 'corners', label: 'گوشه‌ها' },
    ],
    background: [
        { value: 'fade', label: 'محو شدن' }, { value: 'grow', label: 'رشد' },
        { value: 'shrink', label: 'کوچک شدن' },
        { value: 'sweep-left', label: 'جاروب از چپ' }, { value: 'sweep-right', label: 'جاروب از راست' },
        { value: 'sweep-up', label: 'جاروب از پایین' }, { value: 'sweep-down', label: 'جاروب از بالا' },
        { value: 'shutter-left', label: 'کرکره از چپ' }, { value: 'shutter-right', label: 'کرکره از راست' },
        { value: 'shutter-up', label: 'کرکره از پایین' }, { value: 'shutter-down', label: 'کرکره از بالا' },
    ],
    text: [
        { value: 'grow', label: 'رشد' }, { value: 'shrink', label: 'کوچک شدن' },
        { value: 'sink', label: 'فرورفتن' }, { value: 'float', label: 'شناور شدن' },
        { value: 'skew', label: 'کج شدن' }, { value: 'rotate', label: 'چرخش' },
    ],
};

/**
 * تولید CSS انیمیشن Pointer — کاملاً data-driven، تا هم کانواس (این تابع)
 * هم رندرر PHP (نسخه‌ی مستقل و آینه‌ای در _render_functions.blade.php) از
 * یک «دستور واحد» پیروی کنن، بدون این‌که کد واقعاً بین دو زبان به اشتراک
 * گذاشته بشه. `base` = سلکتور خودِ لینک (بدون :hover)؛ `state` = سلکتور
 * فعال/هاور مشترک (از قبل ساخته‌شده).
 */
function buildPointerAnimationCss(base, state, pointer, animation, opts) {
    const { padX, pointerColor } = opts;
    // 🐛 رفع پیشگیرانه‌ی همون کلاس باگ مستندشده‌ی «ادامه ۱۴۹» (پروژه): وقتی
    // `state` خودش یک لیست چند-سلکتوره‌ست (مثل «A:hover,B.pb-nm-active»)،
    // چسبوندن ساده‌ی `::pseudo` به انتهای کل رشته فقط سلکتور آخر رو هدف
    // می‌گیره. اینجا `::pseudo` صریح به *هر* سلکتور جدا اضافه می‌شه.
    const withPseudo = (pseudoName) => state.split(',').map((s) => `${s.trim()}::${pseudoName}`).join(',');
    if (pointer === 'underline' || pointer === 'overline' || pointer === 'double-line') {
        const sides = pointer === 'double-line' ? ['bottom', 'top'] : (pointer === 'overline' ? ['top'] : ['bottom']);
        return sides.map((side) => {
            const pseudoName = side === 'bottom' ? 'after' : 'before';
            const restByAnim = {
                fade: 'opacity:0;transform:none',
                slide: 'opacity:1;transform:translateX(100%)',
                grow: 'opacity:1;transform:scaleX(0)',
                'drop-in': 'opacity:0;transform:translateY(-6px)',
                'drop-out': 'opacity:0;transform:translateY(6px)',
            };
            const hoverByAnim = {
                fade: 'opacity:1',
                slide: 'transform:translateX(0)',
                grow: 'transform:scaleX(1)',
                'drop-in': 'opacity:1;transform:translateY(0)',
                'drop-out': 'opacity:1;transform:translateY(0)',
            };
            const rest = restByAnim[animation] || restByAnim.grow;
            const hoverProp = hoverByAnim[animation] || hoverByAnim.grow;
            return `${base}{position:relative}${base}::${pseudoName}{content:'';position:absolute;${side}:2px;right:${padX};left:${padX};height:2px;background:${pointerColor};transition:transform .25s,opacity .25s;${rest}}${withPseudo(pseudoName)}{${hoverProp}}`;
        }).join('');
    }
    if (pointer === 'framed') {
        const byAnim = {
            fade: { rest: 'border:1px solid transparent;transition:border-color .25s', hover: `border-color:${pointerColor}` },
            grow: { rest: `border:1px solid ${pointerColor};transform:scale(.85);opacity:0;transition:transform .25s,opacity .25s`, hover: 'transform:scale(1);opacity:1' },
            shrink: { rest: `border:1px solid ${pointerColor};transform:scale(1.15);opacity:0;transition:transform .25s,opacity .25s`, hover: 'transform:scale(1);opacity:1' },
            draw: { rest: `border:1px solid ${pointerColor};clip-path:inset(0 100% 100% 0);transition:clip-path .3s`, hover: 'clip-path:inset(0 0 0 0)' },
            corners: { rest: `border:1px solid ${pointerColor};border-radius:50%;opacity:0;transition:border-radius .25s,opacity .25s`, hover: 'border-radius:4px;opacity:1' },
        };
        const a = byAnim[animation] || byAnim.fade;
        return `${base}{${a.rest}}${state}{${a.hover}}`; // state خودش selector معمولیه (no pseudo) — ایمن
    }
    if (pointer === 'background') {
        // یک لایه‌ی pseudo پشتِ متن (نه روی خودِ background-color لینک)
        // تا انیمیشن‌های scale/clip-path متن رو دفرمه نکنن.
        const dirClip = {
            left: ['inset(0 100% 0 0)', 'inset(0 0 0 0)'],
            right: ['inset(0 0 0 100%)', 'inset(0 0 0 0)'],
            up: ['inset(100% 0 0 0)', 'inset(0 0 0 0)'],
            down: ['inset(0 0 100% 0)', 'inset(0 0 0 0)'],
        };
        let rest = `background-color:${pointerColor};transition:background-color .25s`;
        let hover = '';
        if (animation === 'fade') {
            rest = 'background-color:transparent;transition:background-color .25s';
            hover = `background-color:${pointerColor}`;
        } else if (animation === 'grow' || animation === 'shrink') {
            const from = animation === 'grow' ? 'scale(0)' : 'scale(1.3)';
            rest = `background-color:${pointerColor};opacity:0;transform:${from};transition:transform .25s,opacity .25s`;
            hover = 'opacity:1;transform:scale(1)';
        } else if (animation.startsWith('sweep-') || animation.startsWith('shutter-')) {
            const dir = animation.split('-')[1];
            const [c0, c1] = dirClip[dir] || dirClip.left;
            rest = `background-color:${pointerColor};clip-path:${c0};transition:clip-path .3s`;
            hover = `clip-path:${c1}`;
        }
        return `${base}{position:relative;z-index:0}${base}::before{content:'';position:absolute;inset:0;z-index:-1;${rest}}${withPseudo('before')}{${hover}}`;
    }
    if (pointer === 'text') {
        const byAnim = {
            grow: 'transform:scale(1.08)',
            shrink: 'transform:scale(.92)',
            sink: 'transform:translateY(3px)',
            float: 'transform:translateY(-3px)',
            skew: 'transform:skewX(-8deg)',
            rotate: 'transform:rotate(-4deg)',
        };
        const t = byAnim[animation] || byAnim.grow;
        // ادامه ۱۶۱ — همون کلاس باگ !important که برای رنگ متن هاور رفع
        // شد (ادامه ۱۶۰): این تنها شاخه‌ی pointerCss هست که مستقیم روی
        // `color`ی می‌نویسه که خودِ <a> همیشه inline داره — بدون
        // !important هیچ‌وقت واقعی نمی‌شد اعمال بشه (پیشگیرانه رفع شد،
        // pointer فعلی این ویجت 'underline'ه نه 'text'، ولی هر ویجتی که
        // pointer='متن' انتخاب کنه همین باگ رو داشت).
        return `${base}{transition:transform .25s,color .25s}${state}{${t};color:${pointerColor}!important}`;
    }
    return '';
}

// ═══════════════════════════════════════════════════════════════════════
// ادامه ۱۸۶ — 🐛🔴 رفع باگ بحرانی و سراسری canvas-live-parity: کانواس
// (index.blade.php) هیچ‌وقت هیچ‌کدوم از توابع pbLoopCar* (که کل موتور
// چرخ‌وفلک حلقه + محصولات حرفه‌ای رو اداره می‌کنن — فلش، نقطه، خودکار،
// چرخش موس، هاور، پانوراما، محوشدگی، سرریز) رو نداشت. HTML سرور از طریق
// x-html تزریق می‌شد (canvas-live-parity ظاهری واقعی بود)، ولی چون خودِ
// این توابع اصلاً در scope کانواس تعریف نشده بودن، هیچ کلیک/هاور/چرخش
// موسی هیچ اثری نداشت — دقیقاً همون «صفحه ادیت با صفحه اصلی متفاوته»ی
// که کاربر گزارش داد. این بلوک، عیناً همون موتور render.blade.php رو
// (با هر ۳ رفع همین دور — vertical/overflow-dim/fade) این‌بار به‌عنوان
// window.pbLoopCar* پورت می‌کنه (چون HTML تزریق‌شده onclick="pbLoopCarNext(...)"
// خام داره که فقط در scope سراسری resolve می‌شه، نه scope ماژول Vite) —
// هم چرخ‌وفلک حلقه هم محصولات حرفه‌ای رایگان از همین یک پورت بهره‌مند
// می‌شن، چون هر دو دقیقاً همون یک موتور مشترک رو استفاده می‌کنن.
window.pbLoopCarSlideWidth = function (car) {
    var track = car.querySelector('.pb-loop-carousel-track');
    var slide = track ? track.querySelector('.pb-loop-carousel-slide') : null;
    if (!slide) return 0;
    var gap = parseFloat(car.dataset.gap) || 0;
    var rect = slide.getBoundingClientRect();
    return (car.dataset.vertical === '1' ? rect.height : rect.width) + gap;
};
window.pbLoopCarSyncVerticalHeight = function (car) {
    if (car.dataset.vertical !== '1') return;
    var viewport = car.querySelector('.pb-loop-carousel-viewport');
    var track = car.querySelector('.pb-loop-carousel-track');
    var slide = track ? track.querySelector('.pb-loop-carousel-slide') : null;
    if (!viewport || !slide) return;
    var gap = parseFloat(car.dataset.gap) || 0;
    var spv = parseInt(car.dataset.spv) || 1;
    var slideH = slide.getBoundingClientRect().height;
    if (slideH <= 0) return;
    viewport.style.height = (spv * slideH + (spv - 1) * gap) + 'px';
};
window.pbLoopCarUpdateDots = function (car, realIndex) {
    var sts = parseInt(car.dataset.sts) || 1;
    var dots = car.querySelectorAll('.pb-loop-carousel-dot');
    if (!dots.length) return;
    var activeDot = Math.round(realIndex / sts) % dots.length;
    if (activeDot < 0) activeDot += dots.length;
    dots.forEach(function (d, i) { d.classList.toggle('active', i === activeDot); });
};
window.pbLoopCarSyncSts = function (car) {
    var desktop = car.dataset.stsDesktop || car.dataset.sts;
    var stsT = car.dataset.stsTablet, stsM = car.dataset.stsMobile;
    var w = window.innerWidth;
    if (w <= 767 && stsM) car.dataset.sts = stsM;
    else if (w <= 1024 && stsT) car.dataset.sts = stsT;
    else car.dataset.sts = desktop;
};
window.pbLoopCarApplyPanorama = function (car, index) {
    if (car.dataset.panorama !== '1') return;
    var track = car.querySelector('.pb-loop-carousel-track');
    if (!track) return;
    var slides = track.querySelectorAll('.pb-loop-carousel-slide');
    slides.forEach(function (slide, i) {
        var offset = i - index;
        var abs = Math.abs(offset);
        if (abs > 3) { slide.style.opacity = '0'; slide.style.transform = ''; return; }
        var rotate = offset * -22;
        var tz = -abs * 60;
        var scale = 1 - abs * 0.12;
        slide.style.transformOrigin = offset < 0 ? 'right center' : 'left center';
        slide.style.transform = 'rotateY(' + rotate + 'deg) translateZ(' + tz + 'px) scale(' + scale + ')';
        slide.style.opacity = String(Math.max(0.35, 1 - abs * 0.25));
        slide.style.zIndex = String(100 - abs);
    });
};
window.pbLoopCarApplyOverflowDim = function (car, index) {
    if (car.dataset.showOverflow !== '1') return;
    var track = car.querySelector('.pb-loop-carousel-track');
    if (!track) return;
    var slides = track.querySelectorAll('.pb-loop-carousel-slide');
    var spv = parseInt(car.dataset.spv) || 1;
    slides.forEach(function (slide, i) {
        var inView = (i >= index && i < index + spv);
        slide.style.opacity = inView ? '1' : '0.35';
    });
};
window.pbLoopCarApplyFade = function (car) {
    if (car.dataset.fadeEffect !== '1') return;
    var track = car.querySelector('.pb-loop-carousel-track');
    if (!track) return;
    track.style.opacity = '0.35';
    setTimeout(function () { track.style.opacity = '1'; }, 260);
};
window.pbLoopCarSetPosition = function (car, index, animate) {
    var track = car.querySelector('.pb-loop-carousel-track');
    if (!track) return;
    window.pbLoopCarSyncSts(car);
    if (animate) window.pbLoopCarApplyFade(car);
    var vertical = car.dataset.vertical === '1';
    var w = window.pbLoopCarSlideWidth(car);
    if (!animate) track.classList.add('pb-no-transition');
    track.style.transform = vertical
        ? ('translateY(' + (-index * w) + 'px)')
        : ('translateX(' + (-index * w) + 'px)');
    car.dataset.current = index;
    if (!animate) {
        void track.offsetWidth;
        track.classList.remove('pb-no-transition');
    }
    var clones = parseInt(car.dataset.leadingClones) || 0;
    var realCount = parseInt(car.dataset.realCount) || 1;
    var realIndex = ((index - clones) % realCount + realCount) % realCount;
    window.pbLoopCarUpdateDots(car, realIndex);
    window.pbLoopCarApplyPanorama(car, index);
    window.pbLoopCarApplyOverflowDim(car, index);
    // ادامه ۱۸۹ — آینه‌ی دقیق همون خط در render.blade.php، برای کلاس
    // «اسلاید وسط» تب استایل محصولات حرفه‌ای؛ کانواس هم باید همین رفتار
    // رو زنده نشون بده (canvas-live-parity).
    track.querySelectorAll('.pb-loop-carousel-slide').forEach(function (s, i) {
        s.classList.toggle('pb-pp-slide-center', i === index);
    });
};
window.pbLoopCarStep = function (car, dir) {
    var sts = parseInt(car.dataset.sts) || 1;
    var current = parseInt(car.dataset.current) || 0;
    var target = current + dir * sts;
    if (car.dataset.infinite !== '1') {
        var realCount = parseInt(car.dataset.realCount) || 0;
        var spv = parseInt(car.dataset.spv) || 1;
        var maxIndex = Math.max(0, realCount - spv);
        target = Math.max(0, Math.min(maxIndex, target));
    }
    window.pbLoopCarSetPosition(car, target, true);
};
window.pbLoopCarNext = function (uid) {
    var car = document.getElementById(uid);
    if (car) window.pbLoopCarStep(car, 1);
};
window.pbLoopCarPrev = function (uid) {
    var car = document.getElementById(uid);
    if (car) window.pbLoopCarStep(car, -1);
};
window.pbLoopCarGoDot = function (uid, dotIdx) {
    var car = document.getElementById(uid);
    if (!car) return;
    var sts = parseInt(car.dataset.sts) || 1;
    var clones = parseInt(car.dataset.leadingClones) || 0;
    window.pbLoopCarSetPosition(car, clones + dotIdx * sts, true);
};
window.pbLoopCarAutoTick = function (uid) {
    var car = document.getElementById(uid);
    if (!car) return;
    if (car.dataset.infinite === '1') { window.pbLoopCarNext(uid); return; }
    var realCount = parseInt(car.dataset.realCount) || 0;
    var spv = parseInt(car.dataset.spv) || 1;
    var current = parseInt(car.dataset.current) || 0;
    var maxIndex = Math.max(0, realCount - spv);
    if (current >= maxIndex) { window.pbLoopCarSetPosition(car, 0, true); }
    else { window.pbLoopCarNext(uid); }
};
// ادامه ۱۸۸ — «افکت پارالاکس» (mirror دقیق از render.blade.php؛ فرمول‌ها
// و منطق باید عیناً یکی باشن، فقط منبع رویداد scroll فرق می‌کنه — سایت
// واقعی window اسکرول می‌شه، کانواس #pb-canvas-wrap).
window.pbLoopCarUpdateParallaxTransform = function (car) {
    var parts = [];
    if (car._pbParallaxScroll) parts.push(car._pbParallaxScroll);
    if (car._pbParallaxMouse) parts.push(car._pbParallaxMouse);
    car.style.transform = parts.join(' ');
};
window.pbLoopCarApplyScrollParallax = function () {
    document.querySelectorAll('.pb-loop-carousel[data-parallax]').forEach(function (car) {
        var mode = car.dataset.parallax;
        var isVertical = mode.indexOf('vertical') === 0;
        var isHorizontal = mode.indexOf('horizontal') === 0;
        if (!isVertical && !isHorizontal) return;
        var rect = car.getBoundingClientRect();
        var vh = window.innerHeight || document.documentElement.clientHeight;
        var progress = 1 - (rect.top + rect.height) / (vh + rect.height);
        var clamped = Math.max(0, Math.min(1, progress));
        var offset = (clamped - 0.5) * 200;
        car._pbParallaxScroll = isHorizontal
            ? ('translateX(' + offset.toFixed(2) + 'px)')
            : ('translateY(' + offset.toFixed(2) + 'px)');
        window.pbLoopCarUpdateParallaxTransform(car);
    });
};
window.pbLoopCarBindMouseParallax = function (car) {
    var mode = car.dataset.parallax || '';
    if (mode.indexOf('mouse') === -1) return;
    car.addEventListener('mousemove', function (e) {
        var rect = car.getBoundingClientRect();
        var x = (e.clientX - (rect.left + rect.width / 2)) / (rect.width / 2);
        var y = (e.clientY - (rect.top + rect.height / 2)) / (rect.height / 2);
        car._pbParallaxMouse = 'perspective(1000px) rotateX(' + (-y * 4).toFixed(2) + 'deg) rotateY(' + (x * 4).toFixed(2) + 'deg)';
        window.pbLoopCarUpdateParallaxTransform(car);
    });
    car.addEventListener('mouseleave', function () {
        car._pbParallaxMouse = '';
        window.pbLoopCarUpdateParallaxTransform(car);
    });
};
// یک‌بار (وقتی #pb-canvas-wrap واقعاً توی DOM هست) روی scroll خودِ
// ناحیه‌ی کانواس bind می‌شه — نه window، چون توی ویرایشگر این ناحیه‌ست
// که اسکرول می‌شه نه کل صفحه.
window._pbCanvasParallaxScrollBound = false;
window.pbBindCanvasParallaxScroll = function () {
    if (window._pbCanvasParallaxScrollBound) return;
    var wrap = document.getElementById('pb-canvas-wrap');
    if (!wrap) return;
    wrap.addEventListener('scroll', window.pbLoopCarApplyScrollParallax, { passive: true });
    window._pbCanvasParallaxScrollBound = true;
};
// (re)init هر .pb-loop-carousel ای که هنوز data-pb-canvas-live نداره —
// چون هر بار fetchLoopGridPreview()/fetchProductsPreview() یک HTML
// کاملاً تازه رو با x-html تزریق می‌کنه (نه patch، جایگزینی کامل DOM)،
// این تابع بعد از هر رفرش صدا زده می‌شه؛ فلگ data-pb-canvas-live تضمین
// می‌کنه کاروسل‌های دیگه‌ای که تغییر نکردن (و همون DOM node رو دارن)
// دوباره init نشن (تایمر autoplay‌شون ریست/دو-برابر نشه).
window.pbInitLoopCarousels = function (scope) {
    var root = scope || document;
    var cars = root.querySelectorAll('.pb-loop-carousel:not([data-pb-canvas-live="1"])');
    cars.forEach(function (car) {
        car.dataset.pbCanvasLive = '1';
        if (car.dataset.panorama === '1') {
            var vp = car.querySelector('.pb-loop-carousel-viewport');
            var tr = car.querySelector('.pb-loop-carousel-track');
            if (vp) vp.style.perspective = '1200px';
            if (tr) tr.style.transformStyle = 'preserve-3d';
        }
        window.pbLoopCarSyncVerticalHeight(car);
        window.pbLoopCarSetPosition(car, parseInt(car.dataset.current) || 0, false);
        if (car.dataset.autoplay === '1') {
            // ⚠️ باگ واقعی پیدا و رفع شد (گزارش کاربر: «سرعت حرکتشون
            // کاملاً به‌هم ریخته»): چون هر تغییر تنظیمات یک HTML کاملاً
            // تازه با x-html جایگزین می‌کنه (نه patch)، DOM قدیمی حذف
            // می‌شه ولی خودِ setInterval قبلی (که روی car._pbAutoTimer
            // نگه‌داری می‌شد — یعنی روی همون نودِ حذف‌شده) هیچ‌وقت
            // clearInterval نمی‌شد؛ چون timer با DOM node یکی نیست
            // (مرورگر مستقل نگهش می‌داره)، هر تایمر یتیم هنوز
            // pbLoopCarAutoTick(car.id) رو صدا می‌زد — و چون id همیشه
            // ثابته، getElementById همیشه به نودِ زنده‌ی فعلی می‌رسید. با
            // هر تغییر تنظیمات، یک تایمر یتیمِ دیگه اضافه می‌شد؛ تأیید
            // شد با تست مستقیم: بعد از ۴ بار re-init، سرعت واقعی حرکت
            // دقیقاً ۴ برابر شده بود. رفع: یک رجیستری سراسری و پایدار
            // (window._pbCarTimers، keyed by car.id — نه روی خودِ نودِ
            // DOM که هر بار عوض می‌شه) قبل از ساخت هر تایمر جدید، تایمر
            // قبلیِ همون id رو صریح clear می‌کنه.
            window._pbCarTimers = window._pbCarTimers || {};
            var carId = car.id;
            var speed = parseInt(car.dataset.autoplaySpeed) || 4000;
            var tick = function () { window.pbLoopCarAutoTick(carId); };
            if (window._pbCarTimers[carId]) clearInterval(window._pbCarTimers[carId]);
            window._pbCarTimers[carId] = setInterval(tick, speed);
            if (car.dataset.pauseHover === '1') {
                car.addEventListener('mouseenter', function () { clearInterval(window._pbCarTimers[carId]); });
                car.addEventListener('mouseleave', function () { window._pbCarTimers[carId] = setInterval(tick, speed); });
            }
        }
        if (car.dataset.arrowsHover === '1' || car.dataset.dotsHover === '1') {
            var hideTimer = null;
            car.addEventListener('mouseenter', function () {
                if (hideTimer) { clearTimeout(hideTimer); hideTimer = null; }
                car.classList.add('pb-hover-active');
            });
            car.addEventListener('mouseleave', function () {
                hideTimer = setTimeout(function () { car.classList.remove('pb-hover-active'); }, 300);
            });
        }
        if (car.dataset.mouseWheel === '1') {
            var wheelLock = false;
            car.addEventListener('wheel', function (e) {
                e.preventDefault();
                if (wheelLock) return;
                wheelLock = true;
                window.pbLoopCarStep(car, e.deltaY > 0 ? 1 : -1);
                setTimeout(function () { wheelLock = false; }, 700);
            }, { passive: false });
        }
        var track = car.querySelector('.pb-loop-carousel-track');
        if (track) {
            track.addEventListener('transitionend', function (e) {
                if (e.target !== track) return;
                if (car.dataset.infinite !== '1') return;
                var realCount = parseInt(car.dataset.realCount) || 0;
                var clones = parseInt(car.dataset.leadingClones) || 0;
                var current = parseInt(car.dataset.current) || 0;
                if (current >= clones + realCount) {
                    window.pbLoopCarSetPosition(car, current - realCount, false);
                } else if (current < clones) {
                    window.pbLoopCarSetPosition(car, current + realCount, false);
                }
            });
        }
        window.pbLoopCarBindMouseParallax(car);
    });
    window.pbBindCanvasParallaxScroll();
    window.pbLoopCarApplyScrollParallax();
};
// resync سبک (بدون re-init کامل) برای هر کاروسلِ از‌قبل-زنده — فقط
// موقع resize واقعی صفحه‌ی ویرایشگر لازمه.
window.pbResyncLoopCarousels = function () {
    document.querySelectorAll('.pb-loop-carousel[data-pb-canvas-live="1"]').forEach(function (car) {
        window.pbLoopCarSyncVerticalHeight(car);
        window.pbLoopCarSetPosition(car, parseInt(car.dataset.current) || 0, false);
    });
    window.pbLoopCarApplyScrollParallax();
};
window.addEventListener('resize', window.pbResyncLoopCarousels);
// ═══════════════════════════════════════════════════════════════════════

function pageBuilder(initialConfig, saveUrl, publishUrl, csrfToken, siteLogoUrl, initialUpdatedAt, currentPagePath, returnUrl, isLoopItemTemplate, siteName, siteEmail) {
    return {
        ...canvasV2Mixin(),
        config: initialConfig || { version: '1.0', containers: [] },
        csrf: csrfToken,
        // ادامه ۱۷۲ — فقط وقتی این نشست از طریق «ایجاد الگو»/«ویرایش این
        // الگو»ی یک شبکه‌حلقه باز شده (نه یک صفحه‌ی معمولی). حاضربودنش
        // publishAndReturn() رو فعال می‌کنه.
        returnUrl: returnUrl || null,
        // ادامه ۱۷۵ — این صفحه خودش یک الگوی «شبکه حلقه»‌ست (نه صفحه‌ی
        // معمولی) — برای نمایش بنر راهنمای «منبع پویا» بالای کانواس.
        isLoopItemTemplate: !!isLoopItemTemplate,
        // Real site logo (Setting::get('site_logo')) for the site-logo
        // widget's auto-sync default — see renderWidgetHTML()/site-logo.
        siteLogoUrl: siteLogoUrl || '',
        // Real site_name()/Setting::get('admin_email') — برای پیش‌فرض
        // دینامیکِ فیلدهای «موضوع»/«نام فرستنده»/«ایمیل فرستنده»ی ویجت
        // فرم (آکاردئون «مقدار») به‌جای هاردکد اسم یک سایت تستی خاص.
        siteName: siteName || '',
        siteEmail: siteEmail || '',
        // ادامه ۱۵۹ — مسیر واقعی صفحه‌ای که همین الان ویرایش می‌شه (از
        // builderPreviewUrl، مقدار relative). فقط برای تشخیص «فعال» بودن
        // آیتم‌های منو در کانواس (isActiveUrl())، دقیقاً آینه‌ی $isActiveUrl
        // سمت PHP — برای canvas-live-parity، نه چیز دیگه‌ای.
        currentPagePath: currentPagePath || '',
        // Optimistic-concurrency token — see PageBuilderController::save()'s
        // matching comment for the full incident this fixes (2026-08-25:
        // a stale sendBeacon flush from an idle tab silently overwrote a
        // page's real current content with an older in-memory snapshot).
        // Tracks the page's updated_at AS OF the last time this tab's
        // config was known to match the server (initial load, or its own
        // last successful save) — sent with every save/beacon so the
        // server can detect and refuse a write based on stale data,
        // instead of blindly trusting whichever full snapshot arrives last.
        knownUpdatedAt: initialUpdatedAt || null,
        // ادامه ۱۸۱ — کلید localStorage برای «پیش‌نویس محافظتی» (نه ذخیره‌ی
        // واقعی DB؛ فقط برای crash/بسته‌شدن ناگهانی تب پیش از رسیدن
        // beforeunload/pagehide). با saveUrl اسکوپ می‌شه — دقیقاً همون
        // الگوی _scrollStorageKey (هر سند جدا، بدون تداخل).
        draftKey: 'pb_draft_' + saveUrl,
        showDraftBanner: false,
        draftSaveTimer: null,
        selected: null,
        selectedPath: null,
        // ادامه ۱۸۴ — پنل «تاریخچه» (جایگزین دکمه‌های جدای واگرد/تکرار،
        // مطابق Capture342/المنتور اصلی) — فقط UI toggle، دیتای واقعیش
        // همون history[]/historyIndex موجوده.
        showHistoryPanel: false,
        history: [],
        historyIndex: -1,
        // ادامه ۱۸۵ — باگ واقعی گزارش‌شده توسط کاربر: کلیک روی یک ردیف
        // تاریخچه، دیتای `config` رو درست عوض می‌کنه ولی کانواس بصری
        // دست‌نخورده می‌مونه (ریشه: pbMountNode()/pbNodeScope یک رفرنس
        // یک‌باره از هر node رو کش می‌کنه؛ جایگزینی کامل config با یک
        // JSON.parse تازه، رفرنس‌های cache‌شده رو orphan می‌کنه، و چون
        // id هر کانتینر عوض نمی‌شه، x-for سطح ریشه همون المان قدیمی رو
        // reuse می‌کنه بدون re-mount). رفع: این شمارنده به :key سطح ریشه
        // اضافه می‌شه (پایین همین فایل) تا بعد از هر جایگزینی کامل
        // config (undo/redo/jumpToHistory/restoreLocalDraft)، x-for
        // مجبور به unmount+remount واقعی کل درخت بشه — همون چیزی که
        // pbMountNode/pbNodeScope رو با رفرنس‌های تازه دوباره صدا می‌زنه.
        renderGen: 0,
        isDirty: false,
        isSaving: false,
        isPublishing: false,
        // ادامه ۱۸۳ — از وقتی saveHistory() دیگه خودکار save() نمی‌زنه، تنها
        // سناریوی باقی‌مونده‌ای که این صف بهش نیاز داره: یک save() صریح
        // (کلیک «ذخیره»/Ctrl+S) درست وسط یک save()/publish() قبلی که هنوز
        // در پروازه — save() خودش بعد از پایان موفق این پرچم رو چک می‌کنه و
        // بلافاصله یک دور دیگه با آخرین config اجرا می‌کنه، به‌جای بی‌صدا
        // نادیده گرفتنِ درخواست دوم.
        _saveQueued: false,
        saveStatus: 'idle',   // 'idle' | 'saving' | 'saved' | 'publishing' | 'published'
        _saveStatusTimer: null,
        toast: { show: false, message: '', type: 'success' },
        activeTab: 'layout',
        activeBreakpoint: 'desktop',
        // richtext (Text Editor) Visual/Text tab, matching real Elementor's
        // classic-editor toggle — transient UI state, not saved per-widget
        // (resets to 'visual' on every fresh selection, same as
        // activeTab/activeBreakpoint).
        richtextViewMode: 'visual',
        // Phase 5.1: single named source for the editor canvas's preview
        // width per device — mirrored (by value/convention, not literally
        // shared) by PB_BREAKPOINT_TABLET/PB_BREAKPOINT_MOBILE in
        // resources/views/builder/render.blade.php, which needs the same
        // numbers for its @media query boundaries.
        CANVAS_BREAKPOINTS: { tablet: 1024, mobile: 767 },
        stateTab: { background: 'normal', border: 'normal', shadow: 'normal', transform: 'normal', overlay: 'normal', buttonColor: 'normal', headingColor: 'normal', widgetBg: 'normal', iconColor: 'normal', navMenuToggle: 'normal', navMenuMain: 'normal', navMenuDropdownItem: 'normal', navMenuDropdownBorder: 'normal', navMenuDropdownShadow: 'normal', partStyle: 'normal', cartStyle: 'normal', slideButtonColor: 'normal', formButtonColor: 'normal', formStepColor: 'inactive', ptFooterButton: 'normal', postsBox: 'normal', postsImage: 'normal', postsBtn: 'normal', popupClose: 'normal' },
        widgetPickerFor: null,
        // کانواس قدیمی: تب/آیتم/اسلایدِ نمایش‌داده‌شده‌ی هر ویجت تودرتو (فقط ویرایشگر، ذخیره نمی‌شود)
        nestedCanvasActive: {},
        // Live hover-preview in the canvas (button widget's Style tab
        // hover colors/border/shadow) — id of whichever widget the mouse
        // is currently over, or null. Deliberately root-level, outside
        // config, so hovering never marks the page dirty/autosaves — see
        // renderWidgetHTML()'s button case for why.
        hoverPreviewId: null,
        // Video widget's «پوشش روی تصویر» — which overlays have been
        // clicked-to-play in THIS canvas session. Root-level, outside
        // config, same reasoning as hoverPreviewId: this must never mark
        // the page dirty/autosave, and must never persist to the database
        // — it's purely an ephemeral preview of the real published-site
        // click-to-play behavior (render.blade.php's own vanilla-JS
        // version), reset on every page load.
        videoOverlayDismissed: {},
        // ادامه ۱۷۱ — لیست الگوهای شبکه‌حلقه‌ی fetch‌شده برای منبع فعلی
        // (fetchLoopTemplates). ephemeral، بیرون از config — فقط برای پر
        // کردن دراپ‌داون «انتخاب الگو»، هیچ‌وقت ذخیره نمی‌شه.
        loopTemplateOptions: [],
        // ادامه ۱۷۳ — canvas-live-parity: HTML واقعیِ رندرشده‌ی سرور (همون
        // renderContainer()/pbRenderLoopGridItems() که سایت منتشرشده
        // استفاده می‌کنه) برای هر کانتینر loop-grid، به‌ازای containerId —
        // ephemeral، بیرون از config، هیچ‌وقت ذخیره نمی‌شه؛ فقط پیش‌نمایش
        // زنده‌ی کانواس.
        loopGridPreviewHtml: {},
        // ادامه ۱۸۳ — صفحه‌بندی باید بیرونِ ناحیه‌ی grid (.pb-children-area)
        // رندر بشه، نه یک آیتم دیگه‌ی همون grid؛ پس جدا از loopGridPreviewHtml
        // نگه داشته می‌شه و در container-node.blade.php بعد از بسته‌شدن
        // .pb-children-area (به‌جای داخلش) تزریق می‌شه — دقیقاً مثل سایت
        // منتشرشده که pagination بعد از </div> (.pb-ci) می‌آد، نه داخلش.
        loopGridPaginationHtml: {},
        // ادامه ۱۷۸ — همون canvas-live-parity، این‌بار برای ویجت «محصولات»
        // (یک widget معمولی، نه یک containerType جدا مثل loop-grid) —
        // به‌ازای widgetId، ephemeral، هیچ‌وقت ذخیره نمی‌شه.
        productsPreviewHtml: {},
        cartMenuPreviewHtml: {},
        // همون canvas-live-parity، این‌بار برای ویجت «دسته‌های محصولات» —
        // به‌ازای widgetId، ephemeral.
        productCategoriesPreviewHtml: {},
        // ۲۰۲۶-۱۰-۲۰ — عیناً همون canvas-live-parity، این‌بار برای ویجت «نوشته‌ها» — به‌ازای widgetId، ephemeral.
        postsPreviewHtml: {},
        // ۲۰۲۶-۱۲-۰۸ — ویجت «نمونه کار» (portfolio)، همان canvas-live-parity.
        portfolioPreviewHtml: {},
        // ادامه ۱۴۷ (فالوآپ) — «قابل جمع شدن» toc باید توی خودِ کانواس هم
        // واقعاً کلیک‌پذیر باشه، طبق قانون دائمی canvas-live-parity (نه
        // فقط سایت منتشرشده). عیناً همون الگوی videoOverlayDismissed —
        // ephemeral، بیرون از config، هیچ‌وقت dirty/autosave نمی‌کنه،
        // پیش‌فرض هر toc باز است تا کاربر بتونه محتوا رو ببینه.
        tocCollapsedPreview: {},
        // ادامه ۱۴۹ — همون الگوی ephemeral بالا، این‌بار برای ویجت «منوی
        // ناوبری»: کدوم آیتم‌های آکاردئونی (چیدمان Dropdown یا پنل
        // موبایل) توی همین سشن ویرایش باز شدن، و آیا پنل موبایل کانواس
        // (وقتی activeBreakpoint معادل/زیر breakpoint خودِ ویجت باشه) باز
        // است یا نه.
        navMenuOpenItems: {},
        navMenuMobileOpen: {},
        activeSidebarSections: {
            // «items» هم عضو همون گروهِ «container» است (هر دو در تب
            // طرح‌بندی کانتینر، سیبلینگ)؛ قبلاً هر دو true بودن (هر دو
            // پیش‌فرض باز) — طبق قانون «همیشه فقط اولین عضو گروه پیش‌فرض
            // بازه»، به false تصحیح شد.
            container: true, items: false,
            background: true, overlay: false, border: false, shadow: false, divider: false, kit: false,
            // widgetBg («پس‌زمینه»، فقط ویجت‌ها) و headingAdvancedBorder («حاشیه»،
            // فقط heading) هم واقعاً بین این ردیف سیبلینگ‌ان (تب پیشرفته) — قبلاً
            // اصلاً توی این آبجکت دیکلر نشده بودن (رفع، 2026-09-09، طبق قانون
            // «فقط یک آکاردئون هم‌گروه باز»؛ headingAdvancedBorder همون کلید
            // toggleSection قبلی‌ش «border» بود که با border عمومیِ بالا collision
            // داشت، به یک کلید مستقل تغییر نام گرفت — stateTab.border عمداً
            // دست‌نخورده موند، اون یک نگرانی جدا (حالت عادی/هاور) است).
            layoutAdvanced: true, widgetBg: false, motion: false, headingAdvancedBorder: false, particles: false, transform: false, responsive: false, customAttrs: false, custom: false,
            headingTypography: true, headingTextShadow: false,
            // buttonBorder («حاشیه» دکمه) هم قبلاً کلید toggleSection مشترک
            // «border» رو با آکاردئون عمومی بالا داشت — به کلید مستقل تغییر نام
            // گرفت (همون رفع 2026-09-09).
            buttonTypography: true, buttonTextShadow: false, buttonBorder: false,
            // سه آکاردئونِ تب استایلِ ویجت «متن» (richtext) — قبلاً اصلاً دیکلر
            // نشده بودن (رفع 2026-09-09).
            richtextTypography: true, richtextTextShadow: false, richtextLinkColor: false,
            // تنها آکاردئون تب استایلِ ویجت «آیکون» — یک disclosure تک/بدون
            // سیبلینگ، نیازی به ACCORDION_GROUPS نداره؛ فقط دیکلرِ پیش‌فرضش جا
            // مونده بود (رفع 2026-09-09).
            iconStyle: true,
            // دو آکاردئونِ تب محتوای ویجت «محصولات» (رفع 2026-09-09).
            productsContent: true, productsQuery: false,
            // دو آکاردئونِ تب محتوای ویجت «دسته‌های محصولات».
            productCategoriesLayout: true, productCategoriesQuery: false,
            // آکاردئونِ تب استایل «دسته‌های محصولات» — عضو همون گروهِ
            // background/overlay/border/shadow/divider/kit (چون overlay/kit
            // فقط برای همین ویجت مخفی‌ان، بقیه هنوز دیده می‌شن، پس باید همه
            // با هم زیر قانون «فقط یکی باز» باشن).
            productCategoriesStyle: false,
            // سه آکاردئونِ تب محتوای ویجت «افزودن به سبد خرید».
            cartCreate: true, cartButton: false, cartLayout: false, cartButtonStyle: true,
            // آکاردئونِ تب استایل همون ویجت — عضو همون گروهِ مشترک
            // background/overlay/border/shadow/divider/kit.
            cartStyle: false,
            // سه آکاردئونِ تب محتوای ویجت «سبد خرید منو» (cart-menu).
            cartMenuIcon: true, cartMenuCart: false, cartMenuExtra: false,
            // تنها آکاردئونِ تب محتوای ویجت «صفحه‌های فروشگاه» (shop-pages) —
            // یک disclosure تک/بدون سیبلینگ، مثل iconStyle.
            shopPagesElement: true,
            // سه آکاردئونِ تب محتوای ویجت «نوشته‌ها» (posts) — ۲۰۲۶-۱۰-۲۰، قدم
            // اول: فقط شِل (هدرها)، طبق الگوی «فرم» بالا. فیلدهای «چیدمان»
            // (بر اساس پوسته) در تسک‌های پوسته، «کوئری»/«صفحه‌بندی» در
            // تسک‌های جدا پر می‌شن.
            postsLayout: true, postsQuery: false, postsPagination: false,
            // ۲۰۲۶-۱۲-۰۸ — ویجت «نمونه کار» (portfolio): ۳ آکاردئون تب محتوا + ۳ تب استایل (نوار فیلتر فقط وقتی روشن است).
            pfLayout: true, pfQuery: false, pfFilter: false, pfStyleItems: false, pfStyleOverlay: false, pfStyleFilter: false,
            // تب‌بندی/آکاردئون/کاروسل تودرتو (partials/widget-settings/nested*.blade.php)
            ntItems: true, ntLayout: false, ntStyleTitles: false, ntStyleIcon: false, ntStyleContent: false,
            naItems: true, naSettings: false, naStyleItems: false, naStyleHeader: false, naStyleIcon: false, naStyleContent: false,
            ncItems: true, ncSettings: false, ncNav: false, ncStyleSlides: false, ncStyleArrows: false, ncStylePagination: false,
            // ۲۰۲۶-۱۲-۰۸ — ویجت‌های «محصول»: آکاردئون‌های تب استایل (partials/widget-settings/product-*.blade.php)
            pimgStyleImage: false, pimgStyleThumbs: false, pimgStyleBadge: false, ppStylePrice: false, ppStyleCompare: false, ppStyleBadge: false, prStyleStars: false, prStyleText: false, psStyleText: false, pmStyleText: false, paStyleTable: false, paStyleLabel: false, paStyleValue: false, ptStyleTabs: false, ptStylePanel: false,
            // ۲۰۲۶-۱۲-۰۹ — «دکمه‌های اشتراک‌گذاری» و «ناوبری نوشته»: آکاردئون‌های تب استایل
            sbStyleButtons: false, pnStyleLabel: false, pnStyleTitle: false, pnStyleArrow: false, pnStyleBorders: false,
            // ۲۰۲۶-۱۲-۰۹ — «پاپ‌آپ»: یک آکاردئون محتوا + سه آکاردئون تب استایل (partials/widget-settings/popup.blade.php)
            popupMain: true, popupStyleLayout: false, popupStyleBox: false, popupStyleClose: false,
            // ۲۰۲۶-۱۲-۰۹ — «پنل کناری»: دو آکاردئون محتوا (طرح‌بندی، تنظیمات) + «پوشش» تب استایل (partials/widget-settings/off-canvas.blade.php)
            ocLayout: true, ocSettings: false, ocStyleBox: false, ocStyleOverlay: false,
            // ۲۰۲۶-۱۲-۰۹ — «کاروسل رسانه»: «اسلایدها»، «گزینه‌های اضافی» + سه آکاردئون تب استایل (partials/widget-settings/media-carousel.blade.php)
            mcSlides: true, mcOptions: false, mcStyleSlides: false, mcStyleNav: false, mcStyleLightbox: false,
            // ۲۰۲۶-۱۲-۰۹ — «منو» (mega-menu): چهار آکاردئون محتوا + شش آکاردئون تب استایل (partials/widget-settings/mega-menu.blade.php)
            mmLayout: true, mmEffect: false, mmToggle: false, mmExtra: false,
            mmStyleItems: false, mmStyleIcon: false, mmStyleInd: false, mmStyleToggle: false, mmStyleContent: false, mmStyleDd: false,
            // ۲۰۲۶-۱۲-۰۹ — «فیلتر طبقه‌بندی»: «طرح بندی»، «تنظیمات» + «آیتم‌ها»ی تب استایل (partials/widget-settings/taxonomy-filter.blade.php)
            tfLayout: true, tfSettings: false, tfStyleItems: false,
            // ۲۰۲۶-۱۲-۰۹ — «جستجو» (search-bar): چهار آکاردئون محتوا + چهار آکاردئون تب استایل (partials/widget-settings/search-bar.blade.php)
            swField: true, swResults: false, swQuery: false, swExtra: false,
            swStyleField: false, swStyleClear: false, swStyleButton: false, swStyleResults: false,
            postsStyleLayout: false, postsStyleBox: false, postsStyleImage: false, postsStyleContent: false, postsStylePagination: false,
            // ۷ آکاردئونِ تب محتوای ویجت «فرم» (form) — ۲۰۲۶-۰۹-۲۷، قدم اول:
            // فقط شِل (هدرها)، طبق عکس مرجع کاربر؛ محتوای هرکدوم در قدم‌های
            // بعدی پر می‌شه. اولین عضو (زمینه‌های فرم) طبق قانون همیشگی باز.
            formFields: true, formButtons: false, formActions: false, formSubmissions: false, formValue: false, formEmail: false, formPopup: false, formSteps: false, formOptions: false,
            // formStyleForm/formStyleField عمداً پیش‌فرض false — چون توی همون
            // گروه formFields هستن (بالا) و formFields از قبل default-open
            // همون گروهه؛ چند تا true هم‌زمان توی یک گروه یعنی نقض «فقط یکی باز».
            formStyleForm: false,
            formStyleField: false,
            formStyleButtons: false,
            formStyleMessages: false,
            formStyleSteps: false,
            loginFields: true, loginButton: false, loginOptions: false,
            // پنج آکاردئونِ «چرخ و فلک» تب محتوای «محصولات» (از «محصولات حرفه‌ای»، ادغام ۲۰۲۶-۱۲-۰۸).
            productsCarousel: false, productsArrows: false, productsDots: false, productsMore: false, productsParallax: false,
            // سه آکاردئونِ تب محتوای «شبکه حلقه» (رفع 2026-09-09).
            loopQuery: true, loopLayout: false, loopPagination: false,
            // دو آکاردئونِ تب محتوای «چرخ و فلک حلقه» (رفع 2026-09-09).
            loopCarouselQuery: true, loopCarouselSettings: false,
            // «پوشش روی تصویر» تب محتوا (videoOverlay) یک آکاردئون تک/مستقل
            // است (هیچ سیبلینگی توی همون تب نداره) — ولی «ویدئو»+«پوشش روی
            // تصویر» تب استایل (videoStyle/videoOverlayStyle) واقعاً دو
            // آکاردئون سیبلینگ‌ان؛ videoStyle طبق قانون «همیشه اولین
            // آکاردئون پیش‌فرض بازه» به true تصحیح شد (قبلاً هر دو false
            // بودن — تنها گروهی که این قانون رو از قبل نقض کرده بود).
            videoOverlay: false, videoStyle: true, videoOverlayStyle: false,
            navMenuMain: true, navMenuMobileStyle: false, navMenuDropdown: false, navMenuToggle: false,
            // تب استایل «محصولات» — دو آکاردئونِ «طرح»/«چرخ و فلک» (نام دومی ...Style چون productsCarousel
            // از قبل آکاردئون تب محتواست). هم‌گروه «پس‌زمینه»/«حاشیه»ی مشترک (مثل productCategoriesStyle) ⇒
            // پیش‌فرض بسته، چون «پس‌زمینه» اولین عضو باز آن گروه است.
            productsLayoutStyle: false, productsCarouselStyle: false,
            // پاپ‌آپ عمومیِ استایلِ اجزا («محصولات») — هر ۸ بخش داخلی
            partStyleTypography: true, partStyleBg: false, partStyleSizes: false, partStyleSpacing: false, partStyleBorder: false, partStyleShadow: false, partStyleDisplay: false, partStyleCustomCss: false,
            // ردیف ۶ آیکونِ زیرمجموعه‌ی «تایپوگرافی»ِ پاپ‌آپ اجزا (Capture183/184) — پیش‌فرض بسته
            partStyleTypoAdvanced: false,
            // ردیف Angle/Size/Mode/Position/Repeat/Priority زیرمجموعه‌ی «پس‌زمینه»ِ پاپ‌آپ اجزا (Capture185/186) — پیش‌فرض بسته
            partStyleBgAdvanced: false,
            // دو آکاردئون سطح‌بالای ویجت «اسلاید» (اسلایدها / تنظیمات بیشتر) —
            // طبق قانون همیشگی فقط اولی پیش‌فرض بازه.
            slidesMain: true, slidesMore: false,
            // ۵ آکاردئونِ تب استایلِ ویجت «اسلاید» (۲۰۲۶-۰۹-۲۰) — فعلاً هرکدوم
            // خالیه، منتظر دستور بعدی کاربر برای محتوای هرکدوم؛ طبق قانون
            // همیشگی فقط اولی پیش‌فرض بازه.
            slidesStyleSlides: true, slidesStyleTitle: false, slidesStyleDescription: false, slidesStyleButton: false, slidesStyleNavigation: false
        },
        // ⚠️ قانون دائمی پروژه (کاربر، 2026-09-08): هر گروه آکاردئونِ
        // هم‌ردیف/هم‌تب، همیشه فقط یک عضو باز داره — باز‌کردن یکی، بقیه‌ی
        // هم‌گروهی‌هاش رو خودکار می‌بنده؛ پیش‌فرض همیشه اولین عضو گروه باز
        // است. این آرایه هر ۹ گروه واقعی موجود توی activeSidebarSections
        // رو فهرست می‌کنه — هر کلیدی که این‌جا نیست (مثل partStyleTypoAdvanced/
        // partStyleBgAdvanced/videoOverlay که هرکدوم یک disclosure تک و
        // بدون سیبلینگ‌ان، نه یک آکاردئون-گروه واقعی) همون toggle ساده‌ی
        // قدیمی رو می‌گیره. toggleSection() این آرایه رو می‌خونه —
        // **هر آکاردئون-گروه جدیدی که از این به بعد ساخته بشه، باید
        // کلیدهاش این‌جا هم اضافه بشه تا از این قانون تبعیت کنه.**
        ACCORDION_GROUPS: [
            ['container', 'items'],
            // ۲۰۲۶-۱۲-۰۸ — آکاردئون‌های تب استایل ویجت‌های «محصول» هم‌گروه آکاردئون‌های مشترک زیرشان (قانون ۳.۱)
            ['background', 'overlay', 'border', 'shadow', 'divider', 'kit', 'productCategoriesStyle', 'cartStyle', 'productsLayoutStyle', 'productsCarouselStyle',
             'pimgStyleImage', 'pimgStyleThumbs', 'pimgStyleBadge', 'ppStylePrice', 'ppStyleCompare', 'ppStyleBadge', 'prStyleStars', 'prStyleText', 'psStyleText', 'pmStyleText', 'paStyleTable', 'paStyleLabel', 'paStyleValue', 'ptStyleTabs', 'ptStylePanel',
             'ntStyleTitles', 'ntStyleIcon', 'ntStyleContent', 'naStyleItems', 'naStyleHeader', 'naStyleIcon', 'naStyleContent', 'ncStyleSlides', 'ncStyleArrows', 'ncStylePagination',
             'sbStyleButtons', 'pnStyleLabel', 'pnStyleTitle', 'pnStyleArrow', 'pnStyleBorders',
             'popupStyleLayout', 'popupStyleBox', 'popupStyleClose', 'ocStyleBox', 'ocStyleOverlay',
             'mcStyleSlides', 'mcStyleNav', 'mcStyleLightbox',
             'mmStyleItems', 'mmStyleIcon', 'mmStyleInd', 'mmStyleToggle', 'mmStyleContent', 'mmStyleDd',
             'tfStyleItems', 'swStyleField', 'swStyleClear', 'swStyleButton', 'swStyleResults'],
            // «پنل کناری» ‹ تب محتوا (قانون ۳.۱: فقط یکی باز)
            ['ocLayout', 'ocSettings'],
            // «کاروسل رسانه» ‹ تب محتوا
            ['mcSlides', 'mcOptions'],
            // «منو» ‹ تب محتوا
            ['mmLayout', 'mmEffect', 'mmToggle', 'mmExtra'],
            // «فیلتر طبقه‌بندی» ‹ تب محتوا
            ['tfLayout', 'tfSettings'],
            // «جستجو» ‹ تب محتوا
            ['swField', 'swResults', 'swQuery', 'swExtra'],
            // widgetBg/headingAdvancedBorder اضافه شدن (2026-09-09) — این دو،
            // با ترتیبِ واقعیِ DOM (طرح‌بندی‌پیشرفته→پس‌زمینه→موشن→حاشیه[فقط
            // heading]→تبدیل→...)، سیبلینگِ همین ردیف‌ان توی تب پیشرفته‌ی
            // هر ویجت؛ قبلاً هیچ‌کدوم دیکلر نشده بودن، پس این قانون اصلاً
            // روشون اعمال نمی‌شد.
            ['layoutAdvanced', 'widgetBg', 'motion', 'headingAdvancedBorder', 'transform', 'responsive', 'customAttrs', 'custom', 'particles'],
            ['headingTypography', 'headingTextShadow'],
            // buttonBorder اضافه شد (2026-09-09) — دقیقاً همین ردیف، سیبلینگِ
            // «تایپوگرافی»/«سایه متن» تب استایل دکمه.
            ['buttonTypography', 'buttonTextShadow', 'buttonBorder'],
            ['videoStyle', 'videoOverlayStyle'],
            ['navMenuMain', 'navMenuMobileStyle', 'navMenuDropdown', 'navMenuToggle'],
            ['partStyleTypography', 'partStyleBg', 'partStyleSizes', 'partStyleSpacing', 'partStyleBorder', 'partStyleShadow', 'partStyleDisplay', 'partStyleCustomCss'],
            // ۵ گروهِ جدید (2026-09-09) — همه قبلاً یا اصلاً دیکلر نشده بودن یا
            // دیکلر بودن ولی هیچ‌جا به این آرایه اضافه نشده بودن، پس قانون
            // «فقط یک آکاردئون هم‌گروه باز» روشون اعمال نمی‌شد.
            ['productsContent', 'productsQuery', 'productsCarousel', 'productsArrows', 'productsDots', 'productsMore', 'productsParallax'],
            ['productCategoriesLayout', 'productCategoriesQuery'],
            ['cartCreate', 'cartButton', 'cartLayout'],
            ['cartMenuIcon', 'cartMenuCart', 'cartMenuExtra'],
            ['loopQuery', 'loopLayout', 'loopPagination'],
            ['loopCarouselQuery', 'loopCarouselSettings'],
            ['richtextTypography', 'richtextTextShadow', 'richtextLinkColor'],
            // تب محتوا + تب استایل ویجت «نوشته‌ها» (posts) — طبق قانون مستند
            // بالای گروه فرم: «فقط یک آکاردئونی در کل پنل، نه فقط داخل یک
            // تب»؛ postsLayout/postsQuery/postsPagination (تب محتوا) قبلاً
            // اصلاً اینجا دیکلر نشده بودن (باگ واقعی، رفع ۲۰۲۶-۱۰-۲۱) — حالا
            // با ۵ آکاردئونِ تب استایل (طرح‌بندی/باکس/تصویر/محتوا/صفحه‌گذاری)
            // هم‌گروه شدن.
            ['postsLayout', 'postsQuery', 'postsPagination', 'postsStyleLayout', 'postsStyleBox', 'postsStyleImage', 'postsStyleContent', 'postsStylePagination'],
            // ۲۰۲۶-۱۲-۰۸ — «نمونه کار»: تب محتوا + تب استایل در یک گروه (قانون ۳.۱، سراسری در کل پنل).
            ['pfLayout', 'pfQuery', 'pfFilter', 'pfStyleItems', 'pfStyleOverlay', 'pfStyleFilter'],
            // تب‌بندی/آکاردئون/کاروسل تودرتو — تب محتوا؛ آکاردئون‌های تب استایلشان هم‌گروه «پس‌زمینه/حاشیه/…» زیرشان است
            ['ntItems', 'ntLayout'],
            ['naItems', 'naSettings'],
            ['ncItems', 'ncSettings', 'ncNav'],
            ['slidesStyleSlides', 'slidesStyleTitle', 'slidesStyleDescription', 'slidesStyleButton', 'slidesStyleNavigation'],
            // ۲۰۲۶-۰۹-۲۷ — تب محتوای ویجت «فرم» (form)، هر ۷ آکاردئون طبق عکس مرجع.
            // ⚠️ قانون «فقط یک آکاردئونی در کل پنل» سراسریه، نه فقط داخل یک
            // تب — یعنی آکاردئون‌های تب محتوا و تب استایلِ همین ویجت باید توی
            // همون یک گروه باشن، وگرنه سوییچ بین تب‌ها یک آکاردئونِ باز از
            // تب دیگه رو زنده نگه می‌داره. formStyleForm عمداً همین‌جا، توی
            // همون آرایه‌ی formFields/.../formOptions اضافه شد (نه یک گروه
            // جدا) — هر آکاردئون بعدیِ تب استایل هم باید همین‌جا اضافه بشه.
            ['formFields', 'formButtons', 'formActions', 'formSubmissions', 'formValue', 'formEmail', 'formPopup', 'formSteps', 'formOptions', 'formStyleForm', 'formStyleField', 'formStyleButtons', 'formStyleMessages', 'formStyleSteps'],
            ['loginFields', 'loginButton', 'loginOptions'],
            // ۲۰۲۶-۰۹-۲۹ — بازطراحی کامل ویجت «جدول قیمت»، هر دو تب محتوا و
            // استایل (۱۰ آکاردئون جمعاً) در یک گروه — طبق قانون «فقط یک
            // آکاردئونی در کل پنل، نه فقط داخل یک تب» (مستند در فرم widget).
            // ویجت‌های «جلوه‌های تعاملی» (۲۰۲۶-۱۱-۰۷)
            ['fxMain', 'fxMedia', 'fxItems', 'fxLayout', 'fxColors', 'fxHint', 'fxLoader'],
            ['ptHeader', 'ptPrice', 'ptFeatures', 'ptFooter', 'ptRibbon',
             'ptStyleBg', 'ptStyleHeader', 'ptStylePrice', 'ptStyleFeatures', 'ptStyleFooter', 'ptStyleRibbon'],
        ],
        // ادامه ۱۶۲ — پنل تایپوگرافی سفارشیِ آکاردئون «موبایل» (pencil-toggle،
        // عیناً الگوی navMenuTypographyOpen خودِ «منوی اصلی»).
        navMenuDropdownTypographyOpen: false,
        // پنسیل‌های تایپوگرافیِ «عنوان»/«تعداد» در تب استایل «دسته‌های
        // محصولات» — عیناً الگوی navMenuTypographyOpen (یک boolean مشترک
        // سطح-ریشه، نه per-widget).
        productCategoriesTitleTypoOpen: false,
        productCategoriesCountTypoOpen: false,
        // pencil-toggle «سایه متن»ِ آکاردئون «اسلایدها»ی تب استایل ویجت
        // اسلاید — سطح‌ریشه، عیناً الگوی navMenuTypographyOpen (نه
        // per-widget، چون سراسری/UI-state است، نه دیتای ذخیره‌شده).
        slideStyleTextShadowOpen: false,
        // pencil-toggle «تایپوگرافی»ِ آکاردئون «عنوان»ِ تب استایل همون ویجت.
        titleStyleTypographyOpen: false,
        // pencil-toggle «تایپوگرافی»ِ آکاردئون «توضیحات» — کپی دقیق «عنوان».
        descriptionStyleTypographyOpen: false,
        // pencil-toggle «تایپوگرافی»ِ آکاردئون «دکمه».
        buttonStyleTypographyOpen: false,
        // pencil-toggleهای تب استایل ویجت «نوشته‌ها» — سطح‌ریشه، عیناً الگوی
        // navMenuTypographyOpen (UI-state سراسری، نه دیتای ذخیره‌شده).
        postsBoxShadowOpen: false,
        postsMetaTypoOpen: false,
        postsReadMoreTypoOpen: false,
        postsBtnTypoOpen: false,
        postsBtnTextShadowOpen: false,
        postsBtnBoxShadowOpen: false,
        postsNoMoreTypoOpen: false,
        // ── LISTS FOR SETTINGS DROPDOWNS ─────────────────────────
        postCategories: [],   // [{id, name, slug}] — بارگذاری در init
        menus: [],             // [{id, name, location, items}] — بارگذاری در init

        // ── MEDIA PICKER ─────────────────────────────────────────
        mediaPicker: {
            open:    false,
            tab:     'library',   // 'library' | 'upload'
            files:   [],
            loading: false,
            search:  '',
            fileType: 'image',    // 'image' | 'video' | 'all'
            _widget: null,        // المان هدف
            _field:  'src',       // فیلد هدف (src | avatar | gallery)
            _callback: null,      // حالت callback — اگر set باشه widget/field نادیده گرفته می‌شه
            _uploadProgress: 0,
        },

        // ── ICON PICKER ──────────────────────────────────────────────
        iconPicker: {
            open:     false,
            callback: null,   // تابعی که با کلاس آیکون انتخابی صدا می‌شود
            search:   '',
            category: 'all',
        },

        // ── PART STYLE EDITOR («محصولات» Style tab) ────────────────
        // پاپ‌آپ عمومی و قابل‌استفادهٔ مجدد برای هر ۱۹ بخش (PART_STYLE_KEYS)
        // — دقیقاً همون shell مودالِ mediaPicker/iconPicker بالا، فقط
        // نیازی به فایل/آیکون نداره، فقط بدونه کدوم ویجت + کدوم بخش.
        partStyleEditor: {
            open:   false,
            widget: null,   // خودِ ویجت «محصولات» انتخاب‌شده
            part:   null,   // یکی از کلیدهای PART_STYLE_KEYS.layout/.carousel
        },

        dividerTab: 'top',
        // Phase 7.2a: which single Transform row (rotate/skew/scale/offset)
        // is expanded — UI-only, never persisted, mirrors the pencil-click
        // "one at a time" pattern (opening a new row's pencil closes any
        // other already-open row, since this is a single value not a set).
        transformRowOpen: null,
        // ادامه ۱۵۶ — toggle باز/بسته‌ی پنل سفارشیِ تایپوگرافی «منوی اصلی»
        // (پشت آیکون pencil)، عیناً الگوی transformRowOpen بالا.
        navMenuTypographyOpen: false,
        // ویجت «افزودن به سبد خرید» — تب استایل، سه پنل pencil-toggle
        // (تایپوگرافی/سایه متن/سایه جعبه)، عیناً الگوی navMenuTypographyOpen.
        cartTypographyOpen: false,
        cartTextShadowOpen: false,
        cartBoxShadowOpen: false,
        conditionalRulesError: '',
        contextMenu: { show: false, x: 0, y: 0, containerId: null },
        widgetContextMenu: { show: false, x: 0, y: 0, widgetId: null },
        colorPicker: {
            show: false, x: 0, y: 0,
            h: 0, s: 100, v: 100, a: 1,
            format: 'hex',
            hexInput: '#000000',
            _setter: null,
            _originalValue: null,
            swatches: [],
            dragging: false,
            _gradientRect: null,
        },
        _clipboard: null,
        _styleClipboard: null,

        // ── SINGLE-INSTANCE STRUCTURE CHOOSER (Phase 1) ──────────
        // `chooser` backs the NEW global overlay (toolbar "+" entry point):
        // a single reactive field rendered once, so at most one instance of
        // IT can ever be open. `activeStructurePickerId` backs the EXISTING
        // per-node inline picker (still used by addContainer()/addGrid()'s
        // pre-existing callers and ctxReopenStructure()) — that mechanism
        // renders one potential picker per empty/undismissed node, so a
        // coordinator is what makes only one of those visible at a time
        // (BUILDER-AUDIT.md defect 1.1). The two mechanisms are also
        // mutually exclusive of EACH OTHER: opening either one clears the
        // other's active slot (openContainerChooser() clears
        // activeStructurePickerId; addContainer()/addGrid()/
        // ctxReopenStructure() clear chooser.open) so at most one structure
        // chooser — old or new — is ever visible across the whole canvas.
        chooser: { open: false, insertion: null, direction: 'row' },
        // ── EMPTY-CANVAS DROP ZONE STATE ──────────────────────────
        // Drives the inline (no overlay) creation flow rendered entirely
        // inside .pb-empty-canvas — see dropZoneNext()/dropZoneBack()/
        // dropZoneReset() below. 'initial' | 'layout-type' | 'flex-presets'
        // | 'grid-presets'.
        dropZoneStep: 'initial',
        dropZoneDirection: 'row',
        beforeCanvas: { show: false, targetId: null, step: 'initial', direction: 'row' },
        gridChooser: { open: false, insertion: null },
        activeStructurePickerId: null,
        _panelDragInitialized: false,
        pbUploadProgress: 0,
        pbUploadTarget: null,

        // ── تب «دستیار» (ماژول ai-builder) ──────────────────────
        // فقط وقتی تب در Blade رندر شده (ماژول فعاله) استفاده می‌شه.
        aiMessages: [],
        aiPrompt: '',
        aiLoading: false,

        // ── INIT ──────────────────────────────────────────────
        init() {
            // ادامه ۱۸۱ — اگه یک پیش‌نویس محافظتیِ ذخیره‌نشده از یک نشست
            // قبلی (crash/بسته‌شدن تب پیش از رسیدن beforeunload/pagehide)
            // توی localStorage مونده، فقط *اطلاع‌رسانی* می‌شه (بنر بالای
            // تولبار) — خودکار اعمال نمی‌شه. با هر save()/publish() موفق
            // پاک می‌شه، پس وجودش یعنی دقیقاً «آخرین باری که این صفحه باز
            // بود، یک تغییر هیچ‌وقت واقعاً ذخیره نشد».
            try {
                this.showDraftBanner = !!localStorage.getItem(this.draftKey);
            } catch (e) { /* localStorage در دسترس نیست (حالت خصوصی/...) */ }

            // کلیپ‌بورد سراسری است (نه session-only): هر المان/کانتینری که
            // در *هر* برگه یا نوشته‌ای کپی شده باشد، همین‌جا از localStorage
            // بازخوانی می‌شود تا «چسباندن» از اولین لحظه‌ی باز شدن ویرایشگر
            // فعال باشد — همان رفتار المنتور وردپرس.
            this._clipboard = this.loadClipboardFromStorage();
            // اگر در تبِ دیگری (برگه‌ی دیگر) چیزی کپی شود، این تب هم همان
            // لحظه به‌روز می‌شود؛ رخداد `storage` فقط در تب‌های *دیگر* fire
            // می‌شود، پس حلقه‌ی بازگشتی ندارد.
            window.addEventListener('storage', (e) => {
                if (e.key !== this.CLIPBOARD_KEY) return;
                this._clipboard = this.loadClipboardFromStorage();
            });
            this._dedupeIds(this.config.containers);
            this._normalizeContainerDefaults(this.config.containers);
            // ادامه ۱۷۳ — canvas-live-parity: هر شبکه‌حلقه‌ای که از قبل
            // الگو داره، همون لحظه‌ی بارگذاری صفحه (نه فقط بعد از انتخاب/
            // ویرایش) باید پیش‌نمایش واقعیش رو نشون بده.
            this._scanAndFetchLoopGridPreviews(this.config.containers);
            // ادامه ۱۷۸ — همون قانون، این‌بار برای هر ویجت «محصولات» که از
            // قبل روی صفحه هست.
            this._scanAndFetchProductsPreviews(this.config.containers);
            // همون قانون، این‌بار برای هر ویجت «دسته‌های محصولات» که از
            // قبل روی صفحه هست.
            this._scanAndFetchProductCategoriesPreviews(this.config.containers);
            // همون قانون، این‌بار برای هر ویجت «سبد خرید منو» که از قبل
            // روی صفحه هست.
            this._scanAndFetchCartMenuPreviews(this.config.containers);
            // ۲۰۲۶-۱۰-۲۰ — همون قانون، این‌بار برای هر ویجت «نوشته‌ها»
            // (posts) که از قبل روی صفحه هست.
            this._scanAndFetchPostsPreviews(this.config.containers);
            this._scanAndFetchPortfolioPreviews(this.config.containers);
            this.$nextTick(() => {
                // ── حفظ موقعیت اسکرول کانواس (Elementor-parity) ──────────
                // گزارش کاربر (2026-09-09): «وقتی صفحه رو رفرش می‌کنم، از
                // ابتدای صفحه خونده می‌شه؛ توی المنتور مستقیم سر همون
                // ویجت می‌مونم». ریشه: هیچ مکانیزمی برای حفظ اسکرول وجود
                // نداشت — #pb-canvas-wrap (نه window/body؛ #pb-app با
                // height:100vh قفل شده، فقط همین یک عنصر واقعاً
                // overflow-y:auto داره) با هر بارگذاری از صفر شروع می‌شد.
                // رفع: با هر اسکرول (throttled با requestAnimationFrame تا
                // sessionStorage.setItem مکرر/هر فریم صدا زده نشه)
                // scrollTop توی sessionStorage ذخیره می‌شه — session-only
                // (نه localStorage)، دقیقاً همون قرارداد پروژه برای
                // state موقتیِ «همین جلسه‌ی ویرایش» (مثل کلیپ‌بورد
                // کانتینر، BUG-02). کلید بر اساس saveUrl اسکوپ می‌شه (خودش
                // شامل شناسه‌ی صفحه/نوشته/هدر/فوترـه)، پس سندهای مختلف به
                // هم تداخل نمی‌کنن. بازیابی با یک تأخیر کوتاه (نه فوری)
                // انجام می‌شه چون چند preview endpoint async (بالاتر همین
                // init(), قبل از این $nextTick صدا زده شدن — شبکه‌حلقه/
                // محصولات/محصولات‌حرفه‌ای) می‌تونن بعد از اولین رندر
                // synchronous، ارتفاع کانواس رو عوض کنن؛ بدون این تأخیر،
                // scrollTop روی یک ارتفاع هنوز-ناقص محاسبه می‌شد.
                const _scrollStorageKey = 'pb_scroll_' + saveUrl;
                const _canvasWrapEl = document.getElementById('pb-canvas-wrap');
                if (_canvasWrapEl) {
                    const _savedScroll = sessionStorage.getItem(_scrollStorageKey);
                    if (_savedScroll !== null) {
                        // 🐛 تست تجربی نشون داد یک تک‌بار reapply کافی نبود — با
                        // چند widget داده‌محور (شبکه‌حلقه/محصولات/محصولات‌حرفه‌ای)
                        // روی صفحه، preview های async هرکدوم می‌تونن *بعد* از
                        // این delay هم برسن و ارتفاع بالای viewport رو عوض کنن؛
                        // مرورگر با CSS scroll-anchoring (رفتار استاندارد، برای
                        // جلوگیری از «پرش دیداری» هنگام تغییر محتوای بالادست)
                        // خودش scrollTop رو جابه‌جا می‌کنه — مستقل از کد ما.
                        // رفع: به‌جای یک reapply، سه‌بار روی یک پنجره‌ی کوتاه
                        // (که بیشتر preview fetch های معمولی توش برمی‌گردن)
                        // دوباره‌اعمال می‌شه؛ آخرین‌باری که واقعاً اجرا می‌شه
                        // برنده‌ست.
                        const _targetScroll = parseInt(_savedScroll, 10) || 0;
                        [200, 500, 1000].forEach(delay => {
                            setTimeout(() => { _canvasWrapEl.scrollTop = _targetScroll; }, delay);
                        });
                    }
                    // setTimeout-debounce (نه requestAnimationFrame) — همون
                    // الگوی _mutationDebounce چند خط پایین‌تر همین init()؛
                    // چون هدف صرفاً «بعد از توقف اسکرول ذخیره کن»ه (نه
                    // sync شدن با فریم رندر)، دیبانس زمانی هم کافیه هم
                    // ساده‌تر/یکدست‌تر با بقیه‌ی فایل.
                    let _scrollSaveDebounce = null;
                    _canvasWrapEl.addEventListener('scroll', () => {
                        clearTimeout(_scrollSaveDebounce);
                        _scrollSaveDebounce = setTimeout(() => {
                            sessionStorage.setItem(_scrollStorageKey, String(_canvasWrapEl.scrollTop));
                        }, 150);
                    }, { passive: true });
                }

                this.initSortable();
                window.pbAddChild = (id) => this.addChildContainer(id);
                window.pbDuplicate = (id) => this.duplicateContainer(id);
                window.pbDelete = (id) => this.deleteContainer(id);
                window.pbToggleTocCollapse = (id) => { this.tocCollapsedPreview[id] = !this.tocCollapsedPreview[id]; };
                window.pbToggleNavItem = (uid) => { this.navMenuOpenItems[uid] = !this.navMenuOpenItems[uid]; };
                window.pbToggleNavMobile = (id) => { this.navMenuMobileOpen[id] = !this.navMenuMobileOpen[id]; };
                // ادامه ۱۷۹ — bridge کانواس برای صفحه‌بندی ویجت «محصولات».
                // همون تابع pbProductsGoPage که pbRenderProductsGridInner()
                // (سمت PHP) توی markup تولیدشده صدا می‌زنه — در سایت
                // منتشرشده render.blade.php این نام رو با یک fetch عمومی
                // (بدون نیاز به تنظیمات ذخیره‌نشده) پیاده می‌کنه؛ اینجا
                // (کانواس) با تنظیمات زنده و حتی ذخیره‌نشده‌ی خودِ ویجت
                // (از طریق همون endpoint پیش‌نمایش) پیاده می‌شه — چون کاربر
                // ممکنه وسط ویرایش (قبل از save) باشه.
                window.pbProductsGoPage = (el, widgetId, page) => {
                    const widget = this.findContainer(widgetId);
                    if (!widget) return false;
                    this.fetchProductsPreview(widget, page);
                    return false;
                };
                let _mutationDebounce;
                const observer = new MutationObserver(() => {
                    // 🐛🔴 ادامه ۱۱۷ — این گارد فقط `_isDragging` (که فقط
                    // SortableJS's onStart/onEnd ست می‌کنه) رو چک می‌کرد؛
                    // درگ resize-handle (interact.js، initResize() پایین‌تر)
                    // هیچ‌وقت این پرچم رو لمس نمی‌کرد. یعنی اگه هر تغییر
                    // DOM دیگه‌ای (حتی کاملاً بی‌ربط — هر re-render آلپاین که
                    // نود اضافه/حذف کنه) دقیقاً وسط یک resize واقعی اتفاق
                    // می‌افتاد، ۱۰۰ میلی‌ثانیه بعد `refreshResize()` صدا زده
                    // می‌شد که `interact('.pb-resize-handle').unset()` رو
                    // اجرا می‌کنه — یعنی کل binding درگ resize، **درست وسط
                    // یک gesture فعال** (موس هنوز پایینه)، نابود و از نو
                    // ساخته می‌شد. این دقیقاً کلاس باگی‌ست که با یک تعویض
                    // کتابخونه‌ی درگ وسط یک ژست فعال، رفتار کاملاً
                    // غیرقابل‌پیش‌بینی تولید می‌کنه — می‌تونه دقیقاً همون «فقط
                    // کلیک کردم، کل چیدمان به‌هم ریخت» باشه. رفع: `_isResizing`
                    // (که initResize() پایین‌تر الان ست/پاک می‌کنه) هم به
                    // همین گارد اضافه شد.
                    if (this._isDragging || this._isResizing) return;
                    clearTimeout(_mutationDebounce);
                    _mutationDebounce = setTimeout(() => { this.refreshSortable(); this.refreshResize(); }, 100);
                });
                const pbCanvas = document.getElementById('pb-canvas');
                if (pbCanvas) observer.observe(pbCanvas, { childList: true, subtree: true });
                this.initResize();
                this.initElementPanelDrag();
                this.saveHistory('آغاز به ویرایش');
                if (this.canvasV2) this._initCanvasV2();
                this.initEntranceAnimations();
                this.initScrollParallax();
                this.initMouseTrack();
                this.initParticles();
            });
            // بارگذاری دسته‌بندی‌های مطالب برای dropdown تنظیمات المان‌های posts
            this.fetchPostCategories();
            // بارگذاری لیست منوهای واقعی برای فیلد «منو» ویجت نوار ناوبری
            this.fetchMenus();

            document.addEventListener('keydown', (e) => {
                // e.key reflects the CHARACTER the active keyboard layout
                // produces, not the physical key — with a Persian/Farsi
                // layout active (routine on an RTL site like this one),
                // Ctrl+Z's e.key is very likely not the literal string 'z'
                // at all, so this shortcut silently never matched. e.code
                // ('KeyZ'/'KeyY'/'KeyS') reflects the PHYSICAL key position
                // and is layout-independent — checking it too (kept e.key as
                // a fallback for browsers/edge cases without e.code support)
                // makes the shortcut work regardless of active layout.
                if ((e.ctrlKey || e.metaKey) && (e.key === 'z' || e.code === 'KeyZ')) { e.preventDefault(); this.undo(); }
                if ((e.ctrlKey || e.metaKey) && (e.key === 'y' || e.code === 'KeyY')) { e.preventDefault(); this.redo(); }
                if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.code === 'KeyS')) { e.preventDefault(); this.save(); }

                // Container clipboard shortcuts (Phase 3.2/3.3/3.8), mirroring
                // the context menu's Ctrl+D/C/V/Shift+V hints. Guarded by
                // isTypingContext() — Ctrl+C/V in particular must keep working
                // as normal text copy/paste inside any input/textarea/color
                // field in the sidebar, not get hijacked into a container
                // clipboard operation.
                // Ctrl+V عمداً *بدون* نیاز به انتخاب هم کار می‌کند: روی یک
                // برگه‌ی تازه/خالی هیچ گره‌ای برای انتخاب وجود ندارد، و
                // همان‌جاست که چسباندنِ بین‌برگه‌ای بیشترین کاربرد را دارد.
                if (!this.isTypingContext() && !this.selected && (e.ctrlKey || e.metaKey) && !e.shiftKey && e.key.toLowerCase() === 'v') {
                    e.preventDefault();
                    this.pasteFromClipboard(null);
                    return;
                }
                if (!this.isTypingContext() && this.selected && (e.ctrlKey || e.metaKey)) {
                    const key = e.key.toLowerCase();
                    if (!e.shiftKey && key === 'd') { e.preventDefault(); this.duplicateContainer(this.selected.id); }
                    else if (!e.shiftKey && key === 'c') { e.preventDefault(); this.copyToClipboard(this.selected.id); }
                    else if (!e.shiftKey && key === 'v') { e.preventDefault(); this.pasteFromClipboard(this.selected.id); }
                    else if (e.shiftKey && key === 'c') { e.preventDefault(); this.contextMenu.containerId = this.selected.id; this.ctxCopyStyle(); }
                    else if (e.shiftKey && key === 'v') { e.preventDefault(); this.contextMenu.containerId = this.selected.id; this.ctxPasteStyle(); }
                }
                // Delete / Backspace ⇒ حذف گره‌ی انتخاب‌شده (همان «حذف» منوی راست‌کلیک که ⌫ را نشان می‌دهد؛
                // تأیید با همان پنجره‌ی deleteContainer). قبلاً هیچ کلیدی حذف نمی‌کرد — گزارش کاربر ۲۰۲۶-۱۲-۰۸.
                // داخل هر فیلد تایپ (پنل تنظیمات) دست نمی‌خورد؛ از iframe کانواس نسخه‌ی ۲ هم با پل keydown می‌رسد.
                if (!this.isTypingContext() && this.selected && !e.ctrlKey && !e.metaKey && !e.altKey
                    && (e.key === 'Delete' || e.key === 'Backspace') && !e.repeat) {
                    e.preventDefault();
                    this.deleteContainer(this.selected.id);
                }
            });

            // beforeunload: shows the browser's native "leave site? changes
            // may not be saved" prompt — a courtesy warning, not a real fix
            // on its own; a user who clicks through it (or whose browser
            // doesn't show it at all — some don't for same-origin reloads)
            // still loses whatever is only in memory.
            //
            // ادامه ۱۸۱ — از این‌جا به بعد (طبق تصمیم صریح کاربر)، دیگه هیچ
            // debounce خودکاری به سرور نیست که این beacon «جایگزینش» کنه —
            // تنها راه ذخیره‌ی واقعی DB کلیک صریح «ذخیره»/«انتشار»/Ctrl+S
            // است. این beacon عمداً به‌عنوان آخرین شبکه‌ی ایمنی باقی موند:
            // اگه کاربر با تغییرات ذخیره‌نشده تب رو ببنده/رفرش کنه، همینجا
            // (نه هیچ مسیر دیگه‌ای) مستقیم توی DB می‌نویسه. فلش به‌صورت
            // synchronous، درست لحظه‌ای که صفحه واقعاً داره ترک می‌شه، انجام
            // می‌شه.
            // navigator.sendBeacon() is built exactly for this — a fire-
            // and-forget POST guaranteed to be dispatched even as the page
            // unloads, unlike a fetch() started in beforeunload (routinely
            // aborted mid-flight by the browser). CSRF still verifies: no
            // custom headers are possible with sendBeacon, so the token
            // travels as a `_token` key in the JSON body itself — Laravel's
            // VerifyCsrfToken checks $request->input('_token') before it
            // ever looks at the X-CSRF-TOKEN header, and Laravel parses
            // application/json bodies into input() automatically.
            // visibilitychange→hidden fires more reliably than pagehide on
            // some mobile browsers (per MDN); both are wired for safety —
            // sendBeacon has no meaningful cost to call twice, and flushSave
            // itself is a no-op once isDirty is false.
            const flushSaveBeacon = () => {
                if (!this.isDirty) return;
                // known_updated_at — see PageBuilderController::save()'s
                // concurrency check. sendBeacon is fire-and-forget (no
                // response readable), so this tab's knownUpdatedAt can't be
                // advanced after a successful beacon — harmless, since the
                // page is unloading anyway and a fresh load re-syncs it.
                const blob = new Blob([JSON.stringify({ config: this.config, _token: csrfToken, known_updated_at: this.knownUpdatedAt })], { type: 'application/json' });
                if (navigator.sendBeacon(saveUrl, blob)) {
                    this.isDirty = false;
                    // ادامه ۱۸۱ — beacon موفق یعنی DB همین config رو داره؛
                    // پیش‌نویس محلی دیگه چیزی برای «بازیابی» نداره، وگرنه
                    // دفعه‌ی بعد یک بنر کاذب نشون می‌داد با اینکه سرور از
                    // قبل همین محتوا رو داشت.
                    try { localStorage.removeItem(this.draftKey); } catch (e) { /* noop */ }
                }
            };
            window.addEventListener('beforeunload', (e) => {
                if (!this.isDirty) return;
                e.preventDefault();
                e.returnValue = '';
            });
            window.addEventListener('pagehide', flushSaveBeacon);
            // 🐛 ۲۰۲۶-۱۱-۲۵ — «این صفحه توسط یک نشست دیگر تغییر کرده» با وجود
            // اینکه کاربر تنها بود: visibilitychange→hidden فقط برای بستنِ تب
            // نیست، با **عوض‌کردن تب** یا کوچک‌کردن پنجره هم می‌آید. مسیر قبلی
            // این‌جا flushSaveBeacon می‌زد؛ sendBeacon پاسخ ندارد، پس ذخیره
            // انجام می‌شد و `updated_at` صفحه جلو می‌رفت ولی knownUpdatedAt
            // همین تب قدیمی می‌ماند ⇒ هر ذخیره‌ی بعدیِ همان تب (که هنوز باز
            // است) با ۴۰۹ رد می‌شد تا کاربر صفحه را از نو باز کند — و چون
            // isDirty بعد از ۴۰۹ true می‌ماند، عوض‌کردن دوباره‌ی تب باز هم
            // beacon می‌فرستاد و وضعیت را بدتر می‌کرد.
            // تب پنهان (نه بسته) زنده است و می‌تواند یک fetch معمولی را تمام
            // کند و پاسخش را بخواند ⇒ همان مسیر save() که knownUpdatedAt را
            // سینک می‌کند. sendBeacon فقط برای pagehide (بستن/رفرش/bfcache)
            // می‌ماند، که بعدش تب تازه بارگذاری می‌شود و خودش سینک است.
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'hidden' && this.isDirty) this.save();
            });

            let _motionDebounce;
            this.$watch('config', () => {
                // Mark unsaved whenever any part of config changes (covers
                // both container/widget prop edits via x-model in the
                // settings panel, AND structural changes like add/delete/
                // reorder — all of which mutate config.containers in-place).
                this.isDirty = true;

                // ادامه ۱۸۱ — طبق تصمیم صریح کاربر: تنها راه ذخیره‌ی واقعی
                // توی DB باید کلیک صریح روی «ذخیره»/«انتشار» (یا Ctrl+S)
                // باشه؛ دیگه هیچ تغییری (نه این $watch، نه @change.window که
                // از روی root element حذف شد) خودکار POST نمی‌زنه. به‌جاش
                // فقط یک پیش‌نویس محافظتی (crash-only) توی localStorage
                // می‌نویسه — flushSaveBeacon (پایین همین فایل، رویداد
                // beforeunload/pagehide/visibilitychange) عمداً دست‌نخورده
                // موند و همچنان روی بستن/رفرش واقعیِ تب مستقیم توی DB
                // می‌نویسه؛ کاربر صریح خواست این مسیر به‌عنوان شبکه‌ی ایمنیِ
                // نهایی باقی بمونه.
                this.saveLocalDraft();

                clearTimeout(_motionDebounce);
                _motionDebounce = setTimeout(() => {
                    this.$nextTick(() => {
                        this.initEntranceAnimations();
                        this.initParticles();
                    });
                }, 300);

                // ادامه ۱۷۳ — canvas-live-parity برای «شبکه حلقه»/«چرخ و
                // فلک حلقه»: وقتی کانتینر انتخاب‌شده‌ی فعلی یکی از این دو
                // نوعه، هر تغییری در config (تنظیم الگو/کوئری/چیدمان، از
                // طریق همین watcher که deep-reactive‌ه) پیش‌نمایش زنده‌ش رو
                // دوباره fetch می‌کنه — debounce شده تا هر keystroke/pixel
                // یک round-trip جدا به سرور نسازه.
                if (this.selected && this.selected.type === 'container' && this.selected.layout && (this.selected.layout.containerType === 'loop-grid' || this.selected.layout.containerType === 'loop-carousel')) {
                    clearTimeout(this._loopGridPreviewTimer);
                    this._loopGridPreviewTimer = setTimeout(() => this.fetchLoopGridPreview(this.selected), 500);
                }

                // ادامه ۱۷۸ — همون canvas-live-parity، این‌بار برای ویجت
                // «محصولات» (widget معمولی، نه containerType جدا).
                if (this.selected && this.selected.type === 'widget' && this.selected.widget === 'products') {
                    clearTimeout(this._productsPreviewTimer);
                    this._productsPreviewTimer = setTimeout(() => this.fetchProductsPreview(this.selected), 500);
                }

                // همون canvas-live-parity، این‌بار برای ویجت «دسته‌های
                // محصولات» — عیناً الگوی محصولات/محصولات‌حرفه‌ای بالا.
                if (this.selected && this.selected.type === 'widget' && this.selected.widget === 'product-categories') {
                    clearTimeout(this._productCategoriesPreviewTimer);
                    this._productCategoriesPreviewTimer = setTimeout(() => this.fetchProductCategoriesPreview(this.selected), 500);
                }

                // ۲۰۲۶-۱۰-۲۰ — همون canvas-live-parity، این‌بار برای ویجت
                // مستقل «نوشته‌ها» (posts، بازسازی کامل Posts واقعی المنتور).
                if (this.selected && this.selected.type === 'widget' && this.selected.widget === 'posts') {
                    clearTimeout(this._postsPreviewTimer);
                    this._postsPreviewTimer = setTimeout(() => this.fetchPostsPreview(this.selected), 500);
                }
                if (this.selected && this.selected.type === 'widget' && this.selected.widget === 'portfolio') {
                    clearTimeout(this._portfolioPreviewTimer);
                    this._portfolioPreviewTimer = setTimeout(() => this.fetchPortfolioPreview(this.selected), 500);
                }

                // همون canvas-live-parity، این‌بار برای ویجت «سبد خرید
                // منو» — عیناً الگوی محصولات/محصولات‌حرفه‌ای/دسته‌های
                // محصولات بالا؛ چون دیتای واقعیِ سبد (session-based) فقط
                // سمت PHP در دسترسه، کانواس هم مثل بقیه‌ی این خانواده
                // مجبور به fetch واقعیه، نه یک placeholder ساختگی.
                if (this.selected && this.selected.type === 'widget' && this.selected.widget === 'cart-menu') {
                    clearTimeout(this._cartMenuPreviewTimer);
                    this._cartMenuPreviewTimer = setTimeout(() => this.fetchCartMenuPreview(this.selected), 500);
                }

                // Undo/redo history checkpoint. saveHistory() itself is only
                // called explicitly from ~20 structural actions (add/delete/
                // duplicate/reorder a container or widget) — every generic
                // field edit (color pickers, padding/margin sliders, every
                // x-model-bound setting in the whole Style/Advanced tabs, all
                // routed through setResponsiveField()/updateSpacingField())
                // never created a checkpoint at all. In a normal editing
                // session that's mostly styling existing elements rather than
                // adding/removing them, historyIndex could sit unchanged for
                // dozens of real edits — so the first Ctrl+Z/Undo click
                // didn't step back one field, it jumped all the way back to
                // whatever structural action (or the initial page load) last
                // recorded a checkpoint, wiping out everything typed/adjusted
                // since — exactly the "one undo deleted my whole work"
                // report. This watcher already fires on every config mutation
                // regardless of which code path caused it (deep-reactive), so
                // it's the one place that can catch ALL of them uniformly
                // without auditing every setter individually. Debounced
                // (900ms of no further changes) so continuous input — typing
                // in a text field, dragging a slider or color picker — lands
                // as ONE undo step per pause, not one per keystroke/pixel.
                // _isTimeTraveling guards against undo()/redo() themselves
                // (which replace `config` wholesale) re-triggering this and
                // immediately clobbering the redo branch right after an undo.
                if (this._isTimeTraveling) return;
                this._historyDirty = true;
                clearTimeout(this._historyDebounceTimer);
                this._historyDebounceTimer = setTimeout(() => { this._historyDirty = false; this.saveHistory('تنظیمات ویرایش شد'); }, 900);
            });
            // خودکار سوئیچ پنل: وقتی المان انتخاب می‌شه → تب ویرایش، وقتی دی‌سلکت می‌شه → تب المان‌ها
            this.$watch('selected', (val, oldVal) => {
                if (!val && typeof window.pbSwitchTab === 'function') {
                    window.pbSwitchTab('elements');
                }
                // مدیریت چرخه حیات TinyMCE
                // اگر همان richtext widget است (فقط content تغییر کرده — تایپ کاربر)
                // نباید destroy/reinit شود — فقط وقتی widget واقعاً عوض شده
                const sameWidget = val && oldVal && val.id === oldVal.id;
                if (!sameWidget) {
                    if (oldVal && oldVal.widget === 'richtext') {
                        this._pbDestroyTinyMCE(oldVal);
                    }
                    if (val && val.widget === 'richtext') {
                        this.richtextViewMode = 'visual';
                        // کمی صبر می‌کنیم تا Alpine درخت DOM را بروزرسانی کند (x-if)
                        setTimeout(() => this._pbInitTinyMCE(), 80);
                    }
                    // ادامه ۱۶۹ — چرخه‌حیات موازی برای CodeMirror ویجت
                    // HTML، عیناً همون منطق richtext بالا (کد جداست تا
                    // خط‌های richtext طبق قانون frozen دست‌نخورده بمونن).
                    if (oldVal && oldVal.widget === 'html') {
                        this._pbDestroyCodeMirror(oldVal);
                    }
                    if (val && val.widget === 'html') {
                        setTimeout(() => this._pbInitCodeMirror(), 80);
                    }
                }
            });
            // The Content-tab section (index.blade.php, "activeTab === 'layout'
            // && selected.type === 'widget'") is wrapped in an x-if, not
            // x-show — switching to the Style tab and back doesn't just hide
            // that DOM subtree, Alpine tears it down and rebuilds it from
            // scratch, which means a brand-new <textarea id="pb-richtext-
            // editor"> element every time. The $watch('selected', ...) above
            // only re-inits TinyMCE when the SELECTED WIDGET changes — going
            // Content→Style→Content never changes `selected` at all (same
            // widget, same id), so it never fired, and the just-rebuilt
            // textarea sat there with no TinyMCE instance ever attached to
            // it — from the user's side, going back to the Content tab
            // simply had no editor box anymore, no way to type. Watching
            // activeTab itself and re-initing whenever it settles back on
            // 'layout' with a richtext widget still selected is what
            // actually catches this — deliberately NOT touching
            // richtextViewMode here (unlike the widget-changed branch above,
            // which resets it to 'visual' on purpose), so being mid-edit in
            // the "کد" (Text) view and briefly checking Style doesn't kick
            // the user back to Visual against their will.
            this.$watch('activeTab', (val) => {
                if (val === 'layout' && this.selected && this.selected.widget === 'richtext') {
                    setTimeout(() => this._pbInitTinyMCE(), 80);
                }
            });
            // ادامه ۱۶۹ — دقیقاً همون باگ/رفعِ بالا (تب محتوا هم پشت
            // x-if است، با رفتن به تب استایل و برگشت، تکستریای زیربنایی
            // CodeMirror از نو ساخته می‌شه بدون اینکه selected عوض شده
            // باشه) — یک watcher کاملاً جدا و مستقل، تا خطوط richtext
            // بالا دست‌نخورده بمونن.
            this.$watch('activeTab', (val) => {
                if (val === 'layout' && this.selected && this.selected.widget === 'html') {
                    setTimeout(() => this._pbInitCodeMirror(), 80);
                }
            });
            // ۲۰۲۶-۱۲-۰۹ — قانون تب استایل (RULES.md ۳.۵، دستور کاربر): با باز شدن تب استایل یا انتخاب گره‌ی
            // دیگر، فقط اولین آکاردئون باز است و بقیه بسته (هر ویجت و کانتینر، بدون فهرست دستی کلیدها).
            this.$watch('activeTab', (val) => {
                if (val === 'style') this.$nextTick(() => setTimeout(() => this.openFirstStyleAccordion(), 0));
            });
            this.$watch('selected', (val, oldVal) => {
                if (val && (!oldVal || val.id !== oldVal.id) && this.activeTab === 'style') {
                    this.$nextTick(() => setTimeout(() => this.openFirstStyleAccordion(), 0));
                }
            });
            // ۲۰۲۶-۱۲-۰۸ — «نمونه کار»: پیش‌نمایشش HTML سروری است و قواعد تبلت/موبایل را بدون @media
            // فقط برای دستگاهِ ارسال‌شده می‌سازد (کانواس iframe نیست) ⇒ با عوض شدن دستگاه دوباره بگیر.
            this.$watch('activeBreakpoint', () => {
                this._scanAndFetchPortfolioPreviews(this.config.containers);
            });
            // BUG-01: @click.outside on the context menu never fired because
            // .pb-container-wrapper/.pb-widget-wrapper call @click.stop,
            // which stops the click from bubbling to document before
            // Alpine's outside-click listener (bubble-phase, no .capture)
            // ever sees it. A capture-phase listener runs before any .stop
            // further down the tree, so it isn't affected.
            document.addEventListener('click', (e) => {
                if (e.button !== 0) return;
                const isInside = (sel) => {
                    const els = document.querySelectorAll(sel);
                    for (const el of els) { if (el.contains(e.target)) return true; }
                    return false;
                };
                if (this.contextMenu.show && !isInside('.pb-context-menu'))
                    this.contextMenu.show = false;
                if (this.widgetContextMenu.show && !isInside('.pb-context-menu'))
                    this.widgetContextMenu.show = false;
                if (this.colorPicker.show && !isInside('.pb-color-picker') && !e.target.closest('.pb-color-preview'))
                    this.colorPicker.show = false;
            }, true);
        },

        // ── SORTABLE ──────────────────────────────────────────
        initSortable() {
            if (typeof Sortable === 'undefined') return;
            document.querySelectorAll('.pb-children-area, #pb-canvas').forEach(el => {
                if (el._sortable) { el._sortable.destroy(); el._sortable = null; }
            });

            window.__pbSortableInstances = [];
            const setup = (el) => {
                el._sortable = new Sortable(el, {
                    // 🐛🔴 رفع تصمیم معماری (۲۰۲۶-۰۸-۲۶، ادامه ۱۰۵) — قبلاً
                    // یک رشته‌ی ساده (`'pb-containers'`) بود، یعنی هر لیست
                    // (کانواس ریشه + هر children-area) هم می‌تونست از خودش
                    // خارج بده هم از هر لیست دیگه‌ای بگیره — دقیقاً همون
                    // چیزی که «کشیدن کانتینر داخل یک کانتینر همسایه» رو
                    // ممکن می‌کرد. مشکل: چون هر کانتینر خودش یک
                    // .pb-children-area تقریباً هم‌اندازه‌ی کل بدنه‌ش داره،
                    // در عمل تقریباً **هر** حرکت ماوس روی/نزدیک یک همسایه
                    // (نه فقط قصد آگاهانه‌ی «بذار داخلش») باعث می‌شد
                    // evt.to مدام بین لیست اصلی و children-area همسایه
                    // نوسان کنه — دقیقاً همون چیزی که دیتای واقعی کنسول
                    // کاربر (ادامه ۱۰۳) نشون داد (newIndex خارج از بازه).
                    // رفع «حاشیه‌ی امن ۲۵٪» ادامه ۱۰۳ این نوسان رو کم نکرد؛
                    // با تست زنده‌ی کاربر بدتر شد: خط راهنما اصلاً برای
                    // کانتینرها نشون داده نمی‌شد (چون تقریباً هر onMove رد
                    // می‌شد)، درگ وسط راه رها می‌شد، و فقط یک جهت جواب
                    // می‌داد — یعنی خودِ نوسان مداوم evt.to (نه فقط محاسبه‌ی
                    // نادرست موقعیت) داشت state داخلی SortableJS رو ناپایدار
                    // می‌کرد. طبق تأیید قبلی کاربر («اولویت هر دو، ولی اگر
                    // واقعاً نشد، فقط جابجایی کنار هم») تصمیم گرفته شد:
                    // «کشیدن به داخل یک لیست دیگه» کاملاً غیرفعال بشه —
                    // put:false یعنی هیچ لیستی دیگه نمی‌تونه از لیست دیگه‌ای
                    // چیزی بپذیره، پس evt.to همیشه دقیقاً همون evt.from
                    // می‌مونه، بدون نیاز به هیچ چک هندسی دستی توی onMove.
                    // جابجایی کنار هم (همون لیست) کاملاً دست‌نخورده می‌مونه —
                    // put/pull فقط انتقال **بین** دو نمونه‌ی جدای Sortable
                    // رو کنترل می‌کنن، نه ری‌اردر داخل یک لیست.
                    group: { name: 'pb-containers', put: false },
                    handle: '.pb-drag-handle',
                    // 🐛🔴 ریشه‌ی واقعی «همیشه آخر می‌ره» پیدا شد (۲۰۲۶-۰۸-۲۶،
                    // ادامه ۱۰۷ — این‌بار با دیتای واقعیِ کنسول کاربر، نه
                    // حدس). بدون `draggable`، SortableJS پیش‌فرض هر فرزند
                    // مستقیم لیست رو (حتی اگه با `filter` غیرقابل‌درگ باشه)
                    // جزو شمارش ایندکس داخلیش حساب می‌کنه. با خوندن مستقیم
                    // DOM واقعی یک ردیف ۴کانتینری تأیید شد: هر
                    // .pb-children-area بین هر کانتینر یک `<template>` خالی
                    // (لنگر x-for خودِ Alpine) داره + یک `.pb-col-empty-add`
                    // (دکمه‌ی «افزودن ستون») همیشه به‌عنوان اولین فرزند —
                    // یعنی برای یک ردیف با فقط ۴ کانتینر واقعی، لیست واقعیِ
                    // فرزندان مستقیم ۱۲ عضوه، نه ۴. SortableJS این
                    // `.pb-col-empty-add` رو (چون فیلتر نشده) به‌عنوان
                    // «ایندکس ۰» حساب می‌کرد — یعنی هر کانتینر واقعی همیشه
                    // یک واحد جابه‌جا از ایندکس واقعی خودش (توی دیتای ما)
                    // فاصله داشت، و در انتهای درگ، `newIndex` می‌تونست
                    // مستقیماً از بازه‌ی مجاز خارج بشه (دقیقاً دیتای واقعی:
                    // newIndex:4 روی یک لیست ۴تایی) — یعنی همیشه بعد از
                    // آخرین آیتم واقعی می‌نشست. رفع: `draggable` صریح فقط
                    // خودِ عناصر واقعی (کانتینر/ویجت، یا برای کانواس ریشه
                    // — که خودِ data-container-id یک سطح پایین‌تر از
                    // .pb-root-fragmentه — خودِ wrapper) رو به SortableJS
                    // معرفی می‌کنه؛ هر template/دکمه/عنصر تزئینی دیگه‌ای
                    // کاملاً از شمارش و از هدف‌گیریِ درگ خارج می‌مونه.
                    //
                    // 🐛🔴 رفع بعدی (۲۰۲۶-۰۸-۲۶، ادامه ۱۱۳) — این انتخاب
                    // (`[data-container-id]`) هنوز مبهم بود: کانتینرهای
                    // تودرتو، خودِ .pb-container-wrapper داخلیشون هم دوباره
                    // همون data-container-id رو تکرار می‌کنه (برای querySelector
                    // راحت‌تر جاهای دیگه‌ی کد) — تأیید مستقیم شد که
                    // handle.closest('[data-container-id]') به همین
                    // .pb-container-wrapper داخلی گیر می‌کرد، نه به خودِ آیتم
                    // واقعیِ لیست (فرزند مستقیم .pb-children-area) — و چون
                    // اون یکی فرزند مستقیم لیست نیست، SortableJS هیچ‌وقت
                    // onStart رو فایر نمی‌کرد (تأیید شد با toast تشخیصی
                    // خودِ کاربر: mousedown درست به دستگیره می‌خورد، ولی
                    // درگ SortableJS هیچ‌وقت واقعاً شروع نمی‌شد). رفع قطعی:
                    // خودِ فرزند مستقیم x-for (در container-node.blade.php)
                    // یک کلاس اختصاصی و بدون‌ابهام گرفت (pb-sort-item) که
                    // هیچ عنصر دیگه‌ای (نه .pb-container-wrapper، نه
                    // .pb-widget-wrapper) نداره.
                    draggable: '.pb-sort-item, .pb-root-fragment',
                    filter: '.pb-resize-handle, .pb-element-item',
                    preventOnFilter: true,
                    animation: 150,
                    ghostClass: 'pb-ghost',
                    chosenClass: 'pb-chosen',
                    dragClass: 'pb-dragging',
                    // ⚠️ The previous two attempts (direction function,
                    // swapThreshold/invertSwap tuning) did NOT fix it per
                    // live user testing — both were tuning parameters of
                    // native HTML5 drag-and-drop, which was still the actual
                    // engine running underneath. Native DnD is a well-known
                    // source of exactly these symptoms (dragover/dragenter/
                    // dragleave firing repeatedly as the pointer crosses
                    // CHILD elements of a drop zone, not just the zone
                    // itself — especially with nested/grouped drop targets
                    // like this project's shared 'pb-containers' group
                    // spanning the root canvas and every nested children-
                    // area) — the browser's own DnD state machine, not
                    // anything tunable via SortableJS options. forceFallback
                    // makes SortableJS handle the whole drag with its own
                    // mouse/pointer event logic instead of native DnD —
                    // fallbackOnBody was already set (pre-existing) but had
                    // no effect without this, since fallback mode never
                    // actually engaged while native DnD was available.
                    forceFallback: true,
                    // 🐛🔴🔴 ادامه ۱۱۵ — رفع «ادامه ۱۱۴» (`fallbackOnBody:false`)
                    // غلط بود و دقیقاً همون باگ عددی قدیمی (newIndex:4 روی یک
                    // ردیف ۴تایی، «همیشه آخر می‌ره») رو دوباره برگردوند —
                    // با دیتای واقعی کاربر (که هنوز پر از همون exceptionها هم
                    // بود، یعنی fallbackOnBody:false اصلاً خطاها رو هم رفع
                    // نکرده بود) پیدا شد، نه حدس: کلون شبح (`.sortable-fallback`)
                    // دقیقاً همون کلاس `pb-sort-item` رو (از خودِ آیتم اصلی)
                    // به ارث می‌بره؛ با `fallbackOnBody:false`، این کلون به‌جای
                    // اینکه بیرون از لیست بره، به‌عنوان یک عضو پنجم واقعی
                    // *داخل همون* `.pb-children-area` می‌شینه — یعنی حین درگ،
                    // selector `draggable:'.pb-sort-item, ...'` بالا یک آیتم
                    // اضافه (شبح) رو هم می‌شمرد، دقیقاً همون کلاس باگ ادامه
                    // ۱۰۷ (`.pb-col-empty-add`/`<template>` که ایندکس رو یک
                    // واحد جابجا می‌کرد) با یک منبع جدید. علاوه بر این، محل
                    // فیزیکی کلون هیچ‌وقت علت واقعی خطاهای Alpine نبود —
                    // چون کلون با `cloneNode` مستقیم و بیرون از ردیابی داخلی
                    // x-for ساخته می‌شه، صرف‌نظر از این‌که کجای DOM بشینه
                    // (حتی داخل خودِ لیست x-for شده)، هیچ‌وقت به scope واقعی
                    // n0/n0Idx دسترسی نداره — برای همین با fallbackOnBody:false
                    // هم دقیقاً همون‌قدر خطا می‌اومد. رفع نهایی: fallbackOnBody
                    // به true (پیش‌فرض قبلی) برگشت تا کلون از داخل لیست خارج
                    // بشه و ایندکس واقعی خراب نکنه؛ مشکل Alpine هم با
                    // `onClone` زیر (نه با جابجایی محل کلون) مستقیماً حل شد —
                    // خودِ کلون قبل از درج به DOM با `x-ignore` علامت‌گذاری
                    // می‌شه تا Alpine اصلاً سعی نکنه پردازشش کنه.
                    fallbackOnBody: true,
                    onClone: (evt) => {
                        // Alpine's mutation observer will otherwise try to
                        // bind this raw clone's untouched x-directives
                        // (:data-container-id="n0.id", :style="...", etc.)
                        // — x-ignore tells it to skip this element and its
                        // whole subtree entirely, no matter where it ends up.
                        evt.clone.setAttribute('x-ignore', '');
                    },
                    // 🐛🔴 ادامه ۱۱۶ — این سه‌تا (swapThreshold:0.5 +
                    // invertSwap:true + invertedSwapThreshold:0.5) از ادامه
                    // ۳۲ (خیلی قبل‌تر از کشف باگ‌های واقعی axis/put/draggable/
                    // clone) به‌صورت حدسی تنظیم شده بودن و بعدش هیچ‌وقت
                    // دوباره بررسی نشدن. خودِ دیتای واقعی onMove که کاربر
                    // فرستاد این رو مستقیم ثابت می‌کنه: برای یک related واحد،
                    // willInsertAfter مدام بین true/false در حال نوسان بود
                    // (ده‌ها بار پشت‌سرهم) — این دقیقاً امضای شناخته‌شده‌ی
                    // ناپایداری invertSwap با threshold پایین روی یک لیست
                    // بدون gap (لبه‌به‌لبه)؛ swap zone معکوس با آستانه‌ی ۰.۵
                    // روی این چیدمان عملاً یک ناحیه‌ی نامعین/نوسانی می‌سازه.
                    // این نوسان مداوم دقیقاً همون «چشمک زدن» گزارش‌شده است —
                    // مستقل از باگ کلون Alpine که در ادامه ۱۱۵ رفع شد (کاربر
                    // تأیید کرد بعد از اون رفع هم چشمک زدن بدتر شده، نه بهتر
                    // — یعنی ریشه‌ی چشمک زدن از اول جای دیگه‌ای بوده، نه
                    // خطاهای Alpine). رفع: برگشت به پیش‌فرض واقعی خودِ
                    // SortableJS (swapThreshold:1, invertSwap:false) — همون
                    // پیکربندی استاندارد و پرکاربردترین حالتی که برای لیست‌های
                    // RTL/بدون‌gap در جامعه‌ی SortableJS تست‌شده و پایداره.
                    // هیچ خط سفارشی‌ای اینجا نمی‌ذاریم؛ نبودشون یعنی دقیقاً
                    // مقادیر پیش‌فرض داخلی خودِ کتابخونه اعمال می‌شه.
                    // Without this, SortableJS auto-detects row vs. column
                    // from the FIRST TWO existing children's bounding boxes
                    // — a heuristic that gets it wrong for a flex-wrap:nowrap
                    // row with 0 gap, and once direction is wrong, its
                    // swap-zone math is wrong on every subsequent move.
                    // getListAxis() (defined below, shared with the drop-
                    // indicator line) reads the real computed axis — but
                    // ONLY trusts flex-direction when the list is actually
                    // display:flex. #pb-canvas (the root container list) is
                    // display:block, not flex — its children (.pb-root-
                    // fragment wrappers) just stack top-to-bottom in normal
                    // block flow, yet getComputedStyle still reports the
                    // CSS-spec DEFAULT flex-direction value ('row') even on
                    // a non-flex element. The old version here read that
                    // default row value blindly and told SortableJS the
                    // root list was HORIZONTAL when it's actually vertical
                    // — a real, verified bug (found 2026-08-26, before any
                    // live-drag test) likely responsible for the reported
                    // "drag exits mid-way" / "only moves left, not right"
                    // symptoms, since every swap-zone calculation for
                    // root-level reordering was running on the wrong axis.
                    direction: (evt, target) => {
                        const list = (target && target.parentElement) || evt.to;
                        return this.getListAxis(list);
                    },
                    // DIAGNOSTIC — temporary, remove once reordering is
                    // confirmed fixed. Two prior fix attempts (direction
                    // function; swapThreshold/invertSwap; forceFallback)
                    // could not be verified in this sandbox (no real mouse
                    // available) and per live user testing did not actually
                    // fix "always ends up last / nests into the wrong
                    // container". Logging exactly what SortableJS computes
                    // on each move, in the user's own real browser, replaces
                    // guessing with real data.
                    onMove: (evt) => {
                        if (evt.dragged && evt.to && evt.dragged.contains(evt.to)) {
                            this.hideDropIndicatorBox();
                            return false;
                        }
                        // 🐛🔴 چک هندسی «حاشیه‌ی امن ۲۵٪» که این‌جا بود (ادامه
                        // ۱۰۳) حذف شد — طبق تست زنده‌ی کاربر (ادامه ۱۰۵) نه
                        // فقط رفع نمی‌کرد، بلکه بدتر می‌کرد: خط راهنما اصلاً
                        // برای کانتینرها نشون داده نمی‌شد و درگ وسط راه رها
                        // می‌شد — چون evt.to همچنان مدام بین لیست اصلی و
                        // children-area یک همسایه نوسان می‌کرد (خودِ نوسان،
                        // نه فقط محاسبه‌ی موقعیت غلط، ناپایدار می‌کرد)؛ فقط
                        // این‌بار onMove هم مدام false برمی‌گردوند. ریشه‌ی
                        // این نوسان در سطح `group` رفع شد (پایین‌تر همین
                        // فایل، `put:false`) — دیگه اصلاً امکان نداره evt.to
                        // چیزی جز evt.from بشه، پس این چک اینجا لازم نیست.
                        // ادامه ۱۲۴ — خط راهنما دیگه از computeSortableDropLine
                        // (که evt.related/willInsertAfter خودِ SortableJS رو
                        // می‌خوند — دقیقاً همون سیگنال نوسانی‌ای که باعث
                        // پرش خط می‌شد) نمیاد. الان هم راهنما هم ایندکس نهایی
                        // از یک محاسبه‌ی واحد و پایدار (فقط مختصات واقعی موس)
                        // میان — هر دو همیشه دقیقاً با هم هماهنگن.
                        // ادامه ۱۲۵ — طبق درخواست صریح کاربر، خط نازک با یک
                        // باکس تمام‌رنگ (نیمه‌شفاف، دقیقاً هم‌اندازه‌ی خودِ
                        // کانتینر در حال کشیدن) جایگزین شد — پرش‌های ریز خط
                        // باریک وقتی به یک ناحیه‌ی بزرگ‌تر تبدیل بشه دیگه
                        // اصلاً قابل‌حس نیست، و محل دقیق نشستن هم خیلی
                        // واضح‌تر دیده می‌شه.
                        const oe = evt.originalEvent;
                        if (evt.to && oe && typeof oe.clientX === 'number') {
                            const draggedId = evt.dragged?.dataset?.containerId;
                            if (draggedId) {
                                const result = this.computeManualDropIndex(evt.to, draggedId, oe.clientX, oe.clientY);
                                this.showDropIndicatorBox(result.box);
                                this._lastManualDrop = { listEl: evt.to, draggedId, index: result.index };
                            } else {
                                this.hideDropIndicatorBox();
                            }
                        } else {
                            this.hideDropIndicatorBox();
                        }
                        // 🐛🔴 ادامه ۱۲۶ — ریشه‌ی واقعیِ سه نشونه‌ی تازه‌ی
                        // کاربر («هنوز کمی پرش هست»، «فقط چپ کار می‌کنه نه
                        // راست»، «باکس دقیق نیست»): تا همین‌جا onMove فقط
                        // برای حالت تودرتوی خودش صریحاً false برمی‌گردوند —
                        // در بقیه‌ی موارد (undefined) موتور swap داخلی خودِ
                        // SortableJS هنوز اجازه داشت خودِ کانتینر واقعی
                        // (evt.item، با opacity:0.9 نه display:none — تعریف
                        // .pb-dragging بالای همین فایل) رو زنده و پشت‌سرهم
                        // توی DOM جابه‌جا کنه؛ ما فقط نتیجه‌ی نهایی‌ش رو
                        // (توی onEnd) نادیده می‌گرفتیم، نه خودِ این جابه‌جایی
                        // زنده رو. یعنی `kids` که computeManualDropIndex
                        // ازش می‌خونه، هر لحظه زیر پامون عوض می‌شد —
                        // دقیقاً همون «هدف متحرک» که هم باعث پرش (چیدمان
                        // کل ردیف با هر swap داخلی دوباره reflow می‌شد)، هم
                        // عدم‌دقت باکس (روی یک DOM قدیمی‌تر از لحظه‌ی
                        // واقعی محاسبه می‌شد) می‌شد؛ نامتقارنی چپ/راست هم
                        // احتمالاً از همون منطق swap/threshold داخلی خودِ
                        // SortableJS میومد (که دیگه اصلاً نباید روش حساب
                        // کنیم). رفع: onMove از این به بعد **همیشه** false
                        // برمی‌گردونه — یعنی SortableJS دیگه هیچ‌وقت خودش
                        // چیزی رو توی DOM جابه‌جا نمی‌کنه؛ evt.item دقیقاً
                        // توی همون جای اولش (فقط با opacity کمتر) بی‌حرکت
                        // می‌مونه تا لحظه‌ی رها کردن. false برگردوندن فقط
                        // یعنی «این swap خاص رو انجام نده» — نه لغو خودِ
                        // درگ؛ onMove هنوز با هر حرکت موس صدا زده می‌شه،
                        // ghost هنوز دنبال موس میاد، و onEnd هم مثل قبل
                        // فقط از `this._lastManualDrop` (نه از جای واقعی
                        // evt.item توی DOM) استفاده می‌کنه — پس بی‌حرکت
                        // موندن evt.item هیچ اثری روی نتیجه‌ی نهایی نداره،
                        // فقط باعث می‌شه هندسه‌ی همسایه‌ها (که باکس روش
                        // حساب می‌شه) کاملاً پایدار بمونه.
                        return false;
                    },
                    onStart: (evt) => {
                        // 🐛🔴 ادامه ۱۲۲ — ریشه‌ی واقعیِ سیل خطاهای Alpine
                        // («n0 is not defined»، ده‌ها بار پشت‌سرهم، دقیقاً از
                        // لحظه‌ی onStart به بعد) پیدا شد — با خوندن مستقیم
                        // سورس خودِ SortableJS، نه حدس. رفع «ادامه ۱۱۵»
                        // (`onClone`) روی `cloneEl` (کلون جدای «جاماندن سرِ
                        // جای اصلی»، فقط وقتی removeCloneOnHide=false فعاله
                        // — پیش‌فرض false، پس عملاً هیچ‌وقت دیده نمی‌شد) کار
                        // می‌کرد؛ ولی چیزی که موس واقعاً دنبالش می‌کنه
                        // (`ghostEl`، همون کلاس `.sortable-fallback` توی
                        // خطاهای واقعی کاربر) از یک `dragEl.cloneNode(true)`
                        // کاملاً جدا و بدون هیچ callback/event عمومی ساخته
                        // می‌شه (`_appendGhost()` در سورس SortableJS) — یعنی
                        // `onClone` اصلاً روش صدا زده نمی‌شه، هیچ‌وقت.
                        // تأیید مستقیم از خودِ سورس: `_dragStarted()` اول
                        // `_appendGhost()` رو صدا می‌زنه (که `Sortable.ghost`
                        // رو ست می‌کنه)، *بعدش* رویداد 'start' (همین onStart)
                        // رو dispatch می‌کنه — یعنی دقیقاً همین لحظه،
                        // `Sortable.ghost` از قبل وجود داره. چون این همه‌ش
                        // synchronous‌ه (نه یک تایمر/promise)، اینجا x-ignore
                        // گذاشتن حتماً *قبل* از اینکه MutationObserver خودِ
                        // آلپاین (که همیشه async/microtask‌ه) فرصت پردازش
                        // این نود تازه‌ساخته‌شده رو پیدا کنه اجرا می‌شه —
                        // یعنی آلپاین اصلاً هیچ‌وقت این کلون رو نمی‌بینه.
                        if (Sortable.ghost) Sortable.ghost.setAttribute('x-ignore', '');
                        // ادامه ۱۲۸ — کاربر تأیید کرد جابجایی کانتینر (بعد از
                        // ادامه‌های ۱۲۳ تا ۱۲۷) بالاخره واقعاً درست کار می‌کنه؛
                        // با اجازه‌ی صریح («اگر باگ خطرناکی تو کل کانتینر
                        // دیدی رفعش کن») این audit دو چیز رو پیدا کرد.
                        //
                        // ۱. باگ واقعی و خطرناک: `_lastManualDrop` هیچ‌وقت
                        // اینجا (شروع یک درگ تازه) پاک نمی‌شد. اگه یک درگ
                        // بدون هیچ حرکت واقعی موس کامل بشه (مثلاً یک کلیک
                        // ساده روی همون دستگیره‌ای که هم درگ هم باز کردن
                        // تنظیمات رو مدیریت می‌کنه — onMove هیچ‌وقت فایر
                        // نمی‌شه)، onEnd بدون این پاک‌سازی از یک
                        // `_lastManualDrop` باقی‌مونده از **آخرین درگ واقعی
                        // قبلی** (روی یک آیتم کاملاً متفاوت) استفاده می‌کرد —
                        // یعنی یک کلیک ساده‌ی بی‌ضرر می‌تونست بی‌صدا یک
                        // کانتینر نامرتبط رو به یک موقعیت قدیمی جابجا کنه،
                        // بلافاصله هم autosave بشه. رفع شد در دو لایه: اینجا
                        // پاک می‌شه (شروع تمیز هر درگ)، و در onEnd هم چک
                        // می‌شه که draggedId واقعاً با drop.draggedId یکی
                        // باشه (لایه‌ی دوم محافظت).
                        this._lastManualDrop = null;
                        // ۲. لاگ‌های تشخیصی onStart/onMove/onEnd (توست‌های
                        // 🟢/🔵 + console.log هر move) که برای پیدا کردن این
                        // مسیر لازم بودن، حالا که مشکل تأیید-شده رفع شده،
                        // حذف شدن — طبق همون کامنت اصلی‌شون («temporary,
                        // remove once reordering is confirmed fixed»).
                        if (evt.item) {
                            this._draggedSize = { width: evt.item.offsetWidth, height: evt.item.offsetHeight };
                        }
                        this._isDragging = true;
                        document.body.classList.add('pb-drag-active');
                    },
                    onEnd: (evt) => {
                        this._isDragging = false;
                        document.body.classList.remove('pb-drag-active');
                        this.hideDropIndicatorBox();
                        // ادامه ۱۲۳ — دیگه به DOM نهایی‌ای که خودِ SortableJS
                        // ساخته (syncOrderFromDOM) اعتماد نمی‌کنیم، چون تأیید
                        // شد گاهی خودش هم غلطه، نه فقط عددهای گزارشیش. آخرین
                        // موقعیت محاسبه‌شده‌ی خودمون (از روی مختصات واقعی
                        // موس، در هر onMove آپدیت شده) رو مستقیم روی خودِ
                        // آرایه‌ی دیتا اعمال می‌کنیم — بدون خوندن DOM.
                        const drop = this._lastManualDrop;
                        this._lastManualDrop = null;
                        const draggedId = evt.item?.dataset?.containerId;
                        // ادامه ۱۲۸ — چک صریح drop.draggedId === draggedId:
                        // لایه‌ی دوم محافظت در برابر اعمال یک موقعیت
                        // محاسبه‌شده‌ی باقی‌مونده از یک آیتم/درگ متفاوت.
                        const dropMatchesDragged = !!(drop && draggedId && drop.draggedId === draggedId);
                        const arr = dropMatchesDragged ? this.getArrayForListEl(drop.listEl) : null;
                        if (dropMatchesDragged && arr) {
                            const curIdx = arr.findIndex(c => c.id === draggedId);
                            if (curIdx !== -1) {
                                const [node] = arr.splice(curIdx, 1);
                                const insertAt = Math.max(0, Math.min(drop.index, arr.length));
                                arr.splice(insertAt, 0, node);
                            } else {
                                console.error('[pb-sortable] manual reorder: dragged item not found in target array, no change applied');
                            }
                        }
                        // نبود drop معتبر (مثلاً یک کلیک ساده بدون هیچ حرکت
                        // واقعی موس، پس onMove هیچ‌وقت فایر نشد) کاملاً
                        // طبیعیه — نباید خطا لاگ بشه، فقط بی‌صدا هیچ تغییری
                        // اعمال نمی‌شه.
                        this.saveHistory('جابجایی');
                        this.isDirty = true;
                        this.refreshSortable();
                        // SortableJS normally clears ghostClass/chosenClass/
                        // dragClass itself, but the native-DnD/SortableJS
                        // disable-toggle handoff (initElementPanelDrag) can
                        // leave one stuck in edge cases — cheap extra safety net.
                        this.clearDragArtifacts();
                    }
                });
                window.__pbSortableInstances.push(el._sortable);
            };

            // کانواس نسخه‌ی ۲ (iframe) #pb-canvas ندارد ⇒ Sortable با null خطا می‌داد و بقیه‌ی init را می‌کشت
            const canvasEl = document.getElementById('pb-canvas');
            if (canvasEl) setup(canvasEl);
            document.querySelectorAll('.pb-children-area').forEach(setup);
        },

        refreshSortable() {
            this.$nextTick(() => this.initSortable());
        },

        // ⚠️ CRITICAL SAFETY NET — added after a confirmed real data-loss
        // incident: this function reads the CURRENT DOM after a drag and
        // wholesale REPLACES this.config.containers with whatever it found.
        // Its job is to capture reordering, not to redefine which
        // containers exist — but it had zero protection against a DOM read
        // that comes back incomplete (a drag ending mid-animation, a race
        // with Alpine's own re-render, or literally any transient DOM
        // inconsistency at the exact moment onEnd fires — all realistic
        // given container drag-reordering is separately known to still be
        // unreliable). Confirmed live: page 114 went from 3 root containers
        // to 1 with no explicit delete action from either the user or any
        // of this session's own test code — the only mechanism in the
        // entire codebase that can shrink config.containers wholesale,
        // outside of deleteContainer()'s explicit single-node splice, is
        // this unconditional assignment, immediately followed by autoSave()
        // persisting the impoverished result to the database with no
        // undo. Now compares total node counts (recursive, both containers
        // and widgets) before trusting a DOM-read result — a result with
        // FEWER nodes than the data already has is refused rather than
        // applied, since that pattern only ever indicates a bad read, never
        // a legitimate user action (real deletion goes through
        // deleteContainer(), never through this function).
        syncOrderFromDOM() {
            const countNodes = (list) => (list || []).reduce(
                (sum, n) => sum + 1 + countNodes(n.children), 0
            );
            const readList = (el) => {
                const items = [];
                const collectNodes = (parent) => {
                    for (const child of parent.children) {
                        if (child.dataset && child.dataset.containerId) {
                            items.push(child);
                        } else if (child.style && child.style.display === 'contents') {
                            collectNodes(child);
                        } else if (child.classList && child.classList.contains('pb-root-fragment')) {
                            collectNodes(child);
                        }
                    }
                };
                collectNodes(el);
                return items.map(node => {
                    const id = node.dataset.containerId;
                    const found = this.findContainer(id);
                    if (found) {
                        const childArea = node.querySelector('.pb-children-area');
                        if (childArea && childArea.querySelector(':scope > template')) {
                            found.children = readList(childArea);
                        }
                    }
                    return found;
                }).filter(Boolean);
            };
            const newContainers = readList(document.getElementById('pb-canvas'));
            const oldCount = countNodes(this.config.containers);
            const newCount = countNodes(newContainers);
            if (newCount < oldCount) {
                console.error(
                    `[pb] syncOrderFromDOM refused to apply: DOM read found ${newCount} node(s) but the data model has ${oldCount}. ` +
                    'This means a drag left the DOM in an inconsistent state — applying it would have silently deleted content. ' +
                    'The data model was left untouched; please check the drag result and undo/redo/reload if the canvas looks wrong.'
                );
                this.showToast('جابجایی ناقص انجام شد — برای جلوگیری از حذف داده، تغییری اعمال نشد. لطفاً دوباره امتحان کنید.', 'error');
                return;
            }
            // ⚠️ تشخیصی موقت (۲۰۲۶-۰۸-۲۶، ادامه ۱۰۶) — همون دلیل onStart
            // بالا: نشون می‌ده syncOrderFromDOM() واقعاً چه ترتیبی رو از
            // DOM خونده و قراره در دیتای واقعی ذخیره بشه، فارغ از هر
            // مشکلی که ممکنه توی خودِ SortableJS اتفاق بیفته.
            console.log('[pb-sortable] syncOrderFromDOM result ' + JSON.stringify(
                newContainers.map(c => c.id)
            ));
            this.config.containers = newContainers;
        },

        // ── RESIZE ────────────────────────────────────────────
        initResize() {
            if (typeof interact === 'undefined') return;
            interact('.pb-resize-handle').unset();

            interact('.pb-resize-handle').draggable({
                listeners: {
                    start: (event) => {
                        const h = event.target;
                        h.classList.add('active');
                        h._leftEl = document.querySelector(`[data-container-id="${h.dataset.leftId}"]`);
                        h._rightEl = document.querySelector(`[data-container-id="${h.dataset.rightId}"]`);
                        if (!h._leftEl || !h._rightEl) return;
                        h._parentWidth = (h.closest('.pb-children-area') || h.parentElement).offsetWidth;
                        h._leftStartW = h._leftEl.offsetWidth;
                        h._rightStartW = h._rightEl.offsetWidth;
                        h._totalStartW = h._leftStartW + h._rightStartW;
                        // 🐛🔴 ادامه ۱۱۷ — گارد `_isResizing` مسدود می‌کرد که
                        // MutationObserver وسط یک resize فعال، interact.js رو
                        // rebind کنه (بالاتر، init()). این‌جا خودِ پرچم ست
                        // می‌شه — تنها نقطه‌ای که resize واقعاً شروع می‌شه.
                        this._isResizing = true;
                        console.log('[pb-resize] start ' + JSON.stringify({
                            left: h.dataset.leftId, right: h.dataset.rightId,
                            parentWidth: h._parentWidth, leftStartW: h._leftStartW, rightStartW: h._rightStartW,
                            clientX: event.clientX, clientY: event.clientY, page0X: event.page0?.x, page0Y: event.page0?.y
                        }));
                    },
                    move: (event) => {
                        const h = event.target;
                        if (!h._leftEl || !h._rightEl) return;
                        // 🐛🔴 ادامه ۱۲۱ — «این اصلاً رفتار دستگیره نیست،
                        // فقط کلیک کردن سایز رو عوض می‌کنه». چون
                        // interact.js هیچ آستانه‌ی پیش‌فرضی برای «چقدر
                        // حرکت = واقعاً درگ» نداره، حتی یک pointerdown+
                        // pointerup با ۱px (یا حتی ۰px، فقط لرزش طبیعی
                        // دست) جابجایی، یک `move` واقعی صدا می‌زد و
                        // بلافاصله یک تغییر عرض واقعی (هرچند خیلی کوچیک)
                        // اعمال می‌کرد — یعنی از دید کاربر، «کلیک» به‌تنهایی
                        // کافی بود عرض عوض بشه. رفع: تا وقتی جابجایی کل
                        // (از لحظه‌ی start) کمتر از یک آستانه‌ی کوچیک
                        // (۴px) نشده، اصلاً هیچ تغییری (نه style، نه لاگ)
                        // اعمال نمی‌شه — دقیقاً مثل یک دستگیره‌ی واقعی که
                        // باید واقعاً بکشیش تا کاری بکنه، نه فقط لمسش کنی.
                        const totalDx = event.clientX - event.clientX0;
                        if (Math.abs(totalDx) < 4) return;
                        const parentWidth = h._parentWidth;
                        // 🐛🔴 ادامه ۱۱۷ — قبلاً هر move از `offsetWidth`ی
                        // *زنده*ی همون لحظه (که خودِ move قبلی نوشته بود) +
                        // فقط `dx` افزایشی (نسبت به move قبلی) شروع می‌کرد —
                        // یعنی هر move به نتیجه‌ی move قبل از خودش وابسته
                        // بود، نه به یک نقطه‌ی مرجع ثابت. اگه هر چیز دیگه‌ای
                        // (یک re-render آلپاین، یک رویداد گم‌شده، هر
                        // تداخلی) بین دو move این `offsetWidth` رو از چیزی که
                        // خودمون فکر می‌کردیم نوشتیمش جابه‌جا می‌کرد، خطا
                        // برای همیشه توی محاسبات بعدی می‌موند و رشد می‌کرد.
                        // رفع: هر move مستقیم از baseline ثابتِ لحظه‌ی start
                        // (`_leftStartW`/`_rightStartW`) + کل جابه‌جایی
                        // *مطلق* موس نسبت به همون لحظه (نه نسبت به move قبلی)
                        // محاسبه می‌شه — یعنی هر move کاملاً مستقل و
                        // self-correcting‌ه، بدون هیچ وابستگی زنجیره‌ای به
                        // move های قبل از خودش.
                        let newLeftPx = h._leftStartW + totalDx;
                        let newRightPx = h._rightStartW - totalDx;
                        const minPx = parentWidth * 0.10;
                        if (newLeftPx < minPx) { newLeftPx = minPx; newRightPx = h._totalStartW - minPx; }
                        if (newRightPx < minPx) { newRightPx = minPx; newLeftPx = h._totalStartW - minPx; }
                        const leftPct = Math.round((newLeftPx / parentWidth) * 100);
                        // 🐛🔴 باگ واقعی پیدا شد (۲۰۲۶-۰۸-۲۶، ادامه ۱۰۹ — مستقیم
                        // از دیتای واقعی کنسول کاربر، نه حدس). `100 - leftPct`
                        // فقط وقتی درسته که این دو ستون **کل** عرض ردیف رو با هم
                        // پر کرده باشن (یعنی مجموع دو ستون = ۱۰۰٪). توی یک ردیف
                        // ۴ستونه (هر کدوم ۲۵٪)، این دو ستونِ کنار دستگیره فقط
                        // مجموعاً ۵۰٪ از عرض ردیف رو دارن، نه ۱۰۰٪. رفع: rightPct
                        // هم دقیقاً مثل leftPct، مستقل و از روی عرض واقعی خودش
                        // محاسبه می‌شه، نه از تفریق از ۱۰۰.
                        const rightPct = Math.round((newRightPx / parentWidth) * 100);
                        console.log('[pb-resize] move ' + JSON.stringify({
                            totalDx, parentWidth, newLeftPx, newRightPx, leftPct, rightPct
                        }));
                        // Set both width and flex-basis for live visual feedback:
                        // flexGrow-flagged children (Phase 1 preset children) are
                        // sized via flex-basis, which wins over width on a flex
                        // item — setting only width would silently no-op the drag
                        // for those. Non-flexGrow children ignore the flex-basis
                        // set here since they don't use it once Alpine re-renders.
                        h._leftEl.style.width = leftPct + '%';
                        h._leftEl.style.flexBasis = leftPct + '%';
                        h._rightEl.style.width = rightPct + '%';
                        h._rightEl.style.flexBasis = rightPct + '%';
                        h._pendingLeft = leftPct;
                        h._pendingRight = rightPct;
                    },
                    end: (event) => {
                        const h = event.target;
                        h.classList.remove('active');
                        this._isResizing = false;
                        console.log('[pb-resize] end ' + JSON.stringify({
                            pendingLeft: h._pendingLeft, pendingRight: h._pendingRight
                        }));
                        if (h._pendingLeft == null) return;
                        const leftC = this.findContainer(h.dataset.leftId);
                        const rightC = this.findContainer(h.dataset.rightId);
                        if (leftC) leftC.layout.width = { value: h._pendingLeft, unit: '%' };
                        if (rightC) rightC.layout.width = { value: h._pendingRight, unit: '%' };
                        this.saveHistory('کانتینر عرض ویرایش‌شده');
                        this.isDirty = true;
                        h._pendingLeft = null; h._pendingRight = null;
                    }
                },
                lockAxis: 'x'
            });
        },

        refreshResize() {
            this.$nextTick(() => this.initResize());
        },

        // ── CONTAINER CRUD ────────────────────────────────────
        addContainer(parentId = null) {
            // Cross-system mutual exclusion (BUILDER-AUDIT.md 1.1): this old
            // per-node picker and the new global chooser are two different
            // "structure choosers" over the same canvas — opening one must
            // close the other, not just instances of itself.
            this.chooser.open = false;
            const newContainer = this.defaultContainer();
            if (parentId) {
                const parent = this.findContainer(parentId);
                if (parent) {
                    parent.children.push(newContainer);
                }
            } else {
                this.config.containers.push(newContainer);
            }
            // Claims the single-instance picker slot — this new, empty node
            // is now the only one whose picker is visible, closing whatever
            // else was open (BUILDER-AUDIT.md defect 1.1).
            this.activeStructurePickerId = newContainer.id;
            this.saveHistory('کانتینر افزوده‌شده');
            this.isDirty = true;
            this.refreshSortable();
            this.$nextTick(() => this.selectContainer(newContainer.id));
        },

        addChildContainer(parentId) {
            this.addContainer(parentId);
        },

        addGrid(parentId = null) {
            this.chooser.open = false;
            const newGrid = this.defaultGrid();
            if (parentId) {
                const parent = this.findContainer(parentId);
                if (parent) parent.children.push(newGrid);
            } else {
                this.config.containers.push(newGrid);
            }
            this.activeStructurePickerId = newGrid.id;
            this.saveHistory('شبکه (Grid) افزوده‌شده');
            this.isDirty = true;
            this.refreshSortable();
            this.$nextTick(() => this.selectContainer(newGrid.id));
        },

        // ادامه ۱۴۵ — «شبکه حلقه» هیچ preset/chooser popup نداره (برخلاف
        // container/grid) چون چیزی برای انتخاب نیست — همیشه مستقیم با یک
        // قالب پیش‌فرض ساخته می‌شه، بعد کاربر از پنل تنظیماتش کوئری/چیدمان
        // رو تنظیم می‌کنه. عمداً به سیستم preset قفل‌شده (FLEX_PRESETS/
        // buildPresetContainer/...) دست نمی‌زنه.
        addLoopGrid(parentId = null) {
            const newLoopGrid = this.defaultLoopGridContainer();
            if (parentId) {
                const parent = this.findContainer(parentId);
                if (parent) parent.children.push(newLoopGrid);
                else this.config.containers.push(newLoopGrid);
            } else {
                this.config.containers.push(newLoopGrid);
            }
            this.saveHistory('شبکه حلقه افزوده‌شده');
            this.isDirty = true;
            this.refreshSortable();
            this.$nextTick(() => this.selectContainer(newLoopGrid.id));
        },

        // چرخ و فلک حلقه — دقیقاً همون منطق addLoopGrid()، ویجت کاملاً
        // مجزا (نه یک toggle روی loop-grid؛ containerType خودش جداست).
        addLoopCarousel(parentId = null) {
            const newLoopCarousel = this.defaultLoopCarouselContainer();
            if (parentId) {
                const parent = this.findContainer(parentId);
                if (parent) parent.children.push(newLoopCarousel);
                else this.config.containers.push(newLoopCarousel);
            } else {
                this.config.containers.push(newLoopCarousel);
            }
            this.saveHistory('چرخ‌و‌فلک حلقه افزوده‌شده');
            this.isDirty = true;
            this.refreshSortable();
            this.$nextTick(() => this.selectContainer(newLoopCarousel.id));
        },

        // ── SINGLE-INSTANCE STRUCTURE CHOOSER — new creation flow ──
        // Elementor-style two-step flow (BUILDER-AUDIT.md 1.1/1.2): opening
        // this does NOT touch config.containers — nothing is created until a
        // preset is actually chosen (chooseStructurePreset()), so dismissing
        // via close/Escape/outside-click (closeContainerChooser()) always
        // leaves zero artifacts in the tree. `chooser` is a single reactive
        // field rendered by one overlay instance, so opening a new one is
        // structurally single-instance — there is no second copy to close.
        openContainerChooser(parentId = null) {
            // Cross-system mutual exclusion — see addContainer()/addGrid().
            this.activeStructurePickerId = null;
            this.gridChooser.open = false;
            this.chooser = { open: true, insertion: parentId ? { kind: 'child', parentId } : { kind: 'root' }, direction: 'row' };
        },

        // Mirrors openContainerChooser() exactly, opening Popup 2B (grid
        // presets) instead of 2A — this was the one missing piece wiring
        // the "شبکه‌ای" element-panel item to the already-built
        // gridChooser/GRID_PRESETS/chooseGridPreset() flow.
        openGridChooser(parentId = null) {
            this.activeStructurePickerId = null;
            this.chooser.open = false;
            this.gridChooser = { open: true, insertion: parentId ? { kind: 'child', parentId } : { kind: 'root' } };
        },

        closeContainerChooser() {
            this.chooser.open = false;
        },

        // Popup 1 (layout type) no longer exists as a shared overlay screen —
        // the empty-canvas flow now lives entirely inline (dropZoneNext()/
        // dropZoneBack()/dropZoneReset() below). `chooser`/`gridChooser`
        // (Popup 2A/2B) are still reachable from the toolbar "+" and the
        // insert-before/after zones, so their back buttons stay wired to
        // these two methods — just as a plain close now, since there's no
        // more shared screen to return to.
        backToLayoutTypeChooser() {
            this.chooser.open = false;
        },

        backToLayoutTypeChooserFromGrid() {
            this.gridChooser.open = false;
        },

        closeGridChooser() {
            this.gridChooser.open = false;
        },

        // Shared backdrop's click handler — dismisses whichever chooser is
        // currently open, zero-artifact (nothing was written to
        // config.containers by either of them yet).
        closeAllChoosers() {
            this.chooser.open = false;
            this.gridChooser.open = false;
        },

        // ── EMPTY-CANVAS DROP ZONE — inline creation flow ──────────
        // Everything renders inside .pb-empty-canvas itself, no overlay/
        // backdrop. dropZoneStep drives which of the three inline states is
        // shown; always inserts at root — the drop zone only ever shows
        // while config.containers is already empty.
        dropZoneNext(type) {
            this.dropZoneStep = type === 'grid' ? 'grid-presets' : 'flex-presets';
        },

        dropZoneBack() {
            this.dropZoneStep = (this.dropZoneStep === 'flex-presets' || this.dropZoneStep === 'grid-presets')
                ? 'layout-type'
                : 'initial';
        },

        dropZoneReset() {
            this.dropZoneStep = 'initial';
            this.dropZoneDirection = 'row';
        },

        openBeforeCanvas(targetId) {
            this.beforeCanvas = { show: true, targetId, step: 'initial', direction: 'row' };
        },
        closeBeforeCanvas() {
            this.beforeCanvas = { show: false, targetId: null, step: 'initial', direction: 'row' };
        },
        beforeCanvasNext(type) {
            this.beforeCanvas.step = type === 'grid' ? 'grid-presets' : 'flex-presets';
        },
        beforeCanvasBack() {
            this.beforeCanvas.step = (
                this.beforeCanvas.step === 'flex-presets' ||
                this.beforeCanvas.step === 'grid-presets'
            ) ? 'layout-type' : 'initial';
        },
        beforeCanvasChooseFlex(presetId) {
            const newContainer = this.buildPresetContainer(presetId);
            // 🐛🔴 ادامه ۱۲۰ — ریشه‌ی واقعی «کنار هم می‌شینه، نه روی هم».
            // این خط، برخلاف chooseStructurePreset() (نسخه‌ی تأییدشده‌ی
            // همین منطق، دکمه‌ی + بالای تولبار)، بدون هیچ چک isMultiRow ای
            // مستقیم direction رو 'row' می‌ذاشت — حتی وقتی buildPresetContainer
            // برای یک preset چندلایه (مثل c33-33-33-c66-33) قبلاً درست
            // 'column' ساخته بود. نتیجه: دو ردیف ۱۰۰٪-عرضی که قرار بود
            // روی هم بشینن، داخل یک والدِ 'row' (نه 'column') می‌افتادن —
            // چون هر دو flex-shrink پیش‌فرض دارن، به‌طور مساوی جمع می‌شن و
            // تقریباً ۵۰٪/۵۰٪ کنار هم می‌شینن (بعد از ذخیره، normalizeWidths
            // سمت سرور همین ۵۰/۵۰ رو دقیق می‌کنه) — دقیقاً همون چیزی که
            // توی عکس دیده شد. رفع: همون گارد isMultiRow که در
            // chooseStructurePreset() هست، اینجا هم اضافه شد.
            const isMultiRow = newContainer.children.length > 0 && newContainer.children[0].children && newContainer.children[0].children.length > 0;
            if (!isMultiRow) newContainer.layout.direction = this.beforeCanvas.direction || 'row';
            if (!newContainer.layout.direction) newContainer.layout.direction = 'row';
            const found = this.findContainerParentArrayAndIndex(this.beforeCanvas.targetId);
            if (found) found.arr.splice(found.idx, 0, newContainer);
            else this.config.containers.unshift(newContainer);
            this.saveHistory('کانتینر افزوده‌شده');
            this.isDirty = true;
            this.refreshSortable();
            this.$nextTick(() => this.selectContainer(newContainer.id));
            this.closeBeforeCanvas();
        },
        beforeCanvasChooseGrid(preset) {
            const newGrid = this.defaultGrid();
            newGrid.layout.gridCols = preset.cols;
            newGrid.layout.gridRowsCount = 1;
            if (preset.fractions) newGrid.layout.gridColTemplate = preset.fractions.join(' ');
            newGrid.structurePickerDismissed = true;
            const found = this.findContainerParentArrayAndIndex(this.beforeCanvas.targetId);
            if (found) found.arr.splice(found.idx, 0, newGrid);
            else this.config.containers.unshift(newGrid);
            this.saveHistory('شبکه (Grid) افزوده‌شده');
            this.isDirty = true;
            this.refreshSortable();
            this.$nextTick(() => this.selectContainer(newGrid.id));
            this.closeBeforeCanvas();
        },

        // Mirrors chooseStructurePreset() but always inserts at root (see
        // comment above).
        dropZoneChooseFlexPreset(presetId) {
            const newContainer = this.buildPresetContainer(presetId);
            // 🐛🔴 ادامه ۱۲۰ — همون باگِ دقیقاً بالا (beforeCanvasChooseFlex)،
            // اینجا هم بود؛ همون گارد isMultiRow اضافه شد.
            const isMultiRow = newContainer.children.length > 0 && newContainer.children[0].children && newContainer.children[0].children.length > 0;
            if (!isMultiRow) newContainer.layout.direction = this.dropZoneDirection || 'row';
            if (!newContainer.layout.direction) newContainer.layout.direction = 'row';
            this.config.containers.push(newContainer);
            this.saveHistory('کانتینر افزوده‌شده');
            this.isDirty = true;
            this.refreshSortable();
            this.$nextTick(() => this.selectContainer(newContainer.id));
            this.dropZoneReset();
        },

        // Mirrors chooseGridPreset() but always inserts at root.
        dropZoneChooseGridPreset(preset) {
            const newGrid = this.defaultGrid();
            newGrid.layout.gridCols = preset.cols;
            newGrid.layout.gridRowsCount = 1;
            if (preset.fractions) newGrid.layout.gridColTemplate = preset.fractions.join(' ');
            newGrid.structurePickerDismissed = true;
            this.config.containers.push(newGrid);
            this.saveHistory('شبکه (Grid) افزوده‌شده');
            this.isDirty = true;
            this.refreshSortable();
            this.$nextTick(() => this.selectContainer(newGrid.id));
            this.dropZoneReset();
        },

        // Elementor-style grid presets (column counts + a couple of uneven
        // fraction splits) for Popup 2B. `fractions`, when present, becomes
        // the literal grid-template-columns value instead of the equal-width
        // repeat(cols,1fr) childrenAreaStyle() otherwise emits for a grid
        // container — see chooseGridPreset() and childrenAreaStyle().
        // Curated self-hosted font list for the widget Style-tab "انتخاب فونت"
        // field (heading, and future widgets). Every entry here must have a
        // matching @fontsource import in BOTH resources/js/app.js (builder
        // canvas) AND resources/js/frontend.js (published site) — no Google
        // Fonts CDN, per the project's absolute no-CDN-fonts rule. '' means
        // "unset" — the widget just inherits the theme's default (Vazirmatn).
        FONT_FAMILIES: [
            { value: '', label: 'پیش‌فرض' },
            { value: 'Roboto', label: 'Roboto' },
            { value: 'Open Sans', label: 'Open Sans' },
            { value: 'Lato', label: 'Lato' },
            { value: 'Montserrat', label: 'Montserrat' },
            { value: 'Poppins', label: 'Poppins' },
            { value: 'Inter', label: 'Inter' },
            { value: 'Playfair Display', label: 'Playfair Display' },
        ].concat(
            // «تایپوگرافی ‹ فونت‌های دلخواه/گوگل/افزودن فونت به Arta CMS» (کاستومایزر) — App\Support\CustomFonts::editorFamilies
            // در index.blade.php؛ @font-face/لینک گوگل همان‌جا در <head> و روی سایت در layout قالب لود می‌شوند.
            (window.pbExtraFonts || [])
                .filter(f => !['Vazirmatn', 'Roboto', 'Open Sans', 'Lato', 'Montserrat', 'Poppins', 'Inter', 'Playfair Display'].includes(f))
                .map(f => ({ value: f, label: f }))
        ),

        // «اقدامات پس از ثبت»ی ویجت فرم (۲۰۲۶-۰۹-۲۷) — انتخاب هرکدوم از
        // این ۴ کلید، آکاردئونِ هم‌نامش رو (که قبلاً همیشه‌ثابت بود) زیرِ
        // خودِ «اقدامات پس از ثبت» ظاهر می‌کنه؛ هیچ‌کدوم اجباری نیست.
        // «Editing Mode» پنل کناری (setOffCanvasEditing) — حالت ویرایشگر، در داده نیست
        offCanvasEditing: true,

        FORM_POST_SUBMIT_ACTIONS: [
            { key: 'collect_submissions', label: 'ارسالی‌ها را جمع‌آوری کنید' },
            { key: 'value',               label: 'مقدار' },
            { key: 'email',               label: 'ایمیل' },
            { key: 'popup',               label: 'پاپ‌آپ' },
        ],
        // «Metadata»ی زیرمجموعه‌ی «ارسالی‌ها را جمع‌آوری کنید» — طبق تصریح
        // کاربر دقیقاً همین ۲ گزینه، هر دو پیش‌فرض فعال.
        FORM_SUBMISSIONS_METADATA: [
            { key: 'ip',   label: 'IP کاربر' },
            { key: 'user', label: 'کاربر' },
        ],
        // «Metadata»ی زیرمجموعه‌ی «مقدار» (اقدام ایمیل) — طبق تصریح
        // کاربر دقیقاً این ۶ گزینه، همه پیش‌فرض فعال.
        FORM_EMAIL_METADATA: [
            { key: 'date',      label: 'تاریخ' },
            { key: 'time',      label: 'زمان' },
            { key: 'page_url',  label: 'آدرس لینک صفحه' },
            { key: 'user',      label: 'کاربر' },
            { key: 'remote_ip', label: 'IP از راه دور' },
            { key: 'credit',    label: 'اعتبار' },
        ],

        // کاتالوگ ۱۹ «بخش»ِ قابل‌استایل ویجت «محصولات» (از products-pro؛ تب استایل، دو
        // آکاردئون «طرح»+«چرخ و فلک») — هر ردیف یک پاپ‌آپ عمومی
        // (openPartStyleEditor) باز می‌کنه. `hook` مقدار واقعیِ
        // data-pp-part/کلاسیه که pbBuildProductsPartStyleCss() (PHP) روش
        // CSS تولید می‌کنه؛ `hook:null` یعنی هنوز مارک‌آپی برای این بخش
        // وجود نداره (طبق تأیید صریح کاربر، دیتاش ذخیره می‌شه ولی فعلاً
        // بدون اثر بصری — تا خودِ فیچر جدا ساخته بشه).
        PART_STYLE_KEYS: {
            layout: [
                { key: 'container', label: 'کانتینر', hook: 'container' },
                { key: 'collection', label: 'محصولات', hook: 'collection' },
                { key: 'image', label: 'تصویر', hook: 'image' },
                { key: 'title', label: 'عنوان', hook: 'title' },
                { key: 'stars', label: 'ستاره‌ها', hook: null },
                { key: 'saleBadge', label: 'نشان حراجی', hook: null },
                { key: 'priceRegular', label: 'قیمت', hook: 'price-regular' },
                { key: 'priceCurrent', label: 'قیمت حراج', hook: 'price-current' },
                { key: 'addToCart', label: 'افزودن به سبد', hook: 'add-to-cart' },
                { key: 'viewCart', label: 'نمایش سبد', hook: null },
                { key: 'icons', label: 'آیکون‌ها', hook: null },
                { key: 'quickView', label: 'نمایش سریع', hook: null },
                { key: 'wishlist', label: 'علاقه‌مندی‌ها', hook: null },
            ],
            carousel: [
                { key: 'slide', label: 'اسلایدها', hook: 'slide' },
                { key: 'slideCenter', label: 'اسلاید وسط', hook: 'slide-center' },
                { key: 'arrowPrev', label: 'آیکون قبلی', hook: 'arrow-prev' },
                { key: 'arrowNext', label: 'آیکون بعدی', hook: 'arrow-next' },
                { key: 'dotsContainer', label: 'کانتینر منو نقطه‌ای', hook: 'dots-container' },
                { key: 'dot', label: 'نقطه‌ها', hook: 'dot' },
            ],
        },

        // شکل پیش‌فرض دیتای هر بخش — هر ۴ زیربخش (تایپوگرافی/پس‌زمینه/
        // اندازه‌ها/فضای فاصله) یک جفت normal/hover مستقل دارن (چون تب
        // عادی/شناورِ پاپ‌آپ روی کل پاپ‌آپ یکجا اثر می‌ذاره، نه فقط رنگ) —
        // پس‌زمینه دقیقاً همون شکل base.style.background ویجت‌ها
        // (type:'color'|'gradient'، بدون تصویر/ویدیو، طبق تصمیم صریح قبلی
        // پروژه برای پس‌زمینه‌ی سطح‌ویجت) تا از همون کامپوننت آماده
        // (defaultWidget()) و منطق رندر مشترک استفاده بشه.
        newPartStyleDefault() {
            const typoSide = () => ({
                align: '', fontFamily: '', fontWeight: '', fontStyle: '', textTransform: '',
                fontSize: { value: '', unit: 'px' },
                lineHeight: { value: '', unit: 'px' },
                letterSpacing: { value: '', unit: 'px' },
                color: '',
            });
            // 🐛 رفع اشتباه سشن قبلی — کاربر صریح گفت اجازه نداده بودم شکل
            // ۳-سواچ گرادیانت رو تغییر بدم. «همون شکل قبلی» (۳ سواچ در ردیف
            // اصلی، بدون فیلد جدا) برگردونده شد. آنچه واقعاً درخواست شده
            // بود، منطق *رندر* هوشمنده — پیش‌فرض بی‌رنگ (transparent)، اگه
            // فقط سواچ اول رنگ گرفت کل فضا با همون یک رنگ ساده پر بشه، اگه
            // سواچ دوم هم رنگ گرفت با اولی ادغام و گرادیانت دورنگه بشه، اگه
            // سومی هم رنگ گرفت گرادیانت سه‌رنگه بشه — این منطق سمت PHP
            // (`pbPartStyleDeclarations()`) پیاده‌سازی شده، نه اینجا؛ دیتا
            // مدل همیشه همون ۳ استاپ گرادیانته، فقط رندرر بر اساس تعداد
            // استاپ‌های واقعاً رنگ‌دار تصمیم می‌گیره solid/۲تایی/۳تایی باشه.
            const bgSide = () => ({
                image: '',
                gradient: { angle: 90, stops: [
                    { color: '', position: 0 },
                    { color: '', position: 50 },
                    { color: '', position: 100 },
                ]},
                size: '', mode: '', position: '', repeat: '', priority: '',
            });
            const sizeSide = () => ({ width: { value: '', unit: 'px' }, height: { value: '', unit: 'px' } });
            const spaceSide = () => ({
                padding: { top: '', right: '', bottom: '', left: '', unit: 'px', linked: true },
                margin: { top: '', right: '', bottom: '', left: '', unit: 'px', linked: true },
            });
            // طبق مرجع واقعی (Capture187) + اصلاحات کاربر — «طرح» (نوع خط
            // حاشیه)، «رنگ» (که در اسکرین‌شات اول جا افتاده بود — خودِ کاربر
            // تأیید کرد اشتباه بوده)، «ضخامت» (width، یک عدد واحد — درخواست
            // بعدیِ کاربر، ضخامت خط حاشیه رو کنترل می‌کنه)، و «شعاع» (یک عدد
            // واحد هم، نه ۴ گوشه‌ی جدا مثل Padding/Margin).
            const borderSide = () => ({ type: '', color: '', width: { value: '', unit: 'px' }, radius: { value: '', unit: 'px' } });
            // طبق مرجع واقعی (Capture188) — عیناً شکل selected.style.shadow/
            // shadowHover موجودِ کانتینر (x/y/blur/spread/color/inset)، بدون
            // toggle فعال/غیرفعال جدا (برخلاف نسخه‌ی کانتینر) — چون این پاپ‌آپ
            // از اول همه‌جا قرارداد «خالی=بدون اثر» داره، نه یک سوییچ مستقل؛
            // مرجع هم چیزی شبیه سوییچ فعال/غیرفعال نشون نمی‌داد.
            const shadowSide = () => ({ x: '', y: '', blur: '', spread: '', color: '', inset: false });
            // «نمایش و موقعیت» — مکان(position)/نمایش(display)/شناور(float)/
            // z-index/شفافیت(opacity)/چرخش(rotate)، هر ۶ تا مقیاس ساده (نه
            // آبجکت value/unit) — چون z-index/opacity/rotate واحد ثابت خودشون
            // رو دارن (بدون px/%/em) و position/display/float هم رشته‌ی
            // ساده‌ی گزینه‌ان. خالی یعنی دست‌نخورده؛ ولی صفر (z-index=0،
            // opacity=0، rotate=0) یک مقدار صریح و معناداره، نباید مثل خالی
            // رفتار کنه — رندرر PHP این تمایز رو با `!== ''` (نه `empty()`)
            // رعایت می‌کنه.
            const displaySide = () => ({ position: '', display: '', float: '', zIndex: '', opacity: '', rotate: '' });
            return {
                typography: { normal: typoSide(), hover: typoSide() },
                background: { normal: bgSide(), hover: bgSide() },
                sizes: { normal: sizeSide(), hover: sizeSide() },
                spacing: { normal: spaceSide(), hover: spaceSide() },
                border: { normal: borderSide(), hover: borderSide() },
                shadow: { normal: shadowSide(), hover: shadowSide() },
                display: { normal: displaySide(), hover: displaySide() },
                // CSS دلخواه — برخلاف ۷ بخش بالا، عادی/هاور نداره؛ یک متن
                // خام تکیه، عیناً همون مکانیزم selector-placeholder موجودِ
                // «CSS سفارشی» کانتینر (تب پیشرفته) — خودِ کاربر می‌تونه هر
                // pseudo-class ای (شامل :hover) رو صریح توی متن بنویسه، پس
                // نیازی به state-split جدا نیست.
                customCss: '',
            };
        },

        // شیء کامل content.partStyles یک ویجت «محصولات» تازه‌ساز — یک
        // کلید به‌ازای هر ۱۹ بخش بالا (layout+carousel با هم).
        buildDefaultPartStyles() {
            const out = {};
            [...this.PART_STYLE_KEYS.layout, ...this.PART_STYLE_KEYS.carousel].forEach(p => { out[p.key] = this.newPartStyleDefault(); });
            return out;
        },

        // ادغام ۲۰۲۶-۱۲-۰۸ — partStylesِ ناقص (نگاشت PHP فقط مقادیر لازم را می‌نویسد) را تا سطح فیلد با
        // پیش‌فرض کامل می‌کند؛ مقدار موجود هرگز بازنویسی نمی‌شود. پس‌زمینه‌ی «شکل قدیمی» (کلید type) دست
        // نمی‌خورد تا openPartStyleEditor() مثل قبل کل آن را جایگزین کند.
        fillPartStyles(ps) {
            const out = (ps && typeof ps === 'object' && !Array.isArray(ps)) ? ps : {};
            const fresh = this.buildDefaultPartStyles();
            Object.keys(fresh).forEach(key => {
                if (!out[key] || typeof out[key] !== 'object' || Array.isArray(out[key])) { out[key] = fresh[key]; return; }
                const part = out[key];
                Object.keys(fresh[key]).forEach(group => {
                    if (group === 'customCss') { part.customCss ??= ''; return; }
                    if (!part[group] || typeof part[group] !== 'object' || Array.isArray(part[group])) { part[group] = fresh[key][group]; return; }
                    ['normal', 'hover'].forEach(state => {
                        const side = part[group][state];
                        if (!side || typeof side !== 'object' || Array.isArray(side)) { part[group][state] = fresh[key][group][state]; return; }
                        if (group === 'background' && side.type !== undefined) return;
                        Object.keys(fresh[key][group][state]).forEach(f => {
                            if (side[f] === undefined) side[f] = fresh[key][group][state][f];
                        });
                    });
                });
            });
            return out;
        },

        GRID_PRESETS: [
            { id: 'grid-1', cols: 1, label: '۱ ستون' },
            { id: 'grid-2', cols: 2, label: '۲ ستون' },
            { id: 'grid-3', cols: 3, label: '۳ ستون' },
            { id: 'grid-2u', cols: 2, label: '۱/۳ + ۲/۳', fractions: ['1fr', '2fr'] },
            { id: 'grid-3u', cols: 3, label: '۱/۴ + ۱/۲ + ۱/۴', fractions: ['1fr', '2fr', '1fr'] },
            { id: 'grid-4', cols: 4, label: '۴ ستون' },
        ],

        // Dashed-border cell thumbnail for a grid preset button — same 44x30
        // canvas as presetThumbnailSvg() but strokes rather than fills, so
        // the two picker grids read as visually distinct (solid = flex,
        // dashed = grid) at a glance.
        gridPresetThumbnailSvg(preset) {
            const W = 44, H = 30, pad = 2, gap = 2;
            const weights = (preset.fractions || Array(preset.cols).fill('1fr')).map(f => parseFloat(f) || 1);
            const totalWeight = weights.reduce((a, b) => a + b, 0);
            const usableW = W - pad * 2 - gap * (preset.cols - 1);
            let rects = '', x = pad;
            weights.forEach(w => {
                const cw = usableW * (w / totalWeight);
                rects += `<rect x="${x.toFixed(1)}" y="${pad}" width="${cw.toFixed(1)}" height="${(H - pad * 2).toFixed(1)}" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="2,2" rx="1.5"></rect>`;
                x += cw + gap;
            });
            return `<svg width="${W}" height="${H}" viewBox="0 0 ${W} ${H}" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">${rects}</svg>`;
        },

        // The only place a preset picked from the grid chooser actually
        // mutates config.containers — mirrors chooseStructurePreset() below.
        chooseGridPreset(preset) {
            if (!this.gridChooser.open || !this.gridChooser.insertion) return;
            const newGrid = this.defaultGrid();
            newGrid.layout.gridCols = preset.cols;
            newGrid.layout.gridRowsCount = 1;
            if (preset.fractions) newGrid.layout.gridColTemplate = preset.fractions.join(' ');
            newGrid.structurePickerDismissed = true;
            const ins = this.gridChooser.insertion;
            if (ins.kind === 'child') {
                const parent = this.findContainer(ins.parentId);
                if (parent) parent.children.push(newGrid);
            } else if (ins.kind === 'before') {
                const found = this.findContainerParentArrayAndIndex(ins.targetId);
                if (found) found.arr.splice(found.idx, 0, newGrid);
                else this.config.containers.unshift(newGrid);
            } else if (ins.kind === 'after') {
                const found = this.findContainerParentArrayAndIndex(ins.targetId);
                if (found) found.arr.splice(found.idx + 1, 0, newGrid);
                else this.config.containers.push(newGrid);
            } else {
                this.config.containers.push(newGrid);
            }
            this.gridChooser.open = false;
            this.saveHistory('شبکه (Grid) افزوده‌شده');
            this.isDirty = true;
            this.refreshSortable();
            this.$nextTick(() => this.selectContainer(newGrid.id));
        },

        // Elementor container-preset IDs (Phase 1.3) — order matters only in
        // that it's the order presets render in the grid.
        FLEX_PRESETS: ['c100', '50-50', '33-33-33', '25-25-25-25', '20-20-20-20-20', '16-16-16-16-16-16', '50-50-100', 'c100-c50-50', '33-66', '66-33', '25-50-25', '50-50-50-50', '33-33-33-33-33-33', 'c33-33-33-c66-33', 'c33-33-33-c33-66', 'c33-66-c66-33', 'c66-33-c33-66', '25-50-25-25-50-25'],

        // Tokenizes a preset id on '-'; each token is an optional direction
        // marker ('c'=column, 'r'=row — only meaningful for a lone,
        // unsplit token) followed by a percentage-ish integer. Tokens are
        // grouped into rows by accumulating the RAW values until the running
        // sum reaches ~100 — this is what lets one id like "50-50-100" or
        // "33-33-33-33-33-33" describe more than one row stacked
        // vertically, matching Elementor's own multi-row presets. Each row's
        // raw values are then proportionally normalized to sum to exactly
        // 100.00 (last item absorbs the rounding remainder — the same
        // convention already used elsewhere in this file), so e.g. the raw
        // [33, 66] pair becomes the canonical 33.33/66.67 split.
        parsePresetRows(presetId) {
            const tokens = presetId.split('-').map(tok => {
                const m = tok.match(/^([a-z]*)(\d+)$/);
                return { dir: m[1] || null, value: Number(m[2]) };
            });
            const rawRows = [];
            let current = [];
            let sum = 0;
            tokens.forEach(t => {
                current.push(t);
                sum += t.value;
                if (sum >= 99) { rawRows.push(current); current = []; sum = 0; }
            });
            if (current.length) rawRows.push(current);

            return rawRows.map(row => {
                const raw = row.map(t => t.value);
                const rawSum = raw.reduce((a, b) => a + b, 0);
                const normalized = raw.map(v => Math.round((v / rawSum) * 10000) / 100);
                const diff = Math.round((100 - normalized.reduce((a, b) => a + b, 0)) * 100) / 100;
                normalized[normalized.length - 1] = Math.round((normalized[normalized.length - 1] + diff) * 100) / 100;
                const direction = row.length === 1 && row[0].dir === 'c' ? 'column' : 'row';
                return { direction, columns: normalized };
            });
        },

        // Builds the actual node tree for a preset using defaultContainer()
        // for every node (so style/advanced defaults match hand-created
        // containers). Leaf columns get structurePickerDismissed=true
        // (Phase 1.5 — they already have a defined structure from the
        // preset, so they get no picker of their own) and
        // layout.flexGrow=true so containerWrapperStyle() emits
        // flex-basis+flex-grow:1 instead of a bare width (Phase 3.6 —
        // deleting a sibling later lets the rest fill 100% automatically).
        buildPresetContainer(presetId) {
            const rows = this.parsePresetRows(presetId);
            const makeLeaf = (pct) => {
                const leaf = this.defaultContainer();
                leaf.layout.width = { value: pct, unit: '%' };
                leaf.layout.flexGrow = true;
                leaf.structurePickerDismissed = true;
                return leaf;
            };
            const makeRow = (row) => {
                const rowContainer = this.defaultContainer();
                rowContainer.layout.direction = row.direction;
                rowContainer.structurePickerDismissed = true;
                rowContainer.children = [...row.columns].reverse().map(makeLeaf);
                return rowContainer;
            };
            const parent = this.defaultContainer();
            if (rows.length === 1) {
                parent.layout.direction = rows[0].direction;
                parent.children = rows[0].columns.map(makeLeaf);
            } else {
                parent.layout.direction = 'column';
                parent.children = rows.map(makeRow);
            }
            // 🐛 ادامه ۱۱۹ — makeLeaf()/makeRow() هر دو
            // structurePickerDismissed رو روی فرزندهاشون ست می‌کنن، ولی
            // خودِ گره‌ی بالایی (parent، همونی که چوزر واقعاً insert
            // می‌کنه) هیچ‌وقت این پرچم رو نداشت — تنها گره‌ی کل این درخت
            // که این‌جوری بود. اگه activeStructurePickerId هر جای دیگه‌ای
            // (مثلاً یک undo/redo، یا یک مسیر کد دیگه) به آیدی همین گره
            // اشاره کنه، پیکر قدیمیِ inline («.pb-structure-picker»، همون
            // متن دقیقاً یکسانِ «ساختار خود را انتخاب کنید» ولی فقط با ۶
            // گزینه) روی همین کانتینرِ از‌قبل‌ساخته‌شده دوباره ظاهر می‌شه —
            // دقیقاً همون سردرگمیِ بین دو پیکر شبیه‌به‌هم.
            parent.structurePickerDismissed = true;
            return parent;
        },

        // Small gray-block SVG thumbnail for a preset button (Phase 1.3 —
        // "like Elementor's"): one <rect> per column, one row of rects per
        // parsed row, stacked top-to-bottom when there's more than one row.
        presetThumbnailSvg(presetId) {
            const rows = this.parsePresetRows(presetId);
            const W = 44, H = 30, pad = 2, gap = 2;
            const rowH = (H - pad * 2 - gap * (rows.length - 1)) / rows.length;
            let rects = '';
            rows.forEach((row, ri) => {
                const y = pad + ri * (rowH + gap);
                const usableW = W - pad * 2 - gap * (row.columns.length - 1);
                let x = pad;
                row.columns.forEach((pct) => {
                    const w = usableW * (pct / 100);
                    rects += `<rect x="${x.toFixed(1)}" y="${y.toFixed(1)}" width="${w.toFixed(1)}" height="${rowH.toFixed(1)}" fill="#D5DADE" rx="1.5"></rect>`;
                    x += w + gap;
                });
            });
            return `<svg width="${W}" height="${H}" viewBox="0 0 ${W} ${H}" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">${rects}</svg>`;
        },

        // The only place a preset picked from the NEW chooser actually
        // mutates config.containers — everything before this point (opening
        // the chooser, browsing presets) is non-destructive.
        // ── INSERT BEFORE / AFTER helpers ─────────────────────────────────
        // آرایه parent و index یک container را در هر سطح از درخت پیدا می‌کند
        findContainerParentArrayAndIndex(targetId) {
            const rootIdx = this.config.containers.findIndex(c => c.id === targetId);
            if (rootIdx !== -1) return { arr: this.config.containers, idx: rootIdx };
            const search = (list) => {
                for (const c of list) {
                    const ci = (c.children || []).findIndex(ch => ch.id === targetId);
                    if (ci !== -1) return { arr: c.children, idx: ci };
                    const deep = search(c.children || []);
                    if (deep) return deep;
                }
                return null;
            };
            return search(this.config.containers);
        },

        // باز کردن chooser برای insert قبل از یک container خاص
        openContainerChooserBefore(targetId) {
            this.activeStructurePickerId = null;
            this.chooser = { open: true, insertion: { kind: 'before', targetId }, direction: 'row' };
        },

        // باز کردن chooser برای insert بعد از یک container خاص
        openContainerChooserAfter(targetId) {
            this.activeStructurePickerId = null;
            this.chooser = { open: true, insertion: { kind: 'after', targetId }, direction: 'row' };
        },

        // context menu shortcuts
        ctxInsertBefore() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            if (id) this.openContainerChooserBefore(id);
        },
        ctxInsertAfter() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            if (id) this.openContainerChooserAfter(id);
        },

        chooseStructurePreset(presetId) {
            if (!this.chooser.open || !this.chooser.insertion) return;
            const newContainer = this.buildPresetContainer(presetId);
            // Only override direction for single-row presets.
            // Multi-row presets (children are sub-containers) must keep column direction.
            const isMultiRow = newContainer.children.length > 0 && newContainer.children[0].children && newContainer.children[0].children.length > 0;
            if (!isMultiRow && this.chooser.direction) newContainer.layout.direction = this.chooser.direction;
            if (!newContainer.layout.direction) newContainer.layout.direction = 'row';
            const ins = this.chooser.insertion;
            if (ins.kind === 'child') {
                const parent = this.findContainer(ins.parentId);
                if (parent) parent.children.push(newContainer);
            } else if (ins.kind === 'before') {
                // کانتینر جدید قبل از targetId وارد می‌شود
                const found = this.findContainerParentArrayAndIndex(ins.targetId);
                if (found) found.arr.splice(found.idx, 0, newContainer);
                else this.config.containers.unshift(newContainer);
            } else if (ins.kind === 'after') {
                // کانتینر جدید بعد از targetId وارد می‌شود
                const found = this.findContainerParentArrayAndIndex(ins.targetId);
                if (found) found.arr.splice(found.idx + 1, 0, newContainer);
                else this.config.containers.push(newContainer);
            } else {
                this.config.containers.push(newContainer);
            }
            this.chooser.open = false;
            this.saveHistory('کانتینر افزوده‌شده');
            this.isDirty = true;
            this.refreshSortable();
            this.$nextTick(() => this.selectContainer(newContainer.id));
        },

        duplicateContainer(id) {
            const original = this.findContainer(id);
            if (!original) return;
            const clone = JSON.parse(JSON.stringify(original));
            this._regenerateIds(clone);
            const list = this.findParentList(id);
            const idx = list.findIndex(c => c.id === id);
            list.splice(idx + 1, 0, clone);
            const parent = this.findParentContainerOf(id);
            // والدِ ویجت (پنل تب/آکاردئون/کاروسل) عرض ستونی ندارد
            if (parent && parent.type !== 'widget' && parent.layout && (parent.layout.direction || 'row') === 'row' && parent.layout.containerType !== 'grid') {
                const siblings = list.filter(c => c.type !== 'widget');
                const N = siblings.length;
                siblings.forEach((c, i) => {
                    const base = Math.floor(100 / N * 100) / 100;
                    const remainder = i === N - 1 ? Math.round((100 - base * (N - 1)) * 100) / 100 : base;
                    c.layout.width = { value: i === N - 1 ? remainder : base, unit: '%' };
                    c.layout.flexGrow = true;
                });
            }
            this.saveHistory((original.type === 'widget' ? this.widgetLabel(original) + ' تکرار شد' : 'کانتینر تکرار شد'));
            this.isDirty = true;
            this.$nextTick(() => {
                this.refreshSortable();
                this.refreshResize();
            });
        },

        // ── تب‌بندی/آکاردئون/کاروسل تودرتو (۲۰۲۶-۱۲-۰۸) — آیتم‌ها = کانتینرهای پنل در widget.children ──
        // پنل تنظیمات: partials/widget-settings/nested-items.blade.php؛ داده‌ی پیش‌فرض: js/widgets/nested.js.

        /** @param {object} node @returns {boolean} */
        isNestedWidget(node) {
            return NestedWidget.isNested(node);
        },

        /** عنوان آیتم i (خالی ⇒ «تب ۲»). */
        nestedItemTitle(widget, i) {
            if (widget.widget === 'popup') return PopupWidget.title(widget);
            if (widget.widget === 'off-canvas') return OffCanvasWidget.title(widget);
            const p = (widget.children || [])[i];
            const t = p && p.nestedItem ? String(p.nestedItem.title || '').trim() : '';
            // «منو»: «مورد #۱» مثل پنل المنتور کاربر (Support\MegaMenuWidget ‹ همان fallback در رندرر)
            const sep = widget.widget === 'mega-menu' ? ' #' : ' ';
            return t || (NestedWidget.ITEM_NOUN[widget.widget] || 'آیتم') + sep + String(i + 1).replace(/[0-9]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);
        },

        /** آیتمی که کانواس قدیمی نشان می‌دهد (پیش‌فرض: تب فعال پیش‌فرض / اولی). */
        nestedActiveIndex(widget) {
            const n = (widget.children || []).length;
            const v = this.nestedCanvasActive[widget.id];
            const def = widget.widget === 'tabs' ? (parseInt(widget.content.activeTab, 10) || 0) : 0;
            return Math.max(0, Math.min(n - 1, v ?? def));
        },

        /** آیتم i را در کانواس نشان بده (کلیک روی آیتم در پنل تنظیمات) — قدیمی و نسخه‌ی ۲. */
        revealNestedItem(widget, i) {
            const pane = (widget.children || [])[i];
            if (!pane) return;
            this.nestedCanvasActive = { ...this.nestedCanvasActive, [widget.id]: i };
            if (this.canvasV2) this.$nextTick(() => this._canvasAgent()?.reveal?.(pane.id));
        },

        /** آیتم تازه (کانتینر خالی، مثل سایت‌سازهای دیگر) در انتها، و نمایش همان. */
        addNestedItem(widget) {
            widget.children = widget.children || [];
            const i = widget.children.length;
            widget.children.push(NestedWidget.makePane(widget.widget, i, () => this.defaultContainer()));
            this.saveHistory(this.widgetLabel(widget) + ' ‹ آیتم افزوده شد');
            this.isDirty = true;
            this.$nextTick(() => this.revealNestedItem(widget, i));
        },

        /** تکثیر آیتم i با همه‌ی محتوایش (شناسه‌های تازه) درست بعد از خودش. */
        duplicateNestedItem(widget, i) {
            const pane = (widget.children || [])[i];
            if (!pane) return;
            const clone = JSON.parse(JSON.stringify(pane));
            this._regenerateIds(clone);
            widget.children.splice(i + 1, 0, clone);
            if (widget.widget === 'tabs' && (parseInt(widget.content.activeTab, 10) || 0) > i) widget.content.activeTab++;
            this.saveHistory(this.widgetLabel(widget) + ' ‹ آیتم تکرار شد');
            this.isDirty = true;
            this.$nextTick(() => this.revealNestedItem(widget, i + 1));
        },

        /** حذف آیتم i (و همه‌ی محتوایش). */
        removeNestedItem(widget, i) {
            // پاپ‌آپ فقط یک کانتینر محتوا دارد ⇒ حذف آن یعنی حذف خودِ پاپ‌آپ (با همان پرسش تأیید)
            if (NestedWidget.SINGLE_PANE.includes(widget.widget)) { this.deleteContainer(widget.id); return; }
            const pane = (widget.children || [])[i];
            if (!pane) return;
            const inner = this.countDescendants(pane);
            if (!confirm(inner > 0 ? `«${this.nestedItemTitle(widget, i)}» با ${String(inner).replace(/[0-9]/g, (d) => "۰۱۲۳۴۵۶۷۸۹"[d])} المان داخلش حذف شود؟` : `«${this.nestedItemTitle(widget, i)}» حذف شود؟`)) return;
            widget.children.splice(i, 1);
            if (widget.widget === 'tabs') {
                const a = parseInt(widget.content.activeTab, 10) || 0;
                widget.content.activeTab = Math.max(0, Math.min(widget.children.length - 1, a > i ? a - 1 : a));
            }
            if (this.selected && this.findContainer(this.selected.id) === null) this.selectContainer(widget.id);
            delete this.nestedCanvasActive[widget.id];
            this.saveHistory(this.widgetLabel(widget) + ' ‹ آیتم حذف شد');
            this.isDirty = true;
        },

        /** جابه‌جایی آیتم i یک خانه بالا (-1) یا پایین (+1). تب فعال پیش‌فرض همراه همان تب می‌ماند. */
        moveNestedItem(widget, i, dir) {
            const list = widget.children || [];
            const j = i + dir;
            if (j < 0 || j >= list.length) return;
            const [pane] = list.splice(i, 1);
            list.splice(j, 0, pane);
            if (widget.widget === 'tabs') {
                const a = parseInt(widget.content.activeTab, 10) || 0;
                if (a === i) widget.content.activeTab = j;
                else if (a === j) widget.content.activeTab = i;
            }
            this.saveHistory(this.widgetLabel(widget) + ' ‹ ترتیب آیتم‌ها');
            this.isDirty = true;
            this.$nextTick(() => this.revealNestedItem(widget, j));
        },

        // ── «پاپ‌آپ» (partials/widget-settings/popup.blade.php؛ داده: js/widgets/popup.js) ──
        /** «شناسه واحد»: فقط حرف/عدد لاتین، خط تیره و زیرخط (همان Support\Popup::popupId). */
        setPopupId(widget, v) {
            widget.content.popupId = PopupWidget.cleanId(v);
        },
        /** پاپ‌آپ دیگری در همین برگه همین شناسه را دارد؟ (لینک فقط اولی را باز می‌کند) */
        popupIdTaken(widget) {
            const id = String((widget.content || {}).popupId || '');
            return id !== '' && PopupWidget.usedIds(this.config.containers, widget).includes(id);
        },

        // ── «پنل کناری» (partials/widget-settings/off-canvas.blade.php؛ داده: js/widgets/off-canvas.js) ──
        /** «Off-Canvas Name» = همان لینک ‎#نام‎: فقط حرف/عدد لاتین، خط تیره و زیرخط (Support\OffCanvas::name). */
        setOffCanvasName(widget, v) {
            widget.content.ocName = OffCanvasWidget.cleanName(v);
        },
        /** پنل کناری یا پاپ‌آپ دیگری در همین برگه همین نام را دارد؟ (لینک فقط یکی را باز می‌کند) */
        offCanvasNameTaken(widget) {
            const n = String((widget.content || {}).ocName || '');
            return n !== '' && (OffCanvasWidget.usedNames(this.config.containers, widget).includes(n) || PopupWidget.usedIds(this.config.containers).includes(n));
        },
        /**
         * «Editing Mode» المنتور: پنل کناری انتخاب‌شده در کانواس باز (و قابل ویرایش) یا بسته شود. حالت ویرایشگر است،
         * در داده ذخیره نمی‌شود؛ با هر انتخاب تازه دوباره «روشن» (کانواس با انتخاب ویجت آن را باز می‌کند).
         * @param {boolean} on
         */
        setOffCanvasEditing(on) {
            this.offCanvasEditing = !!on;
            if (this.canvasV2 && this.selected) this._canvasAgent()?.popupShow?.(this.selected.id, this.offCanvasEditing);
        },
        /** «عملیات» لینک (partials/widget-settings/_link_action): پنل‌های کناری و پاپ‌آپ‌های همین برگه. */
        linkOverlays() {
            return OffCanvasWidget.overlaysIn(this.config.containers);
        },
        /** برچسب فارسی عملیاتِ یک مقدار لینک (لینک معمولی ⇒ ''). @param {string} v */
        linkActionLabel(v) {
            return OffCanvasWidget.actionLabel(v, this.config.containers);
        },

        // ── «دکمه‌های اشتراک‌گذاری»: فهرست شبکه‌ها (partials/widget-settings/share-buttons.blade.php) ──
        /** شبکه‌ی تازه (اولین شبکه‌ای از keys که هنوز نیست) در انتها. */
        addShareItem(widget, keys) {
            widget.content.items = widget.content.items || [];
            widget.content.items.push({ _id: ShareButtonsWidget.itemId(), network: ShareButtonsWidget.nextNetwork(widget.content, keys), label: '' });
            this.isDirty = true;
        },

        /** حذف/جابه‌جایی/تکثیر ردیف i. */
        removeShareItem(widget, i) {
            widget.content.items.splice(i, 1);
            this.isDirty = true;
        },
        moveShareItem(widget, i, dir) {
            const list = widget.content.items || [];
            const j = i + dir;
            if (j < 0 || j >= list.length) return;
            const [it] = list.splice(i, 1);
            list.splice(j, 0, it);
            this.isDirty = true;
        },
        duplicateShareItem(widget, i) {
            const it = (widget.content.items || [])[i];
            if (!it) return;
            widget.content.items.splice(i + 1, 0, { ...it, _id: ShareButtonsWidget.itemId() });
            this.isDirty = true;
        },

        // ── «جستجو» (search-bar؛ partials/widget-settings/search-bar.blade.php) ──
        /**
         * فهرست «الگو»ها برای منبع ویجت («همه» ⇒ همه‌ی الگوهای آیتم حلقه، چون هر الگو با هر نوع رکورد کار می‌کند).
         * @param {object} widget
         */
        swFetchTemplates(widget) {
            const src = widget.content.source || 'all';
            return this.fetchLoopTemplates(src, null).then(() => {
                const t = this.loopTemplateOptions.find((x) => String(x.id) === String(widget.content.templatePageId));
                if (t) widget.content.templateName = t.title;
            });
        },
        /**
         * «ایجاد الگو»: همان مسیر «یک الگو ایجاد کنید»ی شبکه حلقه — الگو ساخته، به همین ویجت وصل، ذخیره و باز می‌شود.
         * @param {object} widget
         */
        swCreateTemplate(widget) {
            return this.createLoopTemplate({ loopGrid: widget.content });
        },
        /**
         * تغییر «منبع»: معیارهای دسته/نویسنده و «انتخاب دستی» مال منبع قبلی‌اند ⇒ پاک؛ مرتب‌سازی ناممکن ⇒ تاریخ.
         * @param {object} widget
         * @param {string} src
         */
        swSetSource(widget, src) {
            const c = widget.content;
            if ((c.source || 'all') === src) return;
            c.source = src;
            c.includeBy = [];
            c.excludeItems = [];
            if (!SearchBarWidget.orderOptions(src).some((o) => o.value === c.orderBy)) c.orderBy = 'date';
            this.isDirty = true;
            if (this.activeSidebarSections.swResults) this.swFetchTemplates(widget);
        },
        /** @param {object} widget */
        swOrderOptions(widget) {
            return SearchBarWidget.orderOptions(widget.content.source || 'all');
        },

        // ── «فیلتر طبقه‌بندی» (partials/widget-settings/taxonomy-filter.blade.php) ──
        /** «شبکه حلقه»های این برگه: [{id, label, kind}] */
        tfGrids() {
            return TaxonomyFilterWidget.grids(this.config.containers);
        },
        /**
         * گزینه‌های فیلد «طبقه بندی» برای شبکه‌ی انتخاب‌شده‌ی ویجت.
         * @param {object} widget
         * @returns {{value: string, label: string}[]}
         */
        tfTaxonomies(widget) {
            const g = this.tfGrids().find((x) => x.id === (widget.content.targetGrid || ''));
            const labels = g ? (TaxonomyFilterWidget.TAXONOMY_LABELS[g.kind] || {}) : {};
            return Object.keys(labels).map((k) => ({ value: k, label: labels[k] }));
        },
        /**
         * تغییر شبکه ⇒ طبقه‌بندی‌ای که منبع تازه ندارد پاک می‌شود.
         * @param {object} widget
         * @param {string} id
         */
        tfSetGrid(widget, id) {
            widget.content.targetGrid = id;
            if (!this.tfTaxonomies(widget).some((t) => t.value === widget.content.taxonomy)) widget.content.taxonomy = '';
            this.isDirty = true;
        },

        // ── «کاروسل رسانه»: فهرست «مورد»ها (partials/widget-settings/media-carousel.blade.php) ──
        /** «افزودن مورد» در انتها (و نشان دادنش در کانواس). */
        addMediaSlide(widget) {
            widget.content.slides = widget.content.slides || [];
            const s = MediaCarouselWidget.newSlide();
            widget.content.slides.push(s);
            this.isDirty = true;
            return s;
        },
        removeMediaSlide(widget, i) {
            widget.content.slides.splice(i, 1);
            this.isDirty = true;
        },
        moveMediaSlide(widget, i, dir) {
            const list = widget.content.slides || [];
            const j = i + dir;
            if (j < 0 || j >= list.length) return;
            const [it] = list.splice(i, 1);
            list.splice(j, 0, it);
            this.isDirty = true;
        },
        duplicateMediaSlide(widget, i) {
            const it = (widget.content.slides || [])[i];
            if (!it) return;
            widget.content.slides.splice(i + 1, 0, { ...JSON.parse(JSON.stringify(it)), _id: MediaCarouselWidget.itemId() });
            this.isDirty = true;
        },
        /** باز کردن یک «مورد» در پنل ⇒ کانواس همان اسلاید را نشان می‌دهد (بعد از رندر دوباره هم همان می‌ماند). */
        showMediaSlide(widget, i) {
            if (this.canvasV2 && widget) this.$nextTick(() => this._canvasAgent()?.mediaSlide?.(widget.id, i));
        },

        // Counts every descendant (nested containers + widgets) under node —
        // used only to word the delete confirm; removeFromList() below
        // already removes the whole subtree regardless of this count.
        countDescendants(node) {
            let count = 0;
            if (node.children) {
                node.children.forEach(child => {
                    count++;
                    count += this.countDescendants(child);
                });
            }
            return count;
        },

        findNodeById(id, list) {
            for (const node of list) {
                if (node.id === id) return node;
                if (node.children) {
                    const found = this.findNodeById(id, node.children);
                    if (found) return found;
                }
            }
            return null;
        },

        deleteContainer(id) {
            const targetNode = this.findNodeById(id, this.config.containers);
            if (!targetNode) return;
            // پنلِ تب/آیتم/اسلاید ⇒ همان «حذف آیتم» پنل تنظیمات (تب فعال پیش‌فرض و پیام درست)
            const parent = this.findParentContainerOf(id);
            if (parent && this.isNestedWidget(parent)) {
                this.removeNestedItem(parent, parent.children.indexOf(targetNode));
                return;
            }
            const descendants = this.countDescendants(targetNode);
            const isWidget = targetNode.type === 'widget';
            const fa = (n) => String(n).replace(/[0-9]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);
            const name = isWidget ? `«${this.widgetLabel(targetNode)}»` : 'این کانتینر';
            const msg = descendants > 0
                ? `${name} با ${fa(descendants)} المان داخلش حذف شود؟`
                : `${name} حذف شود؟`;
            if (!confirm(msg)) return;
            // ستون‌های هم‌عرضِ یک ردیف (ساختار آماده یا «تکثیر» ⇒ ۵۰/۵۰، ۳۳/۳۳/۳۳، ۲۵×۴، …) بعد از حذف یکی باز
            // تمام عرض را مساوی پر می‌کنند — آینه‌ی همان تقسیم دوباره در duplicateContainer(). رندر PHP (سایت و
            // کانواس نسخه‌ی ۲) layout.flexGrow را نمی‌شناسد و عرض درصدی را عیناً می‌نویسد؛ بی این، جای ستون حذف‌شده
            // روی سایت خالی می‌ماند. ردیفی که کاربر عرض ستون‌هایش را دستی نابرابر کرده دست نمی‌خورد.
            const eqRow = !isWidget && this.equalColumnsRow(parent) ? parent : null;
            this.removeFromList(id, this.config.containers);
            if (eqRow) this.spreadEqualColumns(eqRow);
            // انتخابِ خودِ گره یا هر فرزندش (مثلاً متنی داخل تبِ ویجت حذف‌شده) دیگر معتبر نیست
            if (this.selected && (this.selected.id === id || !this.findNodeById(this.selected.id, this.config.containers))) this.selected = null;
            this.saveHistory((targetNode && targetNode.type === 'widget') ? this.widgetLabel(targetNode) + ' حذف شد' : 'کانتینر حذف شد');
            this.isDirty = true;
        },

        /**
         * آیا فرزندان کانتینری این ردیف «ستون‌های مساوی» هستند که با هم تمام عرض را پر می‌کنند؟
         * (ردیف فلکس، نه شبکه؛ همه درصدی، برابر، و جمعشان حدود ۱۰۰٪.)
         * @param {object|null} row
         * @returns {boolean}
         */
        equalColumnsRow(row) {
            if (!row || row.type === 'widget' || !row.layout || (row.layout.direction || 'row') !== 'row' || row.layout.containerType === 'grid') return false;
            const cols = (row.children || []).filter(c => c.type !== 'widget');
            if (cols.length < 2) return false;
            const ws = cols.map(c => (c.layout && c.layout.width) || { value: 100, unit: '%' });
            if (!ws.every(w => (w.unit || '%') === '%' && Number.isFinite(+w.value))) return false;
            const first = +ws[0].value;
            const sum = ws.reduce((a, w) => a + (+w.value), 0);
            return ws.every(w => Math.abs(+w.value - first) < 0.6) && Math.abs(sum - 100) < 1.5;
        },

        /**
         * عرض فرزندان کانتینری ردیف را مساوی و جمعاً ۱۰۰٪ می‌کند (همان قرارداد duplicateContainer: آخری باقیمانده را می‌گیرد).
         * @param {object} row
         */
        spreadEqualColumns(row) {
            const cols = (row.children || []).filter(c => c.type !== 'widget');
            const N = cols.length;
            if (!N) return;
            const base = Math.floor(100 / N * 100) / 100;
            cols.forEach((c, i) => {
                if (!c.layout) return;
                c.layout.width = { value: i === N - 1 ? Math.round((100 - base * (N - 1)) * 100) / 100 : base, unit: '%' };
                c.layout.flexGrow = true;
            });
        },

        removeFromList(id, list) {
            const idx = list.findIndex(c => c.id === id);
            if (idx !== -1) { list.splice(idx, 1); return true; }
            for (const c of list) {
                if (c.children && this.removeFromList(id, c.children)) return true;
            }
            return false;
        },

        findParentList(id, list = null) {
            const isTopCall = list === null;
            if (isTopCall) list = this.config.containers;
            if (list.some(c => c.id === id)) return list;
            for (const c of list) {
                if (c.children) {
                    const found = this.findParentList(id, c.children);
                    if (found) return found;
                }
            }
            return isTopCall ? this.config.containers : null;
        },

        // والد مستقیم یک node را برمی‌گرداند (null اگر ریشه، undefined اگر پیدا نشد)
        findParentContainerOf(id) {
            const search = (list, par) => {
                for (const c of list) {
                    if (c.id === id) return par;
                    const r = search(c.children || [], c);
                    if (r !== undefined) return r;
                }
                return undefined;
            };
            return search(this.config.containers, null);
        },

        // انتخاب والد یک ویجت (برای دکمه «انتخاب کانتینر» در overlay)
        selectParentOfWidget(widgetId) {
            const parent = this.findParentContainerOf(widgetId);
            if (parent) this.selectContainer(parent.id);
        },

        // ── CONTEXT MENU ─────────────────────────────────────
        openContextMenu(event, containerId) {
            this.selectContainer(containerId);
            this.widgetContextMenu.show = false; // widget menu را ببند
            const menuW = 240, menuH = 340;
            // Phase 3.9: open 2px away from the exact click point so the
            // cursor never lands exactly on the first item — a menu whose
            // top-left is pinned to the click coordinates puts the pointer
            // directly over item 1, and a second, immediate click (e.g. a
            // fast double-click-ish right-click-then-left-click) can land on
            // that same pixel before the user has visually registered the
            // menu, silently "swallowing" what the user meant as a fresh
            // click on the canvas underneath.
            let x = event.clientX + 2, y = event.clientY + 2;
            if (x + menuW > window.innerWidth) x = event.clientX - menuW;
            if (y + menuH > window.innerHeight) y = event.clientY - menuH;
            if (x < 0) x = 4;
            if (y < 0) y = 4;
            this.contextMenu = { show: true, x, y, containerId };
        },

        // Self-heals legacy/colliding ids in loaded config: two nodes sharing
        // an id break Alpine's :key reconciliation in the x-for loops above,
        // which can leave a stale duplicate DOM node behind for that id.
        _dedupeIds(nodes, seen = new Set()) {
            nodes.forEach(n => {
                if (seen.has(n.id)) this._regenerateIds(n);
                seen.add(n.id);
                if (n.children && n.children.length) this._dedupeIds(n.children, seen);
            });
        },

        _normalizeContainerDefaults(nodes) {
            nodes.forEach(n => {
                // Legacy/auto-converted containers (e.g. resolveBuilderConfig()'s
                // plain-text→HTML-widget fallback for pages saved before a
                // builder config existed) can carry only a partial shape —
                // missing `advanced` (confirmed: a real production page's
                // auto-content-N container had `style`/`layout` but no
                // `advanced` at all). Every renderer/helper in this file
                // assumes all three top-level sections always exist, so a
                // container missing one crashes its very first render pass —
                // and since the `<style>` tag's CSS regeneration walks ALL
                // root containers together (config.containers.map(...)), one
                // broken container poisons hover/custom-CSS output for the
                // ENTIRE page, not just itself. Backfill the whole missing
                // section from a fresh defaultContainer() — never merge
                // field-by-field here, since a section that IS present may
                // be a deliberate (if partial) real shape already in use.
                if (!n.advanced) n.advanced = this.defaultContainer().advanced;
                if (!n.style) n.style = this.defaultContainer().style;
                if (!n.layout) n.layout = this.defaultContainer().layout;
                if (n.layout && n.layout.align === 'stretch') n.layout.align = null;
                if (n.layout && n.layout.justify === 'flex-start') n.layout.justify = null;
                // wrap===true used to be collapsed to null here because true
                // WAS the (wrong, non-Elementor-parity) default at the time —
                // erasing it was harmless since both rendered identically.
                // Now that the real default is no-wrap (see childrenAreaStyle
                // below), true is a deliberate, meaningful "Wrap" choice the
                // user made via the Wrap/No Wrap toggle — collapsing it to
                // null here would silently flip that choice back to no-wrap
                // every time the editor loads. Must not touch it anymore.
                //
                // background.type / backgroundHover.type USED to be collapsed
                // to null here on every truthy value, not just the 'classic'
                // default — meaning a container with a deliberately-picked
                // gradient/image/video background (or even plain 'classic')
                // got its type silently erased on every single editor reload.
                // The canvas renderer's background check was a strict
                // === 'classic' / === 'color' comparison with no null
                // fallback (unlike the PHP renderer's ?? 'classic'), so once
                // nulled, the color/gradient/image the user picked stopped
                // rendering in the canvas entirely — while still sitting
                // correctly in the saved data the whole time (confirmed live:
                // background-color was 100% intact in the JSON, just never
                // reaching the DOM). Removed entirely rather than narrowed to
                // 'classic' only: generateContainerStyle() and
                // pbContainerStyle() are now both null-safe for this field
                // (bg.type ?? 'classic' / $bg['type'] ?? 'classic'), so there
                // is no longer any reason to mutate this value on load at all.
                if (n.style && n.style.overlay && n.style.overlay.type === 'color') n.style.overlay.type = null;
                if (n.style && n.style.overlayHover && n.style.overlayHover.type === 'color') n.style.overlayHover.type = null;
                // Padding's 10px default used to be backfilled directly into
                // advanced.padding here (containers created before "ادامه
                // ۳۵" carry padding:null forever, since a default only ever
                // applies to brand-new containers). That worked for
                // rendering, but made the applied 10 indistinguishable from
                // something the user actually typed — the padding/margin
                // boxes in the Advanced tab started showing "10" for every
                // untouched container, when the user explicitly wants those
                // boxes empty until they set a real value. Moved to a
                // render-only fallback in generateContainerStyle() instead
                // (mirroring pbContainerStyle() in PHP) — the data itself,
                // and therefore the display, stays untouched; only the CSS
                // output gets the 10px.
                // پنل‌های تب/آکاردئون/کاروسل (شاید ساخته‌ی NestedWidgets::upgradeLegacy در PHP با شکل ناقص)
                if (NestedWidget.isNested(n)) NestedWidget.backfill(n, () => this.defaultContainer());
                if (n.children && n.children.length) this._normalizeContainerDefaults(n.children);
            });
        },

        _regenerateIds(node) {
            if (!this._idCounter) this._idCounter = 0;
            this._idCounter++;
            node.id = 'c_' + Date.now() + '_' + this._idCounter + '_' + Math.random().toString(36).substr(2, 5);
            // پاپ‌آپ تکثیرشده/چسبانده‌شده: شناسه‌ی واحد تکراری ⇒ هر دو لینک یک پاپ‌آپ را باز می‌کردند
            if (node.type === 'widget' && node.widget === 'popup' && node.content
                && PopupWidget.usedIds(this.config.containers).includes(String(node.content.popupId || ''))) {
                node.content.popupId = PopupWidget.uniqueId(this.config.containers);
            }
            // پنل کناری تکثیرشده/چسبانده‌شده: همان مشکل نام تکراری
            if (node.type === 'widget' && node.widget === 'off-canvas' && node.content
                && OffCanvasWidget.usedNames(this.config.containers).includes(String(node.content.ocName || ''))) {
                node.content.ocName = OffCanvasWidget.uniqueName(this.config.containers);
            }
            if (node.children && node.children.length) {
                node.children.forEach(child => this._regenerateIds(child));
            }
        },

        ctxContainerRef() {
            return this.contextMenu.containerId ? this.findContainer(this.contextMenu.containerId) : null;
        },

        ctxEditContainer() {
            this.contextMenu.show = false;
        },

        ctxDuplicateContainer() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            this.duplicateContainer(id);
        },

        ctxAddSiblingContainer() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            const newC = this.defaultContainer();
            const list = this.findParentList(id);
            const idx = list.findIndex(c => c.id === id);
            list.splice(idx + 1, 0, newC);
            this.saveHistory('کانتینر افزوده‌شده');
            this.isDirty = true;
            this.refreshSortable();
            this.$nextTick(() => this.selectContainer(newC.id));
        },

        // ── CLIPBOARD (Phase 3.2/3.3) ──────────────────────────
        // Copy/Paste and Duplicate are two genuinely separate code paths:
        // Duplicate (above, and duplicateContainer()) always clones the
        // right-clicked/selected node itself, in place. Copy/Paste route
        // through this shared clipboard, which is what makes Paste insert
        // whatever was last explicitly copied — possibly a completely
        // different node — rather than re-cloning the paste target.
        // ── کلیپ‌بورد سراسری (بین برگه‌ها/نوشته‌ها) ───────────────
        // قبل از این، کلیپ‌بورد عملاً session-only بود: کپیِ کانتینر در
        // localStorage نوشته می‌شد ولی `init()` صریحاً `_clipboard = null`
        // می‌کرد و هیچ‌وقت از storage بازخوانی نمی‌شد، و کپیِ *ویجت* هم
        // اصلاً در storage نوشته نمی‌شد. نتیجه: کپی یک المان از یک برگه و
        // چسباندنش در برگه‌ی دیگر (کاری که المنتور وردپرس دارد) ناممکن بود.
        // الان یک کلیپ‌بورد واحد برای هر دو نوع گره (کانتینر و ویجت) در
        // localStorage نگه داشته می‌شود — پس بین برگه/نوشته، بین تب‌ها و
        // بعد از reload هم باقی می‌ماند. قالب ذخیره‌شده نسخه‌دار است
        // (`v: 2`) ولی قالب قدیمیِ «گرهِ لخت» هم هنوز خوانده می‌شود تا
        // کلیپ‌بوردِ جاماندهٔ نسخه‌ی قبل بی‌صدا دور ریخته نشود.
        CLIPBOARD_KEY: 'artabuilder_clipboard',

        // یک بررسی حداقلی شکل داده — فقط برای رد کردن محتوای خالی/خراب/
        // بیگانه‌ی localStorage (مثلاً داده‌ی اپ دیگری زیر همین کلید).
        // کانتینر با وجود آبجکت `layout` شناخته می‌شود و ویجت با
        // `type === 'widget'` + نام ویجت؛ هر دو کپی‌شدنی‌اند.
        isValidClipboardNode(obj) {
            if (!obj || typeof obj !== 'object' || typeof obj.id !== 'string') return false;
            if (obj.type === 'widget') return typeof obj.widget === 'string' && !!obj.widget;
            return !!(obj.layout && typeof obj.layout === 'object');
        },

        loadClipboardFromStorage() {
            try {
                const raw = localStorage.getItem(this.CLIPBOARD_KEY);
                if (!raw) return null;
                const parsed = JSON.parse(raw);
                // قالب نسخه‌دار جدید، و قالب لختِ قدیمی (سازگاری عقب‌رو)
                const node = (parsed && parsed.v && parsed.node) ? parsed.node : parsed;
                return this.isValidClipboardNode(node) ? node : null;
            } catch (e) {
                return null;
            }
        },

        /** نوشتن یک گره (کانتینر یا ویجت) در کلیپ‌بورد — هم در فیلد
         *  reactive حافظه (تا `:class="{ disabled: !_clipboard }"` همان
         *  لحظه آپدیت شود) و هم در localStorage (تا بین برگه‌ها/تب‌ها و
         *  بعد از reload بماند؛ Alpine با هر بارگذاری کامل صفحه از صفر
         *  init می‌شود و حالت SPA‌ای برای حملش وجود ندارد). */
        clipboardWrite(node) {
            if (!this.isValidClipboardNode(node)) return null;
            const clone = JSON.parse(JSON.stringify(node));
            this._clipboard = clone;
            try {
                localStorage.setItem(this.CLIPBOARD_KEY, JSON.stringify({
                    v: 2,
                    node: clone,
                    kind: clone.type === 'widget' ? 'widget' : 'container',
                    at: Date.now(),
                }));
            } catch (e) { /* storage در دسترس نیست/پر است — کلیپ‌بورد حافظه همین نشست کار می‌کند */ }
            return clone;
        },

        /** برچسب فارسی گره‌ی کلیپ‌بورد، برای متن toast و منوی راست‌کلیک */
        clipboardLabel() {
            const c = this._clipboard;
            if (!this.isValidClipboardNode(c)) return '';
            return c.type === 'widget' ? (this.widgetLabel ? this.widgetLabel(c) : 'المان') : 'کانتینر';
        },

        copyToClipboard(id) {
            const original = this.findContainer(id);
            if (!original) return;
            const clone = this.clipboardWrite(original);
            if (clone) this.showToast((clone.type === 'widget' ? this.clipboardLabel() : 'کانتینر') + ' کپی شد', 'success');
        },

        /** چسباندن محتوای کلیپ‌بورد.
         *  - اگر کلیپ‌بورد «ویجت» باشد و هدف یک کانتینر: به‌عنوان آخرین
         *    فرزند *داخل* همان کانتینر (رفتار المنتور).
         *  - در غیر این صورت: به‌عنوان خواهر/برادر بلافاصله بعد از هدف،
         *    داخل لیست والدِ خودِ هدف — هرگز داخل هدف و هرگز با بازنویسی آن.
         *  - بدون هدف (Ctrl+V با هیچ انتخابی / بوم خالی): کانتینر به انتهای
         *    ریشه، و ویجت داخل آخرین کانتینر ریشه. */
        pasteFromClipboard(targetId) {
            if (!this.isValidClipboardNode(this._clipboard)) {
                this.showToast('کلیپ‌بورد خالی است', 'warning');
                return;
            }
            const isWidget = this._clipboard.type === 'widget';
            const target = targetId ? this.findContainer(targetId) : null;
            const clone = JSON.parse(JSON.stringify(this._clipboard));
            this._regenerateIds(clone);

            if (!target) {
                if (isWidget) {
                    // ویجت در ریشه رندر نمی‌شود — باید داخل یک کانتینر برود
                    const host = [...this.config.containers].reverse().find(c => c.type !== 'widget');
                    if (!host) {
                        this.showToast('برای چسباندن المان، اول یک کانتینر بسازید', 'warning');
                        return;
                    }
                    if (!Array.isArray(host.children)) host.children = [];
                    host.children.push(clone);
                } else {
                    this.config.containers.push(clone);
                }
            } else if (isWidget && target.type !== 'widget') {
                if (!Array.isArray(target.children)) target.children = [];
                target.children.push(clone);
            } else {
                const list = this.findParentList(targetId);
                const idx = list.findIndex(c => c.id === targetId);
                list.splice(idx + 1, 0, clone);
            }

            this.saveHistory((isWidget ? this.clipboardLabel() : 'کانتینر') + ' چسبانده شد');
            this.isDirty = true;
            this.$nextTick(() => {
                this.refreshSortable();
                if (typeof this.refreshResize === 'function') this.refreshResize();
            });
            this.showToast((isWidget ? this.clipboardLabel() : 'کانتینر') + ' چسبانده شد', 'success');
            return clone;
        },

        // Style-only transfer (Phase 3.3): background/border/shadow/
        // padding/margin ONLY — never content, layout direction, or
        // children. A value already identical to the target's current one
        // is left untouched, both to honor the plan's explicit "skip"
        // requirement and so a style-paste that changes nothing doesn't
        // create a no-op undo step.
        STYLE_PASTE_KEYS: [['style', 'background'], ['style', 'border'], ['style', 'shadow'], ['advanced', 'padding'], ['advanced', 'margin']],

        pasteStyleToNode(targetId) {
            if (!this.isValidClipboardNode(this._clipboard)) return;
            const target = this.findContainer(targetId);
            if (!target) return;
            const source = this._clipboard;
            let changed = false;
            this.STYLE_PASTE_KEYS.forEach(([group, key]) => {
                if (!source[group] || source[group][key] === undefined) return;
                const sourceVal = JSON.parse(JSON.stringify(source[group][key]));
                if (JSON.stringify(target[group][key]) === JSON.stringify(sourceVal)) return;
                target[group][key] = sourceVal;
                changed = true;
            });
            if (!changed) return;
            this.saveHistory('استایل چسبانده شد');
            this.isDirty = true;
        },

        ctxCopyContainer() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            this.copyToClipboard(id);
        },

        ctxPasteContainer() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            this.pasteFromClipboard(id);
        },

        ctxPasteStyle() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            if (!this._styleClipboard) return;
            const target = this.findContainer(id);
            if (!target) return;
            const clip = this._styleClipboard;
            target.style = JSON.parse(JSON.stringify(clip.style || clip || {}));
            // ادامه ۱۳۴ — کاربر گزارش داد بعد از کپی/چسباندن استایل، پدینگ
            // و مارجین چسبانده نمی‌شدن با اینکه رنگ/گرد کردن گوشه‌ها درست
            // چسبانده می‌شدن. ریشه: برخلاف ویجت‌ها (که padding/margin رو
            // داخل خودِ style نگه می‌دارن)، کانتینرها این دو رو توی یک
            // آبجکت کاملاً جدا (advanced.padding/advanced.margin) نگه
            // می‌دارن که این تابع قبلاً اصلاً بهش دست نمی‌زد — کپی/چسباندن
            // فقط style رو پوشش می‌داد. الان spacing هم (شامل breakpoint
            // های tablet/mobile، برای تطابق کامل با «هر چیزی که برداشتیم»)
            // جدا کپی/چسبانده می‌شه.
            if (clip.spacing) {
                const sp = JSON.parse(JSON.stringify(clip.spacing));
                if (sp.padding !== undefined) target.advanced.padding = sp.padding;
                if (sp.padding_tablet !== undefined) target.advanced.padding_tablet = sp.padding_tablet;
                if (sp.padding_mobile !== undefined) target.advanced.padding_mobile = sp.padding_mobile;
                if (sp.margin !== undefined) target.advanced.margin = sp.margin;
                if (sp.margin_tablet !== undefined) target.advanced.margin_tablet = sp.margin_tablet;
                if (sp.margin_mobile !== undefined) target.advanced.margin_mobile = sp.margin_mobile;
            }
            this.saveHistory('استایل چسبانده شد');
            this.isDirty = true;
            this.showToast('استایل چسبانده شد', 'success');
        },

        /** کپی استایل کانتینر انتخاب‌شده به کلیپ‌بورد استایل — شامل
         *  فاصله‌ی داخلی/خارجی (advanced.padding/margin) هم می‌شه، چون
         *  برخلاف ویجت‌ها این دو برای کانتینر جزو style نیستن. */
        ctxCopyStyle() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            const container = this.findContainer(id);
            if (!container) return;
            const adv = container.advanced || {};
            this._styleClipboard = {
                style: JSON.parse(JSON.stringify(container.style || {})),
                spacing: JSON.parse(JSON.stringify({
                    padding: adv.padding, padding_tablet: adv.padding_tablet, padding_mobile: adv.padding_mobile,
                    margin: adv.margin, margin_tablet: adv.margin_tablet, margin_mobile: adv.margin_mobile
                }))
            };
            this.showToast('استایل کپی شد', 'success');
        },

        /** بازنشانی استایل کانتینر به حالت پیش‌فرض */
        ctxResetStyle() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            const container = this.findContainer(id);
            if (!container) return;
            const defaultStyle = this.defaultContainer().style;
            container.style = JSON.parse(JSON.stringify(defaultStyle));
            this.saveHistory('استایل بازنشانی شد');
            this.isDirty = true;
            this.showToast('استایل بازنشانی شد', 'success');
        },

        // ── WIDGET CONTEXT MENU ─────────────────────────────────
        /** باز کردن context menu روی یک widget */
        openWidgetContextMenu(event, widgetId) {
            this.selectContainer(widgetId);
            // context menu کانتینر را ببند
            this.contextMenu.show = false;
            const menuW = 240, menuH = 300;
            let x = event.clientX + 2;
            let y = event.clientY + 2;
            if (x + menuW > window.innerWidth)  x = event.clientX - menuW - 2;
            if (y + menuH > window.innerHeight) y = event.clientY - menuH - 2;
            this.widgetContextMenu = { show: true, x, y, widgetId };
        },

        /** ویرایش المان — المان را انتخاب کرده و پنل تنظیمات را باز می‌کند */
        ctxEditWidget() {
            const id = this.widgetContextMenu.widgetId;
            this.widgetContextMenu.show = false;
            this.selectContainer(id);
            if (typeof window.pbOpenEditTab === 'function') window.pbOpenEditTab();
        },

        ctxDuplicateWidget() {
            const id = this.widgetContextMenu.widgetId;
            this.widgetContextMenu.show = false;
            this.duplicateContainer(id);
        },

        ctxCopyWidget() {
            const id = this.widgetContextMenu.widgetId;
            this.widgetContextMenu.show = false;
            const widget = this.findContainer(id);
            if (!widget) return;
            // از مسیر مشترک کلیپ‌بورد می‌رود تا در localStorage هم بنشیند و
            // در برگه/نوشته‌ی دیگر قابل چسباندن باشد.
            this.clipboardWrite(widget);
            this.showToast('المان کپی شد', 'success');
        },

        /** چسباندن کلیپ‌بورد بعد از این المان (یا داخل کانتینرِ والد، اگر
         *  کلیپ‌بورد یک ویجت باشد و هدف خودش ویجت باشد ⇒ خواهر/برادر). */
        ctxPasteWidget() {
            const id = this.widgetContextMenu.widgetId;
            this.widgetContextMenu.show = false;
            this.pasteFromClipboard(id);
        },

        ctxCopyWidgetStyle() {
            const id = this.widgetContextMenu.widgetId;
            this.widgetContextMenu.show = false;
            const widget = this.findContainer(id);
            if (!widget) return;
            // ادامه ۱۳۴ — همون شکل clipboard که ctxCopyStyle (کانتینر)
            // استفاده می‌کنه (تا اگه کاربر بین کانتینر/ویجت کپی‌پیست کرد،
            // چیزی خراب نشه) — برای ویجت‌ها padding/margin از قبل داخل
            // خودِ style هستن، پس spacing جدا لازم نیست.
            this._styleClipboard = { style: JSON.parse(JSON.stringify(widget.style || {})), spacing: null };
            this.showToast('استایل المان کپی شد', 'success');
        },

        ctxPasteWidgetStyle() {
            const id = this.widgetContextMenu.widgetId;
            this.widgetContextMenu.show = false;
            if (!this._styleClipboard) return;
            const widget = this.findContainer(id);
            if (!widget) return;
            const clip = this._styleClipboard;
            widget.style = JSON.parse(JSON.stringify(clip.style || clip || {}));
            this.saveHistory('استایل چسبانده شد');
            this.isDirty = true;
            this.showToast('استایل المان چسبانده شد', 'success');
        },

        ctxResetWidgetStyle() {
            const id = this.widgetContextMenu.widgetId;
            this.widgetContextMenu.show = false;
            const widget = this.findContainer(id);
            if (!widget) return;
            widget.style = {};
            this.saveHistory('استایل بازنشانی شد');
            this.isDirty = true;
            this.showToast('استایل المان بازنشانی شد', 'success');
        },

        ctxDeleteWidget() {
            const id = this.widgetContextMenu.widgetId;
            this.widgetContextMenu.show = false;
            this.deleteContainer(id);
        },

        // ── COLOR PICKER ─────────────────────────────────────────

        /** HEX → {r,g,b,a} */
        _hexToRgb(hex) {
            hex = (hex||'#000').replace('#','');
            if (hex.length===3) hex=hex.split('').map(c=>c+c).join('');
            if (hex.length===6) hex+='ff';
            return {
                r:parseInt(hex.substr(0,2),16),
                g:parseInt(hex.substr(2,2),16),
                b:parseInt(hex.substr(4,2),16),
                a:parseInt(hex.substr(6,2),16)/255,
            };
        },

        /** RGB → {h,s,v} */
        _rgbToHsv(r,g,b) {
            r/=255;g/=255;b/=255;
            const max=Math.max(r,g,b),min=Math.min(r,g,b),d=max-min;
            let h=0,s=max===0?0:d/max,v=max;
            if(d!==0){
                if(max===r) h=((g-b)/d+(g<b?6:0))/6;
                else if(max===g) h=((b-r)/d+2)/6;
                else h=((r-g)/d+4)/6;
            }
            return {h:Math.round(h*360),s:Math.round(s*100),v:Math.round(v*100)};
        },

        /** HSV → {r,g,b} */
        _hsvToRgb(h,s,v) {
            h/=360;s/=100;v/=100;
            const i=Math.floor(h*6),f=h*6-i,
                  p=v*(1-s),q=v*(1-f*s),t=v*(1-(1-f)*s);
            let r,g,b;
            switch(i%6){
                case 0:r=v;g=t;b=p;break;case 1:r=q;g=v;b=p;break;
                case 2:r=p;g=v;b=t;break;case 3:r=p;g=q;b=v;break;
                case 4:r=t;g=p;b=v;break;case 5:r=v;g=p;b=q;break;
            }
            return {r:Math.round(r*255),g:Math.round(g*255),b:Math.round(b*255)};
        },

        /** RGB+A → HEX string */
        _toHex(r,g,b,a=1) {
            const h=n=>n.toString(16).padStart(2,'0').toUpperCase();
            return '#'+h(r)+h(g)+h(b)+(a<1?h(Math.round(a*255)):'');
        },

        /** رنگ فعلی به HEX */
        cpCurrentHex() {
            const {r,g,b}=this._hsvToRgb(this.colorPicker.h,this.colorPicker.s,this.colorPicker.v);
            return this._toHex(r,g,b,this.colorPicker.a);
        },

        /** sync hexInput از h/s/v/a */
        cpSyncHex() {
            this.colorPicker.hexInput=this.cpCurrentHex();
        },

        /** parse string ورودی → h/s/v/a */
        cpParseColor(val) {
            if(!val){this.colorPicker.h=0;this.colorPicker.s=0;this.colorPicker.v=0;this.colorPicker.a=1;this.cpSyncHex();return;}
            val=val.trim();
            let r=0,g=0,b=0,a=1;
            if(val.startsWith('#')){
                const c=this._hexToRgb(val);r=c.r;g=c.g;b=c.b;a=c.a;
            } else if(val.startsWith('rgb')){
                const m=val.match(/rgba?\((\d+)[, ]+(\d+)[, ]+(\d+)(?:[, ]+([\d.]+))?\)/);
                if(m){r=+m[1];g=+m[2];b=+m[3];a=m[4]!==undefined?+m[4]:1;}
            }
            const hsv=this._rgbToHsv(r,g,b);
            this.colorPicker.h=hsv.h;this.colorPicker.s=hsv.s;this.colorPicker.v=hsv.v;this.colorPicker.a=a;
            this.cpSyncHex();
        },

        /** باز کردن color picker */
        openColorPicker(event, getter, setter) {
            const raw = getter();
            this.colorPicker._setter = setter;
            this.colorPicker._originalValue = raw;
            this.cpParseColor(raw || '#1967d2');
            const rect = event.currentTarget.getBoundingClientRect();
            let x = rect.right + 10, y = rect.top - 10;
            if (x + 285 > window.innerWidth) x = rect.left - 293;
            if (y + 450 > window.innerHeight) y = window.innerHeight - 458;
            if (y < 8) y = 8;
            this.colorPicker.x = Math.round(x);
            this.colorPicker.y = Math.round(y);
            this.colorPicker.show = true;
        },

        /** اعمال رنگ به model */
        cpCommit() {
            this.cpSyncHex();
            if (this.colorPicker._setter) this.colorPicker._setter(this.colorPicker.hexInput);
        },

        /** شروع drag روی gradient */
        cpGradientDown(e) {
            this.colorPicker.dragging = true;
            this.colorPicker._gradientRect = e.currentTarget.getBoundingClientRect();
            this._cpApplyGradientEvent(e);
        },

        /** حرکت موس (window level) */
        cpGradientMoveWindow(e) {
            if (!this.colorPicker.dragging) return;
            this._cpApplyGradientEvent(e);
        },

        _cpApplyGradientEvent(e) {
            const rect = this.colorPicker._gradientRect;
            if (!rect) return;
            const x = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
            const y = Math.max(0, Math.min(1, (e.clientY - rect.top) / rect.height));
            this.colorPicker.s = Math.round(x * 100);
            this.colorPicker.v = Math.round((1 - y) * 100);
            this.cpCommit();
        },

        cpHueChange(val)   { this.colorPicker.h = +val; this.cpCommit(); },
        cpAlphaChange(val) { this.colorPicker.a = +val / 100; this.cpCommit(); },

        /** تغییر hex از input */
        cpHexInputApply() {
            let val = this.colorPicker.hexInput.trim();
            if (!val.startsWith('#')) val = '#' + val;
            if (/^#[0-9A-Fa-f]{6}([0-9A-Fa-f]{2})?$/.test(val)) {
                this.cpParseColor(val); this.cpCommit();
            }
        },

        cpAddSwatch() {
            const hex = this.cpCurrentHex();
            if (!this.colorPicker.swatches.includes(hex)) {
                this.colorPicker.swatches.unshift(hex);
                if (this.colorPicker.swatches.length > 14) this.colorPicker.swatches.pop();
            }
        },

        cpApplySwatch(hex) { this.cpParseColor(hex); this.cpCommit(); },

        cpReset() {
            if (this.colorPicker._setter) this.colorPicker._setter('');
            this.colorPicker.show = false;
        },

        /** EyeDropper API (مرورگرهای مدرن) */
        async cpEyedropper() {
            if (!window.EyeDropper) { this.showToast('EyeDropper پشتیبانی نمی‌شود', 'error'); return; }
            try {
                const result = await new EyeDropper().open();
                this.cpParseColor(result.sRGBHex); this.cpCommit();
            } catch(e) {}
        },

        ctxReopenStructure() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            const container = this.findContainer(id);
            if (!container) return;
            if (container.children && container.children.length > 0) {
                if (!confirm('تغییر ساختار، محتوای داخل کانتینر را پاک می‌کند. ادامه می‌دهید؟')) return;
            }
            container.children = [];
            container.structurePickerDismissed = false;
            this.activeStructurePickerId = container.id;
            this.chooser.open = false;
            this.saveHistory('ساختار کانتینر تغییر کرد');
            this.isDirty = true;
        },

        ctxDeleteContainer() {
            const id = this.contextMenu.containerId;
            this.contextMenu.show = false;
            const container = this.findContainer(id);
            if (!container) return;
            // پنلِ تب/آیتم/اسلاید ⇒ همان «حذف آیتم» پنل تنظیمات
            const parent = this.findParentContainerOf(id);
            if (parent && this.isNestedWidget(parent)) {
                this.removeNestedItem(parent, parent.children.indexOf(container));
                return;
            }
            if (container.children && container.children.length > 0) {
                if (!confirm('این کانتینر و تمام محتوای آن حذف خواهد شد. آیا مطمئن هستید؟')) return;
            }
            // ستون‌های هم‌عرض ⇒ بقیه دوباره مساوی (همان deleteContainer)
            const eqRow = this.equalColumnsRow(parent) ? parent : null;
            this.removeFromList(id, this.config.containers);
            if (eqRow) this.spreadEqualColumns(eqRow);
            if (this.selected && (this.selected.id === id || !this.findNodeById(this.selected.id, this.config.containers))) this.selected = null;
            this.saveHistory('کانتینر حذف شد');
            this.isDirty = true;
        },

        defaultContainer() {
            return {
                id: 'c_' + Date.now() + '_' + Math.random().toString(36).substr(2, 5),
                type: 'container',
                layout: {
                    containerType: 'flex',
                    // ادامه ۱۶۶ — پیش‌فرض دیگه رشته‌ی واقعی 'row' نیست
                    // (که باعث می‌شد دکمه‌ی «ردیف - افقی» همیشه از اول
                    // آبی/فعال نشون داده بشه)، بلکه خالیه — دقیقاً همون
                    // قرارداد toggle-off سراسری این پروژه (مثل advanced.
                    // order/alignSelf). رفتار بصری واقعی (ردیف) دست‌نخورده
                    // می‌مونه چون هر جای رندر که این فیلد رو می‌خونه با
                    // `|| 'row'` امن شده.
                    direction: '',
                    justify: 'flex-start',
                    align: null,
                    wrap: null,
                    // Real Elementor containers touch by default — flexbox's
                    // native gap is 0 unless the designer explicitly sets
                    // one; ArtMentor previously defaulted to 20px, which is
                    // why freshly-built rows never matched Elementor's own
                    // "no gap" starting point.
                    gap: { row: 0, col: 0, unit: 'px', linked: true },
                    width: { value: 100, unit: '%' },
                    width_tablet: null,
                    width_mobile: null,
                    minHeight: { value: 0, unit: 'px' },
                    minHeight_tablet: null,
                    minHeight_mobile: null,
                    contentWidth: 'full',
                    boxedMaxWidth: 1140,
                    stretchRows: false,
                    // Elementor-parity fields
                    htmlTag: 'div',
                    heightType: 'default',
                    alignContent: 'normal',
                    alignContent_tablet: null,
                    alignContent_mobile: null,
                    direction_tablet: null,
                    direction_mobile: null,
                    justify_tablet: null,
                    justify_mobile: null,
                    align_tablet: null,
                    align_mobile: null,
                    wrap_tablet: null,
                    wrap_mobile: null,
                    gap_tablet: null,
                    gap_mobile: null
                },
                style: {
                    background: {
                        type: null,
                        // Phase 6.2: transparent/unset by default — a real
                        // container background breaks dark themes (every new
                        // container was opaque white until the designer
                        // explicitly picked a color). generateContainerStyle()
                        // already only emits background-color when this is
                        // truthy, so '' correctly means "inherit, no color".
                        color: '',
                        gradient: {
                            type: 'linear',
                            angle: 135,
                            stops: [{ color: '#667eea', position: 0 }, { color: '#764ba2', position: 100 }]
                        },
                        image: { src: '', position: 'center center', size: 'cover', repeat: 'no-repeat', attachment: 'scroll' },
                        video: { url: '', playOnMobile: false, fallbackImage: '' }
                    },
                    backgroundHover: {
                        type: null,
                        color: '',
                        gradient: {
                            type: 'linear',
                            angle: 135,
                            stops: [{ color: '#667eea', position: 0 }, { color: '#764ba2', position: 100 }]
                        },
                        image: { src: '', position: 'center center', size: 'cover', repeat: 'no-repeat', attachment: 'scroll' },
                        video: { url: '', playOnMobile: false, fallbackImage: '' }
                    },
                    overlay: {
                        enabled: false,
                        type: 'color',
                        color: 'rgba(0,0,0,0.5)',
                        gradient: { type: 'linear', angle: 135, stops: [{ color: '#000000', position: 0 }, { color: '#000000', position: 100 }] },
                        image: { src: '', position: 'center center', size: 'cover', repeat: 'no-repeat', attachment: 'scroll' },
                        opacity: 50
                    },
                    overlayHover: {
                        enabled: false,
                        type: 'color',
                        color: 'rgba(0,0,0,0.5)',
                        gradient: { type: 'linear', angle: 135, stops: [{ color: '#000000', position: 0 }, { color: '#000000', position: 100 }] },
                        image: { src: '', position: 'center center', size: 'cover', repeat: 'no-repeat', attachment: 'scroll' },
                        opacity: 50
                    },
                    border: {
                        type: 'none',
                        width: { top: 1, right: 1, bottom: 1, left: 1, linked: true },
                        color: '#e5e7eb',
                        radius: { tl: '', tr: '', br: '', bl: '', unit: 'px', linked: true }
                    },
                    borderHover: {
                        type: 'none',
                        width: { top: 1, right: 1, bottom: 1, left: 1, linked: true },
                        color: '#e5e7eb',
                        radius: { tl: '', tr: '', br: '', bl: '', unit: 'px', linked: true },
                        transitionDuration: 300
                    },
                    // ادامه ۱۶۶ — x/y/blur/spread از عددهای واقعی به رشته‌ی
                    // خالی تغییر کردن (قرارداد toggle-off سراسری، مثل
                    // layout.direction بالاتر) تا باکس‌های عددی بلافاصله
                    // بعد از فعال‌کردن «سایه جعبه» خالی نمایش داده بشن؛
                    // مقدار بصری واقعی (0/4/16/0) از رندرر با fallback
                    // تأمین می‌شه، نه از اینجا.
                    shadow: { enabled: false, x: '', y: '', blur: '', spread: '', color: 'rgba(0,0,0,0.1)', inset: false },
                    shadowHover: { enabled: false, x: '', y: '', blur: '', spread: '', color: 'rgba(0,0,0,0.1)', inset: false },
                    shapeDividers: {
                        top:    { type: 'none', color: '#ffffff', width: 100, height: 100, flip: false, front: false },
                        bottom: { type: 'none', color: '#ffffff', width: 100, height: 100, flip: false, front: false }
                    },
                    globalColors: { containerBg: '', linkColor: '', useBgLayer: false }
                },
                advanced: {
                    // Phase 4.1: margin stays EMPTY (never a real number) —
                    // real Elementor has no default margin on a fresh
                    // container either, and CSS never renders a margin the
                    // user didn't actually type (generateContainerStyle()
                    // skips empty sides entirely).
                    margin:        { top: '', right: '', bottom: '', left: '', unit: 'px', linked: true },
                    margin_tablet: null,
                    margin_mobile: null,
                    // Padding DOES get a real default, matching confirmed
                    // real Elementor behavior (10px on all sides for a
                    // fresh Container). This used to be empty here too, with
                    // 10px only existing as a canvas-only CSS convenience
                    // rule (.pb-container-inner{padding:10px} in
                    // index.blade.php) that made a padding-less container
                    // LOOK padded while editing — but the published site
                    // never had that rule, so a container with a background
                    // color and no widgets showed its background flush
                    // against its children in the editor but with zero
                    // breathing room on the real site: canvas and site
                    // disagreed about what the container actually looked
                    // like. Making it real, saved data means both agree,
                    // and matches Elementor's own default instead of an
                    // arbitrary ArtMentor number. That CSS rule stays as a
                    // harmless fallback for existing containers whose
                    // padding is still '' (this real value simply wins via
                    // higher inline-style specificity once present).
                    padding:        { top: 10, right: 10, bottom: 10, left: 10, unit: 'px', linked: true },
                    padding_tablet: null,
                    padding_mobile: null,
                    alignSelf: 'auto',
                    order: '',
                    flexSize: '',
                    flexCustom: { grow: 0, shrink: 1, basis: 'auto' },
                    position: 'default',
                    stickyOffset: 0,
                    zIndex: 0,
                    cssId: '',
                    cssClass: '',
                    overflow: 'visible',
                    conditionalDisplay: { enabled: false, rules: [] },
                    motionEffects: {
                        scroll:   { enabled: false, direction: 'vertical', speed: 4, viewportStart: 0, viewportEnd: 100 },
                        mouse:    { enabled: false, effect: 'tilt', speed: 1, hoverOnly: false, glare: false, glareColor: 'rgba(255,200,150,.14)' },
                        sticky:   'none',
                        // ۲۰۲۶-۱۱-۰۷ — جلوه‌های اسکرولی عمومی کانتینر (تصمیم کاربر؛ طرح Orange Squre):
                        scrollBg:       { enabled: false, offset: 40, color: 'rgba(11,11,12,.72)', blur: 14 },
                        scrollProgress: { enabled: false, side: 'right', offset: 28, width: 1, color: '#ff6a00', trackColor: 'rgba(255,255,255,.08)' },
                        scrollVar:      { enabled: false },
                        centerClass:    { enabled: false },
                        entrance: { animation: 'none', duration: 1000, delay: 0 }
                    },
                    blockReveal: { enabled: false, type: 'reveal-left', color: '#1967d2' },
                    particles:   { enabled: false, density: 80, color: '#1967d2', speed: 1, opacity: 1, sizeMin: 2, sizeMax: 5, shape: 'circle' },
                    transform: {
                        rotate: 0, rotateX: 0, rotateY: 0,
                        skewX: 0, skewY: 0,
                        scaleX: 1, scaleY: 1,
                        flipH: false, flipV: false,
                        offsetX: 0, offsetY: 0
                    },
                    transformHover: {
                        rotate: 0, rotateX: 0, rotateY: 0,
                        skewX: 0, skewY: 0,
                        scaleX: 1, scaleY: 1,
                        flipH: false, flipV: false,
                        offsetX: 0, offsetY: 0,
                        transitionDuration: 300
                    },
                    responsive: { hideDesktop: false, hideTablet: false, hideMobile: false },
                    hideDesktop: false,
                    hideTablet: false,
                    hideMobile: false,
                    // «سرعت و عملکرد ‹ عناصر سازنده صفحه بدون سئو»: فرزندان این کانتینر روی سایت با تأخیر ساخته می‌شن
                    lazyRender: false,
                    customAttributes: [],
                    customCss: ''
                },
                children: []
            };
        },

        defaultGrid() {
            const base = this.defaultContainer();
            base.layout.containerType = 'grid';
            base.layout.gridOverviewToggle = true;
            base.layout.gridCols = 3;
            base.layout.gridRowsCount = 2;
            base.layout.gridRowGap = '';
            base.layout.gridColGap = '';
            base.layout.gridAutoFlow = 'row';
            base.layout.gridJustifyItems = 'stretch';
            base.layout.gridAlignItems = 'stretch';
            return base;
        },

        // ادامه ۱۴۵ (اولیه) + ادامه ۱۷۱ (بازسازی کامل معماری). «شبکه حلقه»
        // (Elementor Pro's Loop Grid). برخلاف نسخه‌ی اولیه (که «قالب آیتم»
        // رو مستقیم داخل `children[0]` همین کانتینر نگه می‌داشت — کاربر این
        // معماری رو صریحاً «از پایه اشتباه» اعلام کرد، چون در المنتور واقعی
        // قالب یک سند کاملاً مستقل و قابل‌استفاده‌ی مجددِ)، الان قالب هرگز
        // فرزند این کانتینر نیست — `children` همیشه خالیه. به‌جاش
        // `loopGrid.templatePageId` به یک `Page` مستقل (با
        // `template_type='loop-item'`، دقیقاً همون الگوی صفحه‌ی مخفیِ
        // Header/Footer Builder) اشاره می‌کنه؛ رندر واقعی (PHP) اون صفحه رو
        // لود و به‌ازای هر رکورد واقعی تکرار می‌کنه. کانواس هرگز محتوای الگو
        // رو رندر نمی‌کنه (بدون دسترسی به دیتابیس) — فقط یک بج/empty-state.
        // ادامه ۱۸۱ — فیلدهای کوئری «شبکه حلقه»، هم‌تراز با Elementor Pro
        // Loop Grid واقعی (تأییدشده با ویدیوی مرجع کاربر، ۲۰۲۶-۱۰-۲۰): source
        // گسترده‌تر (posts/products/projects/pages + manual/current_query/
        // related مطابق المنتور + post-categories/product-categories که
        // اختصاصی ArtaCMS هستن و به تصمیم صریح کاربر نگه داشته شدن)،
        // include/exclude دوحالته + «شامل بر اساس» چندمعیاره (شرط=تاکسونومی،
        // نویسنده)، فیلتر تاریخ، مرتب‌سازی گسترده، شناسه‌ی کوئری (فقط
        // ذخیره — افزونه‌ی فیلتری روی سایت مرجع نصب نبود، پس بدون رفتار
        // اجراییه، دقیقاً مثل خودِ المنتور بدون افزونه‌ی همراه).
        // category/author/includeIds/excludeIds قدیمی حذف نشدن — فقط برای
        // سازگاری با صفحات ذخیره‌شده‌ی قبل از این تغییر، رندرر PHP
        // (pbLoopGridQuery) همچنان بهشون fallback می‌کنه؛ کانتینر تازه
        // دیگه این کلیدها رو نمی‌سازه.
        defaultLoopGridQueryFields() {
            return {
                source: 'posts',
                includeExclude: 'include',   // 'include' | 'exclude'
                includeBy: [],               // [{ type:'term'|'author', items:[{id,label}] }]
                itemType: 'posts',           // source==='manual'|'related' → posts|products|projects|pages
                manualItems: [],             // source==='manual'
                relatedRefId: null,          // source==='related'
                relatedRefLabel: '',
                dateFilter: 'all',           // all|last-day|last-week|last-month|last-3-months|last-year|custom
                dateFrom: '',
                dateTo: '',
                orderBy: 'date',             // date|title|random|menu_order|modified|comment_count
                order: 'desc',
                queryId: '',
            };
        },

        defaultLoopGridContainer() {
            const base = this.defaultContainer();
            base.layout.containerType = 'loop-grid';
            base.layout.gridCols = 3;
            base.layout.gridCols_tablet = null;
            base.layout.gridCols_mobile = null;
            base.layout.gridRowGap = '20';
            base.layout.gridColGap = '20';
            base.loopGrid = {
                ...this.defaultLoopGridQueryFields(),
                templatePageId: null,     // id واقعی صفحه‌ی «Page» که نقش قالب آیتم رو داره
                templateName: '',         // فقط برای نمایش نام الگو در بج کانواس، بدون دسترسی به DB
                offset: 0,
                postsPerPage: 6,
                rows: 0,                  // 0 = بدون سقف نمایشی (فقط postsPerPage حساب می‌شه)
                // ادامه ۱۸۳ — فاز ۳ («صفحه‌گذاری»، Elementor-parity): ۶ حالت
                // تأییدشده‌ی کاربر از پنل واقعی. فیلدهای هر حالت در
                // loopGrid.pagination (زیر همین شیء) جمع شدن — نه مسطح روی
                // loopGrid، چون «برچسب قبلی/بعدی»، «شناسه دکمه» و... فقط
                // معنای صفحه‌گذاری دارن، نه کوئری/چیدمان.
                paginationType: 'none',   // none|numbers|prev-next|numbers-prev-next|load-more|infinite-scroll
                pagination: {
                    pageLimit: 5,          // «محدودیت صفحه» — حالت‌های شماره‌دار
                    shorten: false,        // «کوتاه شدن» — فقط numbers/numbers-prev-next
                    prevLabel: 'قبلی',     // فقط prev-next/numbers-prev-next
                    nextLabel: 'بعد',
                    align: '',             // '' (پیش‌فرض/ناچیده) | right|center|left
                    // تفسیر گزارش‌شده (RULES.md ۱.۱، نه حدس — متن دقیق گزینه‌ی
                    // دومِ این dropdown در مرجع دیده نشد): بازخوانی AJAX همون
                    // صفحه (بدون رفرش کامل) در برابر بارگذاری مجدد کامل صفحه.
                    loadType: 'reload',    // reload | ajax
                    // تفسیر گزارش‌شده: خاموش (پیش‌فرض) = پارامتر صفحه‌بندی
                    // بین همه‌ی شبکه‌های حلقه‌ی یک صفحه مشترکه؛ روشن = هرکدوم
                    // پارامتر جدای خودش رو می‌گیره (دقیقاً متن راهنمای خودِ پنل).
                    perInstance: false,
                    spinner: true,          // فقط load-more/infinite-scroll
                    buttonText: 'بارگذاری بیشتر', // فقط load-more
                    showIcon: false,       // تفسیر گزارش‌شده: دکمه‌ی «آیکون» پنل دو حالته بود (آیکون پیش‌فرض/هیچ)، نه یک icon-picker کامل
                    buttonId: '',
                    noMoreAlign: '',
                    noMoreCustomEnabled: false,
                    noMoreMessage: 'پست دیگری برای نمایش وجود ندارد',
                },
                // «گزینه‌های اضافی» (نه «صفحه‌بندی») طبق پنل واقعی المنتور —
                // toggle+متن، نه فقط یک متن ثابت.
                noResultsMessageEnabled: false,
                noResultsMessage: 'موردی برای نمایش وجود ندارد',
                // ادامه ۱۸۲ — فاز ۲ («طرح‌بندی»): فقط برای loop-grid معنا
                // دارد، نه loop-carousel (آن‌جا فیلدهای کاروسل خودش
                // CSS grid/masonry نمی‌شناسند — تأییدشده با ویدیوی مرجع که
                // فقط روی ویجت «شبکه حلقه» این فیلدها را نشان داد).
                masonry: false,            // «یازنی» — چیدمان ستونی به‌جای ردیفی (CSS columns، نه true CSS-grid masonry)
                equalHeight: false,        // «ارتفاع مساوی» — align-items:stretch در مقابل start
                alternateEnabled: false,   // «یک الگوی جایگزین اعمال کنید»
                alternateTemplates: [],    // [{templatePageId,templateName,position,onceOnly,columnSpan,columnSpan_tablet,columnSpan_mobile,fixedPosition}]
            };
            base.children = [];
            return base;
        },

        // چرخ و فلک حلقه (Loop Carousel) — ویجت کاملاً مجزا از «شبکه حلقه»
        // (containerType خودش، آیتم پنل خودش، تب تنظیمات خودش)، طبق دستور
        // صریح کاربر: «نمی‌خوام با هیچ ویجت دیگه‌ای ادغام بشه». تحقیق روی
        // رفتار واقعی Elementor Loop Carousel (چند منبع مستقل) تأیید کرد:
        // مکانیزم «الگو»/«کوئری» بین این دو ویجت ۱۰۰٪ مشترکه (همون Loop Item
        // Template + همون Query controls) — فقط «نحوه‌ی نمایش» فرق می‌کنه
        // (چیدمان+صفحه‌بندی → تنظیمات کاروسل: اسلاید‌در‌دید/اسلاید‌در‌اسکرول/
        // اتوپلی/توقف‌با‌هاور/حلقه‌بی‌نهایت/فلش/نقاط/سرعت/فاصله). برای همین
        // `loopGrid` (کوئری/الگو) عیناً همون شکل loop-grid رو داره — نه برای
        // ادغام دو ویجت، بلکه چون این بخش واقعاً از نظر معنایی «داده»ی
        // یکسانیه؛ کد مشترک fetchLoopTemplates()/createLoopTemplate()/
        // openLoopTemplateEditor() و endpoint‌های سرور بدون تغییر reuse
        // می‌شن. `loopCarousel` یک آبجکت کاملاً جدا و مستقله برای تنظیمات
        // نمایشیِ کاروسل — هیچ‌جای دیگه‌ای این کلید رو نمی‌خونه.
        defaultLoopCarouselContainer() {
            const base = this.defaultContainer();
            base.layout.containerType = 'loop-carousel';
            base.loopGrid = {
                ...this.defaultLoopGridQueryFields(),
                templatePageId: null,
                templateName: '',
                offset: 0,
                postsPerPage: 8,           // تعداد کل آیتم‌های بارگذاری‌شده در کاروسل (نه «در هر صفحه»)
            };
            base.loopCarousel = {
                slidesPerView: 3,          // ریسپانسیو — _tablet/_mobile
                slidesPerView_tablet: 2,
                slidesPerView_mobile: 1,
                slidesToScroll: 1,
                gap: 16,                   // px
                autoplay: true,
                autoplaySpeed: 4000,       // ms
                pauseOnHover: true,
                infiniteLoop: true,
                showArrows: true,
                showDots: true,
                transitionSpeed: 500,      // ms
            };
            base.children = [];
            return base;
        },

        // ادامه ۱۸۱ — «انتخاب دستی»/«مرتبط»/«کوئری کنونی» خودشون مدل رو
        // مشخص نمی‌کنن (source فقط یک «حالت» است، نه یک نوع محتوا) — این
        // تابع همیشه source واقعیِ قابل‌استفاده برای استعلام الگو/تاکسونومی/
        // جستجو رو برمی‌گردونه: برای manual/related یعنی itemType انتخابی
        // کاربر، برای current_query (تفسیر گزارش‌شده، نه حدس — این پروژه
        // صفحه‌ی آرشیو/تک‌پست قابل‌بایند نداره) یعنی 'posts'، برای بقیه خودِ
        // source.
        loopGridTemplateSource(loopGrid) {
            if (loopGrid.source === 'manual' || loopGrid.source === 'related') return loopGrid.itemType || 'posts';
            // ۲۰۲۶-۱۲-۰۹ — منبع «همه»ی ویجت «جستجو»: الگوی تازه از نوع نوشته (برچسب‌های پویا برای هر رکورد جدا حل می‌شوند)
            if (loopGrid.source === 'all') return 'posts';
            if (loopGrid.source === 'current_query') return 'posts';
            return loopGrid.source;
        },

        // ادامه ۱۸۱ — endpointهای «شرط»/«نویسنده»/جستجوی آیتم بسته به
        // source فعلی (از loopGridTemplateSource) — دقیقاً همون سه
        // endpoint per-model که برای posts/products/projects ساخته شد.
        loopGridTermsEndpoint(loopGrid) {
            const rs = this.loopGridTemplateSource(loopGrid);
            if (rs === 'products') return '/api/builder/product-terms';
            if (rs === 'projects') return '/api/builder/project-terms';
            return '/api/builder/post-terms';
        },
        loopGridAuthorsEndpoint(loopGrid) {
            const rs = this.loopGridTemplateSource(loopGrid);
            if (rs === 'products') return '/api/builder/product-sellers';
            if (rs === 'projects') return '/api/builder/project-authors';
            return '/api/builder/post-authors';
        },
        loopGridSearchEndpoint(loopGrid) {
            const rs = this.loopGridTemplateSource(loopGrid);
            if (rs === 'products') return '/api/builder/product-search';
            if (rs === 'projects') return '/api/builder/project-search';
            if (rs === 'pages') return '/api/builder/page-search';
            return '/api/builder/post-search';
        },
        loopGridCriterionEndpoint(loopGrid, critType) {
            return critType === 'author' ? this.loopGridAuthorsEndpoint(loopGrid) : this.loopGridTermsEndpoint(loopGrid);
        },

        // ادامه ۱۷۱ — لیست الگوهای شبکه‌حلقه (Page هایی با
        // template_type='loop-item') برای منبع فعلی؛ نتیجه مستقیم روی
        // `this.loopTemplateOptions` می‌شینه (state گذرا، بیرون از config —
        // هیچ‌وقت ذخیره/autosave نمی‌شه).
        async fetchLoopTemplates(source, container = null) {
            try {
                const res = await fetch(`/api/builder/loop-templates?source=${encodeURIComponent(source)}`);
                if (!res.ok) throw new Error('fetch failed');
                this.loopTemplateOptions = await res.json();
                // اگه کانتینر از قبل یک templatePageId ذخیره‌شده داره، اسمش رو
                // از لیست تازه sync کن (برای وقتی templateName قدیمی/خالیه)
                if (container && container.loopGrid && container.loopGrid.templatePageId) {
                    const match = this.loopTemplateOptions.find(t => String(t.id) === String(container.loopGrid.templatePageId));
                    if (match) container.loopGrid.templateName = match.title;
                }
            } catch (e) {
                console.error('[loop-templates] fetch failed', e);
                this.loopTemplateOptions = [];
            }
        },

        // ادامه ۱۷۱ — ساخت یک الگوی کاملاً جدید (یک `Page` مستقل) و ناوبری
        // کامل (نه in-place) به ویرایشگر همون صفحه — دقیقاً مسیر Header/
        // Footer Builder. الگوی تازه همان لحظه به همین کانتینر وصل می‌شود و صفحه
        // قبل از رفتن ذخیره می‌شود (چون این یک ناوبری کامل خارج از SPA هست).
        async createLoopTemplate(container) {
            const title = window.prompt('نام الگو را وارد کنید:', '');
            if (!title || !title.trim()) return;
            const source = this.loopGridTemplateSource(container.loopGrid);
            try {
                const res = await fetch('/api/builder/loop-templates', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        // ⚠️ این صفحه هیچ‌وقت <meta name="csrf-token"> نداره —
                        // توکن از طریق پارامتر factory function pageBuilder()
                        // به this.csrf می‌رسه (همون الگویی که save()/publish()
                        // در همین فایل استفاده می‌کنن)، نه یک متا-تگ.
                        'X-CSRF-TOKEN': this.csrf,
                    },
                    body: JSON.stringify({ title: title.trim(), source }),
                });
                const data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.message || 'create failed');
                // 🐛 ۲۰۲۶-۱۲-۰۹ — الگوی تازه ساخته می‌شد ولی به همین شبکه/چرخ و فلک حلقه وصل نمی‌شد: کاربر بعد از
                // طراحی و انتشار الگو برمی‌گشت و باز «هنوز الگویی برای این شبکه حلقه انتخاب نشده است» می‌دید (باید
                // خودش از «یک الگو انتخاب کنید» برش می‌داشت). حالا مثل المنتور همان لحظه وصل و ذخیره می‌شود.
                container.loopGrid.templatePageId = data.id;
                container.loopGrid.templateName = data.title || title.trim();
                // ذخیره‌ی در جریان ⇒ save() فقط صف می‌کند و برمی‌گردد؛ صبر تا این وصل‌شدن واقعاً ذخیره شود
                while (this.isSaving) await new Promise((r) => setTimeout(r, 100));
                this.isDirty = true;
                await this.save();
                // ذخیره رد شد (تعارض نشست/خطا، پیامش نشان داده شد) ⇒ نرو؛ وصل‌شدن در همین ویرایشگر می‌ماند
                if (this.isDirty) return;
                // ادامه ۱۷۲ — بدون این، بعد از طراحی الگو هیچ راهی برای
                // برگشت به همین صفحه (که ویجت شبکه‌حلقه روشه) وجود نداشت؛
                // pathname (نه href کامل) چون PageBuilderController::edit()
                // فقط دقیقاً الگوی `/builder/{id}` رو به‌عنوان return_to
                // معتبر می‌پذیره.
                window.location.href = data.editUrl + '?return_to=' + encodeURIComponent(window.location.pathname);
            } catch (e) {
                console.error('[loop-templates] create failed', e);
                this.showToast('ساخت الگو با خطا مواجه شد', 'error');
            }
        },

        // ادامه ۱۷۴ — «ویرایش این الگو» (هم پنل تنظیمات هم بج کانواس) قبلاً
        // با target="_blank" یک تب کاملاً جدا باز می‌کرد، بدون return_to —
        // چون window.close() برای تبی که با یک <a> معمولی (نه window.open()
        // اسکریپتی) باز شده به‌خاطر محدودیت امنیتی مرورگرها اصلاً کار
        // نمی‌کنه، تنها راه واقعیِ «بعد از انتشار برگرد به جایی که بودم»
        // ناوبری کامل در همون تب با return_to است — دقیقاً همون مسیر
        // createLoopTemplate() برای الگوی تازه‌ساز، این‌بار برای ویرایش یک
        // الگوی موجود هم به‌طور یکسان اعمال شد (قبل از رفتن، اگه تغییر
        // ذخیره‌نشده‌ای روی همین صفحه هست ذخیره می‌شه — دقیقاً همون گارد).
        async openLoopTemplateEditor(templatePageId) {
            if (!templatePageId) return;
            if (this.isDirty) {
                await this.save();
            }
            window.location.href = '/builder/' + templatePageId + '?return_to=' + encodeURIComponent(window.location.pathname);
        },

        // ادامه ۱۷۳ — قانون دائمی canvas-live-parity: کانواس هیچ‌وقت به
        // دیتابیس دسترسی نداره، پس برای «شبکه حلقه» (که ذاتاً دیتا-محوره،
        // بر خلاف هر ویجت دیگه) تنها راه واقعیِ نشون‌دادن دقیقاً همون
        // چیزی که سایت منتشرشده نشون می‌ده، صدا زدن سرور و گرفتن HTML
        // واقعیِ رندرشده‌ست — با همون تابع PHP که سایت واقعی استفاده
        // می‌کنه (`pbRenderLoopGridItems()`، از طریق endpoint
        // loop-grid-preview)، نه یک reimplementation جدا توی JS که
        // می‌تونست با گذشت زمان از رندرر واقعی واگرا بشه.
        // چرخ و فلک حلقه هم از همین یک endpoint/state مشترک استفاده می‌کنه
        // (فقط برای صرفه‌جویی در پلمبینگ داخلی تکراری — fetch/CSRF/debounce
        // watcher؛ خروجی HTML کاملاً جداست چون سرور بر اساس containerType
        // به یک تابع رندر کاملاً متفاوت — grid در برابر carousel — می‌ره).
        // این هیچ ربطی به «ادغام دو ویجت» نداره: پنل/تنظیمات/آیکون/containerType
        // هر کدوم کاملاً مستقل و جداگانه‌ان.
        async fetchLoopGridPreview(container) {
            if (!container || !container.loopGrid || !container.loopGrid.templatePageId) {
                if (container) {
                    delete this.loopGridPreviewHtml[container.id];
                    delete this.loopGridPaginationHtml[container.id];
                }
                return;
            }
            const containerType = container.layout.containerType;
            try {
                const payload = { loopGrid: container.loopGrid, containerType };
                if (containerType === 'loop-carousel') {
                    payload.loopCarousel = container.loopCarousel;
                } else {
                    payload.gridCols = this.getResponsiveField(container, 'layout.gridCols') || 3;
                }
                const res = await fetch('/api/builder/loop-grid-preview', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                this.loopGridPreviewHtml[container.id] = data.html || '';
                this.loopGridPaginationHtml[container.id] = data.pagination || '';
                // ادامه ۱۸۶ — بعد از این‌که Alpine واقعاً x-html جدید رو
                // patch کرد (نه زودتر)، موتور تعاملیِ کاروسل رو دوباره
                // init کن — وگرنه HTML تازه‌رسیده بی‌اثر/inert می‌مونه.
                this.$nextTick(() => window.pbInitLoopCarousels());
            } catch (e) {
                console.error('[loop-grid-preview] fetch failed', e);
            }
        },

        // پیمایش بازگشتی کل درخت، موقع بارگذاری اولیه‌ی صفحه — هر
        // loop-grid/loop-carousel ای که از قبل الگو داره، بدون نیاز به
        // انتخاب/ویرایش، همون لحظه پیش‌نمایش واقعیش رو fetch می‌کنه.
        _scanAndFetchLoopGridPreviews(containers) {
            for (const c of containers || []) {
                if (c.layout && (c.layout.containerType === 'loop-grid' || c.layout.containerType === 'loop-carousel') && c.loopGrid && c.loopGrid.templatePageId) {
                    this.fetchLoopGridPreview(c);
                }
                if (c.children && c.children.length) this._scanAndFetchLoopGridPreviews(c.children);
            }
        },

        // ادامه ۱۷۸ — همون قانون canvas-live-parity، این‌بار برای ویجت
        // «محصولات». دقیقاً همون تابع سمت سرور که سایت منتشرشده استفاده
        // می‌کنه (pbRenderProductsGridInner()، از طریق endpoint
        // products-preview) رو با تنظیمات فعلیِ (ذخیره‌نشده‌ی) کاربر صدا
        // می‌زنه — نه یک reimplementation جدا توی JS.
        async fetchProductsPreview(widget, page = 1) {
            if (!widget) return;
            // ادامه ۱۷۹ — رفع یک race واقعی که حین تست همین کار پیدا شد:
            // فراخوانی فوری addWidget() (ادامه ۱۷۸) و یک دبانس بعدی از
            // تغییر تنظیمات می‌تونن هر دو هم‌زمان در پرواز باشن؛ چون هیچ
            // تضمینی نیست کدوم زودتر resolve می‌شه، بدون این محافظت، یک
            // پاسخ قدیمی‌تر (با دیتای هنوز-mutate-نشده) می‌تونست بعد از یک
            // پاسخ جدیدتر برسه و بی‌صدا جایگزینش کنه. یک شماره‌ی نسل
            // per-widget — فقط جدیدترین fetchِ صادرشده برای همون widget
            // اجازه داره نتیجه‌ش رو واقعاً اعمال کنه.
            this._productsFetchSeq ??= {};
            const mySeq = (this._productsFetchSeq[widget.id] = (this._productsFetchSeq[widget.id] || 0) + 1);
            try {
                // شماره‌ی صفحه از طریق همون کانوانسیون query-string که
                // pbRenderProductsGridInner() سمت PHP می‌خونه
                // (`products_page_{widgetId}`) پاس داده می‌شه — متد POST
                // است ولی request()->query() مستقل از متد از URL می‌خونه،
                // پس این کاملاً کار می‌کنه.
                const pageParam = 'products_page_' + widget.id;
                const url = '/api/builder/products-preview?' + pageParam + '=' + encodeURIComponent(page);
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                    body: JSON.stringify({ content: widget.content, widgetId: widget.id }),
                });
                const data = await res.json();
                if (this._productsFetchSeq[widget.id] === mySeq) {
                    this.productsPreviewHtml[widget.id] = data.html || '';
                    // «چرخ و فلک» (از «محصولات حرفه‌ای»): موتور مشترک .pb-loop-carousel باید روی HTML تازه راه بیفتد
                    if (widget.content && widget.content.carouselEnabled) this.$nextTick(() => window.pbInitLoopCarousels());
                }
            } catch (e) {
                console.error('[products-preview] fetch failed', e);
            }
        },

        // پیمایش بازگشتی کل درخت، موقع بارگذاری اولیه‌ی صفحه — هر ویجت
        // «محصولات» ای که از قبل روی صفحه هست، بدون نیاز به انتخاب/ویرایش،
        // همون لحظه پیش‌نمایش واقعیش رو fetch می‌کنه.
        _scanAndFetchProductsPreviews(containers) {
            for (const c of containers || []) {
                if (c.type === 'widget' && c.widget === 'products') {
                    this.fetchProductsPreview(c);
                }
                if (c.children && c.children.length) this._scanAndFetchProductsPreviews(c.children);
            }
        },

        // canvas-live-parity برای ویجت «سبد خرید منو» — عیناً الگوی
        // fetchProductsPreview؛ endpoint خودش سمت PHP از
        // CartService::getCart() دیتای واقعیِ سشن جاری (همون کاربر
        // ادمینِ لاگین‌شده توی ویرایشگر) رو می‌خونه.
        _cartMenuFetchSeq: {},
        async fetchCartMenuPreview(widget) {
            if (!widget) return;
            this._cartMenuFetchSeq[widget.id] = (this._cartMenuFetchSeq[widget.id] || 0) + 1;
            const mySeq = this._cartMenuFetchSeq[widget.id];
            try {
                const res = await fetch('/api/builder/cart-menu-preview', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                    body: JSON.stringify({ content: widget.content, widgetId: widget.id }),
                });
                const data = await res.json();
                if (this._cartMenuFetchSeq[widget.id] === mySeq) {
                    this.cartMenuPreviewHtml[widget.id] = data.html || '';
                }
            } catch (e) {
                console.error('[cart-menu-preview] fetch failed', e);
            }
        },
        _scanAndFetchCartMenuPreviews(containers) {
            for (const c of containers || []) {
                if (c.type === 'widget' && c.widget === 'cart-menu') {
                    this.fetchCartMenuPreview(c);
                }
                if (c.children && c.children.length) this._scanAndFetchCartMenuPreviews(c.children);
            }
        },

        // همون canvas-live-parity — این‌بار برای ویجت مستقل «دسته‌های
        // محصولات». عیناً الگوی fetchProductsPreview (بدون صفحه‌بندی،
        // بدون نیاز به carousel init).
        _productCategoriesFetchSeq: {},
        async fetchProductCategoriesPreview(widget) {
            if (!widget) return;
            this._productCategoriesFetchSeq[widget.id] = (this._productCategoriesFetchSeq[widget.id] || 0) + 1;
            const mySeq = this._productCategoriesFetchSeq[widget.id];
            try {
                const res = await fetch('/api/builder/product-categories-preview', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                    body: JSON.stringify({ content: widget.content, widgetId: widget.id }),
                });
                const data = await res.json();
                if (this._productCategoriesFetchSeq[widget.id] === mySeq) {
                    this.productCategoriesPreviewHtml[widget.id] = data.html || '';
                }
            } catch (e) {
                console.error('[product-categories-preview] fetch failed', e);
            }
        },
        _scanAndFetchProductCategoriesPreviews(containers) {
            for (const c of containers || []) {
                if (c.type === 'widget' && c.widget === 'product-categories') {
                    this.fetchProductCategoriesPreview(c);
                }
                if (c.children && c.children.length) this._scanAndFetchProductCategoriesPreviews(c.children);
            }
        },

        // ۲۰۲۶-۱۰-۲۰ — عیناً همون canvas-live-parity، این‌بار برای ویجت
        // مستقل «نوشته‌ها» (posts).
        _postsFetchSeq: {},
        async fetchPostsPreview(widget) {
            if (!widget) return;
            this._postsFetchSeq[widget.id] = (this._postsFetchSeq[widget.id] || 0) + 1;
            const mySeq = this._postsFetchSeq[widget.id];
            try {
                const res = await fetch('/api/builder/posts-preview', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                    body: JSON.stringify({ content: widget.content, widgetId: widget.id }),
                });
                const data = await res.json();
                if (this._postsFetchSeq[widget.id] === mySeq) {
                    this.postsPreviewHtml[widget.id] = data.html || '';
                }
            } catch (e) {
                console.error('[posts-preview] fetch failed', e);
            }
        },
        _scanAndFetchPostsPreviews(containers) {
            for (const c of containers || []) {
                if (c.type === 'widget' && c.widget === 'posts') {
                    this.fetchPostsPreview(c);
                }
                if (c.children && c.children.length) this._scanAndFetchPostsPreviews(c.children);
            }
        },

        // ۲۰۲۶-۱۲-۰۸ — ویجت «نمونه کار» (portfolio): همان canvas-live-parity ویجت «نوشته‌ها»،
        // به‌اضافه‌ی دستگاه فعال (کانواس iframe نیست و @media به عرض پنجره جواب می‌دهد، پس سرور
        // قواعد تبلت/موبایل را برای پیش‌نمایش بدون @media می‌فرستد) و راه‌اندازی runtime خودِ سایت
        // (public/js/artmentor/portfolio.js) روی HTML تازه تا فیلتر/Masonry در کانواس هم کار کند.
        _portfolioFetchSeq: {},
        /** گزینه‌های «طبقه‌بندی» نوار فیلتر «نمونه کار» برای منبع فعلی. */
        portfolioTaxonomyOptions(content) {
            return PortfolioWidget.taxonomyOptions(content);
        },
        /** طبقه‌بندی نامعتبر/خالی را به پیش‌فرض نوع آیتم برمی‌گرداند (روشن کردن «نمایش»، عوض کردن منبع). */
        portfolioSyncTaxonomy(content) {
            PortfolioWidget.syncTaxonomy(content);
        },
        async fetchPortfolioPreview(widget) {
            if (!widget) return;
            this._portfolioFetchSeq[widget.id] = (this._portfolioFetchSeq[widget.id] || 0) + 1;
            const mySeq = this._portfolioFetchSeq[widget.id];
            try {
                const res = await fetch('/api/builder/portfolio-preview', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                    body: JSON.stringify({ content: widget.content, widgetId: widget.id, device: this.activeBreakpoint }),
                });
                const data = await res.json();
                if (this._portfolioFetchSeq[widget.id] === mySeq) {
                    this.portfolioPreviewHtml[widget.id] = data.html || '';
                    this.$nextTick(() => { if (typeof window.pbPortfolioInit === 'function') window.pbPortfolioInit(document.getElementById('pb-canvas') || document); });
                }
            } catch (e) {
                console.error('[portfolio-preview] fetch failed', e);
            }
        },
        _scanAndFetchPortfolioPreviews(containers) {
            for (const c of containers || []) {
                if (c.type === 'widget' && c.widget === 'portfolio') {
                    this.fetchPortfolioPreview(c);
                }
                if (c.children && c.children.length) this._scanAndFetchPortfolioPreviews(c.children);
            }
        },

        // ── SELECTION ─────────────────────────────────────────
        selectContainer(id) {
            this.selected = this.findContainer(id);
            this.activeTab = 'layout';
            // «Editing Mode» پنل کناری با هر انتخاب تازه «روشن» (کانواس با انتخاب ویجت آن را باز می‌کند)
            this.offCanvasEditing = true;
            if (this.selected && this.selected.type === 'widget') {
                this.backfillWidgetFields(this.selected);
            }
            if (this.selected && this.selected.type === 'container') {
                this.backfillContainerMotion(this.selected);
            }
            if (this.selected && this.selected.type === 'container' && this.selected.layout &&
                (this.selected.layout.containerType === 'loop-grid' || this.selected.layout.containerType === 'loop-carousel')) {
                this.backfillLoopGridFields(this.selected);
            }
            // خودکار تب ویرایش را باز کن وقتی المانی انتخاب می‌شه
            if (this.selected && typeof window.pbOpenEditTab === 'function') {
                window.pbOpenEditTab();
            }
        },

        // ادامه ۱۸۱ — صفحات ذخیره‌شده قبل از گسترش کوئری «شبکه حلقه»/«چرخ و
        // فلک حلقه» فقط فیلدهای قدیمی (category/author/includeIds/excludeIds)
        // رو دارن. `includeBy` روی چنین کانتینری `undefined`ه و
        // `x-for="item in selected.loopGrid.includeBy"` روی undefined throw
        // می‌کنه (قانون ۴.۴ RULES.md) — پنل ساکت «غیرفعال» به نظر می‌رسه.
        // ??= نوپ‌ـه برای کانتینرهای تازه (defaultLoopGridQueryFields از قبل
        // پرشون کرده).
        /**
         * کانتینرهای ذخیره‌شده قبل از ۲۰۲۶-۱۱-۰۷ فیلدهای جدید «جلوه‌ها» را ندارند؛ بدون این،
         * x-model روی undefined در پنل پیشرفته throw می‌کند (قانون ۴.۴).
         */
        backfillContainerMotion(container) {
            const adv = container.advanced;
            if (!adv) return;
            adv.motionEffects ??= {};
            const me = adv.motionEffects;
            me.mouse ??= { enabled: false, effect: 'tilt', speed: 1 };
            me.mouse.hoverOnly ??= false;
            me.mouse.glare ??= false;
            me.mouse.glareColor ??= 'rgba(255,200,150,.14)';
            me.scrollBg ??= { enabled: false, offset: 40, color: 'rgba(11,11,12,.72)', blur: 14 };
            me.scrollProgress ??= { enabled: false, side: 'right', offset: 28, width: 1, color: '#ff6a00', trackColor: 'rgba(255,255,255,.08)' };
            me.scrollVar ??= { enabled: false };
            me.centerClass ??= { enabled: false };
        },

        backfillLoopGridFields(container) {
            const lg = container.loopGrid;
            if (!lg) return;
            lg.includeExclude ??= 'include';
            lg.includeBy ??= [];
            lg.itemType ??= 'posts';
            lg.manualItems ??= [];
            lg.relatedRefId ??= null;
            lg.relatedRefLabel ??= '';
            lg.dateFilter ??= 'all';
            lg.dateFrom ??= '';
            lg.dateTo ??= '';
            lg.queryId ??= '';
            lg.masonry ??= false;
            lg.equalHeight ??= false;
            lg.alternateEnabled ??= false;
            lg.alternateTemplates ??= [];
            // ادامه ۱۸۳ — فاز ۳ «صفحه‌گذاری». pagination یک شیء تودرتوئه،
            // پس خودِ `??=` روی کل شیء برای صفحات قدیمی کافی نیست (هر
            // زیرفیلد جدا لازمه، همون الگوی بالا).
            lg.pagination ??= {};
            lg.pagination.pageLimit ??= 5;
            lg.pagination.shorten ??= false;
            lg.pagination.prevLabel ??= 'قبلی';
            lg.pagination.nextLabel ??= 'بعد';
            lg.pagination.align ??= '';
            lg.pagination.loadType ??= 'reload';
            lg.pagination.perInstance ??= false;
            lg.pagination.spinner ??= true;
            lg.pagination.buttonText ??= 'بارگذاری بیشتر';
            lg.pagination.showIcon ??= false;
            lg.pagination.buttonId ??= '';
            lg.pagination.noMoreAlign ??= '';
            lg.pagination.noMoreCustomEnabled ??= false;
            lg.pagination.noMoreMessage ??= 'پست دیگری برای نمایش وجود ندارد';
            lg.noResultsMessageEnabled ??= false;
        },

        // Style-tab bindings for newer widget fields (heading's Typography/
        // Text Shadow/Blend Mode, added well after `heading` itself existed)
        // read `.value`/`.unit` straight off getResponsiveField(...)'s return
        // — for a widget saved before those fields existed, that return is
        // `undefined`, and `.unit` on `undefined` throws. Alpine swallows the
        // throw (console-only), so the bound :max/:step/:value/@input/@change
        // attributes on the field just never apply — from the user's side the
        // slider/select looks inert ("غیرفعال"), not obviously broken. Backfill
        // on selection so every heading, old or new, always has these keys
        // before its Style tab renders. ??= is a no-op for widgets that
        // already have the field (new ones from defaultWidget()).
        backfillWidgetFields(widget) {
            // Universal Advanced-tab "پس‌زمینه" (2026-08-25) — runs for
            // EVERY widget type, before any type-specific branch/early-
            // return below, since this feature applies to all of them
            // uniformly. A widget saved before this existed has none of
            // these on widget.style, same undefined-property risk as every
            // other backfill in this function.
            const wbs = widget.style;
            wbs.background ??= { type:'color', color:'' };
            wbs.background.gradient ??= { type:'linear', angle:135, stops:[{color:'#1967d2',position:0},{color:'#8b5cf6',position:100}] };
            wbs.backgroundHover ??= { type:'color', color:'', gradient:{ type:'linear', angle:135, stops:[{color:'#1967d2',position:0},{color:'#8b5cf6',position:100}] } };
            wbs.backgroundHover.gradient ??= { type:'linear', angle:135, stops:[{color:'#1967d2',position:0},{color:'#8b5cf6',position:100}] };
            wbs.backgroundHoverTransitionDuration ??= 300;
            // ادامه ۱۳۶ — shapeDividers (بخش «جدا کننده») هیچ‌وقت روی
            // ویجت‌های قدیمی وجود نداشت؛ همون شکل defaultWidget() تازه‌ساز،
            // به‌صورت جهانی (نه فقط spacer، چون این فیلد زیر همون base.style
            // مشترکه) برای هر ویجت ذخیره‌شده‌ی قبل از این تغییر پر می‌شه.
            wbs.shapeDividers ??= { top:{type:'none',color:'#ffffff',width:100,height:100,flip:false,front:false}, bottom:{type:'none',color:'#ffffff',width:100,height:100,flip:false,front:false} };
            wbs.shapeDividers.top ??= { type:'none', color:'#ffffff', width:100, height:100, flip:false, front:false };
            wbs.shapeDividers.bottom ??= { type:'none', color:'#ffffff', width:100, height:100, flip:false, front:false };
            // ۲۰۲۶-۱۲-۰۹ — قانون ۳.۵ RULES.md: پس‌زمینه‌ی تصویر/ویدیو، روکش و رنگ لینک‌ها روی هر ویجت.
            wbs.background.image ??= styleBgImageDefault();
            wbs.background.video ??= styleBgVideoDefault();
            wbs.backgroundHover.image ??= styleBgImageDefault();
            wbs.backgroundHover.video ??= styleBgVideoDefault();
            wbs.overlay ??= styleOverlayDefault();
            wbs.overlayHover ??= styleOverlayDefault();
            wbs.globalColors ??= { linkColor: '' };

            if (widget.widget === 'form') {
                // فیلدهای آکاردئون «دکمه‌ها» + «اندازه ورودی» جدید — ویجت‌های
                // ساخته‌شده قبل از این تغییر این‌ها رو ندارن (کرشی نمی‌دن، فقط
                // ظاهر پیش‌فرض‌شون مبهم می‌مونه — همون الگوی backfill سراسری).
                const fc = widget.content;
                fc.inputSizePreset ??= 'sm';
                fc.buttonSize ??= 'sm';
                fc.buttonColumnWidth ??= '';
                fc.nextText ??= 'بعد';
                fc.prevText ??= 'قبلی';
                fc.submitIconType ??= 'none';
                fc.submitIconSvg ??= '';
                fc.submitIconClass ??= '';
                fc.submitButtonId ??= '';
                fc.postSubmitActions ??= ['collect_submissions'];
                fc.submissionsMetadata ??= ['ip', 'user'];
                fc.emailMessage ??= '[all-fields]';
                fc.emailFromEmail ??= this.siteEmail || '';
                fc.emailFromName ??= this.siteName || '';
                fc.emailReplyTo ??= 'site_email';
                fc.emailCc ??= '';
                fc.emailBcc ??= '';
                fc.emailMetadata ??= ['date', 'time', 'page_url', 'user', 'remote_ip', 'credit'];
                fc.emailSendAs ??= 'html';
                fc.email2To ??= '';
                fc.email2Subject ??= 'پیام جدید از "' + (this.siteName || 'سایت') + '"';
                fc.email2Message ??= '[all-fields]';
                fc.email2FromEmail ??= this.siteEmail || '';
                fc.email2FromName ??= this.siteName || '';
                fc.email2ReplyTo ??= 'site_email';
                fc.email2Cc ??= '';
                fc.email2Bcc ??= '';
                fc.email2Metadata ??= [];
                fc.email2SendAs ??= 'html';
                fc.popupAction ??= 'none';
                fc.stepType ??= 'none';
                fc.stepShape ??= 'none';
                fc.formId ??= '';
                fc.formValidation ??= 'browser';
                if (typeof fc.customImplementation !== 'boolean') fc.customImplementation = false;
                fc.formColumnGap ??= {value:10,unit:'px'};
                fc.formRowGap ??= {value:10,unit:'px'};
                fc.labelSpacing ??= {value:0,unit:'px'};
                // 🐛 migrate: '#374151' هیچ‌وقت یک انتخاب واقعیِ کاربر نبود —
                // فقط پیش‌فرض هاردکدِ نسخه‌ی خیلی قدیمی‌تر این ویجت بود (قبل
                // از این‌که «رنگ متن» به باکس رنگِ خالیِ تب استایل تبدیل بشه).
                // هر ویجت قدیمی که هنوز دقیقاً همین مقدار رو داره، به ''
                // (حالت خالی/ارثی، یعنی باکس رنگ شطرنجی) migrate می‌شه.
                if (fc.labelColor === '#374151') fc.labelColor = '';
                fc.labelColor ??= '';
                if (typeof fc.labelTypographyOpen !== 'boolean') fc.labelTypographyOpen = false;
                fc.labelFontFamily ??= ''; fc.labelFontWeight ??= 400;
                fc.labelTextTransform ??= ''; fc.labelFontStyle ??= ''; fc.labelTextDecoration ??= '';
                fc.labelFontSize ??= {value:'',unit:'px'}; fc.labelLineHeight ??= {value:'',unit:'px'};
                fc.labelLetterSpacing ??= {value:'',unit:'px'}; fc.labelWordSpacing ??= {value:'',unit:'px'};
                fc.htmlFieldSpacing ??= {value:0,unit:'px'};
                fc.htmlFieldColor ??= '';
                if (typeof fc.htmlFieldTypographyOpen !== 'boolean') fc.htmlFieldTypographyOpen = false;
                fc.htmlFieldFontFamily ??= ''; fc.htmlFieldFontWeight ??= 400;
                fc.htmlFieldTextTransform ??= ''; fc.htmlFieldFontStyle ??= ''; fc.htmlFieldTextDecoration ??= '';
                fc.htmlFieldFontSize ??= {value:'',unit:'px'}; fc.htmlFieldLineHeight ??= {value:'',unit:'px'};
                fc.htmlFieldLetterSpacing ??= {value:'',unit:'px'}; fc.htmlFieldWordSpacing ??= {value:'',unit:'px'};
                fc.fieldColor ??= '';
                if (typeof fc.fieldTypographyOpen !== 'boolean') fc.fieldTypographyOpen = false;
                fc.fieldFontFamily ??= ''; fc.fieldFontWeight ??= 400;
                fc.fieldTextTransform ??= ''; fc.fieldFontStyle ??= ''; fc.fieldTextDecoration ??= '';
                fc.fieldFontSize ??= {value:'',unit:'px'}; fc.fieldLineHeight ??= {value:'',unit:'px'};
                fc.fieldLetterSpacing ??= {value:'',unit:'px'}; fc.fieldWordSpacing ??= {value:'',unit:'px'};
                fc.fieldBgColor ??= '';
                fc.fieldBorderColor ??= '';
                fc.fieldBorderWidth ??= {top:1, right:1, bottom:1, left:1, unit:'px', linked:true};
                fc.fieldBorderRadius ??= {tl:'', tr:'', br:'', bl:'', unit:'px', linked:true};
                fc.buttonPosition ??= ''; fc.buttonAlign ??= '';
                if (typeof fc.buttonsTypographyOpen !== 'boolean') fc.buttonsTypographyOpen = false;
                fc.buttonFontFamily ??= ''; fc.buttonFontWeight ??= 400;
                fc.buttonTextTransform ??= ''; fc.buttonFontStyle ??= ''; fc.buttonTextDecoration ??= '';
                fc.buttonFontSize ??= {value:'',unit:'px'}; fc.buttonLineHeight ??= {value:'',unit:'px'};
                fc.buttonLetterSpacing ??= {value:'',unit:'px'}; fc.buttonWordSpacing ??= {value:'',unit:'px'};
                fc.buttonBorderType ??= 'none';
                fc.buttonBorderColor ??= '';
                fc.buttonBorderWidth ??= {top:1, right:1, bottom:1, left:1, unit:'px', linked:true};
                fc.nextBtnBgColor ??= ''; fc.nextBtnBgColorHover ??= ''; fc.nextBtnTextColor ??= ''; fc.nextBtnTextColorHover ??= '';
                fc.prevBtnBgColor ??= ''; fc.prevBtnBgColorHover ??= ''; fc.prevBtnTextColor ??= ''; fc.prevBtnTextColorHover ??= '';
                fc.buttonBorderRadius ??= {tl:'', tr:'', br:'', bl:'', unit:'px', linked:true};
                fc.buttonTextPadding ??= {top:'', right:'', bottom:'', left:'', unit:'px', linked:true};
                if (typeof fc.messagesTypographyOpen !== 'boolean') fc.messagesTypographyOpen = false;
                fc.messageFontFamily ??= ''; fc.messageFontWeight ??= 400;
                fc.messageTextTransform ??= ''; fc.messageFontStyle ??= ''; fc.messageTextDecoration ??= '';
                fc.messageFontSize ??= {value:'',unit:'px'}; fc.messageLineHeight ??= {value:'',unit:'px'};
                fc.messageLetterSpacing ??= {value:'',unit:'px'}; fc.messageWordSpacing ??= {value:'',unit:'px'};
                fc.successMsgColor ??= ''; fc.errorMsgColor ??= ''; fc.inlineMsgColor ??= '';
                if (typeof fc.stepsTypographyOpen !== 'boolean') fc.stepsTypographyOpen = false;
                fc.stepFontFamily ??= ''; fc.stepFontWeight ??= 400;
                fc.stepTextTransform ??= ''; fc.stepFontStyle ??= ''; fc.stepTextDecoration ??= '';
                fc.stepFontSize ??= {value:'',unit:'px'}; fc.stepLineHeight ??= {value:'',unit:'px'};
                fc.stepLetterSpacing ??= {value:'',unit:'px'}; fc.stepWordSpacing ??= {value:'',unit:'px'};
                fc.stepSpacing ??= {value:20,unit:'px'};
                fc.stepInnerSpacing ??= {value:30,unit:'px'};
                fc.stepPrimaryColor ??= ''; fc.stepPrimaryColorActive ??= ''; fc.stepPrimaryColorCompleted ??= '';
                fc.stepSecondaryColor ??= ''; fc.stepSecondaryColorActive ??= ''; fc.stepSecondaryColorCompleted ??= '';
                fc.stepDividerWidth ??= {value:1,unit:'px'};
                fc.stepDividerSpacing ??= {value:10,unit:'px'};
                fc.fields ??= [];
                fc.fields.forEach(f => {
                    f.open ??= false;
                    f.tab ??= 'content';
                    f.defaultValue ??= '';
                    f.customId ??= '';
                    f.shortcode ??= '';
                });
            }
            if (widget.widget === 'login') {
                const fc = widget.content;
                if (typeof fc.showLabels !== 'boolean') fc.showLabels = true;
                fc.inputSizePreset ??= 'sm';
                fc.buttonText ??= 'ورود به سایت';
                fc.buttonSizePreset ??= 'sm';
                fc.buttonAlign ??= '';
                if (typeof fc.redirectAfterLogin !== 'boolean') fc.redirectAfterLogin = false;
                if (typeof fc.redirectAfterLogout !== 'boolean') fc.redirectAfterLogout = false;
                if (typeof fc.showForgotPassword !== 'boolean') fc.showForgotPassword = true;
                if (typeof fc.showRememberMe !== 'boolean') fc.showRememberMe = true;
                if (typeof fc.showLoggedInMessage !== 'boolean') fc.showLoggedInMessage = true;
                if (typeof fc.customLabels !== 'boolean') fc.customLabels = false;
                fc.usernameLabel ??= 'نام کاربری';
                fc.passwordLabel ??= 'رمز عبور';
            }
            if (widget.widget === 'products') {
                // ⚠️ باگ واقعی: activeFilterRows از همون اول ساخت
                // defaultWidget()'s 'products' جا مونده بود — کلیک روی
                // «شرط»/«نویسنده» توی منوی + چیپ رو توی «شامل:» اضافه
                // می‌کرد (چون همون قسمت مستقیم از activeFilterRows می‌خونه
                // و undefined هم falsy-array-check رو رد می‌کنه) ولی خودِ
                // ردیف شرط/نویسنده هیچ‌وقت ظاهر نمی‌شد چون push() روی
                // undefined خطای بی‌صدا می‌داد. اینجا هم رفع دیفالت (بالا)
                // هم backfill این ویجت‌های از‌قبل‌ساخته‌شده (اگه از قبل از
                // این رفع، حین همین تست، وجود داشته باشن).
                widget.content.activeFilterRows ??= [];
                // ادغام ۲۰۲۶-۱۲-۰۸ — فیلدهای «محصولات حرفه‌ای» (چرخ‌وفلک، استایل اجزا، مرتب‌سازی) و «شبکه محصولات».
                const c = widget.content;
                // تب استایل — پاپ‌آپ عمومیِ استایلِ اجزا. ویجت تبدیل‌شده از «محصولات حرفه‌ای»/«شبکه محصولات»
                // فقط بخش‌هایی را دارد که نگاشت PHP نوشته ⇒ بقیه‌ی شکل با پیش‌فرض کامل می‌شود.
                c.partStyles = this.fillPartStyles(c.partStyles);
                c.orderBy ??= '';
                c.order ??= 'desc';
                c.showAddToCart ??= false;
                c.carouselEnabled ??= false;
                c.carouselType ??= 'default';
                c.carousel ??= { slidesPerView:4, slidesToScroll:1, infiniteLoop:true, autoplay:true, autoplaySpeed:6000, gap:36, centerMode:false };
                // ادامه ۱۸۲ — «فلش‌ها» بعد از ادامه ۱۸۱ اضافه شد.
                c.carousel.arrowsPosition ??= 'middle-split';
                c.carousel.arrowsInside ??= false;
                c.carousel.arrowsHoverOnly ??= true;
                c.carousel.arrowIconPrev ??= 'fa-solid fa-chevron-left';
                c.carousel.arrowIconNext ??= 'fa-solid fa-chevron-right';
                // ادامه ۱۸۳ — «نقطه‌ها» بعد از ادامه ۱۸۲ اضافه شد.
                c.carousel.dotsPosition ??= 'none';
                c.carousel.dotsPreset ??= 'default';
                c.carousel.dotsInside ??= false;
                c.carousel.dotsHoverOnly ??= false;
                // ادامه ۱۸۵ — «تنظیمات بیشتر» بعد از ادامه ۱۸۳ اضافه شد.
                c.carousel.showOverflow ??= false;
                c.carousel.fadeEffect ??= false;
                c.carousel.mouseWheel ??= false;
                c.carousel.disableSlideLinks ??= false;
                c.carousel.autoWidth ??= false;
                c.carousel.vertical ??= false;
                c.carousel.rows ??= 1;
                c.carousel.parallax ??= 'none';
            }
            if (widget.widget === 'product-categories') {
                // فیلدهای تب استایل (Capture192) بعد از commit اولیه‌ی این
                // ویجت اضافه شدن — هر ویجت از قبل ساخته‌شده این‌ها رو نداره.
                const c = widget.content;
                c.columnGap ??= { value:16, unit:'px' };
                c.rowGap ??= { value:16, unit:'px' };
                c.align ??= 'center';
                c.imageBorder ??= { type:'none', color:'', width:{top:0,right:0,bottom:0,left:0,linked:true} };
                c.imageBorder.width ??= { top:0,right:0,bottom:0,left:0,linked:true };
                c.imageBorderRadius ??= { tl:'',tr:'',br:'',bl:'',linked:true,unit:'px' };
                c.imageSpacing ??= { value:'', unit:'px' };
                c.titleColor ??= '';
                c.titleFontFamily ??= '';
                c.titleFontSize ??= { value:'', unit:'px' };
                c.titleFontWeight ??= 700;
                c.countColor ??= '';
                c.countFontFamily ??= '';
                c.countFontSize ??= { value:'', unit:'px' };
                c.countFontWeight ??= 400;
            }
            if (widget.widget === 'posts') {
                // تب استایل (Capture366-371) بعد از commit اولیه‌ی این ویجت
                // اضافه شد — هر ویجت از قبل ساخته‌شده این‌ها رو نداره.
                const c = widget.content;
                c.postsStyle ??= {};
                // ۲۰۲۶-۱۲-۰۸ — فیلدهای تازه‌ی ادغام «شبکه/لیست مطالب»؛ مقدار خالی = همان رفتار قبلی
                c.imageWidthUnit ??= '%';
                c.imageHeight ??= '';
                c.featuredOnly ??= false;
                c.nothingFoundMessage ??= 'موردی یافت نشد';
                const ps = c.postsStyle;
                // هر سه فیلد زیر معادل یک CSS قبلاً hardcode‌شده‌ی رندرر
                // (gap:20px، بدون justify-items) بودن — برخلاف بقیه‌ی
                // فیلدهای جدید این تب، باید خالی/unset بک‌فیل بشن (نه همون
                // پیش‌فرض defaultWidget() تازه‌ساز) وگرنه ظاهر صفحات قدیمیِ
                // از قبل منتشرشده با همین commit عوض می‌شه.
                ps.columnGap ??= { value: '', unit: 'px' };
                ps.rowGap ??= { value: '', unit: 'px' };
                ps.align ??= '';
                ps.boxBorderWidth ??= { top: 0, right: 0, bottom: 0, left: 0, unit: 'px', linked: true };
                ps.boxBorderRadius ??= { value: '', unit: 'px' };
                ps.boxPadding ??= { top: '', right: '', bottom: '', left: '', unit: 'px', linked: true };
                ps.boxContentPadding ??= { top: '', right: '', bottom: '', left: '', unit: 'px', linked: true };
                ps.boxShadow ??= { enabled: false, x: 0, y: 0, blur: 0, spread: 0, color: 'rgba(0,0,0,.2)', inset: false };
                ps.boxShadowHover ??= { enabled: false, x: 0, y: 0, blur: 0, spread: 0, color: 'rgba(0,0,0,.2)', inset: false };
                ps.boxBgColor ??= ''; ps.boxBgColorHover ??= '';
                ps.boxBorderColor ??= ''; ps.boxBorderColorHover ??= '';
                ps.imageBorderRadius ??= { tl: '', tr: '', br: '', bl: '', linked: true, unit: 'px' };
                ps.imageSpacingStyle ??= { value: 20, unit: 'px' };
                const typo = () => ({ fontFamily: '', fontWeight: '', textTransform: '', fontStyle: '', textDecoration: '', fontSize: { value: '', unit: 'px' }, lineHeight: { value: '', unit: 'px' }, letterSpacing: { value: '', unit: 'px' }, wordSpacing: { value: '', unit: 'px' } });
                ps.metaColor ??= ''; ps.metaSeparatorColor ??= '';
                ps.metaTypography ??= typo();
                ps.metaSpacingStyle ??= { value: '', unit: 'px' };
                ps.readMoreColor ??= '';
                ps.readMoreTypography ??= typo();
                ps.readMoreSpacingStyle ??= { value: '', unit: 'px' };
                ps.btnAlign ??= '';
                ps.btnTypography ??= typo();
                ps.btnTextShadow ??= { enabled: false, color: 'rgba(0,0,0,.3)', offsetX: 0, offsetY: 0, blur: 0 };
                ps.btnTextColor ??= ''; ps.btnTextColorHover ??= '';
                ps.btnBgType ??= 'color'; ps.btnBgTypeHover ??= 'color';
                ps.btnBgColor ??= ''; ps.btnBgColorHover ??= '';
                ps.btnBgGradient ??= { type: 'linear', angle: 90, stops: [{ color: '#1967d2', position: 0 }, { color: '#6e8efb', position: 100 }] };
                ps.btnBgGradientHover ??= { type: 'linear', angle: 90, stops: [{ color: '#1967d2', position: 0 }, { color: '#6e8efb', position: 100 }] };
                ps.btnBoxShadow ??= { enabled: false, x: 0, y: 0, blur: 0, spread: 0, color: 'rgba(0,0,0,.2)', inset: false };
                ps.btnBoxShadowHover ??= { enabled: false, x: 0, y: 0, blur: 0, spread: 0, color: 'rgba(0,0,0,.2)', inset: false };
                ps.btnBorder ??= { type: 'none', color: '', width: { top: 0, right: 0, bottom: 0, left: 0, unit: 'px', linked: true } };
                ps.btnBorder.width ??= { top: 0, right: 0, bottom: 0, left: 0, unit: 'px', linked: true };
                ps.btnBorderHover ??= { type: 'none', color: '', width: { top: 0, right: 0, bottom: 0, left: 0, unit: 'px', linked: true } };
                ps.btnBorderHover.width ??= { top: 0, right: 0, bottom: 0, left: 0, unit: 'px', linked: true };
                ps.btnBorderRadius ??= { tl: '', tr: '', br: '', bl: '', linked: true, unit: 'px' };
                ps.btnPadding ??= { top: '', right: '', bottom: '', left: '', unit: 'px', linked: true };
                ps.noMoreTypography ??= typo();
                ps.noMoreColor ??= ''; ps.noMoreSpinnerColor ??= '';
                ps.noMoreSpacingStyle ??= { value: '', unit: 'px' };
            }
            if (widget.widget === 'add-to-cart') {
                const c = widget.content;
                c.target ??= { type: 'all', id: null, label: '' };
                c.showQuantity ??= false;
                c.quantityDefault ??= 1;
                c.showVariations ??= ''; // '' خودکار | show | hide — «انتخاب متغیر» (قالب تک‌محصول)
                c.variationStyle ??= 'select'; // select (دراپ‌داون هر ویژگی) | buttons — «شکل انتخاب»
                c.stickyMobile ??= true; // نوار خرید چسبان موبایل روی صفحه‌ی محصول
                c.buttonType ??= 'default';
                c.buttonText ??= 'افزودن به سبد خرید';
                c.iconType ??= 'none';
                c.iconSvg ??= '';
                c.iconClass ??= '';
                c.iconPosition ??= 'start';
                if (typeof c.iconGap !== 'object' || c.iconGap === null) c.iconGap = { value: (typeof c.iconGap === 'number' ? c.iconGap : 8), unit: 'px' };
                c.buttonId ??= '';
                c.layout ??= 'inline';
                // تب استایل (Capture193) — بعد از commit اولیه‌ی محتوا اضافه شد.
                c.align ??= '';
                c.fontFamily ??= ''; c.fontWeight ??= ''; c.textTransform ??= ''; c.fontStyle ??= ''; c.textDecoration ??= '';
                c.fontSize ??= { value: '', unit: 'px' };
                c.lineHeight ??= { value: '', unit: 'em' };
                c.letterSpacing ??= { value: '', unit: 'px' };
                c.wordSpacing ??= { value: '', unit: 'px' };
                c.textShadow ??= { enabled: false, color: 'rgba(0,0,0,0.3)', blur: 0, offsetX: 0, offsetY: 0 };
                c.textColor ??= ''; c.textColorHover ??= '';
                c.bgType ??= 'color'; c.bgTypeHover ??= 'color';
                c.bgGradient ??= { type: 'linear', angle: 135, stops: [{ color: '#1967d2', position: 0 }, { color: '#8b5cf6', position: 100 }] };
                c.bgGradientHover ??= { type: 'linear', angle: 135, stops: [{ color: '#1967d2', position: 0 }, { color: '#8b5cf6', position: 100 }] };
                c.bgColor ??= ''; c.bgColorHover ??= '';
                c.buttonPadding ??= { top: '', right: '', bottom: '', left: '', unit: 'px', linked: true };
            }
            if (widget.widget === 'button') {
                const c = widget.content;
                c.nofollow ??= false;
                c.customAttributes ??= '';
                c.id ??= '';
                // Typography + Text Shadow (Style tab) — copied from
                // richtext's fields verbatim, EXCEPT fontSize: the button
                // already had its own plain (non-responsive) "اندازه فونت"
                // field before this, so that one stays as-is rather than
                // being replaced by Typography's separate responsive
                // {value,unit} fontSize (explicit user decision, 2026-08-23
                // — avoids a breaking data-shape change on an existing
                // field). fontWeight defaults to 600, not '' like richtext's
                // does, because the button renderer has always hardcoded
                // font-weight:600 unconditionally — defaulting to '' here
                // would visually un-bold every existing button the instant
                // this backfill runs. paragraphSpacing is intentionally not
                // copied — a button label is always a single line, so it's
                // never meaningful (explicit user decision).
                c.fontFamily ??= '';
                c.fontWeight ??= 600;
                c.textTransform ??= '';
                c.fontStyle ??= '';
                c.textDecoration ??= '';
                if (typeof c.lineHeight !== 'object' || c.lineHeight === null) c.lineHeight = { value: '', unit: 'px' };
                if (typeof c.letterSpacing !== 'object' || c.letterSpacing === null) c.letterSpacing = { value: '', unit: 'px' };
                if (typeof c.wordSpacing !== 'object' || c.wordSpacing === null) c.wordSpacing = { value: '', unit: 'px' };
                c.textShadow ??= { enabled: false, color: 'rgba(0,0,0,0.3)', blur: 0, offsetX: 0, offsetY: 0 };

                // Border + Box Shadow (Style tab, copied from heading's
                // Advanced-tab "حاشیه" section) — same defaultWidget()
                // base.style.border/.shadow paths every widget already has,
                // just backfilled here for buttons saved before this base
                // shape existed (mirrors the shared block below verbatim).
                // Border Radius is deliberately NOT part of this section for
                // button — it already has its own plain "انحنا (px)" field
                // (content.borderRadius), so the section's own radius
                // control was skipped, same fontSize-collision precedent.
                const bs = widget.style;
                bs.border ??= { type:'none', width:{top:0,right:0,bottom:0,left:0,linked:true}, color:'#e5e7eb', radius:{tl:'',tr:'',br:'',bl:'',unit:'px',linked:true} };
                bs.border.width.linked ??= true;
                // 100ms, not the usual 300ms default — see defaultWidget()'s
                // matching comment (explicit user decision, 2026-08-23).
                bs.borderHover ??= { type:'none', width:{top:0,right:0,bottom:0,left:0,linked:true}, color:'#e5e7eb', radius:{tl:'',tr:'',br:'',bl:'',unit:'px',linked:true}, transitionDuration:100 };
                bs.shadow ??= { enabled:false, x:0, y:4, blur:16, spread:0, color:'rgba(0,0,0,0.1)', inset:false };
                bs.shadow.inset ??= false;
                bs.shadowHover ??= { enabled:false, x:0, y:4, blur:16, spread:0, color:'rgba(0,0,0,0.1)', inset:false };

                // Background color/gradient — normal + hover (Style tab,
                // "عادی/هاور" tabs copied a second time, this time governing
                // colors instead of border — 2026-08-23).
                c.bgType ??= 'color';
                c.bgTypeHover ??= 'color';
                c.bgGradient ??= { type:'linear', angle:135, stops:[{color:'#1967d2',position:0},{color:'#8b5cf6',position:100}] };
                c.bgGradientHover ??= { type:'linear', angle:135, stops:[{color:'#1967d2',position:0},{color:'#8b5cf6',position:100}] };
                c.bgColorHover ??= '';
                c.textColorHover ??= '';
                c.colorHoverTransitionDuration ??= 100;
                c.dynamicSource ??= '';
                c.dynamicLink ??= '';
                return;
            }

            // ادامه ۱۴۷ — «قابل جمع شدن» (Minimize Box، همسان‌سازی با
            // Table of Contents واقعی المنتور). collapsible پیش‌فرض false
            // برای ویجت‌های قدیمی — یک فیچر تازه نباید رفتار چیزی که از
            // قبل روی صفحات واقعی نشسته رو بی‌اجازه عوض کنه.
            if (widget.widget === 'toc') {
                const c = widget.content;
                c.collapsible ??= false;
                c.collapsedOnMobile ??= true;
                return;
            }

            // ادامه ۱۴۹ — بازسازی کامل «منوی ناوبری» (Elementor-parity).
            // فیلدهای قدیمی (menuSlug/direction/hoverColor/gap) به معادل
            // جدیدشون نگاشت می‌شن تا هیچ ویجت واقعی موجود روی صفحات
            // بی‌اجازه تنظیماتش رو از دست نده؛ menuSlug قدیمی
            // ('main-menu'، با خط تیره) هیچ‌وقت با location واقعی هیچ
            // منویی ('main_menu'، با زیرخط) یکی نبود — پس این نگاشت فقط
            // مقدار سفارشیِ واقعی کاربر (اگه دستی درستش کرده بود) رو حفظ
            // می‌کنه، وگرنه به پیش‌فرض درست برمی‌گرده.
            if (widget.widget === 'nav-menu') {
                const c = widget.content;
                c.menuLocation ??= c.menuSlug || 'main_menu';
                c.layout ??= c.direction || 'horizontal';
                c.align ??= 'right';
                c.pointer ??= 'underline';
                // ادامه ۱۵۴ — انیمیشن Pointer (وابسته به نوع Pointer)
                c.pointerAnimation ??= 'grow';
                // ادامه ۱۵۴ — «نشانگر زیرمنو» از یک enum ساده (chevron/
                // classic/angle/plus/none) به آیکون‌پیکر واقعی (خودِ کلاس
                // آیکون) تبدیل شد. اگه دیتای قدیمی هنوز یکی از این ۵ کلید
                // خام رو داره، دقیقاً به همون آیکونی نگاشت می‌شه که قبلاً
                // INDICATOR_ICONS در رندرر تولید می‌کرد — تا هیچ ویجت
                // قدیمی‌ای ظاهرش عوض نشه.
                const LEGACY_SUBINDICATOR = { none:'', classic:'fa-solid fa-caret-down', chevron:'fa-solid fa-chevron-down', angle:'fa-solid fa-angle-down', plus:'fa-solid fa-plus' };
                if (c.subIndicator === undefined) {
                    c.subIndicator = 'fa-solid fa-chevron-down';
                } else if (Object.prototype.hasOwnProperty.call(LEGACY_SUBINDICATOR, c.subIndicator)) {
                    c.subIndicator = LEGACY_SUBINDICATOR[c.subIndicator];
                }
                c.breakpoint ??= 'mobile';
                c.toggleIcon ??= 'fa-solid fa-bars';
                // بازسازی «کشویی» — آیکون بستن (وقتی پنل باز باشه، همبرگر
                // خودکار جاش رو به این می‌ده)
                c.toggleIconClose ??= 'fa-solid fa-xmark';
                // ادامه ۱۵۴ — آیکون‌پیکر ۳حالته (دیفالت/آپلود SVG/کتابخانه)
                // برای «آیکون همبرگر» + حالت هاور مستقل (رنگ، نه شکل).
                c.toggleIconType ??= 'library';
                c.toggleIconSvg ??= '';
                c.toggleIconHover ??= '';
                c.toggleColorHover ??= '';
                // ادامه ۱۷۰ — «انیمیشن هاور» جدید برای دکمه تغییر
                c.toggleHoverAnimation ??= '';
                // ترازبندی مستقل دکمه‌ی همبرگر — جدا از align
                c.toggleAlign ??= 'center';
                if (c.toggleFullWidth === undefined) c.toggleFullWidth = true;
                c.mobileItemAlign ??= 'right';
                c.linkColor ??= '#1e293b';
                // ادامه ۱۶۷ — طبق درخواست کاربر، دیگه پیش‌فرض آبی ندارن؛
                // فقط اگه واقعاً یک `hoverColor` قدیمی ذخیره شده باشه
                // (دیتای واقعی کاربر از قبل)، همون حفظ می‌شه.
                c.linkColorHover ??= c.hoverColor || '';
                c.linkColorActive ??= '';
                c.itemBg ??= '';
                c.itemBgHover ??= '';
                c.itemBgActive ??= '';
                // ادامه ۱۵۰ — تبدیل عدد ساده‌ی قدیمی به {value,unit} جدید،
                // بدون گم‌کردن مقدار واقعی کاربر (اگه قبلاً دستی عوض کرده بود).
                if (typeof c.fontSize !== 'object' || c.fontSize === null) {
                    c.fontSize = { value: (typeof c.fontSize === 'number' ? c.fontSize : 14), unit: 'px' };
                }
                c.fontWeight ??= 500;
                if (typeof c.itemPaddingX !== 'object' || c.itemPaddingX === null) {
                    c.itemPaddingX = { value: (typeof c.itemPaddingX === 'number' ? c.itemPaddingX : 16), unit: 'px' };
                }
                if (typeof c.itemPaddingY !== 'object' || c.itemPaddingY === null) {
                    c.itemPaddingY = { value: (typeof c.itemPaddingY === 'number' ? c.itemPaddingY : 10), unit: 'px' };
                }
                // ادامه ۱۵۶ — itemGap از عدد ساده به {value,unit} ارتقا یافت
                // (بازسازی «منوی اصلی»)؛ عدد قدیمی/gap خام بدون گم‌شدن مقدار
                // واقعی کاربر مهاجرت می‌کنه.
                if (typeof c.itemGap !== 'object' || c.itemGap === null) {
                    c.itemGap = { value: (typeof c.itemGap === 'number' ? c.itemGap : (typeof c.gap === 'number' ? c.gap : 8)), unit: 'px' };
                }
                c.fontFamily ??= '';
                c.textTransform ??= '';
                c.fontStyle ??= '';
                c.textDecoration ??= '';
                if (typeof c.lineHeight !== 'object' || c.lineHeight === null) c.lineHeight = { value: '', unit: 'em' };
                if (typeof c.letterSpacing !== 'object' || c.letterSpacing === null) c.letterSpacing = { value: '', unit: 'px' };
                if (typeof c.wordSpacing !== 'object' || c.wordSpacing === null) c.wordSpacing = { value: '', unit: 'px' };
                c.itemDivider ??= false;
                c.itemDividerStyle ??= 'solid';
                if (typeof c.itemDividerWidth !== 'object' || c.itemDividerWidth === null) c.itemDividerWidth = { value: 1, unit: 'px' };
                if (typeof c.itemDividerHeight !== 'object' || c.itemDividerHeight === null) c.itemDividerHeight = { value: 100, unit: '%' };
                c.itemDividerColor ??= '';
                if (typeof c.indicatorSize !== 'object' || c.indicatorSize === null) {
                    c.indicatorSize = { value: (typeof c.indicatorSize === 'number' ? c.indicatorSize : 10), unit: 'px' };
                }
                c.pointerColor ??= '';
                c.dropdownBg ??= '#ffffff';
                c.dropdownDistance ??= 8;
                c.dropdownIndicatorColor ??= '';
                c.dropdownItemPadding ??= 10;
                c.dropdownRadius ??= 8;
                if (c.dropdownShadow === undefined) c.dropdownShadow = true;
                c.dropdownMinWidth ??= 200;
                c.toggleColor ??= '#1e293b';
                c.toggleColorActive ??= '#1967d2';
                // ادامه ۱۶۳ — toggleSize از عدد ساده به {value,unit}؛ عدد
                // قدیمی/واقعیِ کاربر بدون گم‌شدن مهاجرت می‌کنه.
                if (typeof c.toggleSize !== 'object' || c.toggleSize === null) {
                    c.toggleSize = { value: (typeof c.toggleSize === 'number' ? c.toggleSize : 22), unit: 'px' };
                }
                c.mobileBg ??= '#ffffff';
                // ادامه ۱۶۲ — بک‌فیل آکاردئون «موبایل» (استایل ردیف‌های
                // دراپ‌داون/پنل موبایل)، برای ویجت‌های ذخیره‌شده‌ی قبل از
                // این فیلدها.
                c.dropdownTextColor ??= '';
                c.dropdownTextColorHover ??= '';
                c.dropdownTextColorActive ??= '';
                c.dropdownItemBg ??= '';
                c.dropdownItemBgHover ??= '';
                c.dropdownItemBgActive ??= '';
                c.dropdownFontFamily ??= '';
                c.dropdownFontWeight ??= 400;
                if (typeof c.dropdownFontSize !== 'object' || c.dropdownFontSize === null) {
                    c.dropdownFontSize = { value: (typeof c.dropdownFontSize === 'number' ? c.dropdownFontSize : 14), unit: 'px' };
                }
                c.dropdownTextTransform ??= '';
                c.dropdownFontStyle ??= '';
                c.dropdownTextDecoration ??= '';
                if (typeof c.dropdownLineHeight !== 'object' || c.dropdownLineHeight === null) c.dropdownLineHeight = { value: '', unit: 'em' };
                if (typeof c.dropdownLetterSpacing !== 'object' || c.dropdownLetterSpacing === null) c.dropdownLetterSpacing = { value: '', unit: 'px' };
                if (typeof c.dropdownWordSpacing !== 'object' || c.dropdownWordSpacing === null) c.dropdownWordSpacing = { value: '', unit: 'px' };
                if (typeof c.dropdownBorder !== 'object' || c.dropdownBorder === null) {
                    c.dropdownBorder = { type: 'none', color: '#e5e7eb', width: { top: 0, right: 0, bottom: 0, left: 0, linked: true } };
                }
                c.dropdownBorder.width ??= { top: 0, right: 0, bottom: 0, left: 0, linked: true };
                if (typeof c.dropdownBorderHover !== 'object' || c.dropdownBorderHover === null) {
                    c.dropdownBorderHover = { type: 'none', color: '#e5e7eb', width: { top: 0, right: 0, bottom: 0, left: 0, linked: true } };
                }
                c.dropdownBorderHover.width ??= { top: 0, right: 0, bottom: 0, left: 0, linked: true };
                if (typeof c.dropdownBorderRadius !== 'object' || c.dropdownBorderRadius === null) {
                    c.dropdownBorderRadius = { tl: '', tr: '', br: '', bl: '', unit: 'px', linked: true };
                }
                if (typeof c.dropdownItemShadow !== 'object' || c.dropdownItemShadow === null) {
                    c.dropdownItemShadow = { enabled: false, x: 0, y: 4, blur: 16, spread: 0, color: 'rgba(0,0,0,0.1)', inset: false };
                }
                if (typeof c.dropdownItemShadowHover !== 'object' || c.dropdownItemShadowHover === null) {
                    c.dropdownItemShadowHover = { enabled: false, x: 0, y: 4, blur: 16, spread: 0, color: 'rgba(0,0,0,0.1)', inset: false };
                }
                if (typeof c.dropdownPaddingX !== 'object' || c.dropdownPaddingX === null) c.dropdownPaddingX = { value: '', unit: 'px' };
                if (typeof c.dropdownPaddingY !== 'object' || c.dropdownPaddingY === null) c.dropdownPaddingY = { value: '', unit: 'px' };
                c.dropdownItemDivider ??= false;
                c.dropdownItemDividerStyle ??= 'solid';
                if (typeof c.dropdownItemDividerWidth !== 'object' || c.dropdownItemDividerWidth === null) c.dropdownItemDividerWidth = { value: 1, unit: 'px' };
                if (typeof c.dropdownItemDividerHeight !== 'object' || c.dropdownItemDividerHeight === null) c.dropdownItemDividerHeight = { value: 100, unit: '%' };
                c.dropdownItemDividerColor ??= '';
                // ادامه ۱۶۳ — بک‌فیل آکاردئون «دکمه همبرگر» (استایل).
                c.toggleBg ??= '';
                c.toggleBgHover ??= '';
                if (typeof c.toggleBorderWidth !== 'object' || c.toggleBorderWidth === null) c.toggleBorderWidth = { value: 0, unit: 'px' };
                if (typeof c.toggleBorderWidthHover !== 'object' || c.toggleBorderWidthHover === null) c.toggleBorderWidthHover = { value: 0, unit: 'px' };
                if (typeof c.toggleBorderRadius !== 'object' || c.toggleBorderRadius === null) c.toggleBorderRadius = { value: 0, unit: 'px' };
                return;
            }

            // 🐛 رفع باگ واقعی (پیدا شد 2026-08-25 حین تست «پوشش روی تصویر»):
            // این تابع قبلاً یک `return` زودهنگام اینجا داشت («اگه heading/
            // richtext نیست، برگرد») که یعنی بلوک‌های اختصاصی image-only/
            // video-only پایین‌تر (که هردو از قبل وجود داشتن — caption/link
            // ادامه۷۶، poster ادامه۸۳) هیچ‌وقت واقعاً اجرا نمی‌شدن — کاملاً
            // dead code بودن برای هر ویجت image/video قدیمی. تست مستقیم روی
            // ویجت‌های واقعی صفحه ۱۱۴ این رو تأیید کرد (`captionSource`/
            // `linkTo`/`overlayImage` همه undefined می‌موندن حتی بعد از
            // انتخاب). فقط ویجت‌های تازه‌ساز (از `defaultWidget()`) این
            // فیلدها رو داشتن، چون تست‌های قبلی همیشه با ویجت تازه‌ساز
            // انجام می‌شدن، نه با انتخاب یک ویجت قدیمی واقعی — برای همین این
            // باگ تا الان دیده نشده بود. رفع: به‌جای یک return سراسری، فقط
            // بلوک تایپوگرافی/border-shadow/richtext (که واقعاً مخصوص
            // heading/richtext هستن) داخل یک if مستقل قرار گرفتن؛ بلوک‌های
            // image-only/video-only حالا بیرون از این if، در سطح تابع، برای
            // نوع خودشون مستقل اجرا می‌شن.
            if (widget.widget === 'heading' || widget.widget === 'richtext') {
            const c = widget.content;
            if (typeof c.fontSize !== 'object' || c.fontSize === null) {
                c.fontSize = { value: (typeof c.fontSize === 'number' ? c.fontSize : (widget.widget === 'heading' ? 32 : '')), unit: 'px' };
            }
            if (typeof c.lineHeight !== 'object' || c.lineHeight === null) {
                c.lineHeight = { value: (typeof c.lineHeight === 'number' ? c.lineHeight : ''), unit: 'px' };
            }
            if (typeof c.letterSpacing !== 'object' || c.letterSpacing === null) c.letterSpacing = { value: '', unit: 'px' };
            if (typeof c.wordSpacing !== 'object' || c.wordSpacing === null) c.wordSpacing = { value: '', unit: 'px' };
            c.fontFamily ??= '';
            c.textTransform ??= '';
            c.fontStyle ??= '';
            c.textDecoration ??= '';
            c.blendMode ??= '';
            c.textShadow ??= { enabled: false, color: 'rgba(0,0,0,0.3)', blur: 0, offsetX: 0, offsetY: 0 };

            // heading-only: hover text color (Style tab, "عادی/هاور" tabs
            // — same pattern as button's colors, 2026-08-23/25). Not added
            // to richtext — richtext is frozen, explicit user instruction,
            // never touch without a direct request. '' default = no hover
            // override at all, same "no default hover" convention as
            // everywhere else.
            if (widget.widget === 'heading') {
                c.colorHover ??= '';
                c.colorHoverTransitionDuration ??= 300;
            }

            // Border+Shadow (Advanced tab, item 3) reuses the container Style
            // tab's own selected.style.border/.borderHover/.shadow/.shadowHover
            // bindings verbatim — border/shadow existed on widgets before, but
            // borderHover/shadowHover and the width/radius .linked flags didn't,
            // so any heading saved before this backfill would throw the exact
            // same undefined-property error as the Typography fields did.
            const s = widget.style;
            s.border ??= { type:'none', width:{top:0,right:0,bottom:0,left:0,linked:true}, color:'#e5e7eb', radius:{tl:'',tr:'',br:'',bl:'',unit:'px',linked:true} };
            s.border.width.linked ??= true;
            s.border.radius.linked ??= true;
            s.borderHover ??= { type:'none', width:{top:0,right:0,bottom:0,left:0,linked:true}, color:'#e5e7eb', radius:{tl:'',tr:'',br:'',bl:'',unit:'px',linked:true}, transitionDuration:300 };
            s.shadow ??= { enabled:false, x:0, y:4, blur:16, spread:0, color:'rgba(0,0,0,0.1)', inset:false };
            s.shadow.inset ??= false;
            s.shadowHover ??= { enabled:false, x:0, y:4, blur:16, spread:0, color:'rgba(0,0,0,0.1)', inset:false };

            // richtext-only fields (Elementor Text-Editor parity: alignment,
            // paragraph spacing, text/link colors, drop cap, columns) — a
            // richtext widget saved before this feature existed has none of
            // these, so every one needs its own ??= the same way the shared
            // fields above do.
            if (widget.widget === 'richtext') {
                c.align ??= '';
                c.paragraphSpacing ??= { value: '', unit: 'px' };
                c.color ??= '';
                c.linkColor ??= '';
                c.linkHoverColor ??= '';
                c.linkHoverTransitionDuration ??= 300;
                c.columns ??= '';
                c.columnGap ??= { value: '', unit: 'px' };
                c.dropCap ??= {};
                c.dropCap.enabled ??= false;
                c.dropCap.view ??= 'default';
                c.dropCap.primaryColor ??= '';
                c.dropCap.secondaryColor ??= '';
                c.dropCap.shadow ??= { enabled: false, color: 'rgba(0,0,0,0.3)', blur: 0, offsetX: 0, offsetY: 0 };
                c.dropCap.size ??= { value: '', unit: 'em' };
                c.dropCap.space ??= { value: '', unit: 'px' };
                c.dropCap.borderRadius ??= { value: '', unit: 'px' };
                c.dropCap.borderWidth ??= { top: '', right: '', bottom: '', left: '', unit: 'px', linked: true };
                c.dropCap.typography ??= { fontFamily: '', fontSize: { value: '', unit: 'px' }, fontWeight: '', textTransform: '', fontStyle: '', textDecoration: '', lineHeight: { value: '', unit: 'px' } };
                if (typeof c.dropCap.typography.fontSize !== 'object' || c.dropCap.typography.fontSize === null) {
                    c.dropCap.typography.fontSize = { value: '', unit: 'px' };
                }
                if (typeof c.dropCap.typography.lineHeight !== 'object' || c.dropCap.typography.lineHeight === null) {
                    c.dropCap.typography.lineHeight = { value: '', unit: 'px' };
                }
            }
            // ادامه ۱۴۵ — منبع پویا، فقط heading (richtext منجمده، طبق
            // قانون همیشگی این پروژه — «هرگز بدون درخواست مستقیم دست
            // نزن» — عمداً دست نخورد؛ heading خودش هر تگ متنی لازم برای
            // شبکه حلقه رو پوشش می‌ده، نیازی به richtext نبود).
            if (widget.widget === 'heading') c.dynamicSource ??= '';
            }

            // اسلاید ‹ تب استایل ‹ آکاردئون «اسلایدها» (۲۰۲۶-۰۹-۲۰) — 🐛
            // اولین تلاش این بک‌فیل رو اشتباهاً *داخل* بلوک
            // `if (heading || richtext)` بالا نوشته بودم — چون slides نه
            // heading است نه richtext، اون بلوک اصلاً برای این ویجت اجرا
            // نمی‌شد، پس بک‌فیل کاملاً dead code بود (دقیقاً همون کلاس
            // باگی که کامنت زیر، برای «image»، از قبل مستند کرده بود).
            // رفع شد با انتقال به یک `if` مستقل top-level، درست مثل image.
            if (widget.widget === 'slides') {
                const c = widget.content;
                c.slideStyleWidth ??= { value: 66, unit: '%' };
                c.slideStylePadding ??= { top: '', right: '', bottom: '', left: '', unit: 'px', linked: true };
                c.slideStyleHAlign ??= 'center';
                c.slideStyleVAlign ??= 'middle';
                c.slideStyleTextAlign ??= 'center';
                c.slideStyleTextShadow ??= { enabled: false, color: 'rgba(0,0,0,.3)', blur: 4, offsetX: 0, offsetY: 2 };
                // تب استایل ‹ آکاردئون «عنوان» (۲۰۲۶-۰۹-۲۰) — فقط روی
                // خودِ عنصر عنوان اثر می‌ذاره، مستقل از سایر بخش‌های
                // اسلاید (توضیحات/دکمه/کل بلوک محتوا).
                c.titleStyleSpacing ??= { value: '', unit: 'px' };
                c.titleStyleColor ??= '';
                c.titleStyleTypography ??= {
                    fontFamily: '', fontWeight: '', textTransform: '', fontStyle: '', textDecoration: '',
                    fontSize: { value: '', unit: 'px' }, lineHeight: { value: '', unit: 'px' },
                    letterSpacing: { value: '', unit: 'px' }, wordSpacing: { value: '', unit: 'px' },
                };
                // تب استایل ‹ آکاردئون «توضیحات» — کپی دقیق «عنوان»
                c.descriptionStyleSpacing ??= { value: '', unit: 'px' };
                c.descriptionStyleColor ??= '';
                c.descriptionStyleTypography ??= {
                    fontFamily: '', fontWeight: '', textTransform: '', fontStyle: '', textDecoration: '',
                    fontSize: { value: '', unit: 'px' }, lineHeight: { value: '', unit: 'px' },
                    letterSpacing: { value: '', unit: 'px' }, wordSpacing: { value: '', unit: 'px' },
                };
                // تب استایل ‹ آکاردئون «دکمه»
                c.buttonStyleSize ??= 'sm';
                c.buttonStyleTypography ??= {
                    fontFamily: '', fontWeight: '', textTransform: '', fontStyle: '', textDecoration: '',
                    fontSize: { value: '', unit: 'px' }, lineHeight: { value: '', unit: 'px' },
                    letterSpacing: { value: '', unit: 'px' }, wordSpacing: { value: '', unit: 'px' },
                };
                c.buttonStyleBorderWidth ??= { value: '', unit: 'px' };
                c.buttonStyleBorderRadius ??= { value: '', unit: 'px' };
                c.buttonStyleColor ??= '';
                c.buttonStyleColorHover ??= '';
                c.buttonStyleBgType ??= 'color';
                c.buttonStyleBgTypeHover ??= 'color';
                c.buttonStyleBgColor ??= '';
                c.buttonStyleBgColorHover ??= '';
                c.buttonStyleBgGradient ??= { type: 'linear', angle: 135, stops: [{ color: '#1967d2', position: 0 }, { color: '#8b5cf6', position: 100 }] };
                c.buttonStyleBgGradientHover ??= { type: 'linear', angle: 135, stops: [{ color: '#1967d2', position: 0 }, { color: '#8b5cf6', position: 100 }] };
                c.buttonStyleBorderColor ??= '';
                c.buttonStyleBorderColorHover ??= '';
                // تب استایل ‹ آکاردئون «ناوبری»
                c.navStyleArrowsPosition ??= 'inside';
                c.navStyleDotsPosition ??= 'inside';
                c.navStyleDotsSpacing ??= { value: '', unit: 'px' };
            }

            // image-only: caption/link dropdowns (shape built 2026-08-25,
            // names/values verbatim from real Elementor Widget_Image source
            // — real behavior for each option deferred, see defaultWidget()
            // comment). A pre-existing image widget has neither field. Kept
            // as its own top-level `if` (not nested inside the heading/
            // richtext block above) so it actually runs for image widgets —
            // see the bug note above `if (widget.widget === 'heading' ...)`.
            if (widget.widget === 'image') {
                const c = widget.content;
                c.captionSource ??= 'none';
                c.linkTo ??= 'none';
                c.caption ??= '';
                c.nofollow ??= false;
                c.customAttributes ??= '';
                c.dynamicSource ??= '';
            }

            // video-only: poster (2026-08-25) + overlay/play-icon
            // (2026-08-25، همین کار) — poster: تصویری که قبل از پخش/حین لود
            // نشون داده می‌شه (attribute واقعی <video poster>)؛ overlayImage/
            // showPlayIcon/playIconType/playIconClass/playIconSvg: کاور روی
            // ویدیو + کنترل آیکون پخش، طبق سورس واقعی Widget_Video المنتور.
            // همون دلیل بالا — top-level، نه nested داخل بلوک heading/richtext.
            if (widget.widget === 'video') {
                const c = widget.content;
                c.poster ??= '';
                // نسبت ابعاد ویدئو (تب استایل) — پیش‌فرض 16:9، دقیقاً همون
                // مقداری که قبلاً همیشه هاردکد بود (aspect-ratio:16/9)، پس
                // ویجت‌های قدیمی ظاهرشون با این backfill عوض نمی‌شه.
                c.aspectRatio ??= '16:9';
                // overlayEnabled فیلد جدیدیه (بعد از خودِ فیچر overlay) —
                // ویجت‌های قدیمی‌ای که از قبل عکس پوشش واقعی تنظیم کرده
                // بودن (پیش از اینکه این توگل اضافه بشه) باید همچنان فعال
                // بمونن، نه اینکه با این backfill بی‌صدا خاموش بشن؛ پیش‌فرض
                // false فقط برای ویجت‌هایی که هیچ‌وقت overlay تنظیم نکردن.
                c.overlayEnabled ??= !!c.overlayImage;
                c.overlayImage ??= '';
                c.showPlayIcon ??= true;
                c.playIconType ??= 'default';
                c.playIconClass ??= '';
                c.playIconSvg ??= '';
                // رنگ/اندازه‌ی آیکون پخش (تب استایل، «پوشش روی تصویر»،
                // 2026-08-25) — رنگ خالی/ترنسپرنت پیش‌فرض (fallback سفید
                // فقط در لحظه‌ی رندر، همون قرارداد «no default hover»ی که
                // همه‌جای این پروژه هست)؛ اندازه ریسپانسیوه، پیش‌فرض ۶۴px —
                // دقیقاً همون مقداری که قبلاً همیشه هاردکد بود، پس این
                // backfill ظاهر هیچ ویجت قدیمی‌ای رو عوض نمی‌کنه.
                c.playIconColor ??= '';
                if (typeof c.playIconSize !== 'object' || c.playIconSize === null) {
                    c.playIconSize = { value: (typeof c.playIconSize === 'number' ? c.playIconSize : 64), unit: 'px' };
                }
                // width used to be a free-text string (default '100%') —
                // the settings box next to "عرض" was plain type="text", so
                // it never got native number spinners and typing a bare
                // number without "%" silently produced invalid CSS (no
                // visible effect at all). Now a real number (percent,
                // 1-100). Any old widget's string value is parsed here so
                // existing widths keep working (bare "100%"/"80px" → the
                // leading number; anything unparseable → 100).
                if (typeof c.width !== 'number') {
                    const parsed = parseInt(c.width, 10);
                    c.width = Number.isFinite(parsed) ? Math.min(100, Math.max(1, parsed)) : 100;
                }
            }

            // icon-only backfill (2026-08-26) — بازسازی کامل Elementor-parity.
            // ویجت‌های قدیمی فقط {icon,color,size,align,link,linkTarget}
            // داشتن؛ color→primaryColor مپ می‌شه (نه پاک‌سازی، برای
            // سازگاری با دیتای قدیمی)، size از عدد ساده به {value,unit}
            // تبدیل می‌شه.
            if (widget.widget === 'icon') {
                const c = widget.content;
                c.view ??= 'default';
                c.shape ??= 'circle';
                c.primaryColor ??= c.color || '#1967d2';
                c.secondaryColor ??= '';
                c.primaryColorHover ??= '';
                c.secondaryColorHover ??= '';
                c.hoverAnimation ??= '';
                if (typeof c.size !== 'object' || c.size === null) {
                    c.size = { value: (typeof c.size === 'number' ? c.size : 48), unit: 'px' };
                }
                if (typeof c.padding !== 'object' || c.padding === null) c.padding = { value: '', unit: 'px' };
                if (typeof c.rotate !== 'object' || c.rotate === null) c.rotate = { value: 0, unit: 'deg' };
                c.borderWidth ??= { top: 3, right: 3, bottom: 3, left: 3, linked: true };
                if (typeof c.borderRadius !== 'object' || c.borderRadius === null || c.borderRadius.tl === undefined) {
                    c.borderRadius = { tl: '', tr: '', br: '', bl: '', unit: 'px', linked: true };
                }
                c.nofollow ??= false;
                c.customAttributes ??= '';
            }
            if (widget.widget === 'google-map') {
                const c = widget.content;
                c.address ??= '';
                c.zoom ??= 14;
                if (typeof c.height !== 'object' || c.height === null) {
                    c.height = { value: (typeof c.height === 'number' ? c.height : 400), unit: 'px' };
                }
            }
            if (widget.widget === 'gallery') {
                const c = widget.content;
                c.galleryType ??= 'single';
                c.images ??= [];
                c.groups ??= [];
                c.columns ??= 4;
                c.gap ??= 10;
                c.imageRatio ??= '1:1';
                // ۲۰۲۶-۱۲-۰۸ — از «گالری تصاویر» ادغام‌شده: ارتفاع ثابت + انحنای تصویر (۶ = مقدار ثابت قبلی)
                c.imageHeight ??= 200;
                c.borderRadius ??= 6;
                c.link ??= 'none';
                if (typeof c.lightbox !== 'boolean') c.lightbox = true;
                c.captionSource ??= 'none';
            }
            if (widget.widget === 'spacer') {
                const c = widget.content;
                if (typeof c.height !== 'object' || c.height === null) {
                    c.height = { value: (typeof c.height === 'number' ? c.height : 40), unit: 'px' };
                }
            }
            // طبق قانون ۴.۷ RULES.md — منطق backfill این ویجت به
            // modules/ArtMentor/Resources/js/widgets/price-table.js منتقل شده.
            // بازطراحی کامل ۲۰۲۶-۰۹-۲۹: دیتای قدیمیِ چندپلنی (content.plans[])
            // عمداً migrate نمی‌شه (تصمیم صریح کاربر) — backfillContent()
            // فقط شکل جدیدِ تک‌کارتی رو تضمین می‌کنه.
            if (widget.widget === 'price-table') {
                PriceTableWidget.backfillContent(widget.content);
            }
            if (widget.widget === 'portfolio') {
                PortfolioWidget.backfill(widget);
            }
            if (NestedWidget.isNested(widget)) {
                NestedWidget.backfill(widget, () => this.defaultContainer());
            }
            if (widget.widget === 'off-canvas') {
                OffCanvasWidget.backfillStyle(widget.style);
            }
            if (EFFECT_WIDGETS[widget.widget]) {
                EFFECT_WIDGETS[widget.widget].backfillContent(widget.content);
            }
        },

        // ── SETTINGS HANDLE (Phase 2.2/2.3) ────────────────────
        // The type name shown inside the handle chip (nested containers
        // only) and used to build its "ویرایش {type}" tooltip/aria-label.
        // `depth` is passed in from the Blade recursion since it isn't part
        // of the node's own data.
        // ادامه ۱۴۵ — نمایش placeholder برای منبع پویا در کانواس؛ چون
        // کانواس هیچ‌وقت به دیتای واقعی دیتابیس دسترسی نداره (فقط سمت
        // PHP/سایت منتشرشده رکورد واقعی داره)، فقط برچسب داخل کروشه نشون
        // می‌ده — دقیقاً رفتار خودِ کانواس المنتور هم برای دیتاهای پویا.
        dynamicTagPlaceholder(key) {
            const labels = { title:'عنوان', excerpt:'خلاصه', date:'تاریخ', author:'نویسنده', category:'دسته‌بندی', price:'قیمت', image:'تصویر آیتم', link:'لینک آیتم', jdate:'تاریخ شمسی', readtime:'زمان مطالعه', author_position:'سمت نویسنده', author_bio:'معرفی کوتاه نویسنده', author_image:'تصویر نویسنده' };
            return '[' + (labels[key] || key) + ']';
        },

        handleLabel(node, depth) {
            // ادامه ۱۴۵ — loop-grid هم gridCols داره (برای CSS grid مشترک با
            // 'grid')، پس باید قبل از چک عمومی gridCols جدا بررسی بشه، وگرنه
            // همیشه به اشتباه «شبکه‌ای» نشون داده می‌شد.
            if (node.layout && node.layout.containerType === 'loop-grid') return 'شبکه حلقه';
            if (node.layout && node.layout.containerType === 'loop-carousel') return 'چرخ و فلک حلقه';
            if (node.layout && node.layout.gridCols != null) return 'شبکه‌ای';
            return depth === 0 ? 'کانتینر' : 'ستون';
        },

        // Clicking the handle chip both selects the node AND switches the
        // left panel to its settings ("ویرایش") tab — item 3's "selects the
        // element and opens its settings panel". Plain clicks elsewhere on
        // the wrapper only select (existing behavior, unchanged).
        openHandleSettings(id) {
            this.selectContainer(id);
            if (typeof window.pbOpenEditTab === 'function') window.pbOpenEditTab();
        },

        // Guards the global Ctrl+C/V/D/Shift+V shortcuts (Phase 3.8) from
        // hijacking normal text copy/paste while the user is typing in any
        // sidebar input/textarea/select or a contenteditable field.
        isTypingContext() {
            const el = document.activeElement;
            if (!el) return false;
            const tag = el.tagName;
            return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || el.isContentEditable;
        },

        // Phase 5.1: shrinks + centers the editor canvas to simulate the
        // active device's viewport width. Desktop gets no constraint at all
        // (full width) — only tablet/mobile apply a max-width.
        canvasWrapStyle() {
            if (this.activeBreakpoint === 'tablet') return `max-width:${this.CANVAS_BREAKPOINTS.tablet}px;margin-left:auto;margin-right:auto;`;
            if (this.activeBreakpoint === 'mobile') return `max-width:${this.CANVAS_BREAKPOINTS.mobile}px;margin-left:auto;margin-right:auto;`;
            return '';
        },

        findContainer(id, list = null) {
            const containers = list || this.config.containers;
            for (const c of containers) {
                if (c.id === id) return c;
                if (c.children) {
                    const found = this.findContainer(id, c.children);
                    if (found) return found;
                }
            }
            return null;
        },

        // ── LAYOUT HELPERS ───────────────────────────────────
        childrenAreaStyle(container) {
            let base = '';
            if ((container.style.overlay && container.style.overlay.enabled) || container.style.background.type === 'video' || (container.style.shapeDividers && ((container.style.shapeDividers.top && container.style.shapeDividers.top.type !== 'none') || (container.style.shapeDividers.bottom && container.style.shapeDividers.bottom.type !== 'none')))) {
                base = 'position:relative;z-index:2;';
            }
            const l = container.layout;
            if (l.containerType === 'grid') {
                const cols = l.gridCols || 3;
                const rows = l.gridRowsCount || 2;
                const rg = l.gridRowGap || '0px';
                const cg = l.gridColGap || '0px';
                // Grid-preset uneven splits (Popup 2B, e.g. '1fr 2fr') store
                // their literal template on gridColTemplate; every other grid
                // container (old per-node picker, hand-edited gridCols) keeps
                // the equal-width repeat() it always emitted.
                const colTemplate = l.gridColTemplate || ('repeat(' + cols + ',1fr)');
                let gridCss = 'grid-template-columns:' + colTemplate + ';grid-template-rows:repeat(' + rows + ',1fr);gap:' + rg + ' ' + cg + ';';
                if (l.gridAutoFlow) gridCss += 'grid-auto-flow:' + l.gridAutoFlow + ';';
                if (l.gridJustifyItems) gridCss += 'justify-items:' + l.gridJustifyItems + ';';
                if (l.gridAlignItems) gridCss += 'align-items:' + l.gridAlignItems + ';';
                return base + gridCss;
            }
            // ادامه ۱۷۳ (رفع نهایی) — توضیح قدیمی («کانواس همیشه دقیقاً یک
            // فرزند داره، پس گرید چندستونه بی‌معنیه») مال معماری قدیمی
            // (children[0]=قالب) بود که در ادامه ۱۷۱ کامل کنار گذاشته شد؛
            // الان کانواس با fetchLoopGridPreview() محتوای واقعیِ رندرشده‌ی
            // سرور (چند آیتم واقعی) رو تزریق می‌کنه، پس این wrapper واقعاً
            // باید CSS Grid چندستونه باشه — دقیقاً همون فرمول
            // pbContainerStyle()'s isLoopGrid branch سمت PHP (_render_
            // functions.blade.php)، وگرنه کانواس و سایت منتشرشده دو چیدمان
            // متفاوت (block در مقابل grid) نشون می‌دن.
            if (l.containerType === 'loop-grid') {
                // ⚠️ `bp` هنوز اینجا تعریف نشده (پایین‌تر با const اعلام
                // می‌شه، فقط برای شاخه‌ی flex) — مستقیم از this.activeBreakpoint
                const lgCols = this.resolveResponsive(container, 'layout.gridCols', this.activeBreakpoint) || 3;
                const lgRowGap = (l.gridRowGap !== '' && l.gridRowGap != null) ? l.gridRowGap : '0';
                const lgColGap = (l.gridColGap !== '' && l.gridColGap != null) ? l.gridColGap : '0';
                const lg = container.loopGrid || {};
                // ادامه ۱۸۲ — «یازنی»: چون CSS Grid واقعی (grid-template-rows:
                // masonry) پشتیبانی مرورگرِ کافی نداره، اینجا از CSS
                // multi-column (ستونیِ Pinterest-مانند، بدون نیاز به کتابخونه‌ی
                // جدید) استفاده می‌شه — هر آیتم (پایین‌تر همین فایل،
                // fetchLoopGridPreview تزریقش می‌کنه) خودش break-inside:avoid
                // داره. محدودیت صادقانه: دهانه‌ی ستونیِ «الگوی جایگزین»
                // (grid-column:span) در این حالت اثر ندارد — CSS columns این
                // مفهوم رو نداره.
                if (lg.masonry) {
                    return base + 'column-count:' + Math.max(1, lgCols) + ';column-gap:' + lgColGap + 'px;';
                }
                return base + 'display:grid;grid-template-columns:repeat(' + Math.max(1, lgCols) + ',1fr);gap:' + lgRowGap + 'px ' + lgColGap + 'px;' + (lg.equalHeight ? 'align-items:stretch;' : 'align-items:start;');
            }
            // چرخ و فلک حلقه — برخلاف loop-grid، این ناحیه یک «CSS grid که
            // آیتم‌های تزریق‌شده جایگزینش می‌شن» نیست؛ HTMLِ کاملاً
            // خودمختارِ کاروسل (viewport>track>اسلایدها+فلش+نقاط، دقیقاً
            // همون چیزی که pbRenderLoopCarouselItems() سمت سایت واقعی
            // می‌سازه) مستقیم اینجا تزریق می‌شه — پس این wrapper فقط یک
            // بلوک ساده‌ست، بدون هیچ چیدمان خاصی.
            if (l.containerType === 'loop-carousel') {
                return base + 'display:block;';
            }
            // Breakpoint-aware flex layout (Elementor-parity)
            const bp = this.activeBreakpoint;
            const dir = this.resolveResponsive(container, 'layout.direction', bp) || 'row';
            const jus = this.resolveResponsive(container, 'layout.justify', bp) || 'flex-start';
            const ali = this.resolveResponsive(container, 'layout.align', bp) || 'stretch';
            const wrapRaw = this.resolveResponsive(container, 'layout.wrap', bp);
            // Real Elementor's default flex-wrap for a Container is No Wrap
            // (siblings shrink to fit one row instead of overflowing to a
            // new line) — confirmed via Elementor's own documentation.
            // ArtMentor previously defaulted to wrap here, which is why a
            // 4-column 25% row would push its 4th column to a new line the
            // moment any sibling grew past its share instead of everyone
            // shrinking together to stay on one row.
            const wrap = (wrapRaw !== null && wrapRaw !== undefined) ? wrapRaw : false;
            const gapObj = this.resolveResponsive(container, 'layout.gap', bp) || l.gap || { row: 0, col: 0, unit: 'px' };
            const gUnit = (gapObj && gapObj.unit) || 'px';
            base += 'flex-direction:' + dir + ';';
            base += 'justify-content:' + jus + ';';
            base += 'align-items:' + ali + ';';
            base += 'flex-wrap:' + (wrap ? 'wrap' : 'nowrap') + ';';
            base += 'gap:' + (gapObj ? gapObj.row : 0) + gUnit + ' ' + (gapObj ? gapObj.col : 0) + gUnit + ';';
            const ac = this.resolveResponsive(container, 'layout.alignContent', bp) || 'normal';
            if (ac && ac !== 'normal') base += 'align-content:' + ac + ';';
            if (container.layout.stretchRows && container.layout.contentWidth === 'boxed') {
                const maxW = container.layout.boxedMaxWidth || 1140;
                base += 'max-width:' + maxW + 'px;margin-left:auto;margin-right:auto;';
            }
            return base;
        },

        containerWrapperStyle(container, parent, hasTrailingHandle = false, depth = 0) {
            const bp = this.activeBreakpoint;
            const l = container.layout;
            const bpWidth = (bp !== 'desktop' && l['width_' + bp]) ? l['width_' + bp] : l.width;
            const val = (bpWidth && bpWidth.value != null) ? bpWidth.value : 100;
            const unit = (bpWidth && bpWidth.unit) || '%';
            // layout.flexGrow (Phase 1.3/3.6): opt-in, set only on children
            // built by the new preset system (buildPresetContainer()). Every
            // other container keeps the exact same 'width:...' output as
            // before — this only changes the CSS property name (and adds
            // flex-grow/shrink) for nodes that explicitly ask for it, so
            // deleting a sibling later lets flex-grow:1 redistribute the
            // freed space instead of leaving a gap.
            const sizeProp = l.flexGrow ? 'flex-basis' : 'width';
            const extra = l.flexGrow ? 'flex-grow:1;flex-shrink:1;' : '';
            if (l.flexGrow && parent && parent.layout && ((parent.layout.direction || 'row') === 'row' || parent.layout.direction === 'row-reverse') && parent.layout.containerType !== 'grid') {
                const siblings = (parent.children || []).filter(c => c.type !== 'widget');
                const allGrow = siblings.every(c => c.layout && c.layout.flexGrow);
                if (allGrow) {
                    const allEqual = siblings.every(c => {
                        const w = c.layout.width;
                        const firstW = siblings[0].layout.width;
                        return w && firstW && w.value === firstW.value && w.unit === firstW.unit;
                    });
                    if (allEqual) {
                        // No more handle-width compensation here (see note
                        // below) — .pb-resize-handle no longer consumes real
                        // flex space, it's position:absolute now.
                        return 'flex-grow:1;flex-shrink:1;flex-basis:0px;min-width:0;';
                    }
                }
            }
            if (parent && parent.layout && (parent.layout.direction || 'row') === 'row' && unit === '%') {
                const cols = (parent.children || []).filter(c => c.type !== 'widget');
                const N = cols.length;
                if (N > 1) {
                    const pGap = parent.layout.gap;
                    const gapCol = pGap ? pGap.col : 0;
                    const gapUnit = (pGap && pGap.unit) || 'px';
                    // .pb-resize-handle used to be an in-flow flex sibling
                    // reserving a real 8px of layout width between every
                    // pair of adjacent columns — meaning even with gap:0
                    // (real Elementor's own default, and what
                    // containers should look like touching), columns could
                    // never actually touch: 8px was always reserved for the
                    // handle whether you were dragging it or not. Real
                    // Elementor doesn't reserve any layout space for this at
                    // all — the resize affordance is a hover-only overlay
                    // with zero footprint. .pb-resize-handle is now
                    // position:absolute (see its CSS + childWrapperStyle
                    // below), so only the user's own configured gap is
                    // deducted here, matching real Elementor's math exactly.
                    const gapPx = gapUnit === 'px' ? (N - 1) * gapCol : 0;
                    if (gapPx > 0) {
                        const deduction = gapPx / N;
                        return extra + sizeProp + ':calc(' + val + '% - ' + deduction.toFixed(1) + 'px)';
                    }
                }
                return extra + sizeProp + ':' + val + '%';
            }
            // Root (mother) container, narrowed below 100%: this element sits
            // directly in the page's own block flow (.pb-root-fragment isn't
            // a flex row, unlike every other container which gets positioned
            // by ITS parent's flex layout) — with no margin, a block box
            // narrower than its container just starts at the flow's start
            // edge and never centers itself. In this RTL project that start
            // edge is the right, which is exactly the "shrinks but slides to
            // the right instead of staying centered" behavior reported live:
            // confirmed via direct measurement (reducing width to 70% left
            // the right inset unchanged at 24px while the entire freed-up
            // space piled up on the left). margin-inline:auto is the logical
            // (direction-aware) equivalent of margin:0 auto — centers
            // correctly regardless of RTL/LTR, matching the same
            // inset-inline-end approach already used for the resize handle.
            // Scoped to the true root (!parent) only — nested containers are
            // already positioned by their own parent's flex layout, not by
            // margin, so this would be a meaningless no-op there anyway.
            if (!parent && !(unit === '%' && val >= 100)) {
                return sizeProp + ':' + val + unit + ';margin-inline:auto';
            }
            return sizeProp + ':' + val + unit;
        },

        // ── PER-CHILD WRAPPER (x-for item root in container-node.blade.php) ──
        // SortableJS calls getBoundingClientRect() directly on the DIRECT DOM
        // child of .pb-children-area to compute drag geometry (ghost placement,
        // swap threshold, drop index) — it has no notion of display:contents.
        // A display:contents element always reports an all-zero rect, so any
        // container nested one level or more inside another container (i.e.
        // any real page layout, not just the bare canvas) had broken drag
        // reordering. Widgets never hit this — their wrapper was already a
        // normal block box. This gives every wrapper a genuine box: containers
        // get the same width/flex-basis math containerWrapperStyle always
        // computed, just applied here instead of on the inner
        // .pb-container-wrapper (which now fills 100% of this wrapper — see
        // the depth-gated :style in container-node.blade.php).
        childWrapperStyle(parent, child, idx) {
            if (child.type === 'widget') {
                // ⚠️ رفع «ادامه ۹۸» ناقص بود — با استثنا کردن مقدار صریح
                // 'stretch' (همراه با null/پیش‌فرض)، دکمه‌ی چهارم «تراز
                // المان‌ها» («کشش») عملاً هیچ‌وقت کار نمی‌کرد. رفع درست:
                // فقط وقتی parentAlign واقعاً null/خالیه (کاربر هیچ‌کدوم
                // از ۴ دکمه رو نزده) پیش‌فرض flex-start می‌مونه — هر مقدار
                // صریح دیگه (شامل خودِ 'stretch') دقیقاً همونی که کاربر
                // انتخاب کرده رو می‌گیره؛ یعنی هر ۴ دکمه (بالا/وسط/پایین/
                // کشش) واقعاً کار می‌کنن. آینه‌ی دقیق در `pbRenderWidget()`'s
                // `$wWidthCss` (PHP).
                //
                // ⚠️ ادامه ۱۱۸ — یک تلاش اول (align-self پیش‌فرض به 'center')
                // اینجا اشتباه بود و برگردانده شد؛ کاربر صریح گفت «بالا رو
                // دست نزن، فقط پایین رو کم کن». ریشه‌ی واقعی جای دیگه‌ای
                // بود (margin-bottom:16px یک قانون CSS سراسری روی خودِ
                // .pb-container-wrapper که برای ردیف‌های افقی اصلاً معنی
                // نداشت — رفع واقعی در index.blade.php، پایین‌تر). این
                // پیش‌فرض دوباره flex-start شد، دست‌نخورده.
                const pAlign = parent && parent.layout ? parent.layout.align : null;
                const alignSelf = (pAlign !== null && pAlign !== undefined && pAlign !== '') ? pAlign : 'flex-start';
                return `width:100%;display:block;align-self:${alignSelf}`;
            }
            // position:relative so the nested .pb-resize-handle (now
            // position:absolute, zero layout footprint — see the CSS and
            // the note in containerWrapperStyle above) anchors to this
            // column's own box instead of some further-out ancestor.
            return 'display:flex;align-items:stretch;min-width:0;position:relative;' + this.containerWrapperStyle(child, parent, false, 1);
        },

        gridEmptyCells(container) {
            if (container.layout.containerType !== 'grid') return [];
            const l = container.layout;
            const totalCells = (l.gridCols || 3) * (l.gridRowsCount || 2);
            const filled = container.children.length;
            const empty = Math.max(0, totalCells - filled);
            return Array.from({ length: empty }, (_, i) => i);
        },

        // ── STYLE GENERATION ──────────────────────────────────
        generateContainerStyle(container, breakpoint = 'desktop', state = 'normal', depth = 0) {
            const l = container.layout;
            const s = container.style;
            const adv = container.advanced;
            const bg = state === 'hover' ? (s.backgroundHover || {}) : (s.background || {});

            let styles = {};

            // Layout props (flex/grid) are on .pb-children-area via childrenAreaStyle(), not here
            styles.display = 'block';

            // Width — always 100% here; actual width is on .pb-container-wrapper
            styles.width = '100%';

            // Height type / MinHeight — resolve via breakpoint
            const heightType = l.heightType || 'default';
            if (heightType === 'fit-to-screen') {
                styles.minHeight = '100vh';
            } else {
                const bpMinH = (breakpoint !== 'desktop' && l['minHeight_' + breakpoint]) ? l['minHeight_' + breakpoint] : l.minHeight;
                if (bpMinH && bpMinH.value > 0) {
                    styles.minHeight = bpMinH.value + (bpMinH.unit || 'px');
                }
            }

            // Background — bgType falls back to 'classic' when null/undefined,
            // mirroring pbContainerStyle()'s $bg['type'] ?? 'classic' in PHP.
            // Without this, a container whose background.type had been
            // normalized to null (see _normalizeContainerDefaults()) failed
            // every one of these strict === checks and silently rendered no
            // background at all in the canvas — even though bg.color was
            // still there and the published PHP output rendered it fine
            // (PHP's ?? already tolerated null; this JS check never did).
            const bgType = bg.type ?? 'classic';
            if ((bgType === 'classic' || bgType === 'color') && bg.color) {
                styles.backgroundColor = bg.color;
            } else if (bgType === 'image' && bg.image && bg.image.src) {
                styles.backgroundImage = `url('${bg.image.src}')`;
                styles.backgroundPosition = bg.image.position || 'center center';
                styles.backgroundSize = bg.image.size || 'cover';
                styles.backgroundRepeat = bg.image.repeat || 'no-repeat';
                styles.backgroundAttachment = bg.image.attachment || 'scroll';
            } else if (bgType === 'gradient') {
                const g = bg.gradient || {};
                const stops = (g.stops || []).map(st => `${st.color} ${st.position}%`).join(', ');
                if (g.type === 'linear') {
                    styles.backgroundImage = `linear-gradient(${g.angle || 135}deg, ${stops})`;
                } else {
                    styles.backgroundImage = `radial-gradient(circle, ${stops})`;
                }
            } else if (bgType === 'video') {
                styles.position = 'relative';
                styles.overflow = 'hidden';
            }

            // Global colors — containerBg as fallback when no explicit bg color
            const gc = s.globalColors;
            if (gc && gc.containerBg && (bgType === 'classic' || bgType === 'color') && !bg.color) {
                styles.backgroundColor = gc.containerBg;
            }

            // Border (state-aware)
            const b = state === 'hover' ? (s.borderHover || {}) : (s.border || {});
            if (b && b.type && b.type !== 'none') {
                styles.borderStyle = b.type;
                styles.borderColor = b.color || '#e5e7eb';
                styles.borderTopWidth = b.width.top + 'px';
                styles.borderRightWidth = b.width.right + 'px';
                styles.borderBottomWidth = b.width.bottom + 'px';
                styles.borderLeftWidth = b.width.left + 'px';
            }
            if (b && b.radius) {
                const u = b.radius.unit || 'px', r = b.radius;
                if (r.tl !== '' && r.tl != null) styles.borderTopLeftRadius = r.tl + u;
                if (r.tr !== '' && r.tr != null) styles.borderTopRightRadius = r.tr + u;
                if (r.br !== '' && r.br != null) styles.borderBottomRightRadius = r.br + u;
                if (r.bl !== '' && r.bl != null) styles.borderBottomLeftRadius = r.bl + u;
            }

            // Shadow (state-aware)
            const sh = state === 'hover' ? (s.shadowHover || {}) : (s.shadow || {});
            if (sh && sh.enabled) {
                // ادامه ۱۶۶ — x/y/blur/spread می‌تونن خالی باشن (قرارداد
                // جدید toggle-off)؛ بدون این fallback، box-shadow با مقدار
                // px خام (بدون عدد) کاملاً نامعتبر می‌شد و اصلاً رندر
                // نمی‌شد. پیش‌فرض بصری واقعی: 0/4/16/0 (هم‌راستا با شکل
                // defaultContainer()).
                styles.boxShadow = `${sh.inset ? 'inset ' : ''}${sh.x||0}px ${sh.y||4}px ${sh.blur||16}px ${sh.spread||0}px ${sh.color||'rgba(0,0,0,0.1)'}`;
            }

            // Spacing — breakpoint-aware. Phase 4.1: padding/margin sides
            // default to '' (never a real number), so this can't emit a
            // single `margin:`/`padding:` shorthand — one empty side would
            // make the ENTIRE shorthand value invalid CSS (e.g.
            // "10px px px px"), silently dropping even the sides the user
            // DID set. Longhand per-side properties, only for sides that
            // actually have a value, is what makes "empty by default" work
            // correctly rather than by the accident of shorthand parsing.
            const m = this.resolveResponsive(container, 'advanced.margin', breakpoint);
            if (m) {
                if (m.top !== '' && m.top != null) styles.marginTop = m.top + m.unit;
                if (m.right !== '' && m.right != null) styles.marginRight = m.right + m.unit;
                if (m.bottom !== '' && m.bottom != null) styles.marginBottom = m.bottom + m.unit;
                if (m.left !== '' && m.left != null) styles.marginLeft = m.left + m.unit;
                // width stays hardcoded '100%' above (line ~2286) regardless
                // of margin — for a plain block box that's not itself the
                // flex item (see below), left/right margin only ever ADDS
                // outside that fixed width, it never shrinks it. On the
                // published site this is harmless: pbContainerStyle() (PHP)
                // puts width and margin on the SAME element, which IS the
                // actual flex sibling in the row, so the browser's flex
                // algorithm accounts for the item's margin as part of its
                // own layout automatically. The canvas splits sizing across
                // two elements — .pb-container-wrapper (the real flex
                // sibling, sized by containerWrapperStyle()) containing
                // .pb-container-inner (this function's target, plain
                // width:100% block, not itself a flex item) — so its margin
                // never gets that automatic accounting and just overflows
                // the wrapper instead of shrinking within it. Confirmed
                // live: with 10px on all sides, top/right showed correct
                // inward gaps but bottom/left were -10px (outside the
                // wrapper's own box entirely) — reads as "the container
                // slides toward the bottom-left" exactly as reported.
                // Explicitly subtracting the horizontal margins from width
                // reproduces what flexbox would have done for free if this
                // were the actual flex item.
                const mLeft  = (m.left  !== '' && m.left  != null) ? m.left  : 0;
                const mRight = (m.right !== '' && m.right != null) ? m.right : 0;
                if (mLeft || mRight) {
                    styles.width = `calc(100% - ${mLeft}${m.unit} - ${mRight}${m.unit})`;
                }
                // Same overflow, vertical axis: nested (depth>0) containers
                // get height:100% from a CSS class rule (.pb-depth-n >
                // .pb-container-inner), not from this styles object — an
                // inline height here (higher specificity) is needed to
                // shrink it the same way width was just shrunk above. Root
                // (depth===0) containers have no such fixed-height rule
                // (natural/auto height already grows to fit added margin
                // without overflowing anything), so this only applies nested.
                if (depth > 0) {
                    const mTop    = (m.top    !== '' && m.top    != null) ? m.top    : 0;
                    const mBottom = (m.bottom !== '' && m.bottom != null) ? m.bottom : 0;
                    if (mTop || mBottom) {
                        styles.height = `calc(100% - ${mTop}${m.unit} - ${mBottom}${m.unit})`;
                    }
                }
            }
            // Padding default (10px every side) as a render-only fallback —
            // deliberately NOT written into the container's actual data.
            // An earlier version of this fix backfilled advanced.padding
            // in-place (_normalizeContainerDefaults()) so it would render
            // correctly; that made the number genuinely indistinguishable
            // from something the user actually typed, so the padding/margin
            // boxes in the Advanced tab started showing "10" for every
            // container that had never been touched — the user explicitly
            // wants those boxes to stay visually empty until they type a
            // real value themselves, even though the 10px still needs to
            // apply. Mirrors pbContainerStyle()'s identical fallback in PHP
            // — same unset check, same 10px, purely at render time.
            const p = this.resolveResponsive(container, 'advanced.padding', breakpoint) || {};
            const pUnset = (p.top ?? null) === null && (p.right ?? null) === null
                && (p.bottom ?? null) === null && (p.left ?? null) === null;
            const pVal = pUnset ? { top: 10, right: 10, bottom: 10, left: 10, unit: 'px' } : p;
            if (pVal.top !== '' && pVal.top != null) styles.paddingTop = pVal.top + pVal.unit;
            if (pVal.right !== '' && pVal.right != null) styles.paddingRight = pVal.right + pVal.unit;
            if (pVal.bottom !== '' && pVal.bottom != null) styles.paddingBottom = pVal.bottom + pVal.unit;
            if (pVal.left !== '' && pVal.left != null) styles.paddingLeft = pVal.left + pVal.unit;

            // Content width boxed / stretch row — MUST come after the margin
            // block above, not before: styles is a plain object, so setting
            // marginLeft/marginRight here and then again in the margin block
            // just means whichever runs LAST wins the object property. This
            // used to run first, so a container with any real (even zero)
            // advanced.margin-left/-right value silently overwrote just one
            // side of the boxed centering (e.g. marginLeft:'auto' replaced by
            // marginLeft:'0px' while marginRight stayed 'auto') — the box
            // never actually centered, and all the leftover space piled up
            // on whichever side kept 'auto', making the canvas preview look
            // left-anchored with empty space on the right instead of
            // centered. Mirrors the equivalent reorder in pbContainerStyle()
            // (PHP) — same bug, same fix, two separate implementations.
            if (l.contentWidth === 'boxed' && !l.stretchRows) {
                styles.maxWidth = (l.boxedMaxWidth || 1140) + 'px';
                styles.marginLeft = 'auto';
                styles.marginRight = 'auto';
            }

            if (l.stretchRows && depth === 0) {
                styles.maxWidth = 'none';
            }

            // Advanced — align-self, order, flex-size
            if (adv.alignSelf && adv.alignSelf !== 'auto') styles.alignSelf = adv.alignSelf;
            if (adv.order !== 0 && adv.order !== '' && adv.order != null) styles.order = adv.order;
            if (adv.flexSize === 'grow')        styles.flex = '1 1 auto';
            else if (adv.flexSize === 'shrink') styles.flex = '0 1 auto';
            else if (adv.flexSize === 'none')   styles.flex = '0 0 auto';
            else if (adv.flexSize === 'custom' && adv.flexCustom) styles.flex = `${adv.flexCustom.grow} ${adv.flexCustom.shrink} ${adv.flexCustom.basis}`;

            // Position
            if (adv.position !== 'default') {
                styles.position = adv.position;
                if (adv.position === 'sticky') styles.top = (adv.stickyOffset || 0) + 'px';
            }

            // Z-index
            if (adv.zIndex !== 0) styles.zIndex = adv.zIndex;

            // Overflow
            if (adv.overflow === 'hidden') styles.overflow = 'hidden';

            // Transform
            const t = adv.transform;
            if (t) {
                let transforms = [];
                if (t.rotate) transforms.push(`rotate(${t.rotate}deg)`);
                if (t.rotateX) transforms.push(`rotateX(${t.rotateX}deg)`);
                if (t.rotateY) transforms.push(`rotateY(${t.rotateY}deg)`);
                if (t.skewX) transforms.push(`skewX(${t.skewX}deg)`);
                if (t.skewY) transforms.push(`skewY(${t.skewY}deg)`);
                if (t.scaleX !== 1 || t.scaleY !== 1) transforms.push(`scale(${t.scaleX}, ${t.scaleY})`);
                if (t.offsetX || t.offsetY) transforms.push(`translate(${t.offsetX}px, ${t.offsetY}px)`);
                if (t.flipH) transforms.push('scaleX(-1)');
                if (t.flipV) transforms.push('scaleY(-1)');
                if (transforms.length) {
                    styles.transform = transforms.join(' ');
                    if (transforms.some(x => x.startsWith('rotateX') || x.startsWith('rotateY'))) {
                        styles.transformStyle = 'preserve-3d';
                    }
                }
            }

            return Object.entries(styles).map(([k, v]) => {
                const cssKey = k.replace(/([A-Z])/g, m => '-' + m.toLowerCase());
                return cssKey + ':' + v;
            }).join(';');
        },

        // ── RESPONSIVE HELPERS (Part A — file 01) ─────────────
        getResponsiveField(container, path) {
            const parts = path.split('.');
            const fieldName = parts[parts.length - 1];
            let parent = container;
            for (let i = 0; i < parts.length - 1; i++) { parent = parent[parts[i]]; }
            if (this.activeBreakpoint === 'desktop') return parent[fieldName];
            const bpKey = fieldName + '_' + this.activeBreakpoint;
            const bpVal = parent[bpKey];
            return (bpVal !== null && bpVal !== undefined) ? bpVal : parent[fieldName];
        },

        setResponsiveField(container, path, value) {
            const parts = path.split('.');
            const fieldName = parts[parts.length - 1];
            let parent = container;
            for (let i = 0; i < parts.length - 1; i++) { parent = parent[parts[i]]; }
            if (this.activeBreakpoint === 'desktop') {
                parent[fieldName] = value;
            } else {
                parent[fieldName + '_' + this.activeBreakpoint] = value;
            }
        },

        // Order field (Advanced tab): «سفارشی» یعنی مقداری غیر از خالی/۰/آغاز/پایان.
        // 0 هم مثل خالی حساب می‌شه چون از نظر CSS با حالت پیش‌فرض (تنظیم‌نشده)
        // هیچ فرقی نداره — این باعث می‌شه کانتینرهای قدیمی که از قبل تغییر این
        // بخش، مقدار order=0 توی دیتاشون ذخیره شده بود (پیش‌فرض قبلی)، هم درست
        // «هیچ‌کدوم فعال نیست» نشون بدن، نه «سفارشی» اشتباهی.
        isCustomOrder(container) {
            const v = this.getResponsiveField(container, 'advanced.order');
            return v !== '' && v !== null && v !== undefined && v !== 0 && v !== -9999 && v !== 9999;
        },

        // ── RESPONSIVE RESOLVE (Part B — file 04) ─────────────
        resolveResponsive(container, path, breakpoint) {
            const parts = path.split('.');
            const fieldName = parts[parts.length - 1];
            let parent = container;
            for (let i = 0; i < parts.length - 1; i++) { parent = parent ? parent[parts[i]] : undefined; }
            // Defensive: _normalizeContainerDefaults() backfills the known
            // top-level sections (advanced/style/layout) on init, but this
            // helper is also called for arbitrary dot-paths from many call
            // sites — a missing intermediate object here shouldn't throw,
            // it should just resolve to "no responsive override", same as
            // an empty/never-set field.
            if (!parent) return undefined;
            if (breakpoint === 'desktop') return parent[fieldName];
            const bpVal = parent[fieldName + '_' + breakpoint];
            return (bpVal !== null && bpVal !== undefined) ? bpVal : parent[fieldName];
        },

        // ── SPACING LINKED HELPER (Part A — file 04) ──────────
        updateSpacingField(container, path, side, value) {
            const cur = this.getResponsiveField(container, path);
            const upd = cur.linked
                ? { ...cur, top: value, right: value, bottom: value, left: value }
                : { ...cur, [side]: value };
            this.setResponsiveField(container, path, upd);
        },

        // Phase 4.2 link/unlink toggle icon + tooltip text, shared by every
        // 4-side dimensions control (padding, margin, border-width,
        // border-radius).
        linkTooltip(isLinked) {
            return isLinked ? 'اتصال مقادیر' : 'جدا کردن مقادیر';
        },

        // Phase 4.1: the numbers padding/margin used to be hardcoded WITH
        // (40/20 padding, 0 margin) now live here only, surfaced purely as
        // input placeholders — never written into a container's actual
        // data until the user types something themselves.
        DIMENSION_PLACEHOLDERS: {
            padding: { top: 40, right: 20, bottom: 40, left: 20 },
            margin: { top: 0, right: 0, bottom: 0, left: 0 },
        },
        dimPlaceholder(group, side) {
            const g = this.DIMENSION_PLACEHOLDERS[group];
            return (g && g[side] != null) ? g[side] : 0;
        },
        // ویجت فاصله‌گذار — چون پیش‌نمایش کانواس (container-node.blade.php)
        // برای *هر* ویجت روی صفحه رندر می‌شه (نه فقط ویجت انتخاب‌شده)،
        // نمی‌تونه مطمئن باشه backfillWidgetFields() از قبل روی این ویجت
        // اجرا شده (اون فقط موقع انتخاب صدا زده می‌شه) — پس این تابع هم
        // شکل جدید ({value,unit}) هم دیتای خیلی قدیمی (عدد خام) رو امن
        // می‌خونه، عیناً همون قرارداد $sizeWithUnit سمت PHP.
        spacerHeightCss(widget) {
            const h = widget && widget.content && widget.content.height;
            if (h && typeof h === 'object') {
                return (h.value !== '' && h.value != null ? h.value : 40) + (h.unit || 'px');
            }
            return (typeof h === 'number' ? h : 40) + 'px';
        },
        // نمایش-محور (نه رفتار-محور): مقدار واقعیِ ذخیره‌شده رو نشون می‌ده، فقط
        // صفر رو خالی نمایش می‌ده (چون بصری معادل «تنظیم‌نشده»ست). این تابع فقط
        // روی binding مقدار نمایشیِ input اثر می‌ذاره، نه روی داده‌ی ذخیره‌شده یا
        // خروجی رندر (که همیشه مستقیماً از getResponsiveField می‌خونه).
        //
        // ⚠️ نسخه‌ی قبلی این تابع علاوه بر صفر، هر مقداری که *عددش* با پیش‌فرض
        // تاریخیِ همون سمت (padding: 40 بالا/پایین، 20 راست/چپ) یکی می‌شد رو هم
        // خالی نشون می‌داد — تا کانتینرهای خیلی قدیمی که این فیلد رو اصلاً نداشتن
        // یک عدد گمراه‌کننده نشون ندن. ولی این تابع نمی‌تونه «هیچ‌وقت ست نشده،
        // پس پیش‌فرض داره» رو از «کاربر خودش دقیقاً همین عدد رو تایپ کرده» تشخیص
        // بده — یعنی تایپ کردن دقیقاً 20 توی پدینگ راست/چپ (یک عدد کاملاً معقول و
        // رایج) باعث می‌شد باکس همون لحظه خالی بشه، با اینکه دیتای واقعی درست 20
        // بود. کاربر با دیدن باکس خالی فکر می‌کرد مقدارش پاک شده و دوباره تایپ
        // می‌کرد — که چون باکس واقعاً خالی نشون داده می‌شد (نه صفر)، تایپ بعدی به
        // مقدار واقعی append نمی‌شد، مستقیم جایگزینش می‌شد (مثلاً تایپ «1» روی یک
        // باکس که واقعا 20 بود ولی خالی نشون داده می‌شد → مقدار واقعی می‌شد 1) —
        // دقیقاً همون «فقط تا 19 می‌تونم برم، بعدش می‌پره رو 1 و صفر می‌شه» که
        // کاربر گزارش داد. حذف شد؛ فقط صفر خالی نشون داده می‌شه، هر عدد واقعی
        // دیگه‌ای (حتی اگه تصادفاً با پیش‌فرض تاریخی یکی باشه) عیناً نمایش داده می‌شه.
        dimDisplayValue(selected, group, side) {
            const path = (selected.type === 'widget' ? 'style.' : 'advanced.') + group;
            const v = this.getResponsiveField(selected, path)[side];
            if (v === '' || v == null) return '';
            if (Number(v) === 0) return '';
            return v;
        },

        // dimDisplayValue() بالا مسیر رو خودش می‌سازه (style./advanced. +
        // group) — برای فیلدهای سفارشیِ ویجت که مسیرشون یک نام ساده نیست
        // (مثلاً content.buttonPadding)، این نسخه‌ی عمومی مستقیم یک dot-path
        // کامل می‌گیره؛ همون منطق نمایشی (صفر/خالی → باکس خالی).
        dimDisplayValueAt(selected, path, side) {
            const v = this.getResponsiveField(selected, path)[side];
            if (v === '' || v == null) return '';
            if (Number(v) === 0) return '';
            return v;
        },

        // ── CONDITIONAL DISPLAY HELPERS (Part A — file 04) ────
        conditionalRulesText(container) {
            try { return JSON.stringify(container.advanced.conditionalDisplay.rules, null, 2); }
            catch (e) { return '[]'; }
        },

        setConditionalRulesText(container, value) {
            try {
                container.advanced.conditionalDisplay.rules = JSON.parse(value);
                this.conditionalRulesError = '';
            } catch (e) {
                this.conditionalRulesError = 'خطا در تجزیه JSON: ' + e.message;
            }
        },

        // ── RECURSIVE CANVAS RENDERER (Part D — file 01) ──────
        renderWidgetHTML(widget) {
            const c = widget.content || {};
            if (widget.widget === 'heading') {
                // fontSize/lineHeight/letterSpacing/wordSpacing are {value,unit}
                // objects; readSizeField() also accepts a lone number for
                // fontSize (legacy pre-{value,unit} data) so old saved pages
                // keep rendering unchanged.
                const readSizeField = (path, fallbackUnit) => {
                    const raw = this.getResponsiveField(widget, path);
                    if (raw && typeof raw === 'object') {
                        return (raw.value === '' || raw.value == null) ? null : `${raw.value}${raw.unit || fallbackUnit}`;
                    }
                    return (typeof raw === 'number') ? `${raw}${fallbackUnit}` : null;
                };
                const fontSizeCss    = readSizeField('content.fontSize', 'px') || '32px';
                const lineHeightCss  = readSizeField('content.lineHeight', 'px');
                const letterSpacingCss = readSizeField('content.letterSpacing', 'px');
                const wordSpacingCss   = readSizeField('content.wordSpacing', 'px');
                const fontWeight     = c.fontWeight || 700;
                const textTransform  = c.textTransform;
                const fontStyle      = c.fontStyle;
                const textDecoration = c.textDecoration;
                const blendMode      = this.getResponsiveField(widget, 'content.blendMode');
                // رنگ متن — عادی/هاور (Style tab, تب‌های عادی/هاور، عیناً
                // الگوی دکمه — 2026-08-25). هاور فقط وقتی موس واقعاً روی
                // همین ویجت باشه (hoverPreviewId) و colorHover ست شده باشه
                // اثر داره — همون «بدون رنگ هاور پیش‌فرض» که برای دکمه هم
                // رعایت شده.
                const headingHoverPreview = this.hoverPreviewId === widget.id;
                const color = (headingHoverPreview && c.colorHover) ? c.colorHover : this.getResponsiveField(widget, 'content.color');
                const colorDur = c.colorHoverTransitionDuration ?? 300;
                const ts = c.textShadow;
                // تراز عنوان («تراز دکمه») حالا ریسپانسیوـه و پیش‌فرضش خالیه؛
                // وقتی خالیه هیچ text-align صریحی ست نمی‌شه، فقط با flow
                // طبیعی RTL راست‌چین می‌مونه.
                const headingAlign = this.getResponsiveField(widget, 'content.align') || '';
                let style = `font-size:${fontSizeCss};font-weight:${fontWeight};padding:8px`;
                if (headingAlign) style += `;text-align:${headingAlign}`;
                if (color) style += `;color:${color};transition:color ${colorDur}ms ease`;
                if (c.fontFamily) style += `;font-family:'${c.fontFamily}',Vazirmatn,sans-serif`;
                if (textTransform) style += `;text-transform:${textTransform}`;
                if (fontStyle) style += `;font-style:${fontStyle}`;
                if (textDecoration) style += `;text-decoration:${textDecoration}`;
                if (lineHeightCss) style += `;line-height:${lineHeightCss}`;
                if (letterSpacingCss) style += `;letter-spacing:${letterSpacingCss}`;
                if (wordSpacingCss) style += `;word-spacing:${wordSpacingCss}`;
                if (blendMode) style += `;mix-blend-mode:${blendMode}`;
                if (ts && ts.enabled) style += `;text-shadow:${ts.offsetX||0}px ${ts.offsetY||0}px ${ts.blur||0}px ${ts.color||'rgba(0,0,0,0.3)'}`;
                const headingTextOut = c.dynamicSource ? this.dynamicTagPlaceholder(c.dynamicSource) : (c.text || 'عنوان');
                return `<div style="${style}">${headingTextOut}</div>`;
            }
            if (widget.widget === 'text') {
                return `<div style="font-size:${c.fontSize||16}px;line-height:${c.lineHeight||1.8};color:${c.color||'#374151'};text-align:${c.align||'right'};padding:8px;white-space:pre-wrap">${c.text || 'متن'}</div>`;
            }
            if (widget.widget === 'html') {
                return `<div style="padding:8px">${c.html || ''}</div>`;
            }
            if (widget.widget === 'richtext') {
                const preview = c.html || '';
                if (preview) {
                    return `<div style="padding:8px;direction:rtl;font-family:Vazirmatn,sans-serif;font-size:14px;line-height:1.8">${preview}</div>`;
                }
                return `<div style="padding:12px;text-align:center;background:#f8fafc;border:2px dashed #e2e8f0;border-radius:6px"><i class="fa-solid fa-pen-to-square" style="font-size:20px;color:#94a3b8;display:block;margin-bottom:6px"></i><span style="font-size:12px;color:#94a3b8">ویرایشگر متن پیشرفته</span></div>`;
            }
            if (widget.widget === 'button') {
                // «تراز دکمه» ریسپانسیوـه؛ مقدار breakpoint فعلی رو می‌خونیم
                // (همون الگوی resolveResponsive که richtext هم استفاده
                // می‌کنه) نه فقط c.align خام. حالت «کشیده» به‌جای
                // text-align روی wrapper، خودِ باکس دکمه رو تمام‌عرض می‌کنه
                // — یک span با display:inline-block اصلاً از text-align
                // اثر نمی‌گیره.
                // align پیش‌فرض '' هست (نه 'center') — یعنی هیچ text-align
                // صریحی ست نمی‌شه، فقط با flow طبیعی RTL همون «بالا/راست»
                // پیش‌فرضی که کاربر خواست به دست میاد؛ wrapper هم توی
                // حالت کشیده صریح width:100% می‌گیره (چون این wrapper یک
                // div معمولی داخل .pb-widget-preview هست که خودش دیگه
                // flex/center نداره، پس به‌طور طبیعی هم ۱۰۰٪ عرضه — این
                // width اضافه فقط برای اطمینانه، نه یک ضرورت مثل قبل).
                const btnAlign = this.resolveResponsive(widget, 'content.align', this.activeBreakpoint) || '';
                const btnStretch = btnAlign === 'justify';
                const btnWrapStyle = btnStretch ? 'width:100%;box-sizing:border-box;' : (btnAlign ? `text-align:${btnAlign};` : '');
                const btnBoxStyle = btnStretch ? 'display:block;width:100%;box-sizing:border-box;text-align:center;' : 'display:inline-block;';
                // Typography + Text Shadow (Style tab, copied from richtext's
                // — see backfillWidgetFields()'s button branch for why
                // fontSize itself is excluded here: it stays the button's
                // pre-existing plain non-responsive field below).
                const readBtnSize = (path) => {
                    const raw = this.getResponsiveField(widget, path);
                    return (raw && typeof raw === 'object' && raw.value !== '' && raw.value != null) ? `${raw.value}${raw.unit || 'px'}` : null;
                };
                const btnLineHeightCss = readBtnSize('content.lineHeight');
                const btnLetterSpacingCss = readBtnSize('content.letterSpacing');
                const btnWordSpacingCss = readBtnSize('content.wordSpacing');
                const bts = c.textShadow;
                // Background — color or gradient (Style tab, "عادی/هاور" tabs
                // copied a second time for colors — 2026-08-23). Gradient
                // shape/formula matches the container's own background
                // gradient exactly (type/angle/stops), not a new one.
                const btnGradientCss = (g) => {
                    const stops = (g.stops || []).map(st => `${st.color} ${st.position}%`).join(', ');
                    return g.type === 'radial' ? `radial-gradient(circle, ${stops})` : `linear-gradient(${g.angle || 135}deg, ${stops})`;
                };
                // Live hover preview in the canvas — this.hoverPreviewId
                // (a root-level Alpine property, deliberately NOT inside
                // this.config/widget) is set by @mouseenter/@mouseleave on
                // .pb-widget-preview (container-node.blade.php). Kept
                // outside the config tree on purpose: config is what
                // $watch('config',...) treats as dirty-and-autosaved (see
                // the "ادامه ۶۷" sendBeacon fix) — a property living ON the
                // widget itself would mean every mouse hover marks the page
                // dirty and risks a transient "_hoverPreview:true" actually
                // getting persisted to the database. Explicit user request
                // (2026-08-23): hovering the button inside the editor
                // itself should show the real hover state live, not just
                // on the published site. Falls back to the normal-state
                // value whenever the hover field is unset (same "no
                // default hover" rule as pbBuildCustomCss()'s published-
                // site CSS).
                const hoverPreview = this.hoverPreviewId === widget.id;
                const btnBgType = hoverPreview ? (c.bgTypeHover || 'color') : (c.bgType || 'color');
                const btnBg = btnBgType === 'gradient'
                    ? btnGradientCss((hoverPreview ? c.bgGradientHover : c.bgGradient) || {})
                    : ((hoverPreview ? c.bgColorHover : c.bgColor) || (hoverPreview ? (c.bgColor || '#1967d2') : '#1967d2'));
                const btnTextColor = (hoverPreview ? c.textColorHover : c.textColor) || (hoverPreview ? (c.textColor || '#fff') : '#fff');
                const btnColorDur = c.colorHoverTransitionDuration ?? 100;
                let btnBoxStyleFull = `${btnBoxStyle}background:${btnBg};color:${btnTextColor};padding:${c.paddingY||10}px ${c.paddingX||24}px;border-radius:${c.borderRadius||5}px;font-size:${c.fontSize||14}px;font-weight:${c.fontWeight||600};transition:background-color ${btnColorDur}ms ease, background ${btnColorDur}ms ease, color ${btnColorDur}ms ease`;
                if (c.fontFamily) btnBoxStyleFull += `;font-family:'${c.fontFamily}',Vazirmatn,sans-serif`;
                if (c.textTransform) btnBoxStyleFull += `;text-transform:${c.textTransform}`;
                if (c.fontStyle) btnBoxStyleFull += `;font-style:${c.fontStyle}`;
                if (c.textDecoration) btnBoxStyleFull += `;text-decoration:${c.textDecoration}`;
                if (btnLineHeightCss) btnBoxStyleFull += `;line-height:${btnLineHeightCss}`;
                if (btnLetterSpacingCss) btnBoxStyleFull += `;letter-spacing:${btnLetterSpacingCss}`;
                if (btnWordSpacingCss) btnBoxStyleFull += `;word-spacing:${btnWordSpacingCss}`;
                if (bts && bts.enabled) btnBoxStyleFull += `;text-shadow:${bts.offsetX||0}px ${bts.offsetY||0}px ${bts.blur||0}px ${bts.color||'rgba(0,0,0,0.3)'}`;
                // Border + Box Shadow (Style tab, copied from heading's
                // Advanced-tab "حاشیه" section) — applied to this <span>
                // (the actual button box), not the outer .pb-widget-preview
                // wrapper (see generateWidgetStyle()'s early-return for
                // button — that wrapper is always the row's full width, so
                // a border on it would draw an empty rectangle instead of
                // hugging the visible button). Also live hover-preview-aware
                // now, same as background/text color above.
                const bb = (widget.style && (hoverPreview ? widget.style.borderHover : widget.style.border)) || {};
                if ((bb.type || 'none') !== 'none') {
                    const bbw = bb.width || {};
                    const bbDur = hoverPreview ? (bb.transitionDuration ?? 100) : 0;
                    btnBoxStyleFull += `;border-style:${bb.type};border-color:${bb.color||'#e5e7eb'};transition:border ${bbDur}ms ease`;
                    btnBoxStyleFull += `;border-top-width:${bbw.top||0}px;border-right-width:${bbw.right||0}px;border-bottom-width:${bbw.bottom||0}px;border-left-width:${bbw.left||0}px`;
                }
                const bsh = (widget.style && (hoverPreview ? widget.style.shadowHover : widget.style.shadow)) || {};
                if (bsh.enabled) {
                    const bInset = bsh.inset ? 'inset ' : '';
                    btnBoxStyleFull += `;box-shadow:${bInset}${bsh.x||0}px ${bsh.y||4}px ${bsh.blur||16}px ${bsh.spread||0}px ${bsh.color||'rgba(0,0,0,0.1)'}`;
                }
                // No wrapper padding — a hardcoded 8px used to sit here,
                // separate from anything user-configurable, leaving a gap
                // between the button and its own widget selection outline
                // (same "double padding" bug class already fixed for
                // heading/richtext/html/video; button was the one left
                // over). Removed so the button touches its own dotted
                // outline directly, per explicit user request (2026-08-23).
                const btnTextOut = c.dynamicSource ? this.dynamicTagPlaceholder(c.dynamicSource) : (c.text || 'دکمه');
                return `<div style="${btnWrapStyle}"><span style="${btnBoxStyleFull}">${btnTextOut}</span></div>`;
            }
            if (widget.widget === 'icon') {
                // بازسازی کامل Elementor-parity (۲۰۲۶-۰۸-۲۶) — سه حالت نمایش
                // (پیش‌فرض/انباشته/قاب‌دار)، شکل، رنگ اصلی/ثانویه با پشتیبانی
                // هاور زنده (hoverPreviewId، همون الگوی «no default hover» +
                // رفع باگ اخیر پس‌زمینه)، اندازه/چرخش ریسپانسیو، پدینگ/حاشیه/
                // انحنا (فقط غیر-پیش‌فرض)، ۲۶ انیمیشن هاور واقعی (CSS :hover
                // خالص، نه JS — برای همین pointer-events:auto مستقیم روی خودِ
                // باکس آیکون لازمه، دقیقاً همون استثنایی که برای ویدیو هم زده
                // شده بود، وگرنه pointer-events:none والد (.pb-widget-preview)
                // جلوی :hover واقعی رو می‌گیره).
                const iconHoverPreview = this.hoverPreviewId === widget.id;
                const iconView = c.view || 'default';
                const iconShape = c.shape || 'circle';
                const readIconField = (path, fallbackUnit) => {
                    const raw = this.getResponsiveField(widget, path);
                    if (raw && typeof raw === 'object') return (raw.value === '' || raw.value == null) ? null : `${raw.value}${raw.unit || fallbackUnit}`;
                    return null;
                };
                const iconSizeCss = readIconField('content.size', 'px') || '48px';
                const iconRotateCss = readIconField('content.rotate', 'deg');
                const iconAlign = this.getResponsiveField(widget, 'content.align') || '';
                const iconPrimary = (iconHoverPreview && c.primaryColorHover) ? c.primaryColorHover : (c.primaryColor || '#1967d2');
                const iconSecondary = (iconHoverPreview && c.secondaryColorHover) ? c.secondaryColorHover : c.secondaryColor;
                const ibr = c.borderRadius || {};
                const iconHasCustomRadius = [ibr.tl, ibr.tr, ibr.br, ibr.bl].some(v => v !== '' && v != null);
                let iconRadiusCss;
                if (iconHasCustomRadius) {
                    const ru = ibr.unit || 'px';
                    iconRadiusCss = `${ibr.tl || 0}${ru} ${ibr.tr || 0}${ru} ${ibr.br || 0}${ru} ${ibr.bl || 0}${ru}`;
                } else {
                    iconRadiusCss = iconShape === 'square' ? '0' : (iconShape === 'circle' ? '50%' : '8px');
                }
                let iconBoxStyle = `display:inline-flex;align-items:center;justify-content:center;pointer-events:auto;transition:transform .3s,background-color .3s,border-color .3s`;
                if (iconView === 'framed') {
                    const ibw = c.borderWidth || {};
                    iconBoxStyle += `;border-style:solid;border-color:${iconPrimary};border-width:${ibw.top ?? 3}px ${ibw.right ?? 3}px ${ibw.bottom ?? 3}px ${ibw.left ?? 3}px;border-radius:${iconRadiusCss}`;
                    if (iconSecondary) iconBoxStyle += `;background-color:${iconSecondary}`;
                } else if (iconView === 'stacked') {
                    iconBoxStyle += `;background-color:${iconPrimary};border-radius:${iconRadiusCss}`;
                }
                if (iconView !== 'default') {
                    // 🐛 رفع باگ واقعی (۲۰۲۶-۰۸-۲۶، گزارش کاربر: «دایره‌اش
                    // بیضی شده») — باکس هیچ عرض/ارتفاع صریحی نداشت، فقط از
                    // محتوا (گلیف آیکون + پدینگ) شکل می‌گرفت؛ چون خیلی از
                    // گلیف‌های آیکون‌فونت ذاتاً عرض/ارتفاع نامساوی دارن
                    // (advance width متفاوت از line-height)، باکسِ حاصل هم
                    // نامربع می‌شد و border-radius:50% یک بیضی می‌ساخت، نه
                    // دایره. رفع: عرض و ارتفاع صریح و برابر (اندازه + ۲×پدینگ)
                    // با box-sizing:border-box (تا حاشیه داخل همون اندازه
                    // جا بشه، نه اضافه بشه) — دقیقاً مطابق سورس واقعی
                    // المنتور که اندازه‌ی باکس آیکون از کنترل size/padding
                    // میاد، نه از ابعاد طبیعی گلیف.
                    const ipd = c.padding || {};
                    const iconPadCss = (ipd.value !== '' && ipd.value != null) ? `${ipd.value}${ipd.unit || 'px'}` : '0px';
                    iconBoxStyle += `;padding:${iconPadCss};box-sizing:border-box;width:calc(${iconSizeCss} + 2 * ${iconPadCss});height:calc(${iconSizeCss} + 2 * ${iconPadCss})`;
                }
                if (iconRotateCss) iconBoxStyle += `;transform:rotate(${iconRotateCss})`;
                if (c.link) iconBoxStyle += `;cursor:pointer`;
                const iconGlyphColor = iconView === 'stacked' ? (iconSecondary || '#ffffff') : iconPrimary;
                const iconGlyphStyle = `font-size:${iconSizeCss};color:${iconGlyphColor};line-height:1;display:block`;
                const iconHoverAnimClass = c.hoverAnimation ? ` pb-hover-anim-${c.hoverAnimation}` : '';
                const iconWrapStyle = iconAlign ? `text-align:${iconAlign}` : '';
                // کانواس همیشه <span> است، هیچ‌وقت <a> — دقیقاً همون قرارداد
                // دکمه (پیش‌نمایش کانواس غیرقابل‌کلیک‌کردنه، id/rel/لینک فقط
                // روی سایت منتشرشده معنا دارن).
                return `<div style="${iconWrapStyle}"><span class="pb-icon-box${iconHoverAnimClass}" style="${iconBoxStyle}"><i class="${c.icon || 'fa-solid fa-star'}" style="${iconGlyphStyle}"></i></span></div>`;
            }
            if (widget.widget === 'alert') {
                const alertColors = {info:{bg:'#eff6ff',border:'#3b82f6',text:'#1d4ed8',icon:'fa-solid fa-circle-info'}, success:{bg:'#f0fdf4',border:'#22c55e',text:'#15803d',icon:'fa-solid fa-circle-check'}, warning:{bg:'#fffbeb',border:'#f59e0b',text:'#b45309',icon:'fa-solid fa-triangle-exclamation'}, danger:{bg:'#fef2f2',border:'#ef4444',text:'#b91c1c',icon:'fa-solid fa-circle-xmark'}};
                const t = alertColors[c.type||'info'];
                return `<div style="background:${t.bg};border-right:4px solid ${t.border};border-radius:6px;padding:12px 16px;display:flex;gap:10px;align-items:flex-start"><i class="${t.icon}" style="color:${t.border};font-size:16px;margin-top:2px"></i><div><div style="font-weight:700;color:${t.text};font-size:14px">${c.title||'توجه'}</div><div style="color:${t.text};font-size:13px;margin-top:4px;opacity:.85">${c.text||''}</div></div></div>`;
            }
            if (widget.widget === 'star-rating') {
                const stars = Array.from({length:c.maxStars||5},(_,i)=>`<i class="${i < (c.rating||4) ? 'fa-solid' : 'fa-regular'} fa-star" style="color:${i < (c.rating||4) ? (c.color||'#f59e0b') : '#d1d5db'};font-size:${c.size||24}px"></i>`).join('');
                return `<div style="text-align:${c.align||'right'};padding:8px;display:flex;align-items:center;gap:8px;justify-content:${c.align==='left'?'flex-start':c.align==='right'?'flex-end':'center'}">${c.labelPos==='left'&&c.label?`<span style="font-size:13px">${c.label}</span>`:''}${stars}${c.labelPos!=='left'&&c.label?`<span style="font-size:13px">${c.label}</span>`:''}</div>`;
            }
            if (widget.widget === 'counter') {
                return `<div style="text-align:${c.align||'center'};padding:12px"><div style="font-size:${c.fontSize||48}px;font-weight:700;color:${c.color||'#1967d2'}">${c.prefix||''}${c.number||0}${c.suffix||''}</div>${c.title?`<div style="font-size:${c.titleFontSize||16}px;color:${c.titleColor||'#374151'};margin-top:6px">${c.title}</div>`:''}</div>`;
            }
            if (widget.widget === 'audio') {
                return `<div style="padding:8px;background:#f8fafc;border-radius:8px;border:1px dashed #e2e8f0;display:flex;align-items:center;gap:10px"><i class="fa-solid fa-music" style="font-size:24px;color:#1967d2"></i><span style="font-size:12px;color:#6b7280">${c.src ? 'فایل صوتی' : 'آدرس صدا وارد نشده'}</span></div>`;
            }
            if (widget.widget === 'menu-anchor') {
                return `<div style="padding:4px 8px;background:#fef3c7;border-radius:4px;border:1px dashed #f59e0b;font-size:11px;color:#92400e;display:inline-flex;align-items:center;gap:6px"><i class="fa-solid fa-anchor"></i> لنگر: ${c.anchorId||'(تنظیم نشده)'}</div>`;
            }
            if (widget.widget === 'image-box') {
                return `<div style="text-align:${c.align||'center'};padding:8px">${c.src?`<img src="${c.src}" style="max-width:${c.imgWidth||'100%'};border-radius:6px;margin-bottom:10px">`:'<div style="background:#f1f5f9;border:2px dashed #e2e8f0;border-radius:8px;height:80px;display:flex;align-items:center;justify-content:center;margin-bottom:10px"><i class="fa-regular fa-image" style="font-size:24px;color:#94a3b8"></i></div>'}<div style="font-size:${c.titleSize||20}px;font-weight:700;color:${c.titleColor||'#1e293b'}">${c.title||'عنوان'}</div><div style="font-size:${c.textSize||14}px;color:${c.textColor||'#6b7280'};margin-top:6px">${c.text||''}</div></div>`;
            }
            if (widget.widget === 'icon-box') {
                return `<div style="text-align:${c.align||'center'};padding:12px"><div style="margin-bottom:12px"><i class="${c.icon||'fa-solid fa-rocket'}" style="font-size:${c.iconSize||40}px;color:${c.iconColor||'#1967d2'}${c.iconBg?`;background:${c.iconBg};padding:12px;border-radius:${c.iconBgRadius||50}%`:''};"></i></div><div style="font-size:${c.titleSize||20}px;font-weight:700;color:${c.titleColor||'#1e293b'}">${c.title||'عنوان'}</div><div style="font-size:${c.textSize||14}px;color:${c.textColor||'#6b7280'};margin-top:6px">${c.text||''}</div></div>`;
            }
            if (widget.widget === 'icon-list') {
                const items = (c.items||[]).map(it=>`<div style="display:flex;align-items:center;gap:8px;padding:${c.spacing||10}px 0${c.divider?`;border-bottom:1px solid ${c.dividerColor||'#e5e7eb'}`:''}"><i class="${it.icon||'fa-solid fa-check'}" style="color:${it.color||'#1967d2'};font-size:${c.iconSize||16}px;min-width:${c.iconSize||16}px"></i><span style="font-size:${c.textSize||14}px;color:${c.textColor||'#374151'}">${it.text||''}</span></div>`).join('');
                return `<div style="padding:8px">${items}</div>`;
            }
            if (widget.widget === 'progress-bar') {
                const bars = (c.items||[]).map(it=>`<div style="margin-bottom:12px"><div style="display:flex;justify-content:space-between;margin-bottom:5px"><span style="font-size:${c.labelSize||13}px;color:${c.labelColor||'#374151'};font-weight:600">${it.label||''}</span>${c.showPercent?`<span style="font-size:${c.labelSize||13}px;color:${it.color||'#1967d2'};font-weight:600">${it.value||0}%</span>`:''}</div><div style="background:${c.bgColor||'#e5e7eb'};border-radius:${c.borderRadius||6}px;height:${c.height||12}px;overflow:hidden"><div style="width:${it.value||0}%;height:100%;background:${it.color||'#1967d2'};border-radius:${c.borderRadius||6}px"></div></div></div>`).join('');
                return `<div style="padding:8px">${bars}</div>`;
            }
            if (widget.widget === 'testimonial') {
                const stars = c.showRating ? Array.from({length:5},(_,i)=>`<i class="${i<(c.rating||5)?'fa-solid':'fa-regular'} fa-star" style="color:${i<(c.rating||5)?'#f59e0b':'#d1d5db'};font-size:14px"></i>`).join('') : '';
                return `<div style="background:${c.bgColor||'#f8fafc'};border:1px solid ${c.borderColor||'#e2e8f0'};border-radius:10px;padding:20px;text-align:${c.align||'center'}"><div style="font-size:32px;color:#94a3b8;margin-bottom:8px">"</div><p style="color:${c.textColor||'#374151'};font-size:15px;line-height:1.7;margin:0 0 12px">${c.text||''}</p>${stars?`<div style="margin-bottom:10px">${stars}</div>`:''}<div style="font-weight:700;color:${c.nameColor||'#1e293b'};font-size:14px">${c.name||''}</div><div style="color:${c.roleColor||'#6b7280'};font-size:12px;margin-top:3px">${c.role||''}</div></div>`;
            }
            if (widget.widget === 'social-icons') {
                const iconMap = {instagram:'fa-brands fa-instagram',telegram:'fa-brands fa-telegram',whatsapp:'fa-brands fa-whatsapp',twitter:'fa-brands fa-x-twitter',facebook:'fa-brands fa-facebook-f',linkedin:'fa-brands fa-linkedin-in',youtube:'fa-brands fa-youtube',github:'fa-brands fa-github'};
                const icons = (c.items||[]).map(it=>`<a href="${it.url||'#'}" style="display:inline-flex;align-items:center;justify-content:center;width:${c.size||36}px;height:${c.size||36}px;background:${c.style==='filled'?(it.color||'#1967d2'):'transparent'};border:${c.style==='outline'?`2px solid ${it.color||'#1967d2'}`:'none'};border-radius:${c.borderRadius||8}px;color:${c.style==='filled'?'#fff':(it.color||'#1967d2')};text-decoration:none;transition:opacity .2s" title="${it.platform||''}"><i class="${iconMap[it.platform||'instagram']||'fa-brands fa-instagram'}" style="font-size:${Math.round((c.size||36)*.45)}px"></i></a>`).join('');
                return `<div style="text-align:${c.align||'center'};padding:8px;display:flex;gap:${c.spacing||8}px;flex-wrap:wrap;justify-content:${c.align==='left'?'flex-start':c.align==='right'?'flex-end':'center'}">${icons}</div>`;
            }
            if (widget.widget === 'google-map') {
                // ادامه ۱۴۱ — بدون API key: iframe رایگان maps.google.com/maps
                // با q=آدرس + z=زوم + output=embed، عیناً همون تکنیکی که
                // pbRenderWidget() (سایت منتشرشده) از قبل به‌عنوان fallback
                // داشت — الان کانواس هم دقیقاً همین رو زنده نشون می‌ده.
                const h = this.getResponsiveField(widget, 'content.height');
                const heightCss = (h && h.value !== '' && h.value != null ? h.value : 400) + (h && h.unit ? h.unit : 'px');
                if (!c.address) {
                    return `<div style="background:#f8fafc;border:2px dashed #e2e8f0;border-radius:8px;height:${heightCss};display:flex;align-items:center;justify-content:center;color:#94a3b8"><div style="text-align:center"><i class="ti ti-map-pin" style="font-size:32px;display:block;margin-bottom:8px"></i><div style="font-size:12px">مکان را وارد کنید</div></div></div>`;
                }
                const zoom = c.zoom || 14;
                const src = `https://maps.google.com/maps?q=${encodeURIComponent(c.address)}&z=${zoom}&output=embed`;
                return `<div style="overflow:hidden;border-radius:8px;height:${heightCss}"><iframe src="${src}" width="100%" height="100%" style="border:0" loading="lazy"></iframe></div>`;
            }
            if (widget.widget === 'gallery') {
                // ادامه ۱۴۴ — پیش‌نمایش کانواس: فقط تب تصویری/محتوا (Style
                // هنوز ساخته نشده). حالت «چندگانه» نوار فیلتر رو فقط بصری
                // نشون می‌ده (کلیک واقعی فیلتر فقط روی سایت منتشرشده فعاله،
                // چون ویرایش واقعی از پنل انجام می‌شه، نه از خودِ کانواس).
                const ratioMap = {'1:1':'1/1','4:3':'4/3','3:2':'3/2','16:9':'16/9','9:16':'9/16','3:4':'3/4','2:3':'2/3'};
                // همان قاعده‌ی رندرر PHP (case 'gallery'): «ارتفاع ثابت» یا نسبت تصویر + انحنا
                const cellSize = c.imageRatio === 'fixed'
                    ? `height:${Math.max(20, parseInt(c.imageHeight ?? 200, 10) || 200)}px`
                    : `aspect-ratio:${ratioMap[c.imageRatio] || '1/1'}`;
                const radius = Math.max(0, parseInt(c.borderRadius ?? 6, 10) || 0);
                const cols = c.columns || 4;
                const gap = c.gap ?? 10;
                const allImages = c.galleryType === 'multiple'
                    ? (c.groups || []).flatMap(g => g.images || [])
                    : (c.images || []);
                if (!allImages.length) {
                    return `<div style="background:#f8fafc;border:2px dashed #e2e8f0;border-radius:8px;padding:32px;text-align:center;color:#94a3b8"><i class="ti ti-library-photo" style="font-size:32px;display:block;margin-bottom:8px"></i><div style="font-size:12px">گالری خالی است</div></div>`;
                }
                const tabsHtml = (c.galleryType === 'multiple' && c.groups.length > 1)
                    ? `<div style="display:flex;gap:8px;margin-bottom:${gap}px;flex-wrap:wrap">` +
                      `<span style="padding:4px 12px;border-radius:16px;background:#1967d2;color:#fff;font-size:12px">همه</span>` +
                      c.groups.map(g => `<span style="padding:4px 12px;border-radius:16px;background:#f1f5f9;color:#374151;font-size:12px">${g.title || ''}</span>`).join('') +
                      `</div>`
                    : '';
                const captionOf = (img) => {
                    if (c.captionSource !== 'attachment' || !img.src) return '';
                    const name = img.src.split('/').pop().split('?')[0];
                    return `<div style="font-size:12px;color:#6b7280;margin-top:4px">${name}</div>`;
                };
                const cells = allImages.map(img =>
                    `<div><div style="${cellSize};overflow:hidden;border-radius:${radius}px;background:#e5e7eb">` +
                    `<img src="${img.src||''}" alt="${img.alt||''}" style="width:100%;height:100%;object-fit:cover;display:block">` +
                    `</div>${captionOf(img)}</div>`
                ).join('');
                return `<div>${tabsHtml}<div style="display:grid;grid-template-columns:repeat(${cols},1fr);gap:${gap}px">${cells}</div></div>`;
            }
            // تب‌بندی/آکاردئون/کاروسل (تودرتو، ۲۰۲۶-۱۲-۰۸): کانواس قدیمی آن‌ها را در container-node.blade.php با
            // پنل‌های واقعی (pbMountNode) می‌کشد، نه با HTML اینجا.
            if (widget.widget === 'countdown') {
                return `<div style="display:flex;gap:${c.gap||12}px;justify-content:center;padding:8px;flex-wrap:wrap">${['روز','ساعت','دقیقه','ثانیه'].map((lbl,i)=>`<div style="background:${c.bgColor||'#1967d2'};color:${c.textColor||'#fff'};border-radius:${c.borderRadius||12}px;padding:12px 16px;text-align:center;min-width:70px"><div style="font-size:${c.digitSize||42}px;font-weight:700;line-height:1">00</div><div style="font-size:${c.labelSize||12}px;color:${c.labelColor||'rgba(255,255,255,0.8)'};margin-top:4px">${lbl}</div></div>`).join('')}</div>`;
            }

            // ── المان‌های محصولات ─────────────────────────────────────────
            // «دسته‌های محصولات» دیگه اینجا رندر نمی‌شه — طبق قانون
            // canvas-live-parity، مثل محصولات/محصولات‌حرفه‌ای، از
            // productCategoriesPreviewHtml (پیش‌نمایش واقعی سرور) توی
            // container-node.blade.php استفاده می‌شه.
            if (widget.widget === 'add-to-cart') {
                // ⚠️ ساده‌سازیِ آگاهانه: بر خلاف محصولات/دسته‌بندی‌ها،
                // اینجا کوئری واقعی محصول انجام نمی‌شه — چون این ویجت یک
                // اکشن واقعیِ تغییردهنده‌ی سبد خریده (نه فقط نمایش داده)،
                // عمداً هیچ‌وقت قابل‌کلیک واقعی توی کانواس نیست (بر خلاف
                // مثلاً پخش ویدیو که بی‌ضرره) — پس فقط پیش‌نمایش بصری
                // ساده (بدون دیتای واقعی محصول) کافیه؛ رندر واقعی+تعامل
                // واقعی فقط توی سایت منتشرشده (render.blade.php) اتفاق
                // می‌افته.
                const acTypeMap = { default:'#1967d2', info:'#3b82f6', success:'#22c55e', warning:'#f59e0b', danger:'#ef4444' };
                const acText = c.buttonText || 'افزودن به سبد خرید';
                let acIconHtml = '';
                if (c.iconType === 'svg' && c.iconSvg) acIconHtml = `<img src="${c.iconSvg}" style="width:16px;height:16px;object-fit:contain;display:inline-block">`;
                else if (c.iconType === 'library' && c.iconClass) acIconHtml = `<i class="${c.iconClass}" aria-hidden="true"></i>`;
                const acGap = (c.iconGap && c.iconGap.value !== undefined ? c.iconGap.value : 8) + (c.iconGap && c.iconGap.unit || 'px');
                const acInner = (c.iconType !== 'none' && acIconHtml)
                    ? (c.iconPosition === 'end'
                        ? `<span>${acText}</span><span style="margin-right:${acGap};display:inline-flex">${acIconHtml}</span>`
                        : `<span style="margin-left:${acGap};display:inline-flex">${acIconHtml}</span><span>${acText}</span>`)
                    : `<span>${acText}</span>`;
                const acFlexDir = c.layout === 'stacked' ? 'column' : 'row';

                // ── تب استایل «دکمه» (Capture193) — همه‌ی این‌ها مستقیم روی
                // خودِ <button> اعمال می‌شن، نه wrapper. هاور فقط پیش‌نمایشِ
                // بصریِ کانواسه (hoverPreviewId، همون الگوی heading/دکمه) —
                // اکشن واقعی سبد/علاقه‌مندی هیچ‌وقت از کانواس صدا زده نمی‌شه.
                const acHoverPreview = this.hoverPreviewId === widget.id;
                const acTextColor = (acHoverPreview && c.textColorHover) ? c.textColorHover : c.textColor;
                const acBgType = acHoverPreview ? (c.bgTypeHover || 'color') : (c.bgType || 'color');
                const acBgGrad = acHoverPreview ? c.bgGradientHover : c.bgGradient;
                const acCustomBg = acHoverPreview ? c.bgColorHover : c.bgColor;
                let acBgCss;
                if (acBgType === 'gradient' && acBgGrad && acBgGrad.stops && acBgGrad.stops.length) {
                    const stops = acBgGrad.stops.map(st => `${st.color} ${st.position}%`).join(', ');
                    acBgCss = 'background:' + (acBgGrad.type === 'radial' ? `radial-gradient(circle, ${stops})` : `linear-gradient(${acBgGrad.angle||135}deg, ${stops})`);
                } else {
                    // بدون رنگ سفارشی → fallback به همون رنگ ثابتِ «نوع» (Content tab)
                    acBgCss = 'background-color:' + (acCustomBg || acTypeMap[c.buttonType] || acTypeMap.default);
                }
                const acBorderState = acHoverPreview ? (widget.style.borderHover || {}) : (widget.style.border || {});
                let acBorderCss = '';
                if ((acBorderState.type || 'none') !== 'none') {
                    const bw = acBorderState.width || {};
                    acBorderCss = `border-style:${acBorderState.type};border-color:${acBorderState.color||'#e5e7eb'};border-width:${bw.top||0}px ${bw.right||0}px ${bw.bottom||0}px ${bw.left||0}px;`;
                } else {
                    acBorderCss = 'border:none;';
                }
                const acR = acBorderState.radius || {};
                const acRtl = acR.tl !== '' && acR.tl != null ? acR.tl : 8;
                const acRtr = acR.tr !== '' && acR.tr != null ? acR.tr : 8;
                const acRbr = acR.br !== '' && acR.br != null ? acR.br : 8;
                const acRbl = acR.bl !== '' && acR.bl != null ? acR.bl : 8;
                const acRu = acR.unit || 'px';
                const acRadiusCss = `border-radius:${acRtl}${acRu} ${acRtr}${acRu} ${acRbr}${acRu} ${acRbl}${acRu};`;
                const acShadowState = acHoverPreview ? (widget.style.shadowHover || {}) : (widget.style.shadow || {});
                const acShadowCss = acShadowState.enabled
                    ? `box-shadow:${acShadowState.inset?'inset ':''}${acShadowState.x||0}px ${acShadowState.y||4}px ${acShadowState.blur||16}px ${acShadowState.spread||0}px ${acShadowState.color||'rgba(0,0,0,0.1)'};`
                    : '';
                const acPad = this.getResponsiveField(widget, 'content.buttonPadding') || {};
                const acPu = acPad.unit || 'px';
                const acPadCss = (acPad.top === '' && acPad.right === '' && acPad.bottom === '' && acPad.left === '')
                    ? 'padding:11px 22px;'
                    : `padding:${acPad.top||0}${acPu} ${acPad.right||0}${acPu} ${acPad.bottom||0}${acPu} ${acPad.left||0}${acPu};`;
                const acFont = this.getResponsiveField(widget, 'content.fontSize') || {};
                const acLine = this.getResponsiveField(widget, 'content.lineHeight') || {};
                const acLetter = this.getResponsiveField(widget, 'content.letterSpacing') || {};
                const acWord = this.getResponsiveField(widget, 'content.wordSpacing') || {};
                const acTypoCss = [
                    c.fontFamily ? `font-family:'${c.fontFamily}',Vazirmatn,sans-serif` : '',
                    c.fontWeight ? `font-weight:${c.fontWeight}` : '',
                    c.textTransform ? `text-transform:${c.textTransform}` : '',
                    c.fontStyle ? `font-style:${c.fontStyle}` : '',
                    c.textDecoration ? `text-decoration:${c.textDecoration}` : '',
                    (acFont.value !== '' && acFont.value != null) ? `font-size:${acFont.value}${acFont.unit||'px'}` : '',
                    (acLine.value !== '' && acLine.value != null) ? `line-height:${acLine.value}${acLine.unit||'em'}` : '',
                    (acLetter.value !== '' && acLetter.value != null) ? `letter-spacing:${acLetter.value}${acLetter.unit||'px'}` : '',
                    (acWord.value !== '' && acWord.value != null) ? `word-spacing:${acWord.value}${acWord.unit||'px'}` : '',
                ].filter(Boolean).join(';');
                const acTextShadowCss = c.textShadow && c.textShadow.enabled
                    ? `text-shadow:${c.textShadow.offsetX||0}px ${c.textShadow.offsetY||0}px ${c.textShadow.blur||0}px ${c.textShadow.color||'rgba(0,0,0,0.3)'};`
                    : '';
                const acAlign = this.getResponsiveField(widget, 'content.align') || '';
                const acJustifyMap = { right:'flex-start', center:'center', left:'flex-end', justify:'space-between' };
                const acWrapJustify = acJustifyMap[acAlign] || 'flex-start';
                const acWrapWidth = acAlign === 'justify' ? 'width:100%;' : '';

                const acBtn = `<button type="button" disabled style="display:inline-flex;align-items:center;justify-content:center;gap:4px;${acBgCss};color:${acTextColor||'#fff'};${acBorderCss}${acRadiusCss}${acShadowCss}${acPadCss}${acTypoCss?acTypoCss+';':''}${acTextShadowCss}cursor:not-allowed;white-space:nowrap">${acInner}</button>`;
                // طبق دستور دقیق کاربر: باکس مقدار سمت راستِ دکمه می‌شینه
                // (یعنی در RTL باید *قبل* از دکمه در DOM بیاد)، آیکون‌های
                // علاقه‌مندی/مقایسه سمت چپِ دکمه می‌شینن (یعنی *بعد* از
                // دکمه در DOM) — این دو تا عمداً از هم جدا نگه داشته شدن.
                let acQtyBox = '';
                let acSideIcons = '';
                if (c.showQuantity) {
                    acQtyBox = `<div style="display:flex;align-items:center;border:1px solid #e2e8f0;border-radius:8px;overflow:hidden">`
                        + `<button type="button" disabled style="width:30px;height:38px;border:none;background:#f8fafc;font-size:16px;color:#374151">+</button>`
                        + `<input type="number" disabled value="${c.quantityDefault||1}" style="width:44px;height:38px;border:none;border-right:1px solid #e2e8f0;border-left:1px solid #e2e8f0;text-align:center;font-size:13px;color:#1e293b">`
                        + `<button type="button" disabled style="width:30px;height:38px;border:none;background:#f8fafc;font-size:16px;color:#374151">−</button>`
                        + `</div>`;
                    acSideIcons = `<button type="button" disabled title="افزودن به علاقه‌مندی‌ها" style="width:38px;height:38px;border:1px solid #e2e8f0;border-radius:8px;background:#fff;display:flex;align-items:center;justify-content:center;color:#374151"><i class="mdi mdi-heart-outline"></i></button>`
                        + `<button type="button" disabled title="افزودن برای مقایسه" style="width:38px;height:38px;border:1px solid #e2e8f0;border-radius:8px;background:#fff;display:flex;align-items:center;justify-content:center;color:#374151"><i class="mdi mdi-compare-horizontal"></i></button>`;
                }
                return `<div style="display:flex;flex-direction:${acFlexDir};align-items:center;justify-content:${acWrapJustify};${acWrapWidth}gap:10px;padding:4px">${acQtyBox}${acBtn}${acSideIcons}</div>`;
            }
            // ادامه ۱۷۸ — ویجت «محصولات» دیگه اینجا رندر نمی‌شه؛ طبق قانون
            // ادامه ۱۷۸ — ویجت «محصولات» دیگه اینجا رندر نمی‌شه؛ طبق قانون
            // canvas-live-parity، کانواس دیگه به placeholder بسنده نمی‌کنه
            // و مستقیم HTMLِ واقعیِ رندرشده‌ی سرور رو (از طریق
            // fetchProductsPreview()/productsPreviewHtml، در
            // container-node.blade.php) تزریق می‌کنه — نام/عکس/قیمت واقعی
            // محصولات، نه یک گرید placeholder.
            // ── Form ── بازنویسی کامل ۲۰۲۶-۰۹-۲۷ — کانواس حالا هر ۴۰+ فیلدِ
            // آکاردئون‌های «فرم»/«فیلد»/«دکمه‌ها»/«پیام‌ها»/«مراحل» رو واقعاً
            // مصرف می‌کنه (قبلاً فقط ۸ فیلد قدیمی رو می‌خوند، بقیه بی‌اثر
            // بودن) — عیناً هم‌ارز با pbRenderWidget()'s 'form' case در
            // _render_functions.blade.php، تا کانواس/سایت منتشرشده یکی باشن.
            if (widget.widget === 'form') {
                const formHoverPreview = this.hoverPreviewId === widget.id;
                const readSize = (path, fallbackUnit) => {
                    const raw = this.getResponsiveField(widget, path);
                    if (raw && typeof raw === 'object') return (raw.value === '' || raw.value == null) ? null : `${raw.value}${raw.unit || fallbackUnit}`;
                    return null;
                };
                const typoCss = (prefix) => {
                    let css = '';
                    if (c[prefix+'FontFamily']) css += `;font-family:'${c[prefix+'FontFamily']}',Vazirmatn,sans-serif`;
                    if (c[prefix+'FontWeight']) css += `;font-weight:${c[prefix+'FontWeight']}`;
                    if (c[prefix+'TextTransform']) css += `;text-transform:${c[prefix+'TextTransform']}`;
                    if (c[prefix+'FontStyle']) css += `;font-style:${c[prefix+'FontStyle']}`;
                    if (c[prefix+'TextDecoration']) css += `;text-decoration:${c[prefix+'TextDecoration']}`;
                    const fsz = readSize(`content.${prefix}FontSize`,'px'); if (fsz) css += `;font-size:${fsz}`;
                    const lh  = readSize(`content.${prefix}LineHeight`,'px'); if (lh) css += `;line-height:${lh}`;
                    const ls  = readSize(`content.${prefix}LetterSpacing`,'px'); if (ls) css += `;letter-spacing:${ls}`;
                    const ws  = readSize(`content.${prefix}WordSpacing`,'px'); if (ws) css += `;word-spacing:${ws}`;
                    return css;
                };
                const sizeHeights = {xs:28, sm:34, md:40, lg:46, xl:52};
                const inpH = sizeHeights[c.inputSizePreset] || 34;

                // فیلد — رنگ/پس‌زمینه/حاشیه واقعی
                const fbw = c.fieldBorderWidth || {};
                const fbr = c.fieldBorderRadius || {};
                const fbrU = fbr.unit || 'px';
                const fieldBorderCss = `border-style:solid;border-color:${c.fieldBorderColor||'#e5e7eb'};border-top-width:${(fbw.top!==''&&fbw.top!=null)?fbw.top:1}${fbw.unit||'px'};border-right-width:${(fbw.right!==''&&fbw.right!=null)?fbw.right:1}${fbw.unit||'px'};border-bottom-width:${(fbw.bottom!==''&&fbw.bottom!=null)?fbw.bottom:1}${fbw.unit||'px'};border-left-width:${(fbw.left!==''&&fbw.left!=null)?fbw.left:1}${fbw.unit||'px'}`;
                const fieldRadiusCss = `border-radius:${(fbr.tl!==''&&fbr.tl!=null)?fbr.tl:8}${fbrU} ${(fbr.tr!==''&&fbr.tr!=null)?fbr.tr:8}${fbrU} ${(fbr.br!==''&&fbr.br!=null)?fbr.br:8}${fbrU} ${(fbr.bl!==''&&fbr.bl!=null)?fbr.bl:8}${fbrU}`;
                const fieldStyleBase = `box-sizing:border-box;width:100%;background:${c.fieldBgColor||'#fff'};${fieldBorderCss};${fieldRadiusCss};color:${c.fieldColor||'#9ca3af'};direction:rtl${typoCss('field')}`;

                // فرم — لیبل + فاصله ستون‌ها
                const labelStyle = `display:block;color:${c.labelColor||'#374151'};margin-bottom:4px;font-weight:500${typoCss('label')}`;
                const colGap = readSize('content.formColumnGap','px') || '10px';
                const rowGap = readSize('content.formRowGap','px') || '10px';

                const fields = (c.fields || []).slice(0, 8);
                const fHTML = fields.map(f => {
                    const w = f.width || '100';
                    const inp = f.type === 'textarea'
                        ? `<div style="height:56px;${fieldStyleBase};padding:8px 10px;font-size:11px;line-height:1.5">${f.placeholder||''}</div>`
                        : `<div style="height:${inpH}px;${fieldStyleBase};padding:0 10px;display:flex;align-items:center;font-size:11px">${f.placeholder||''}</div>`;
                    return `<div style="box-sizing:border-box;width:${w}%;padding:calc(${rowGap}/2) calc(${colGap}/2)">${c.showLabels!==false?`<label style="${labelStyle}">${f.label||''}${(f.required&&c.requiredMark)?'<span style="color:#ef4444;margin-right:2px">*</span>':''}</label>`:''}${inp}</div>`;
                }).join('');

                // دکمه‌ها — «دکمه ثبت و بعدی» = دکمه‌ی submit تک‌مرحله‌ای
                const btnAlignMap = {right:'flex-end', center:'center', left:'flex-start', justify:'stretch'};
                const btnJustify = btnAlignMap[this.getResponsiveField(widget,'content.buttonAlign')] || 'flex-end';
                const btnAlignSelf = this.getResponsiveField(widget,'content.buttonPosition') || 'flex-start';
                const btnBg = (formHoverPreview && c.nextBtnBgColorHover) ? c.nextBtnBgColorHover : (c.nextBtnBgColor || c.submitBg || '#1967d2');
                const btnColor = (formHoverPreview && c.nextBtnTextColorHover) ? c.nextBtnTextColorHover : (c.nextBtnTextColor || c.submitColor || '#fff');
                const bbt = c.buttonBorderType || 'none';
                let btnBorderCss = ';border:none';
                if (bbt !== 'none') {
                    const bbw = c.buttonBorderWidth || {};
                    btnBorderCss = `;border-style:${bbt};border-color:${c.buttonBorderColor||'#e5e7eb'};border-top-width:${(bbw.top!==''&&bbw.top!=null)?bbw.top:1}${bbw.unit||'px'};border-right-width:${(bbw.right!==''&&bbw.right!=null)?bbw.right:1}${bbw.unit||'px'};border-bottom-width:${(bbw.bottom!==''&&bbw.bottom!=null)?bbw.bottom:1}${bbw.unit||'px'};border-left-width:${(bbw.left!==''&&bbw.left!=null)?bbw.left:1}${bbw.unit||'px'}`;
                }
                const bbr2 = c.buttonBorderRadius || {};
                const bbrU2 = bbr2.unit || 'px';
                const btnRadiusCss = `border-radius:${(bbr2.tl!==''&&bbr2.tl!=null)?bbr2.tl:6}${bbrU2} ${(bbr2.tr!==''&&bbr2.tr!=null)?bbr2.tr:6}${bbrU2} ${(bbr2.br!==''&&bbr2.br!=null)?bbr2.br:6}${bbrU2} ${(bbr2.bl!==''&&bbr2.bl!=null)?bbr2.bl:6}${bbrU2}`;
                const btp = c.buttonTextPadding || {};
                const btpU = btp.unit || 'px';
                const btnPadCss = (btp.top !== '' && btp.top != null)
                    ? `padding:${btp.top}${btpU} ${btp.right??28}${btpU} ${btp.bottom??btp.top}${btpU} ${btp.left??28}${btpU}`
                    : 'padding:8px 20px';
                const sizeH2 = {xs:28, sm:34, md:40, lg:46, xl:52};
                const btnH = sizeH2[c.buttonSize] || 34;
                const btnColW = c.buttonColumnWidth ? `flex:0 0 ${c.buttonColumnWidth}%;box-sizing:border-box;` : (btnJustify==='stretch' ? 'width:100%;box-sizing:border-box;' : '');
                const btnStyle = `${btnColW}height:${btnH}px;display:flex;align-items:center;justify-content:center;background:${btnBg};color:${btnColor};${btnRadiusCss};${btnPadCss};font-size:12px;cursor:pointer${btnBorderCss}${typoCss('button')}`;

                // پیام‌ها — نمونه‌ی نمایشی رنگ/تایپوگرافی (چون در کانواس
                // هیچ submit واقعی رخ نمی‌ده)
                const msgTypo = typoCss('message');
                const stepsHTML = (c.stepType && c.stepType !== 'none') ? (() => {
                    const stepGap = readSize('content.stepSpacing','px') || '20px';
                    const dw = readSize('content.stepDividerWidth','px') || '1px';
                    const p1 = c.stepPrimaryColorCompleted || c.stepPrimaryColor || '#1967d2';
                    const p2 = c.stepPrimaryColor || '#d1d5db';
                    const p3 = c.stepPrimaryColor || '#d1d5db';
                    const dotRadius = c.stepShape === 'square' ? '0' : (c.stepShape === 'rounded' ? '6px' : '50%');
                    const dot = (bg, txt) => `<div style="width:26px;height:26px;border-radius:${dotRadius};background:${bg};color:#fff;display:flex;align-items:center;justify-content:center;font-size:11px${msgTypo}">${txt}</div>`;
                    const div = `<div style="flex:1;height:${dw};background:${c.stepSecondaryColor||'#e5e7eb'};margin:0 6px"></div>`;
                    return `<div style="display:flex;align-items:center;margin-bottom:${stepGap}">${dot(p1,'✓')}${div}${dot(p2,'۲')}${div}${dot(p3,'۳')}</div>`;
                })() : '';

                return `<div style="padding:12px">${stepsHTML}<div style="display:flex;flex-wrap:wrap;margin:calc(-${rowGap}/2) calc(-${colGap}/2)">${fHTML}</div><div style="display:flex;justify-content:${btnJustify};align-self:${btnAlignSelf};margin-top:8px${btnJustify==='stretch'||c.buttonColumnWidth?';width:100%':''}"><div style="${btnStyle}">${c.submitText||'ارسال پیام'}</div></div></div>`;
            }
            // ── Login (ورود) ── بازنویسی کامل ۲۰۲۶-۰۹-۲۷ — کانواس حالا متن
            // دکمه/اندازه/ترازبندی واقعی + وضعیت نمایش/عدم‌نمایش هر ۶ گزینه‌ی
            // اضافی رو مصرف می‌کنه؛ عیناً هم‌ارز با pbRenderWidget()'s 'login'
            // case (که تا این سشن اصلاً وجود نداشت — روی سایت منتشرشده کاملاً
            // نامرئی بود).
            if (widget.widget === 'login') {
                const sizeHeights = {xs:28, sm:34, md:40, lg:46, xl:52};
                const inpH = sizeHeights[c.inputSizePreset] || 34;
                const btnH = sizeHeights[c.buttonSizePreset] || 34;
                const btnAlignMap = {right:'flex-end', center:'center', left:'flex-start', justify:'stretch'};
                const btnJustify = btnAlignMap[this.getResponsiveField(widget,'content.buttonAlign')] || 'flex-end';
                const usernameLabel = c.customLabels ? (c.usernameLabel || 'نام کاربری') : 'ایمیل';
                const passwordLabel = c.customLabels ? (c.passwordLabel || 'رمز عبور') : 'رمز عبور';
                const lbl = (text) => c.showLabels ? `<label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:4px;direction:rtl">${text}</label>` : '';
                const inp = (ph) => `<div style="height:${inpH}px;background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:0 10px;display:flex;align-items:center;font-size:11px;color:#9ca3af;direction:rtl">${ph}</div>`;
                const extraRow = (c.showRememberMe || c.showForgotPassword) ? `<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:9px;font-size:10px;color:#6b7280;direction:rtl">${c.showRememberMe?'<span>☐ مرا بخاطر بسپار</span>':'<span></span>'}${c.showForgotPassword?'<span style="color:#1967d2">فراموشی رمز عبور؟</span>':''}</div>` : '';
                const btnStyle = `height:${btnH}px;display:flex;align-items:center;justify-content:center;background:#1967d2;color:#fff;padding:0 20px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer${btnJustify==='stretch'?';width:100%':''}`;
                return `<div style="padding:12px">
                    <div style="margin-bottom:9px">${lbl(usernameLabel)}${inp(usernameLabel)}</div>
                    <div style="margin-bottom:9px">${lbl(passwordLabel)}${inp(passwordLabel)}</div>
                    ${extraRow}
                    <div style="display:flex;justify-content:${btnJustify}"><div style="${btnStyle}">${c.buttonText||'ورود به سایت'}</div></div>
                </div>`;
            }
            // ── CTA ───────────────────────────────────────────────────────────
            if (widget.widget === 'cta') {
                const bg = c.bgType==='image'&&c.bgImage ? `url('${c.bgImage}') center/cover no-repeat` : (c.bgColor||'#1e293b');
                const pad = Math.min(parseInt(c.padding)||60, 40);
                const aMap = {center:'center', left:'flex-start', right:'flex-end'};
                const bAlign = aMap[c.align] || 'center';
                return `<div style="background:${bg};border-radius:${c.borderRadius||12}px;padding:${pad}px 20px;text-align:${c.align||'center'};position:relative;overflow:hidden">
                    ${c.bgType==='image'&&c.bgImage?`<div style="position:absolute;inset:0;background:${c.overlayColor||'#000'};opacity:${c.overlay||0.4}"></div>`:''}
                    <div style="position:relative;z-index:1">
                        <div style="font-size:${Math.min(parseInt(c.titleSize)||30,22)}px;font-weight:700;color:${c.titleColor||'#fff'};margin-bottom:10px;line-height:1.4">${c.title||'عنوان CTA'}</div>
                        ${c.subtitle?`<div style="font-size:${Math.min(parseInt(c.subtitleSize)||16,13)}px;color:${c.subtitleColor||'#94a3b8'};margin-bottom:18px">${c.subtitle}</div>`:''}
                        <div style="display:flex;justify-content:${bAlign}"><div style="background:${c.btnBg||'#1967d2'};color:${c.btnColor||'#fff'};padding:10px 24px;border-radius:8px;font-size:13px;font-weight:600">${c.btnText||'شروع کنید'}</div></div>
                    </div>
                </div>`;
            }
            // ── Price Table ───────────────────────────────────────────────────
            // طبق قانون ۴.۷ RULES.md — منطق رندر این ویجت به
            // modules/ArtMentor/Resources/js/widgets/price-table.js منتقل شده.
            if (widget.widget === 'price-table') {
                return PriceTableWidget.renderHTML(widget);
            }
            if (EFFECT_WIDGETS[widget.widget]) {
                return EFFECT_WIDGETS[widget.widget].renderHTML(widget);
            }
            // ── Testimonial Carousel ──────────────────────────────────────────
            if (widget.widget === 'testimonial-carousel') {
                const items = c.items || [];
                const item = items[0] || {name:'نام کاربر', role:'مشتری', text:'نظر کاربر', rating:5};
                const stars = Array.from({length:5},(_,i) => `<i class="fa-${i<(item.rating||5)?'solid':'regular'} fa-star" style="color:${c.starColor||'#f59e0b'};font-size:12px"></i>`).join('');
                const initials = ((item.name||'').split(' ').map(w=>w[0]||'').join('').substring(0,2)) || 'کا';
                const dots = items.length>1&&c.showDots!==false ? `<div style="display:flex;justify-content:center;gap:5px;margin-top:12px">${items.map((_,i)=>`<div style="width:${i===0?'18px':'7px'};height:7px;border-radius:10px;background:${i===0?'#1967d2':'#cbd5e1'}"></div>`).join('')}</div>` : '';
                return `<div style="background:${c.bgColor||'#f8fafc'};padding:16px;border-radius:${c.borderRadius||12}px">
                    <div style="background:${c.cardBg||'#fff'};border-radius:${c.borderRadius||12}px;padding:16px;${c.cardShadow!==false?'box-shadow:0 2px 10px rgba(0,0,0,0.07)':''}">
                        ${c.showRating!==false?`<div style="margin-bottom:8px">${stars}</div>`:''}
                        <p style="font-size:12px;color:${c.textColor||'#374151'};line-height:1.8;margin-bottom:12px;direction:rtl">"${item.text}"</p>
                        <div style="display:flex;align-items:center;gap:8px;justify-content:flex-end">
                            <div>
                                <div style="font-size:12px;font-weight:700;color:${c.nameColor||'#1e293b'};text-align:right">${item.name}</div>
                                <div style="font-size:10px;color:${c.roleColor||'#6b7280'};text-align:right">${item.role||''}</div>
                            </div>
                            ${c.showAvatar!==false?`<div style="width:36px;height:36px;border-radius:50%;background:#eef2ff;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:#1967d2;flex-shrink:0">${initials}</div>`:''}
                        </div>
                    </div>
                    ${dots}
                </div>`;
            }
            // ── TOC ──────────────────────────────────────────────────────────────
            if (widget.widget === 'toc') {
                const c = widget.content;
                const items = [
                    {text:'مقدمه', level:'h2'},
                    {text:'بخش اول', level:'h2'},
                    {text:'جزئیات بخش اول', level:'h3'},
                    {text:'بخش دوم', level:'h2'},
                    {text:'نتیجه‌گیری', level:'h2'},
                ];
                const itemsHtml = items.map((it,i) => {
                    const indent = it.level==='h3'&&c.indentH3!==false ? 'padding-right:14px;' : it.level==='h4'&&c.indentH4!==false ? 'padding-right:28px;' : '';
                    const prefix = c.style==='numbers' ? `${i+1}. ` : c.style==='bullets' ? '• ' : '';
                    return `<div style="${indent}padding:4px 8px;font-size:12px;color:${c.linkColor||'#374151'};cursor:pointer">${prefix}${it.text}</div>`;
                }).join('');
                const borderStyle = c.borderLeft!==false ? `border-right:3px solid ${c.borderColor||'#1967d2'};` : '';
                // ادامه ۱۴۷ (فالوآپ) — «قابل جمع شدن» الان واقعاً کلیک‌پذیره
                // توی خودِ کانواس، نه فقط سایت منتشرشده (طبق قانون دائمی
                // canvas-live-parity). چون این HTML با x-html تزریق می‌شه
                // (نه یک template واقعی Alpine)، دستور Alpine مثل @click
                // اینجا کار نمی‌کنه — عیناً همون الگوی window.pbAddChild/
                // pbDuplicate/pbDelete (خط ~538) از یک bridge سراسری
                // (window.pbToggleTocCollapse) استفاده شده. pointer-events
                // صریح لازمه چون .pb-widget-preview پیش‌فرض pointer-events:
                // none داره (تا کلیک روی خودِ ویجت برای انتخابش کار کنه).
                const collapsed = !!this.tocCollapsedPreview[widget.id];
                const headerParts = [];
                if (c.showTitle !== false) headerParts.push(`<div style="font-size:14px;font-weight:700;color:${c.titleColor||'#1e293b'}">${c.title||'فهرست مطالب'}</div>`);
                if (c.collapsible) headerParts.push(`<i class="fa-solid fa-chevron-down" onclick="window.pbToggleTocCollapse('${widget.id}');event.stopPropagation()" style="font-size:12px;color:${c.titleColor||'#1e293b'};cursor:pointer;pointer-events:auto;transition:transform .2s;transform:rotate(${collapsed?'-90':'0'}deg)"></i>`);
                const headerHtml = headerParts.length
                    ? `<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px;padding-bottom:6px;border-bottom:1px solid #e5e7eb">${headerParts.join('')}</div>`
                    : '';
                const navDisplay = (c.collapsible && collapsed) ? 'display:none;' : '';
                return `<div style="background:${c.bgColor||'#f8fafc'};border-radius:${c.borderRadius||8}px;padding:${parseInt(c.padding)||16}px;${borderStyle}">
                    ${headerHtml}
                    <div style="${navDisplay}">${itemsHtml}</div>
                </div>`;
            }
            // ── Header Widgets ────────────────────────────────────────────────────
            if (widget.widget === 'site-logo') {
                // Auto-sync precedence, mirroring the real Elementor Site
                // Logo widget: an explicitly-chosen image wins; otherwise the
                // widget silently follows the site's configured logo
                // (this.siteLogoUrl, injected from Setting::get('site_logo')
                // — same source the PHP renderer falls back to) so the
                // canvas preview matches the published page without the
                // user picking anything. `c.showSiteName` (old data only —
                // removed from the editor UI and from new defaults) is kept
                // as a last-resort fallback so pre-existing pages don't
                // regress to the empty-state placeholder.
                const logoSrc = c.logoUrl || this.siteLogoUrl || '';
                const w = c.width || 120;
                if (logoSrc) {
                    return `<img src="${logoSrc}" alt="${c.alt||'لوگو'}" style="width:${w}px;max-height:60px;object-fit:contain">`;
                }
                if (c.showSiteName) {
                    return `<span style="font-size:20px;font-weight:700;color:${c.siteNameColor||'#1e293b'}">نام سایت</span>`;
                }
                return `<div style="width:${w}px;height:50px;background:#f1f5f9;border:2px dashed #e2e8f0;border-radius:8px;display:flex;align-items:center;justify-content:center"><i class="fa-solid fa-image" style="font-size:20px;color:#94a3b8;margin-left:6px"></i><span style="font-size:12px;color:#94a3b8">لوگو سایت</span></div>`;
            }
            // ادامه ۱۴۹ — بازسازی کامل «منوی ناوبری» با دیتای واقعیِ منو
            // (نه لینک‌های نمونه‌ی قدیمی)، هر ۳ چیدمان واقعی المنتور
            // (افقی/عمودی/کشویی-آکاردئونی)، زیرمنوهای واقعاً تودرتو، و
            // شبیه‌سازی زنده‌ی همبرگر موبایل توی خودِ کانواس (طبق قانون
            // canvas-live-parity — وقتی activeBreakpoint دستگاه پیش‌نمایش
            // بالای صفحه با breakpoint خودِ ویجت مچ بشه). دراپ‌داون‌های
            // hover-based (چیدمان افقی/عمودی) با CSS خالص (:hover) کار
            // می‌کنن، نه JS — فقط آکاردئون (چیدمان کشویی + پنل موبایل)
            // نیاز به کلیک واقعی داره (bridge سراسری window.pbToggleNavItem/
            // pbToggleNavMobile، عیناً الگوی toc).
            if (widget.widget === 'nav-menu') {
                const uid = 'nm_' + widget.id;
                const items = this.navMenuItems(c.menuLocation);
                const layout = c.layout || 'horizontal';
                const align = c.align || 'right';
                const pointer = c.pointer || 'underline';
                const pointerAnimation = c.pointerAnimation || 'grow';
                // ادامه ۱۵۴ — «نشانگر زیرمنو» دیگه یک enum ثابت نیست؛ خودِ
                // مقدار مستقیماً کلاس آیکونه (آیکون‌پیکر واقعی، مثل toggleIcon)
                // — خالی یعنی کاملاً غیرفعال. backfillWidgetFields مقادیر
                // enum قدیمی رو یک‌بار به کلاس آیکون معادل تبدیل می‌کنه.
                const indicatorClass = c.subIndicator || '';

                const linkColor = c.linkColor || '#1e293b';
                // ادامه ۱۶۷ — دیگه بی‌صدا به آبی fallback نمی‌کنن؛ اگه
                // کاربر خودش رنگی انتخاب نکرده، این دو خالی می‌مونن و هر
                // مصرف‌کننده‌ی این دو متغیر پایین‌تر باید فالبک نهایی‌ش
                // linkColor باشه (یعنی «بدون تغییر رنگ»)، نه یک رنگ هاردکد.
                const linkColorHover = c.linkColorHover || '';
                const linkColorActive = c.linkColorActive || '';
                // ادامه ۱۵۹ — رفع ریشه‌ای «هاور/فعال کل متن رو با هم عوض
                // می‌کنه»: مکانیزم قبلی («ادامه ۱۵۷») با کلیک روی تب هاور/
                // فعال، رنگ *همه‌ی* آیتم‌ها (یا فقط اولین) رو یک‌جا جعل
                // می‌کرد — چیزی که هیچ‌وقت روی سایت منتشرشده وجود نداشت و
                // مستقیماً قانون «صفحه ادیت === صفحه اصلی» رو نقض می‌کرد.
                // حذف شد؛ رنگ هاور الان از همون CSS واقعی
                // `.pb-nm-link:hover{color:...}` میاد (پایین‌تر، styleTag) —
                // دقیقاً همون مکانیزم سایت واقعی، فقط با هاور واقعی موس
                // (رجوع کن به pointer-events:auto روی خودِ <nav> پایین‌تر)؛
                // رنگ فعال هم از this.isActiveUrl() (آینه‌ی دقیق $isActiveUrl
                // سمت PHP، روی this.currentPagePath) میاد، نه از یک شبیه‌سازی
                // جعلیِ «همیشه آیتم اول».
                // ادامه ۱۵۰ — اندازه فونت/پدینگ افقی/عمودی از عدد ساده به
                // {value,unit} تبدیل شدن (۶ واحد، مثل بقیه‌ی فیلدهای اندازه‌ی
                // پروژه) — طبق درخواست کاربر، غیرریسپانسیو (بدون آیکون
                // breakpoint، چون توصیف نکرده بودن).
                const fontSize = (c.fontSize?.value ?? 14) + (c.fontSize?.unit || 'px');
                const fontWeight = c.fontWeight || 500;
                // ادامه ۱۵۶ — این ۴ فیلد الان واقعاً ریسپانسیوان (آیکون
                // breakpoint در UI طبق اسکرین‌شات واقعی)؛ برای این‌که کانواس
                // با سوییچ activeBreakpoint واقعاً همون مقدار رو پیش‌نمایش
                // بده (canvas-live-parity)، مستقیم از getResponsiveField
                // خونده می‌شن، نه فقط c.itemPaddingX خام.
                const rPadX = this.getResponsiveField(widget, 'content.itemPaddingX');
                const rPadY = this.getResponsiveField(widget, 'content.itemPaddingY');
                const rGap = this.getResponsiveField(widget, 'content.itemGap');
                const rIndSize = this.getResponsiveField(widget, 'content.indicatorSize');
                const padX = (rPadX?.value ?? 16) + (rPadX?.unit || 'px');
                const padY = (rPadY?.value ?? 10) + (rPadY?.unit || 'px');
                const itemGap = (rGap?.value ?? 8) + (rGap?.unit || 'px');
                const pointerColor = c.pointerColor || '#1967d2';
                // ادامه ۱۵۶ — تایپوگرافی سفارشیِ «منوی اصلی» (پنل
                // pencil-toggle در تب استایل)؛ هر فیلد فقط وقتی واقعاً مقدار
                // داره اعمال می‌شه، وگرنه از استایل پایه‌ی سایت ارث می‌بره
                // (دقیقاً همون قرارداد heading). چون آخرِ همون یک
                // style="" رشته‌ای می‌شینه، روی مقادیر پیش‌فرض (مثل
                // text-decoration:none) هم درست override می‌کنه.
                const optSize = (f) => (f && f.value !== '' && f.value != null) ? `${f.value}${f.unit || 'px'}` : '';
                const navTypoCss = [
                    c.fontFamily ? `font-family:'${c.fontFamily}',Vazirmatn,sans-serif;` : '',
                    c.textTransform ? `text-transform:${c.textTransform};` : '',
                    c.fontStyle ? `font-style:${c.fontStyle};` : '',
                    c.textDecoration ? `text-decoration:${c.textDecoration};` : '',
                    optSize(c.lineHeight) ? `line-height:${optSize(c.lineHeight)};` : '',
                    optSize(c.letterSpacing) ? `letter-spacing:${optSize(c.letterSpacing)};` : '',
                    optSize(c.wordSpacing) ? `word-spacing:${optSize(c.wordSpacing)};` : '',
                ].join('');
                const indicatorSize = (rIndSize?.value ?? 10) + (rIndSize?.unit || 'px');
                const itemDivider = !!c.itemDivider;
                // ادامه ۱۵۷ — «تقسیم‌کننده» بازسازی کامل (Capture167، رفتار
                // واقعی Elementor Pro): style/width(ضخامت)/height(طول)/رنگ.
                // به‌جای border ساده‌ی تمام‌ارتفاع، یک خط با طول مستقل، وسط‌چین
                // (top:50%+translateY برای افقی، left:50%+translateX برای
                // عمودی) — با ::before چون یک المان واقعی نیست، از طریق
                // <style> تزریق می‌شه، نه inline style روی خودِ <li>.
                const dividerStyleVal = c.itemDividerStyle || 'solid';
                const dw = c.itemDividerWidth || { value: 1, unit: 'px' };
                const dh = c.itemDividerHeight || { value: 100, unit: '%' };
                const dividerWidthCss = (dw.value ?? 1) + (dw.unit || 'px');
                const dividerHeightCss = (dh.value ?? 100) + (dh.unit || '%');
                const dividerColorCss = c.itemDividerColor || 'rgba(0,0,0,.15)';
                // ادامه ۱۵۹ — رفع باگ واقعی: سلکتور قبلی (`.pb-nm-{id}
                // .pb-nm-fly>...`، بدون `>` بین nav و اولین fly) با *هر*
                // `<ul class="pb-nm-fly">`ای مچ می‌شد — چه لیست سطح‌بالا چه
                // زیرمنوهای تودرتو (که هرکدوم هم همین کلاس رو دارن) — یعنی
                // تقسیم‌کننده اشتباهاً بین آیتم‌های زیرمنو هم ظاهر می‌شد.
                // `<ul class="pb-nm-fly">` سطح‌بالا تنها fly-ای هست که
                // مستقیماً فرزند خودِ <nav>ه (زیرمنوها داخل
                // .pb-nm-fly-bridge نشستن) — `>` این تمایز رو تضمین می‌کنه.
                const dividerRule = itemDivider ? (layout === 'vertical'
                    ? `.pb-nm-${widget.id}>.pb-nm-fly>.pb-nm-fly-item:not(:first-child)::before{content:'';position:absolute;top:0;left:50%;transform:translateY(-50%) translateX(-50%);width:${dividerHeightCss};border-top:${dividerWidthCss} ${dividerStyleVal} ${dividerColorCss}}`
                    : `.pb-nm-${widget.id}>.pb-nm-fly>.pb-nm-fly-item:not(:first-child)::before{content:'';position:absolute;top:50%;right:0;transform:translateY(-50%) translateX(50%);height:${dividerHeightCss};border-right:${dividerWidthCss} ${dividerStyleVal} ${dividerColorCss}}`
                ) : '';

                const dropdownBg = c.dropdownBg || '#ffffff';
                const dropdownDistance = c.dropdownDistance ?? 8;
                const dropdownRadius = c.dropdownRadius ?? 8;
                const dropdownMinWidth = c.dropdownMinWidth ?? 200;
                const dropdownItemPad = c.dropdownItemPadding ?? 10;
                const dropdownShadow = c.dropdownShadow !== false;
                const dropdownIndColor = c.dropdownIndicatorColor || linkColor;

                const toggleIcon = c.toggleIcon || 'fa-solid fa-bars';
                // 🐛 رفع باگ واقعی + بازسازی کامل «کشویی» — طبق توصیف دقیق
                // کاربر از رفتار واقعی المنتور: «کشویی» یعنی کل منو (نه فقط
                // زیرمنوها) پشت یک همبرگر تکی جمع می‌شه، مستقل از breakpoint
                // (دسکتاپ/تبلت/موبایل فرقی نداره)؛ با کلیک، پنل زیرش باز
                // می‌شه؛ خودِ آیکون همبرگر با باز شدن پنل به ضربدر تبدیل
                // می‌شه. پیاده‌سازی قبلی («ادامه ۱۴۹») اشتباه بود — فقط یک
                // آکاردئون ساده‌ی همیشه-باز بدون هیچ toggle اصلی رندر می‌کرد.
                const toggleIconClose = c.toggleIconClose || 'fa-solid fa-xmark';
                const toggleIconHover = c.toggleIconHover || '';
                const toggleColor = c.toggleColor || '#1e293b';
                const toggleColorHover = c.toggleColorHover || '';
                const toggleSizeObj = (c.toggleSize && typeof c.toggleSize === 'object') ? c.toggleSize : { value: 22, unit: 'px' };
                const toggleSize = toggleSizeObj.value ?? 22;
                const toggleSizeCss = toggleSize + (toggleSizeObj.unit || 'px');
                const mobileBg = c.mobileBg || '#ffffff';
                // ادامه ۱۶۳ — «دکمه همبرگر» (سومین آکاردئون تب استایل، طبق
                // عکس ۷۰): پس‌زمینه/ضخامت‌حاشیه state-aware (نرمال/هاور)،
                // اندازه/انحنای حاشیه ساده (بدون آیکون ریسپانسیو — فقط یک
                // دراپ‌داون واحد اندازه‌گیری، مثل dropdownRadius/
                // dropdownMinWidth). رنگ حاشیه ثابت (بدون فیلد جدا، طبق
                // تصمیم آگاهانه — عکس فقط «عرض کادر» رو نشون می‌داد، نه
                // رنگ/نوع جدا).
                const toggleBg = c.toggleBg || 'transparent';
                const toggleBgHover = c.toggleBgHover || '';
                const toggleBWObj = (c.toggleBorderWidth && typeof c.toggleBorderWidth === 'object') ? c.toggleBorderWidth : { value: 0, unit: 'px' };
                const toggleBW = toggleBWObj.value || 0;
                const toggleBWUnit = toggleBWObj.unit || 'px';
                const toggleBWHoverObj = (c.toggleBorderWidthHover && typeof c.toggleBorderWidthHover === 'object') ? c.toggleBorderWidthHover : { value: 0, unit: 'px' };
                const toggleBWHover = toggleBWHoverObj.value ?? toggleBW;
                const toggleBWHoverUnit = toggleBWHoverObj.unit || toggleBWUnit;
                const toggleBorderCss = toggleBW > 0 ? `border:${toggleBW}${toggleBWUnit} solid #e5e7eb;` : 'border:none;';
                const toggleBRObj = (c.toggleBorderRadius && typeof c.toggleBorderRadius === 'object') ? c.toggleBorderRadius : { value: 0, unit: 'px' };
                const toggleRadiusCss = `border-radius:${toggleBRObj.value ?? 0}${toggleBRObj.unit || 'px'};`;
                // ادامه ۱۵۴ — ترازبندی مستقل خودِ دکمه‌ی همبرگر (جدا از
                // align که فقط چیدمان لینک‌های خودِ منوئه — دقیقاً طبق
                // اسکرین‌شات واقعی المنتور، «ترازبندی دکمه» یک فیلد جداست).
                const toggleAlign = c.toggleAlign || 'center';
                const toggleJustify = toggleAlign === 'left' ? 'flex-end' : toggleAlign === 'right' ? 'flex-start' : 'center';

                const justify = align === 'left' ? 'flex-end' : align === 'center' ? 'center' : align === 'justify' ? 'space-between' : 'flex-start';

                const breakpointPx = c.breakpoint === 'tablet' ? this.CANVAS_BREAKPOINTS.tablet : (c.breakpoint === 'mobile' ? this.CANVAS_BREAKPOINTS.mobile : 0);
                const previewW = this.activeBreakpoint === 'mobile' ? 375 : (this.activeBreakpoint === 'tablet' ? 800 : 1280);
                const isMobilePreview = breakpointPx > 0 && previewW <= breakpointPx;
                const mobileOpen = !!this.navMenuMobileOpen[widget.id];

                // ادامه ۱۶۲ — استایل مستقلِ ردیف‌های زیرمنو/پنل موبایل («موبایل»،
                // دومین آکاردئونِ تب استایل) — typography/border/radius/shadow/
                // padding محاسبه‌شده یک‌بار برای کل ویجت (این‌ها بین ردیف‌ها فرق
                // نمی‌کنن، فقط رنگ متن/پس‌زمینه‌ی هر ردیف بر اساس isActive عوض
                // می‌شه). فال‌بک هر فیلد خالی، دقیقاً همون مقدار top-level که این
                // ردیف‌ها *قبل* از این فیچر استفاده می‌کردن — یعنی صفر رگرسیون
                // بصری برای ویجت‌های موجود تا وقتی صریحاً یک مقدار جدید ست بشه.
                const rDdPadX = this.getResponsiveField(widget, 'content.dropdownPaddingX');
                const rDdPadY = this.getResponsiveField(widget, 'content.dropdownPaddingY');
                const ddPadX = optSize(rDdPadX) || padX;
                const ddPadY = optSize(rDdPadY) || `${dropdownItemPad}px`;
                const rDdFontSize = this.getResponsiveField(widget, 'content.dropdownFontSize');
                const ddFontSize = (rDdFontSize?.value ?? 14) + (rDdFontSize?.unit || 'px');
                const ddFontWeight = c.dropdownFontWeight || 400;
                const ddTypoCss = [
                    c.dropdownFontFamily ? `font-family:'${c.dropdownFontFamily}',Vazirmatn,sans-serif;` : '',
                    c.dropdownTextTransform ? `text-transform:${c.dropdownTextTransform};` : '',
                    c.dropdownFontStyle ? `font-style:${c.dropdownFontStyle};` : '',
                    c.dropdownTextDecoration ? `text-decoration:${c.dropdownTextDecoration};` : '',
                    optSize(c.dropdownLineHeight) ? `line-height:${optSize(c.dropdownLineHeight)};` : '',
                    optSize(c.dropdownLetterSpacing) ? `letter-spacing:${optSize(c.dropdownLetterSpacing)};` : '',
                    optSize(c.dropdownWordSpacing) ? `word-spacing:${optSize(c.dropdownWordSpacing)};` : '',
                ].join('');
                const ddBorder = c.dropdownBorder || {};
                const ddBorderCss = (ddBorder.type && ddBorder.type !== 'none') ? (() => {
                    const w = ddBorder.width || {};
                    return `border-style:${ddBorder.type};border-color:${ddBorder.color || '#e5e7eb'};border-top-width:${w.top || 0}px;border-right-width:${w.right || 0}px;border-bottom-width:${w.bottom || 0}px;border-left-width:${w.left || 0}px;`;
                })() : '';
                const ddRadius = c.dropdownBorderRadius || {};
                const ddRadiusHasValue = ['tl', 'tr', 'br', 'bl'].some((k) => ddRadius[k] !== '' && ddRadius[k] != null);
                const ddRadiusCss = ddRadiusHasValue
                    ? `border-radius:${ddRadius.tl || 0}${ddRadius.unit || 'px'} ${ddRadius.tr || 0}${ddRadius.unit || 'px'} ${ddRadius.br || 0}${ddRadius.unit || 'px'} ${ddRadius.bl || 0}${ddRadius.unit || 'px'};`
                    : '';
                const ddShadow = c.dropdownItemShadow || {};
                const ddShadowCss = ddShadow.enabled
                    // ادامه ۱۶۶ — پیش‌فرض بصری واقعی سایه (0/4/16/0)، هم‌راستا
                    // با defaultWidget()'s dropdownItemShadow shape.
                    ? `box-shadow:${ddShadow.inset ? 'inset ' : ''}${ddShadow.x || 0}px ${ddShadow.y || 4}px ${ddShadow.blur || 16}px ${ddShadow.spread || 0}px ${ddShadow.color || 'rgba(0,0,0,0.1)'};`
                    : '';
                const ddRowExtraCss = `${ddBorderCss}${ddRadiusCss}${ddShadowCss}${ddTypoCss}`;
                // رنگ متن/پس‌زمینه‌ی هر ردیف — حالت عادی/فعال مستقیم inline
                // (isActive سمت خودمون محاسبه می‌شه)؛ حالت هاور با یک قانون
                // CSS جدا با !important پایین‌تر (styleTag) — همون درسِ
                // ادامه ۱۶۰/۱۶۱: <a> همیشه رنگ inline داره، بدون !important
                // قانون هاور هیچ‌وقت واقعی نمی‌شه.
                const ddItemColor = (isActive) => isActive ? (c.dropdownTextColorActive || c.dropdownTextColor || linkColorActive || linkColor) : (c.dropdownTextColor || linkColor);
                const ddItemBg = (isActive) => isActive ? (c.dropdownItemBgActive || c.dropdownItemBg || 'transparent') : (c.dropdownItemBg || 'transparent');
                // هاور — قانون CSS جدا با !important (نه inline)، چون فقط
                // موقع هاور واقعی فعال می‌شه؛ حالت عادی/فعال بالا inline
                // اعمال شدن.
                const ddBorderHover = c.dropdownBorderHover || {};
                const ddBorderHoverCss = (ddBorderHover.type && ddBorderHover.type !== 'none') ? (() => {
                    const w = ddBorderHover.width || {};
                    return `border-style:${ddBorderHover.type}!important;border-color:${ddBorderHover.color || '#e5e7eb'}!important;border-top-width:${w.top || 0}px!important;border-right-width:${w.right || 0}px!important;border-bottom-width:${w.bottom || 0}px!important;border-left-width:${w.left || 0}px!important;`;
                })() : '';
                const ddShadowHover = c.dropdownItemShadowHover || {};
                const ddShadowHoverCss = ddShadowHover.enabled
                    ? `box-shadow:${ddShadowHover.inset ? 'inset ' : ''}${ddShadowHover.x || 0}px ${ddShadowHover.y || 4}px ${ddShadowHover.blur || 16}px ${ddShadowHover.spread || 0}px ${ddShadowHover.color || 'rgba(0,0,0,0.1)'}!important;`
                    : '';
                const ddHoverColor = c.dropdownTextColorHover || c.dropdownTextColor || linkColorHover || linkColor;
                const ddHoverBg = c.dropdownItemBgHover || c.dropdownItemBg || 'transparent';
                const ddHoverCss = `.pb-nm-${widget.id} .pb-nm-dditem:hover{color:${ddHoverColor}!important;background-color:${ddHoverBg}!important;${ddBorderHoverCss}${ddShadowHoverCss}}`;
                // تقسیم‌کننده‌ی ردیف‌های دراپ‌داون/موبایل — عیناً همون منطق
                // dividerRule بالا («منوی اصلی»)، این‌بار روی .pb-nm-ddli
                // (کلاسی که فقط ردیف‌های داخل بریج/آکاردئون دارن، نه
                // آیتم‌های سطح‌بالای افقی/عمودی) — پس نیازی به `>` مستقیم
                // برای اسکوپ‌کردن نیست، خودِ کلاس همین کارو می‌کنه.
                const ddDivider = !!c.dropdownItemDivider;
                const ddDividerStyleVal = c.dropdownItemDividerStyle || 'solid';
                const ddw = c.dropdownItemDividerWidth || { value: 1, unit: 'px' };
                const ddh = c.dropdownItemDividerHeight || { value: 100, unit: '%' };
                const ddDividerWidthCss = (ddw.value ?? 1) + (ddw.unit || 'px');
                const ddDividerHeightCss = (ddh.value ?? 100) + (ddh.unit || '%');
                const ddDividerColorCss = c.dropdownItemDividerColor || 'rgba(0,0,0,.15)';
                const ddDividerRule = ddDivider
                    ? `.pb-nm-${widget.id} .pb-nm-ddli:not(:first-child)::before{content:'';position:absolute;top:0;right:0;left:0;border-top:${ddDividerWidthCss} ${ddDividerStyleVal} ${ddDividerColorCss}}`
                    : '';

                // زیرمنوهای آکاردئونی — برای چیدمان «کشویی» و پنل موبایل، هر دو
                const buildAccordion = (list, depth) => {
                    if (!list || !list.length) return '';
                    return `<ul style="list-style:none;margin:0;padding:0;${depth>0?'padding-right:16px;':''}">` +
                        list.map((it, i) => {
                            const itemUid = uid + '_acc_' + depth + '_' + i;
                            const kids = it.children || [];
                            const hasKids = kids.length > 0;
                            const isOpen = !!this.navMenuOpenItems[itemUid];
                            const icon = hasKids && indicatorClass ? `<i class="${indicatorClass}" style="font-size:${indicatorSize};color:${dropdownIndColor};transition:transform .2s;transform:rotate(${isOpen?180:0}deg)"></i>` : '';
                            // ادامه ۱۵۹ — رنگ فعال از URL واقعی (نه شبیه‌سازی
                            // جعلی)، عیناً آینه‌ی $buildAccordion سمت PHP —
                            // بدون قید depth===0، دقیقاً مثل PHP.
                            // ادامه ۱۶۲ — «موبایل» یعنی این منوی کامل (هر
                            // عمقی) رو تحت‌تأثیر می‌ذاره، پس همه‌ی ردیف‌های
                            // buildAccordion از فیلدهای dropdown استفاده
                            // می‌کنن، نه فقط عمق‌های بزرگ‌تر از صفر.
                            const accIsActive = this.isActiveUrl(it.url || '#');
                            return `<li class="pb-nm-ddli" style="border-bottom:1px solid rgba(0,0,0,.06);position:relative">
                                <a href="${it.url||'#'}" onclick="${hasKids?`window.pbToggleNavItem('${itemUid}');`:''}event.preventDefault()" class="pb-nm-link pb-nm-dditem${accIsActive?' pb-nm-active':''}" style="display:flex;align-items:center;justify-content:space-between;gap:6px;padding:${ddPadY} ${ddPadX};color:${ddItemColor(accIsActive)};background-color:${ddItemBg(accIsActive)};font-size:${ddFontSize};font-weight:${ddFontWeight};text-decoration:none;cursor:pointer;pointer-events:auto;${ddRowExtraCss}">
                                    <span>${it.label||it.title||''}</span>${icon}
                                </a>
                                ${hasKids ? `<div style="display:${isOpen?'block':'none'};background:rgba(0,0,0,.02)">${buildAccordion(kids, depth+1)}</div>` : ''}
                            </li>`;
                        }).join('') + '</ul>';
                };

                // فهرست/فلای‌اوت hover-based — برای چیدمان افقی/عمودی
                // 🐛 رفع باگ واقعی («نمی‌شه به ساب‌منو رسید») — قبلاً زیرمنو
                // مستقیم با `margin-top`/`margin-right:{dropdownDistance}px`
                // از والدش فاصله می‌گرفت؛ چون این فاصله بین کادر واقعی
                // `<li>` (که فقط تا پایین خودِ لینک ادامه داره) و زیرمنو
                // یک ناحیه‌ی «مرده» (بدون هیچ عنصری) می‌ساخت، به‌محض اینکه
                // موس از روی لینک خارج می‌شد تا به زیرمنو برسه، `:hover`
                // خودِ `<li>` قطع می‌شد و زیرمنو بسته می‌شد — قبل از اینکه
                // موس اصلاً بهش برسه. رفع استاندارد این کلاس مشکل (شناخته‌شده
                // در هر منوی کشویی CSS-محض): یک لایه‌ی «پل» نامرئی اضافه شد
                // که خودش بدون فاصله (`top:100%`/`right:100%`، بدون margin)
                // به `<li>` می‌چسبه و فاصله‌ی بصری رو با `padding` (نه
                // `margin`) شبیه‌سازی می‌کنه — چون padding بخشی از کادر
                // قابل‌هاور خودِ پل حساب می‌شه، دیگه هیچ ناحیه‌ی مرده‌ای بین
                // `<li>` و زیرمنو نمی‌مونه؛ ظاهر بصری (فاصله‌ی شناور) دقیقاً
                // همون قبلی می‌مونه، فقط دیگه قابل‌هاور هم هست.
                const buildFlyout = (list, depth) => {
                    if (!list || !list.length) return '';
                    if (depth === 0) {
                        // 🐛 باگ واقعی پیدا شد حین تست زنده: itemGap از
                        // ادامه ۱۵۶ خودش شامل واحده (مثلاً "8px")، ولی این
                        // خط یک `px` دیگه هم اضافه می‌کرد → `gap:8pxpx`
                        // (یک مقدار CSS نامعتبر که مرورگر کاملاً نادیده
                        // می‌گیره) — یعنی فیلد «فاصله بینابینی» توی کانواس
                        // هیچ‌وقت واقعاً اثر نداشت.
                        const rootStyle = `display:flex;flex-direction:${layout==='vertical'?'column':'row'};justify-content:${justify};gap:${itemGap};`;
                        return `<ul class="pb-nm-fly" style="list-style:none;margin:0;padding:0;${rootStyle}">` +
                            list.map((it, i) => buildFlyoutItem(it, depth, i)).join('') + '</ul>';
                    }
                    const isHorizontalSub = depth === 1 && layout === 'horizontal';
                    const bridgeStyle = isHorizontalSub
                        ? `position:absolute;top:100%;right:0;padding-top:${dropdownDistance}px;display:none;z-index:50;`
                        : `position:absolute;top:0;right:100%;padding-right:${dropdownDistance}px;display:none;z-index:50;`;
                    const panelStyle = `list-style:none;margin:0;min-width:${dropdownMinWidth}px;background:${dropdownBg};border-radius:${dropdownRadius}px;${dropdownShadow?'box-shadow:0 8px 24px rgba(0,0,0,.12);':''}padding:6px;`;
                    return `<div class="pb-nm-fly-bridge" style="${bridgeStyle}"><ul class="pb-nm-fly" style="${panelStyle}">` +
                        list.map((it) => buildFlyoutItem(it, depth)).join('') + '</ul></div>';
                };
                const buildFlyoutItem = (it, depth, i = 0) => {
                    const kids = it.children || [];
                    const hasKids = kids.length > 0;
                    const icon = hasKids && indicatorClass ? `<i class="${indicatorClass}" style="font-size:${indicatorSize};color:${dropdownIndColor};${depth>0?'transform:rotate(90deg);':''}"></i>` : '';
                    // ادامه ۱۵۹ — رنگ فعال از URL واقعی (نه شبیه‌سازی جعلی)،
                    // عیناً آینه‌ی $buildFlyoutItem سمت PHP — بدون قید
                    // depth===0، دقیقاً مثل PHP.
                    const isActive = this.isActiveUrl(it.url || '#');
                    // ادامه ۱۶۲ — روی دسکتاپ فقط ساب‌منوها (depth>0) از
                    // فیلدهای «موبایل» استفاده می‌کنن؛ سطح‌بالا (depth===0)
                    // دست‌نخورده از منوی اصلی می‌مونه.
                    const itemColor = depth === 0 ? (isActive ? (linkColorActive || linkColor) : linkColor) : ddItemColor(isActive);
                    const itemBgCss = depth === 0 ? '' : `background-color:${ddItemBg(isActive)};`;
                    const itemExtraCss = depth === 0 ? '' : ddRowExtraCss;
                    const itemFontSize = depth === 0 ? fontSize : ddFontSize;
                    const itemFontWeight = depth === 0 ? fontWeight : ddFontWeight;
                    // ادامه ۱۵۸ — رفع نهایی «ساب‌منو بسته می‌شه/کلیک نمی‌شه»:
                    // به‌جای `.pb-c:has(.pb-nm-fly-item:hover)` (ادامه ۱۵۷)،
                    // که هر حرکت موس رو مجبور به محاسبه‌ی مجدد یک سلکتور
                    // `:has()` روی *هر* کانتینر ریشه‌ی صفحه می‌کرد (یک
                    // عملیات واقعاً سنگین که می‌تونه باعث تأخیر/جاماندن
                    // مرورگر از رویدادهای hover واقعی بشه — دقیقاً همون
                    // «قطع شدن وسط راه» که کاربر گزارش داد)، از
                    // mouseenter/mouseleave خام (سبک، بدون نیاز به تطبیق
                    // مجدد سلکتور در هر فریم) روی خودِ `<li>` استفاده شد —
                    // با mouseleave، چون بریج (زیرمنو) از نظر DOM فرزند
                    // همین `<li>`ست، عبور موس از لینک به داخل بریج هرگز
                    // mouseleave رو فایر نمی‌کنه (رفتار استاندارد
                    // mouseenter/leave، برخلاف mouseover/out).
                    // ادامه ۱۵۸ (تصحیح): `closest('.pb-c')` فقط نزدیک‌ترین
                    // سطح رو بالا می‌بره — کافی نیست وقتی ویجت داخل یک
                    // کانتینر تودرتوئه (کانتینر داخل کانتینر، دقیقاً سناریوی
                    // واقعی صفحه‌ی کاربر: دو لایه‌ی `.pb-ci`/`.pb-c` قبل از
                    // رسیدن به `.site__body`). تأیید مستقیم با
                    // document.elementFromPoint(): بالا بردن فقط `.pb-ci`
                    // نزدیک، کافی نبود؛ فوتر (سیبلینگ در سطح خیلی بالاتر)
                    // همچنان برنده می‌شد. رفع واقعی: از خودِ `<li>` تا ریشه،
                    // *هر* `.pb-ci`ای که رد می‌شه z-index می‌گیره — نه فقط
                    // نزدیک‌ترین. `.pb-ci` (نه `.pb-c`) هدف درسته چون این
                    // عنصره که z-index:2 واقعی (نه auto) داره و stacking
                    // context واقعی رو می‌سازه.
                    const zEsc = `onmouseenter="for(var e=this;e;e=e.parentElement){if(e.classList&&e.classList.contains('pb-ci'))e.style.setProperty('z-index','99999','important')}" onmouseleave="for(var e=this;e;e=e.parentElement){if(e.classList&&e.classList.contains('pb-ci'))e.style.removeProperty('z-index')}"`;
                    const itemPad = depth === 0 ? `${padY} ${padX}` : `${ddPadY} ${ddPadX}`;
                    const itemClass = `pb-nm-link${depth>0?' pb-nm-dditem':''}${isActive?' pb-nm-active':''}`;
                    const liClass = `pb-nm-fly-item${depth>0?' pb-nm-ddli':''}`;
                    return `<li class="${liClass}" style="position:relative" ${zEsc}>
                        <a href="${it.url||'#'}" onclick="event.preventDefault()" class="${itemClass}" style="display:flex;align-items:center;justify-content:space-between;gap:6px;padding:${itemPad};color:${itemColor};${itemBgCss}font-size:${itemFontSize};font-weight:${itemFontWeight};text-decoration:none;white-space:nowrap;cursor:pointer;pointer-events:auto;border-radius:6px;position:relative;${depth===0?navTypoCss:itemExtraCss}">
                            <span>${it.label||it.title||''}</span>${icon}
                        </a>
                        ${hasKids ? buildFlyout(kids, depth+1) : ''}
                    </li>`;
                };

                // «کشویی» یعنی همیشه جمع‌شده (مستقل از breakpoint)؛ افقی/
                // عمودی هم وقتی از breakpoint خودشون رد بشن (isMobilePreview)
                // دقیقاً همون یک مکانیزم toggle+پنل رو به ارث می‌برن — یک
                // منبع واحد state (`mobileOpen`) و یک markup مشترک، برای هر
                // دو سناریو.
                const isCollapsedMode = layout === 'dropdown' || isMobilePreview;

                let bodyHtml;
                if (!items.length) {
                    bodyHtml = `<span style="font-size:${fontSize};color:#94a3b8;padding:${padY} 0">منو انتخاب نشده یا خالی است</span>`;
                } else if (isCollapsedMode) {
                    // «هاور» زنده‌ی toggle در کانواس — همون الگوی عمومی
                    // hoverPreviewId (canvas-live-parity) که برای heading/دکمه
                    // هم استفاده شده. طبق «قانون تک‌خطی» ۲۰۲۶-۰۹-۰۴ (canvas-
                    // live-parity ابسولوت)، این‌جا باید دقیقاً همون رفتار
                    // hover واقعی سایت منتشرشده رو پیش‌نمایش بده: فقط وقتی
                    // پنل بسته‌ست شکل آیکون هم عوض می‌شه (تا با آیکون فعال/
                    // باز تداخل نکنه) — مطابق اسکریپت mouseenter/mouseleave
                    // واقعی که سمت PHP نوشته شد.
                    const isTogglePreviewHover = this.hoverPreviewId === widget.id;
                    let activeIcon = mobileOpen ? toggleIconClose : toggleIcon;
                    if (isTogglePreviewHover && !mobileOpen && toggleIconHover) activeIcon = toggleIconHover;
                    let activeColor = mobileOpen ? (c.toggleColorActive||linkColorActive) : toggleColor;
                    if (isTogglePreviewHover && toggleColorHover) activeColor = toggleColorHover;
                    // ادامه ۱۶۳ — پیش‌نمایش زنده‌ی پس‌زمینه/ضخامت‌حاشیه دکمه‌ی
                    // همبرگر توی کانواس هم (canvas-live-parity)، دقیقاً
                    // همون hoverPreviewId بالا.
                    let activeBg = toggleBg;
                    let activeBorderCss = toggleBorderCss;
                    if (isTogglePreviewHover) {
                        if (toggleBgHover) activeBg = toggleBgHover;
                        if (toggleBWHover !== toggleBW) activeBorderCss = toggleBWHover > 0 ? `border:${toggleBWHover}${toggleBWHoverUnit} solid #e5e7eb;` : 'border:none;';
                    }
                    // ادامه ۱۷۰ — «انیمیشن هاور» یک کلاس CSS خالص است
                    // (`pb-hover-anim-*` در builder-animations.css، فعال با
                    // `:hover`/`:focus`/`:active` واقعی — نه یک state جدا)،
                    // پس نیازی به شبیه‌سازی hoverPreviewId نداره: چون خودِ
                    // دکمه از قبل pointer-events:auto داره، یک هاور فیزیکی
                    // واقعی توی کانواس دقیقاً همون افکتی رو نشون می‌ده که
                    // سایت منتشرشده نشون می‌ده (canvas-live-parity رایگان).
                    const toggleHoverAnimClass = c.toggleHoverAnimation ? ` pb-hover-anim-${c.toggleHoverAnimation}` : '';
                    bodyHtml = `<div style="display:flex;justify-content:${toggleJustify}">
                        <button data-nm-toggle-btn class="${toggleHoverAnimClass}" onclick="window.pbToggleNavMobile('${widget.id}');event.preventDefault()" style="display:flex;align-items:center;justify-content:center;width:${toggleSize+14}px;height:${toggleSize+14}px;background-color:${activeBg};${activeBorderCss}${toggleRadiusCss}cursor:pointer;pointer-events:auto;color:${activeColor}">
                            <i class="${activeIcon}" style="font-size:${toggleSizeCss}"></i>
                        </button>
                    </div>
                    <div style="display:${mobileOpen?'block':'none'};position:absolute;top:100%;right:0;left:0;background:${mobileBg};z-index:60;box-shadow:0 8px 24px rgba(0,0,0,.12);border-radius:0 0 8px 8px;max-height:60vh;overflow:auto">${buildAccordion(items, 0)}</div>`;
                } else {
                    bodyHtml = buildFlyout(items, 0);
                }

                // Pointer effect CSS — فقط برای حالت flyout (افقی/عمودی) که
                // خودِ لینک بالاسطحی pointer می‌گیره؛ آکاردئون/موبایل عمداً
                // ساده می‌مونه (خودِ کلیک/باز‌شدن به‌جای pointer کافیه).
                // ادامه ۱۵۴ — از buildPointerAnimationCss (data-driven، بر
                // اساس pointerAnimation) استفاده می‌شه، نه ۴ شاخه‌ی هاردکد
                // قدیمی (که فقط یک انیمیشن ثابت به ازای هر pointer داشت).
                let pointerCss = '';
                if (!isCollapsedMode && pointer !== 'none') {
                    const base = `.pb-nm-${widget.id} .pb-nm-fly>.pb-nm-fly-item>.pb-nm-link`;
                    // ادامه ۱۵۹ — `.pb-nm-active` هم به state اضافه شد
                    // (canvas-live-parity با pbPointerAnimationCss سمت PHP،
                    // که همیشه هر دو سلکتور رو با هم می‌ده) — تا افکت Pointer
                    // روی لینک فعال هم دقیقاً مثل سایت منتشرشده اعمال بشه.
                    const state = `${base}:hover,${base}.pb-nm-active`;
                    pointerCss = buildPointerAnimationCss(base, state, pointer, pointerAnimation, { padX, pointerColor });
                }

                // ادامه ۱۶۳ — هاور پس‌زمینه/حاشیه‌ی خودِ دکمه (نه فقط رنگ
                // آیکون `<i>`) — چون خودِ `<button>` الان `background-color`/
                // `border` رو inline داره، بدون !important قانون هاور
                // هیچ‌وقت واقعی نمی‌شه (همون درسِ ادامه ۱۶۰/۱۶۱).
                const toggleBorderHoverCss = toggleBWHover > 0
                    ? `border:${toggleBWHover}${toggleBWHoverUnit} solid #e5e7eb!important;`
                    : (toggleBW > 0 ? 'border:none!important;' : '');
                const toggleHoverCss = (toggleColorHover ? `.pb-nm-${widget.id} [data-nm-toggle-btn]:hover i{color:${toggleColorHover}}` : '')
                    + ((toggleBgHover || toggleBorderHoverCss) ? `.pb-nm-${widget.id} [data-nm-toggle-btn]:hover{${toggleBgHover ? `background-color:${toggleBgHover}!important;` : ''}${toggleBorderHoverCss}}` : '');

                // 🐛 باگ واقعی (مستقیم با document.elementFromPoint تأیید شد
                // روی سایت منتشرشده، نه فقط هندسه): هر کانتینر ریشه یک
                // stacking context جدا با z-index:2 روی .pb-ci خودشه؛ چون
                // همه‌ی کانتینرهای ریشه همین مقدار رو دارن، ترتیب چیدمان
                // بین دو کانتینر متفاوت فقط با DOM order تعیین می‌شه — یعنی
                // یک کانتینر دیرتر (مثل فوتر) همیشه روی زیرمنوی یک کانتینر
                // زودتر می‌شینه، حتی با z-index:50 داخلی خودِ زیرمنو. ادامه
                // ۱۵۸ — رفعِ قبلی (`:has()`) با mouseenter/mouseleave خام
                // جایگزین شد (رجوع کن به کامنت داخل buildFlyoutItem) چون
                // `:has()` احتمالاً دلیل واقعی «قطع‌شدن وسط راه» بود.
                // ادامه ۱۶۰ — 🐛🔴 ریشه‌ی واقعیِ «هاور رنگ متن اصلاً کار
                // نمی‌کنه» (نه فقط توی کانواس، روی سایت منتشرشده هم):
                // هر `<a class="pb-nm-link">` همیشه `color:...` رو inline
                // داره (چه عادی چه فعال — هیچ‌وقت این پراپرتی از style
                // attribute غایب نیست). طبق همون کلاس باگ قدیمیِ مستندشده‌ی
                // این پروژه (ادامه ۲۱/۲۲: یک مقدار inline همیشه روی هر
                // قانون CSS خارجی غالبه، فارغ از specificity، مگر
                // `!important` داشته باشه)، این قانون بدون `!important`
                // هیچ‌وقت — نه یک‌بار — امکان غالب‌شدن روی رنگ inline رو
                // نداشت؛ دقیقاً همون چیزی که خطِ بالاش
                // (`.pb-nm-fly-item:hover>.pb-nm-fly-bridge`) از قبل درست
                // با `!important` رفع کرده بود، ولی این خط جا مونده بود.
                // ادامه ۱۶۷ — این قانون فقط وقتی کاربر واقعاً رنگ هاور
                // انتخاب کرده تولید می‌شه؛ وگرنه (پیش‌فرض جدید، خالی) هیچ
                // قانونی ساخته نمی‌شه — یعنی هیچ تغییر رنگی روی هاور
                // اتفاق نمی‌افته (رنگ inline عادی دست‌نخورده می‌مونه).
                const linkHoverRule = linkColorHover ? `.pb-nm-${widget.id} .pb-nm-link:hover{color:${linkColorHover}!important}` : '';
                const styleTag = `<style>
                    .pb-nm-${widget.id} .pb-nm-fly-item:hover>.pb-nm-fly-bridge{display:block!important}
                    ${linkHoverRule}
                    ${ddHoverCss}
                    ${dividerRule}
                    ${ddDividerRule}
                    ${pointerCss}
                    ${toggleHoverCss}
                </style>`;

                // ادامه ۱۵۹ — رفع ریشه‌ای «ساب‌منو توی کانواس با یک تکون
                // کوچیک موس بسته می‌شه» (کاربر: «توی صفحه اصلی درسته، توی
                // صفحه ادیت مشکل داره» — قانون canvas-live-parity، اکیداً
                // اولویت‌دار). ریشه: `.pb-widget-preview` (لایه‌ی مادر هر
                // پیش‌نمایش ویجت در کانواس) عمداً `pointer-events:none`
                // داره تا کلیک از روش رد بشه به انتخاب ویجت — این کلاس فقط
                // مخصوص کانواسه، روی سایت منتشرشده اصلاً وجود نداره. تا
                // امروز فقط تک‌تک <a>/دکمه‌های داخل منو `pointer-events:auto`
                // صریح داشتن، ولی خودِ لایه‌ی «پل» (.pb-nm-fly-bridge — دقیقاً
                // همون فاصله‌ی نامرئی بین لینک و زیرمنو) این override رو
                // نداشت؛ یعنی به‌محض این‌که موس از روی <a> به سمت زیرمنو حرکت
                // می‌کرد، لحظه‌ای که مختصات موس وارد ناحیه‌ی pointer-events:none
                // پل می‌شد، hit-testing از کل زیردرخت <a>/<li> عبور می‌کرد و
                // مستقیم می‌رفت پشت صحنه — یعنی :hover همون لحظه قطع می‌شد و
                // زیرمنو ناپدید می‌شد، دقیقاً همون «ناحیه‌ی مرده»ای که
                // مکانیزم bridge (ادامه ۱۵۵) قرار بود از اول حذفش کنه، فقط
                // این‌بار به‌خاطر یک لایه‌ی دیگه (pointer-events، نه margin).
                // رفع: pointer-events:auto مستقیم روی خودِ <nav> — چون
                // pointer-events ارثی‌ست، این باعث می‌شه *هر* فرزند عادیِ
                // <nav> (پل، زیرمنو، هر <a>ای) از همین‌جا auto رو ارث ببره،
                // نه none رو از .pb-widget-preview؛ دقیقاً همون چیزی که
                // سایت منتشرشده هم داره (اونجا اصلاً هیچ pointer-events:none
                // ای در کل زنجیره نیست).
                return `${styleTag}<nav class="pb-nm-${widget.id}" style="direction:rtl;position:relative;display:block;pointer-events:auto">${bodyHtml}</nav>`;
            }
            if (widget.widget === 'header-button') {
                const bg = c.bgColor || '#1967d2';
                const tc = c.textColor || '#ffffff';
                const px = c.paddingX || 20;
                const py = c.paddingY || 10;
                const fs = c.fontSize || 14;
                const radius = c.borderRadius || 8;
                const icon = c.icon ? `<i class="${c.icon}" style="margin-left:6px"></i>` : '';
                return `<a href="${c.url||'#'}" target="${c.target||'_self'}" style="display:inline-flex;align-items:center;white-space:nowrap;background:${bg};color:${tc};padding:${py}px ${px}px;border-radius:${radius}px;font-size:${fs}px;font-weight:600;text-decoration:none">${icon}${c.text||'دکمه هدر'}</a>`;
            }
            if (widget.widget === 'shop-pages') {
                // ادامه ۲۰۲۶-۰۹-۲۶ — بازطراحی کامل بعد از گزارش کاربر:
                // «منوی بازشو» اصلاً رفتار نداره (فقط یک راهنمای انتخاب
                // پیش‌فرضه) و ۵ گزینه‌ی دیگه باید **همون صفحه‌ی واقعی رو،
                // زنده، همون‌جا** نشون بدن — نه یک لینک کوچیک. طبق پاسخ
                // صریح کاربر به سؤال fork، این با یک <iframe> واقعی از
                // همون آدرس واقعی سایت پیاده شد (نه بازسازی مستقل محتوا) —
                // این‌جوری هم دقیقاً همون چیزیه که کاربر می‌بینه (فرم/جدول/
                // گالری با CSS+JS خودشون، بدون هیچ ریسک تداخلی) هم
                // canvas-live-parity رایگان به‌دست میاد (همون iframe/همون
                // آدرس، هم توی ادیتور هم روی سایت). آینه‌ی دقیق
                // pbRenderWidget()'s case 'shop-pages' در
                // _render_functions.blade.php — چون این ۴ آدرس ثابت‌ها (نه
                // پویا) هستن، همون‌جا هم مستقیم route() هارد‌کد شدن، اینجا
                // هم هارد‌کد مسیر واقعی (بدون route() سمت کلاینت).
                const spPaths = {
                    cart:         '/cart',
                    checkout:     '/checkout/address',
                    'track-order':'/track-order',
                    account:      '/account',
                };
                const spIframe = (src) => `<iframe src="${src}" style="width:100%;height:640px;border:0;display:block" loading="lazy"></iframe>`;
                const spType = c.pageType || 'dropdown';
                if (spType === 'dropdown') {
                    // این پیام فقط توی ادیتوره (این تابع فقط برای کانواسه) —
                    // طبق پاسخ صریح کاربر، روی سایت منتشرشده هیچی رندر
                    // نمی‌شه (رجوع کن به pbRenderWidget() سمت PHP).
                    return `<div style="border:2px dashed #d5d8dc;border-radius:6px;padding:16px;text-align:center;color:#94a3b8;font-size:12px">
                        <i class="ti ti-files" style="font-size:20px;display:block;margin-bottom:6px"></i>
                        یک برگه از دراپ‌داون «برگه» بالا انتخاب کنید
                    </div>`;
                }
                if (spType === 'single-product') {
                    // «محصول تکی» فقط وقتی واقعاً از باکس جستجو انتخاب شده
                    // باشه (slug همون لحظه‌ی انتخاب ذخیره شده) در دسترسه —
                    // این‌جا فقط پیش‌نمایش کاناسه، منبع واقعی/زنده PHP
                    // renderer است (که مستقیم از دیتابیس می‌خونه).
                    return (c.singleProductId && c.singleProductSlug)
                        ? spIframe('/shop/' + c.singleProductSlug)
                        : `<span style="display:inline-flex;align-items:center;gap:8px;color:#94a3b8;font-size:13px;padding:8px 4px"><i class="ti ti-shopping-bag" style="font-size:16px"></i>محصولی انتخاب نشده</span>`;
                }
                return spPaths[spType] ? spIframe(spPaths[spType]) : '';
            }

            return '';
        },

        renderChildrenHTML(container, depth = 0) {
            if (!container.children || container.children.length === 0) return '';
            const isRow = container.layout && (container.layout.direction || 'row') === 'row' && container.type !== 'grid';
            let html = '';
            container.children.forEach((child, index) => {
                const selClass = this.selected && this.selected.id === child.id ? 'pb-selected' : '';
                if (child.type === 'widget') {
                    html += `<div class="pb-widget-wrapper ${selClass}" data-container-id="${child.id}">
                        <div class="pb-widget-overlay"><div class="pb-overlay-label" style="color:#fff;font-size:11px">${this.widgetLabel(child)}</div></div>
                        <div class="pb-widget-preview">${this.renderWidgetHTML(child)}</div>
                    </div>`;
                } else {
                    const style = this.generateContainerStyle(child, this.activeBreakpoint);
                    const inner = this.renderChildrenHTML(child, depth + 1);
                    const emptyClass = (!child.children || child.children.length === 0) ? 'empty' : '';
                    html += `<div class="pb-container-wrapper ${selClass}" data-container-id="${child.id}" style="width:${(child.layout.width.value||100)+(child.layout.width.unit||'%')}">
                        <div class="pb-container-overlay">
                            <div class="pb-overlay-label"><span class="pb-drag-handle">&#10783;</span> ستون</div>
                            <div class="pb-overlay-actions">
                                <button class="pb-overlay-btn" onclick="window.pbAddChild('${child.id}')" title="افزودن فرزند">＋</button>
                                <button class="pb-overlay-btn" onclick="window.pbDuplicate('${child.id}')" title="تکثیر">⎘</button>
                                <button class="pb-overlay-btn pb-overlay-danger" onclick="window.pbDelete('${child.id}')" title="حذف">✕</button>
                            </div>
                        </div>
                        <div class="pb-container-inner" style="${style}">
                            <div class="pb-children-area ${emptyClass}" data-parent-id="${child.id}">
                                ${inner || '<span style="color:#94a3b8;font-size:11px">محتوا اینجا</span>'}
                            </div>
                        </div>
                    </div>`;
                }
                if (isRow && index < container.children.length - 1) {
                    const nextId = container.children[index + 1].id;
                    html += `<div class="pb-resize-handle" data-left-id="${child.id}" data-right-id="${nextId}" data-parent-id="${container.id}"></div>`;
                }
            });
            return html;
        },

        /**
         * ارسال درخواست فارسی کاربر به دستیار هوشمند و اعمال درخت containers
         * برگشتی روی بوم. تغییر با saveHistory() ثبت می‌شه، پس undo/پنل
         * «تاریخچه» کار می‌کنه. هیچ ذخیره‌ی خودکاری در DB انجام نمی‌شه —
         * کاربر مثل هر تغییر دیگه با «ذخیره»/«انتشار» ثبتش می‌کنه.
         *
         * @returns {Promise<void>}
         */
        async aiSend() {
            const prompt = (this.aiPrompt || '').trim();
            const url = window.PB_AI_AGENT_URL;
            if (!prompt || this.aiLoading || !url) return;
            this.aiMessages.push({ role: 'user', text: prompt });
            this.aiPrompt = '';
            this.aiLoading = true;
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                    // همیشه مدل لوکال Ollama — حتی اگه ANTHROPIC_API_KEY در .env باشه
                    // (بدون این، کنترلر با وجود کلید خودکار سراغ Claude می‌ره).
                    body: JSON.stringify({ prompt, containers: this.config.containers, provider: 'ollama' }),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.ok) {
                    const msg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'خطای نامشخص (' + res.status + ')');
                    this.aiMessages.push({ role: 'error', text: msg });
                    return;
                }
                const changed = Array.isArray(data.changes) && data.changes.length > 0;
                if (changed) {
                    this._dedupeIds(data.containers);
                    this._normalizeContainerDefaults(data.containers);
                    this.selected = null;
                    this.config.containers = data.containers;
                    this.saveHistory('دستیار هوشمند');
                }
                this.aiMessages.push({ role: 'assistant', text: data.note || (changed ? 'انجام شد.' : 'تغییری اعمال نشد.'), changes: data.changes || [] });
            } catch (e) {
                this.aiMessages.push({ role: 'error', text: 'خطا در ارتباط با سرور.' });
            } finally {
                this.aiLoading = false;
                this.$nextTick(() => { const el = document.getElementById('pb-ai-log'); if (el) el.scrollTop = el.scrollHeight; });
            }
        },

        // ── HISTORY ───────────────────────────────────────────
        // ادامه ۱۸۴ — `label` (اختیاری، پیش‌فرض «ویرایش شد») متن فارسیِ
        // نمایش‌داده‌شده توی پنل «تاریخچه» (مطابق Capture342، سطح نوع اکشن —
        // نه نام تک‌تک فیلد). هر ورودی تاریخچه حالا `{config, label}`ه، نه
        // فقط یک snapshot خام — undo()/redo()/jumpToHistory() همه از
        // `.config` می‌خونن.
        saveHistory(label = 'ویرایش شد') {
            const json = JSON.stringify(this.config);
            // Structural actions (add/delete/duplicate/reorder) call this
            // directly AND immediately, while the debounced config $watch
            // (900ms after the same mutation) also flags the identical state
            // as pending — without this check, both fire and push two
            // back-to-back entries for what is really one single edit,
            // wasting a slot in the 50-entry cap and making one undo click
            // land back on an unchanged no-op state instead of visibly
            // stepping back. Comparing against the current top of the stack
            // (not just "did something dispatch a call") is what actually
            // catches this, regardless of which of the two call sites fires
            // second.
            if (this.history.length && json === JSON.stringify(this.history[this.historyIndex].config)) {
                return;
            }
            const clone = JSON.parse(json);
            this.history = this.history.slice(0, this.historyIndex + 1);
            this.history.push({ config: clone, label });
            if (this.history.length > 50) this.history.shift();
            this.historyIndex = this.history.length - 1;
            // وقتی تغییر جدیدی ثبت شد، status رو به unsaved برگردون
            if (this.saveStatus === 'saved' || this.saveStatus === 'published') {
                this.saveStatus = 'idle';
                clearTimeout(this._saveStatusTimer);
            }

            // ⚠️ ادامه ۱۸۳ — تا امروز، اینجا (بعد از هر checkpoint تاریخچه —
            // یعنی هر اکشن ساختاری: افزودن/حذف/تکرار/جابجایی) یک `save()`
            // واقعی و فوری به سرور می‌زد (از ۲۰۲۶-۰۸-۲۵، برای دور زدن سقف
            // ۶۴KB سندِ beacon). این دقیقاً همون «ذخیره‌ی خودکار» بود که
            // کاربر گزارش داد هنوز فعاله — با وجود حذف `@change.window`/
            // `$watch`'s autoSave() در تغییرات قبلی همین session، این مسیر
            // (که کلاً جدا و نادیده گرفته شده بود) هر ساخت کانتینر/افزودن
            // ویجت/انتخاب تصویر رو همون لحظه مستقیم DB می‌نوشت — دقیقاً
            // طبق repro کاربر (کانتینر دوستونه → ذخیره؛ ویجت تصویر → ذخیره؛
            // انتخاب عکس → ذخیره). طبق تصمیم صریح کاربر («من میخوام هر
            // کاری که انجام دادم رو مرحله به مرحله به عقب برگردونم») این
            // فراخوانی کاملاً حذف شد — `saveHistory()` از این به بعد فقط
            // آرایه‌ی history رو (برای Undo/Redo واقعی) مدیریت می‌کنه، هیچ
            // درخواستی به سرور نمی‌زنه. محافظت در برابر crash همچنان از
            // طریق `saveLocalDraft()` (صدا زده‌شده از همون $watch('config')
            // که این تابع رو هم صدا می‌زنه، نه از داخل خودِ این تابع) انجام
            // می‌شه؛ ذخیره‌ی واقعی DB فقط با کلیک صریح «ذخیره»/«انتشار»/
            // Ctrl+S یا flushSaveBeacon (بستن/رفرش تب، طبق تصمیم کاربر).
        },

        // If the user is mid-way through the 900ms history debounce (see the
        // `config` $watch above) when they press undo/redo, that last edit
        // hasn't been committed to `history[]` yet — without this, pressing
        // undo right after a change would silently discard it instead of
        // stepping back through it (the checkpoint it should've landed on
        // never existed). Flushing it as a real checkpoint first makes "one
        // click" always mean "one step back from whatever I actually just
        // did," matching normal editor undo behavior.
        _flushPendingHistory() {
            if (this._historyDirty) {
                clearTimeout(this._historyDebounceTimer);
                this._historyDirty = false;
                this.saveHistory('تنظیمات ویرایش شد');
            }
        },

        undo() {
            // ⚠️ تشخیصی موقت (۲۰۲۶-۰۸-۲۶، ادامه ۱۰۶) — کاربر گزارش داد
            // حتی Ctrl+Z هم جابجایی کانتینر رو برنمی‌گردونه؛ این لاگ نشون
            // می‌ده قبل/بعد از undo، ترتیب واقعی کانتینرهای ریشه توی
            // history[] چیه — تا مشخص بشه undo واقعاً چیزی رو بازنمی‌گردونه،
            // یا چیزی رو برمی‌گردونه که خودش از قبل خراب بوده (یعنی چند
            // checkpoint خراب پشت‌سرهم توی history ثبت شده).
            const beforeIndex = this.historyIndex;
            const beforeOrder = this.history[this.historyIndex] ? this.history[this.historyIndex].config.containers.map(c => c.id) : null;
            this._flushPendingHistory();
            if (this.historyIndex > 0) {
                this.historyIndex--;
                this._isTimeTraveling = true;
                this.config = JSON.parse(JSON.stringify(this.history[this.historyIndex].config));
                this.renderGen++;
                this.selected = null;
                console.log('[pb-sortable] undo ' + JSON.stringify({
                    beforeIndex, afterIndex: this.historyIndex, historyLength: this.history.length,
                    beforeOrder, afterOrder: this.config.containers.map(c => c.id)
                }));
                this.$nextTick(() => { this._isTimeTraveling = false; this.refreshSortable(); this.refreshResize(); this.clearDragArtifacts(); });
            } else {
                console.log('[pb-sortable] undo — already at historyIndex 0, nothing to undo (historyLength=' + this.history.length + ')');
            }
        },

        redo() {
            // Deliberately NOT flushing a pending edit here the way undo()
            // does — redo() only makes sense against a branch that already
            // exists ahead of historyIndex; committing a pending edit first
            // would immediately truncate that exact branch (saveHistory()
            // always cuts anything past the current index), defeating the
            // redo the user just asked for. Just cancel the pending timer so
            // it can't fire later and clobber wherever redo lands instead.
            clearTimeout(this._historyDebounceTimer);
            this._historyDirty = false;
            if (this.historyIndex < this.history.length - 1) {
                this.historyIndex++;
                this._isTimeTraveling = true;
                this.config = JSON.parse(JSON.stringify(this.history[this.historyIndex].config));
                this.renderGen++;
                this.selected = null;
                this.$nextTick(() => { this._isTimeTraveling = false; this.refreshSortable(); this.refreshResize(); this.clearDragArtifacts(); });
            }
        },

        // ادامه ۱۸۴ — پرش مستقیم به یک نقطه‌ی مشخص از تاریخچه (کلیک روی
        // یک ردیف پنل «تاریخچه») — دقیقاً همون undo()/redo()، با این فرق
        // که می‌تونه چند قدم رو یک‌جا طی کنه (نه فقط یک قدم).
        jumpToHistory(index) {
            if (index < 0 || index >= this.history.length || index === this.historyIndex) return;
            this._flushPendingHistory();
            this.historyIndex = index;
            this._isTimeTraveling = true;
            this.config = JSON.parse(JSON.stringify(this.history[this.historyIndex].config));
            this.renderGen++;
            this.selected = null;
            this.showHistoryPanel = false;
            this.$nextTick(() => { this._isTimeTraveling = false; this.refreshSortable(); this.refreshResize(); this.clearDragArtifacts(); });
        },

        // Native HTML5 drag-and-drop (element panel) and SortableJS
        // (container reordering) both run on this page and toggle each
        // other on/off via s.option('disabled', ...) — a fast or
        // interrupted drag in that handoff can leave one of their transient
        // state classes stuck on a container after the drag has actually
        // ended: .pb-drop-active (native DnD hover hint, purple bg),
        // .pb-ghost/.pb-chosen/.pb-dragging (SortableJS's ghostClass/
        // chosenClass/dragClass — .pb-ghost's opacity:0.4 + light-lavender
        // background is what reads as "the container turned gray", and
        // compounds into a visibly darker tint on nested containers if it
        // gets stuck on both a parent and its child at once). Alpine's
        // x-for morphs/reuses DOM nodes on undo/redo rather than recreating
        // them, so any of these raw classList-added classes survive the
        // config swap. Called as a safety net after undo/redo and on every
        // dragend, when no drag should be in progress.
        clearDragArtifacts() {
            document.querySelectorAll('.pb-drop-active, .pb-ghost, .pb-chosen, .pb-dragging').forEach(el => {
                el.classList.remove('pb-drop-active', 'pb-ghost', 'pb-chosen', 'pb-dragging');
            });
            // خط نشانگر محل قرارگیری (پنل المان‌ها → کانواس، ۲۰۲۶-۰۸-۲۶) —
            // یک نقطه‌ی پاک‌سازی مشترک، دقیقاً مثل بقیه‌ی کلاس‌های بالا.
            const indicator = document.getElementById('pb-drop-indicator');
            if (indicator) indicator.style.display = 'none';
            // ادامه ۱۲۵ — باکس راهنمای جابجایی کانتینر (initSortable) هم
            // همین‌جا پاک می‌شه، تا اگه یک درگ وسط راه (مثلاً با undo/redo)
            // قطع بشه، باکس یتیم روی صفحه جا نمونه.
            const box = document.getElementById('pb-drop-box-indicator');
            if (box) box.style.display = 'none';
        },

        // ── SAVE / PUBLISH ────────────────────────────────────

        /** تنظیم وضعیت دکمه با auto-reset بعد از N ثانیه */
        _setSaveStatus(status, resetAfterMs = 3000) {
            this.saveStatus = status;
            clearTimeout(this._saveStatusTimer);
            if (resetAfterMs > 0) {
                this._saveStatusTimer = setTimeout(() => {
                    // فقط اگر تغییر جدیدی نداده باشن reset نشه به idle
                    if (!this.isDirty) this.saveStatus = 'idle';
                }, resetAfterMs);
            }
        },

        async save() {
            if (this.isSaving) { this._saveQueued = true; return; }
            this.isSaving = true;
            this._setSaveStatus('saving', 0);
            let ok = false;
            try {
                const res = await fetch(saveUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    body: JSON.stringify({ config: this.config, known_updated_at: this.knownUpdatedAt })
                });
                const data = await res.json();
                // 409 = PageBuilderController::save()'s optimistic-
                // concurrency check rejected this write — this tab's
                // config is based on an older server state than what's
                // actually there now (another tab/session saved more
                // recently). isDirty deliberately stays true: this tab's
                // in-memory edits are still real and unsaved, just refused
                // FOR NOW rather than silently overwriting whatever the
                // newer save contains. See the 2026-08-25 incident this
                // whole mechanism exists to prevent.
                if (!res.ok || data.conflict) {
                    this._setSaveStatus('idle', 0);
                    this.showToast(data.message || 'این صفحه توسط نشست دیگری تغییر کرده — صفحه را از نو باز کنید', 'error');
                    return;
                }
                if (data.updated_at) this.knownUpdatedAt = data.updated_at;
                this.isDirty = false;
                this._setSaveStatus('saved', 3000);
                this.showToast(data.message || 'ذخیره شد', 'success');
                // ادامه ۱۸۱ — ذخیره‌ی صریح موفق یعنی DB الان دقیقاً همین
                // config رو داره؛ پیش‌نویس محلی دیگه لازم نیست (و اگه
                // بمونه، دفعه‌ی بعد یک بنر «بازیابی» کاذب نشون می‌داد).
                try { localStorage.removeItem(this.draftKey); } catch (e) { /* noop */ }
                ok = true;
            } catch (e) {
                this._setSaveStatus('idle', 0);
                this.showToast('خطا در ذخیره‌سازی', 'error');
            } finally {
                this.isSaving = false;
                // فقط بعد از یک موفقیت واقعی دوباره اجرا کن — روی conflict/
                // error، retry فوری فقط toast رو تکراری نشون می‌ده بدون
                // فایده (چون knownUpdatedAt عوض نشده)؛ ویرایش بعدی کاربر یا
                // fallback debounce دو ثانیه‌ای خودش دوباره تلاش می‌کنه.
                if (this._saveQueued) {
                    this._saveQueued = false;
                    if (ok) this.save();
                }
            }
        },

        // ادامه ۱۸۱ — جایگزین autoSave()ی قدیمی (که هر تغییر رو با ۲ ثانیه
        // دیبانس مستقیم توی DB می‌نوشت). این سه تابع هیچ‌وقت درخواستی به
        // سرور نمی‌زنن — فقط localStorage، صرفاً برای محافظت در برابر
        // crash/بسته‌شدن ناگهانی تب (نه یک مسیر ذخیره‌ی واقعی).
        saveLocalDraft() {
            clearTimeout(this.draftSaveTimer);
            this.draftSaveTimer = setTimeout(() => {
                try {
                    localStorage.setItem(this.draftKey, JSON.stringify({ config: this.config, savedAt: Date.now() }));
                } catch (e) { /* localStorage پر/در دسترس نیست — بی‌خطر، فقط شبکه‌ی ایمنی از دست می‌ره */ }
            }, 1200);
        },
        restoreLocalDraft() {
            try {
                const raw = localStorage.getItem(this.draftKey);
                if (!raw) { this.showDraftBanner = false; return; }
                const draft = JSON.parse(raw);
                this.config = draft.config;
                this.renderGen++;
                this.saveHistory('پیش‌نویس محلی بازیابی شد');
                this.isDirty = true;
            } catch (e) {
                this.showToast('خطا در بازیابی پیش‌نویس', 'error');
            } finally {
                this.showDraftBanner = false;
            }
        },
        discardLocalDraft() {
            try { localStorage.removeItem(this.draftKey); } catch (e) { /* noop */ }
            this.showDraftBanner = false;
        },

        async publish() {
            if (this.isPublishing) return;
            this.isPublishing = true;
            this._setSaveStatus('publishing', 0);
            try {
                // اول ذخیره کن بدون تغییر status — same known_updated_at
                // concurrency check as save() itself (this used to be a
                // separate, un-guarded fetch that unconditionally cleared
                // isDirty regardless of whether the save actually
                // succeeded — same class of risk as the 2026-08-25
                // incident this whole mechanism exists to prevent).
                const saveRes = await fetch(saveUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    body: JSON.stringify({ config: this.config, known_updated_at: this.knownUpdatedAt })
                });
                const saveData = await saveRes.json();
                if (!saveRes.ok || saveData.conflict) {
                    this._setSaveStatus('idle', 0);
                    this.showToast(saveData.message || 'این صفحه توسط نشست دیگری تغییر کرده — صفحه را از نو باز کنید', 'error');
                    return;
                }
                if (saveData.updated_at) this.knownUpdatedAt = saveData.updated_at;
                this.isDirty = false;
                try { localStorage.removeItem(this.draftKey); } catch (e) { /* noop */ }

                const res = await fetch(publishUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
                });
                const data = await res.json();
                // ادامه ۱۷۱ — همون sync ای که برای save() انجام می‌شه، این‌جا
                // هم لازمه: publish() سمت سرور خودش updated_at رو بمب می‌زنه
                // (وضعیت status عوض می‌شه)، پس اگه اینجا sync نشه، هر save
                // بعدی (حتی خیلی زود) با یک ۴۰۹ conflict کاذب رد می‌شد.
                if (data.updated_at) this.knownUpdatedAt = data.updated_at;
                this._setSaveStatus('published', 4000);
                this.showToast(data.message || 'منتشر شد', 'success');
            } catch (e) {
                this._setSaveStatus('idle', 0);
                this.showToast('خطا در انتشار', 'error');
            } finally {
                this.isPublishing = false;
                // ادامه ۱۸۲ — همون صفِ `_saveQueued` که save() خودش برای
                // فراخوانی‌های هم‌زمانش چک می‌کنه؛ اگه حین انتشار یک اکشن
                // ساختاری (افزودن/حذف/...) پیش اومده بود، saveHistory() به‌جای
                // گم‌کردنش صفش کرده — اینجا هم باید چک بشه، وگرنه همون‌کلاس
                // باگ (یک ذخیره‌ی گم‌شده‌ی بی‌صدا) این‌بار بعد از publish رخ می‌داد.
                if (this._saveQueued && !this.isSaving) {
                    this._saveQueued = false;
                    this.save();
                }
            }
        },

        // ادامه ۱۷۲ — wrapper دکمه‌ی «انتشار» توی تولبار (نه خودِ publish()،
        // که هیچ‌وقت نباید مستقیم باعث ناوبری بشه — این تابع تنها از کلیک
        // صریح کاربر روی دکمه صدا زده می‌شه، نه از هیچ مسیر خودکار دیگه‌ای).
        // طبق تأیید صریح کاربر: فقط «انتشار» (نه «ذخیره») باید خودکار به
        // صفحه‌ای که ویجت شبکه‌حلقه روشه برگرده — چون «ذخیره» معمولاً یک
        // checkpoint میانیه، نه پایان کار روی الگو.
        async publishAndReturn() {
            await this.publish();
            if (this.returnUrl && this.saveStatus === 'published') {
                window.location.href = this.returnUrl;
            }
        },

        showToast(message, type = 'success') {
            this.toast = { show: true, message, type };
            setTimeout(() => this.toast.show = false, 3000);
        },

        // ── HELPERS ───────────────────────────────────────────
        // طبق قانون دائمی «فقط یک آکاردئون هم‌گروه باز» (بالای همین
        // فایل، کنار ACCORDION_GROUPS): وقتی داریم یک آکاردئون رو *باز*
        // می‌کنیم و اون کلید عضو یکی از گروه‌های واقعی است، بقیه‌ی
        // اعضای همون گروه رو صریح می‌بندیم. کلیدهای بدون گروه (disclosure
        // های تکی مثل partStyleTypoAdvanced) دقیقاً همون toggle ساده‌ی
        // قدیمی رو می‌گیرن — رفتارشون کاملاً دست‌نخورده می‌مونه.
        toggleSection(key) {
            const willOpen = !this.activeSidebarSections[key];
            if (willOpen) {
                const group = this.ACCORDION_GROUPS.find(g => g.includes(key));
                if (group) {
                    group.forEach(k => { if (k !== key) this.activeSidebarSections[k] = false; });
                }
                // تب استایل: همه‌ی آکاردئون‌های سطح اولِ همین پنل یک گروه‌اند (آکاردئون‌های خود ویجت +
                // پس‌زمینه/روکش/حاشیه/جدا کننده/رنگ لینک‌ها) — حتی اگر در ACCORDION_GROUPS جدا ثبت شده باشند.
                if (this.activeTab === 'style') {
                    const styleKeys = this.styleAccordionKeys();
                    if (styleKeys.includes(key)) {
                        styleKeys.forEach(k => { if (k !== key) this.activeSidebarSections[k] = false; });
                    }
                }
            }
            this.activeSidebarSections[key] = willOpen;
        },

        /**
         * کلید آکاردئون‌های سطح اولِ تب استایل، به ترتیب DOM (فقط آن‌هایی که الان رندر شده‌اند و دیده می‌شوند).
         * سرآکاردئونی که داخل بدنه‌ی آکاردئون دیگری است (زیربخش) حساب نمی‌شود.
         *
         * @returns {string[]}
         */
        styleAccordionKeys() {
            const root = document.querySelector('[data-pb-style-root]');
            if (!root) return [];
            const keys = [];
            root.querySelectorAll('.pb-accordion-header').forEach((h) => {
                const body = h.parentElement ? h.parentElement.closest('.pb-accordion-body') : null;
                if (body && root.contains(body)) return;
                if (!h.getClientRects().length) return;
                const m = /toggleSection\('([^']+)'\)/.exec(h.getAttribute('@click') || h.getAttribute('x-on:click') || '');
                if (m && !keys.includes(m[1])) keys.push(m[1]);
            });
            return keys;
        },

        /**
         * آکاردئون‌های مشترک تب استایل (RULES.md ۳.۵، دستور کاربر ۲۰۲۶-۱۲-۰۹): پس‌زمینه، روکش پس‌زمینه، حاشیه و
         * جدا کننده برای همه‌ی ویجت‌ها؛ «رنگ لینک‌ها» فقط وقتی خودِ ویجت لینک دارد (STYLE_LINK_WIDGETS).
         * «حاشیه»ی دکمه و «رنگ لینک‌ها»ی متن نسخه‌ی خودشان را در همان جایگاه دارند (index.blade.php).
         *
         * @param {'background'|'overlay'|'border'|'divider'|'kit'} part
         * @returns {boolean}
         */
        styleKitShows(part) {
            const s = this.selected;
            if (!s || s.type !== 'widget') return true;
            // جدول قیمت: «پس‌زمینه»ی خودِ کارت جای مشترک را می‌گیرد (تصمیم کاربر ۲۰۲۶-۱۲-۰۹، price-table-style part=background)
            // پنل کناری: «پیش زمینه»ی خودش (همان داده) جای «پس‌زمینه» و «حاشیه»ی مشترک را می‌گیرد (تصمیم کاربر ۲۰۲۶-۱۲-۰۹)
            if (part === 'background') return s.widget !== 'price-table' && s.widget !== 'off-canvas';
            if (part === 'border') return s.widget !== 'button' && s.widget !== 'off-canvas';
            if (part === 'kit') return s.widget !== 'richtext' && STYLE_LINK_WIDGETS.includes(s.widget);
            return true;
        },

        /** قانون تب استایل: اولین آکاردئون باز، بقیه بسته. */
        openFirstStyleAccordion() {
            if (this.activeTab !== 'style') return;
            this.styleAccordionKeys().forEach((k, i) => { this.activeSidebarSections[k] = i === 0; });
        },

        setPaddingLinked(value, unit) {
            if (this.selected.style.padding.linked) {
                ['top', 'right', 'bottom', 'left'].forEach(s => this.selected.style.padding[s] = parseInt(value) || 0);
            }
        },

        setMarginLinked(value, unit) {
            if (this.selected.style.margin.linked) {
                ['top', 'right', 'bottom', 'left'].forEach(s => this.selected.style.margin[s] = parseInt(value) || 0);
            }
        },

        // 🐛 باگ واقعی پیدا شد حین آماده‌سازی خط راهنما (۲۰۲۶-۰۸-۲۶، قبل از
        // هر تست زنده‌ی درگ) — کانواس ریشه (#pb-canvas) اصلاً display:flex
        // نداره (خودِ `getComputedStyle` تأیید کرد: display:'block',
        // flexDirection:'row' — یعنی مقدار row فقط پیش‌فرض مشخصات CSSه،
        // نه یک flex-direction واقعی، چون این المان اصلاً flex container
        // نیست). چیدمان واقعی کانتینرهای ریشه (هر کدوم داخل یک
        // .pb-root-fragment، پشت‌سرهم به‌صورت بلوک عمودی چیده می‌شن) کاملاً
        // عمودیه. تابع `direction` قدیمی initSortable() (که فقط
        // flexDirection رو می‌خوند، بدون چک display) دقیقاً همین‌جا اشتباه
        // می‌کرد: برای کل لیست کانتینرهای ریشه 'horizontal' برمی‌گردوند،
        // در حالی که واقعاً 'vertical' بود — این به‌احتمال زیاد ریشه‌ی
        // واقعی دو نشونه‌ی تازه‌ی کاربره («وسط درگ رها می‌شه»، «فقط چپ
        // میره نه راست»)، چون کل ریاضیات swap-zone سورتبل روی محور اشتباه
        // اجرا می‌شد. رفع: هر تشخیص جهت (هم config خودِ Sortable هم خط
        // راهنما) اول display رو چک می‌کنه؛ فقط وقتی واقعاً flex/inline-flex
        // باشه به flexDirection اعتماد می‌کنه، وگرنه (هر بلوک معمولی —
        // مثل خودِ #pb-canvas) قطعی 'vertical' برمی‌گردونه.
        getListAxis(list) {
            if (!list) return 'vertical';
            const cs = getComputedStyle(list);
            if (cs.display !== 'flex' && cs.display !== 'inline-flex') return 'vertical';
            return (cs.flexDirection === 'row' || cs.flexDirection === 'row-reverse') ? 'horizontal' : 'vertical';
        },

        // خط نشانگر محل قرارگیری (۲۰۲۶-۰۸-۲۶) — یک <div> ثابت
        // (position:fixed) که روی هر حرکت درگ دوباره موقعیت‌دهی می‌شه؛
        // هیچ‌وقت عضو واقعی DOM کانواس نیست، هیچ اثری روی چیدمان واقعی
        // نداره. اولش فقط برای درگ از پنل المان‌ها بود (initElementPanelDrag)؛
        // به متدهای مشترک تبدیل شد تا initSortable() (جابجایی کانتینر/ویجت
        // موجود) هم همون خط رو نشون بده — درخواست صریح کاربر که «هر دو
        // حالت درگ» یک راهنمای بصری یکسان داشته باشن.
        ensureDropIndicator() {
            if (!this._dropIndicatorEl || !document.body.contains(this._dropIndicatorEl)) {
                this._dropIndicatorEl = document.createElement('div');
                this._dropIndicatorEl.id = 'pb-drop-indicator';
                // ادامه ۱۲۴ — کاربر خواست ضخیم‌تر/واضح‌تر بشه. رنگ از
                // آبی عمومی #60a5fa به accent اصلی خودِ پروژه (#1967d2،
                // طبق «UI / رنگ‌بندی» بالای همین فایل CLAUDE.md) تغییر
                // کرد؛ opacity کامل (نه ۰.۸۵) و سایه‌ی قوی‌تر برای وضوح
                // بیشتر. ضخامت واقعی (۴px) توی showDropIndicatorLine
                // پایین‌تر تنظیم می‌شه، نه اینجا.
                this._dropIndicatorEl.style.cssText = 'position:fixed;background:#1967d2;opacity:1;border-radius:4px;pointer-events:none;z-index:99999;display:none;box-shadow:0 0 10px rgba(25,103,210,0.8);';
                document.body.appendChild(this._dropIndicatorEl);
            }
            return this._dropIndicatorEl;
        },
        showDropIndicatorLine(line) {
            // ادامه ۱۲۴ — ضخامت از ۴px به ۸px (دو برابر) طبق درخواست
            // صریح کاربر برای وضوح بیشتر به‌عنوان راهنمای بصری.
            const THICK = 8;
            const el = this.ensureDropIndicator();
            if (line.vertical) {
                el.style.left = (line.x - THICK / 2) + 'px';
                el.style.top = line.top + 'px';
                el.style.width = THICK + 'px';
                el.style.height = Math.max(0, line.bottom - line.top) + 'px';
            } else {
                el.style.left = line.left + 'px';
                el.style.top = (line.y - THICK / 2) + 'px';
                el.style.width = Math.max(0, line.right - line.left) + 'px';
                el.style.height = THICK + 'px';
            }
            el.style.display = 'block';
        },
        hideDropIndicatorLine() {
            if (this._dropIndicatorEl) this._dropIndicatorEl.style.display = 'none';
        },
        // باکس راهنمای جابجایی کانتینر (ادامه ۱۲۵) — یک المان جدا از
        // خط نازک بالا (که هنوز فقط برای افت از پنل المان‌ها استفاده
        // می‌شه؛ دست‌نخورده موند تا اون مسیر تست‌شده خراب نشه). طبق
        // درخواست صریح کاربر («همون اندازه‌ای که کانتینر هست، با رنگ
        // آبی که کمی ترنسپرنسی داره، جای بعد از رها شدن خودش رو نشون
        // بده»): یک مستطیل توپر و نیمه‌شفاف، دقیقاً هم‌اندازه‌ی خودِ
        // کانتینری که در حال کشیدنه (از onStart، `this._draggedSize`).
        ensureDropBoxIndicator() {
            if (!this._dropBoxEl || !document.body.contains(this._dropBoxEl)) {
                this._dropBoxEl = document.createElement('div');
                this._dropBoxEl.id = 'pb-drop-box-indicator';
                this._dropBoxEl.style.cssText = 'position:fixed;background:rgba(25,103,210,0.28);border:2px solid #1967d2;border-radius:6px;pointer-events:none;z-index:99999;display:none;box-shadow:0 0 14px rgba(25,103,210,0.45);';
                document.body.appendChild(this._dropBoxEl);
            }
            return this._dropBoxEl;
        },
        showDropIndicatorBox(box) {
            const el = this.ensureDropBoxIndicator();
            el.style.left = box.left + 'px';
            el.style.top = box.top + 'px';
            el.style.width = Math.max(0, box.width) + 'px';
            el.style.height = Math.max(0, box.height) + 'px';
            el.style.display = 'block';
        },
        hideDropIndicatorBox() {
            if (this._dropBoxEl) this._dropBoxEl.style.display = 'none';
        },
        // نسخه‌ی SortableJS همون خط راهنما — بر خلاف computeDropPosition
        // (که مختصات خام ماوس رو می‌گیره)، اینجا از evt.related/willInsertAfter
        // خودِ SortableJS استفاده می‌کنیم (چیزی که موتور fallback داخلی‌ش
        // موقع onMove از قبل محاسبه کرده). چون willInsertAfter یک مفهوم
        // «ترتیب DOM» است (نه یک جهت بصری)، برای ردیف‌های افقی باید دقیقاً
        // مثل computeDropPosition جهت واقعی راست‌به‌چپ/چپ‌به‌راست رو تجربی
        // (با مقایسه‌ی اولین/آخرین فرزند) تشخیص بدیم، نه فرض کنیم.
        // 🐛🔴 ادامه ۱۲۳ — رفع نهایی «همیشه ته لیست می‌شینه». تأیید شد
        // (با ابزار داخلی خودِ SortableJS، `Sortable.utils.index`) که
        // شمارش لیست کاملاً درسته و هیچ عضو اضافه‌ای نیست — یعنی مشکل
        // اصلاً در شمارش نبود. با جست‌وجوی گزارش‌های خودِ کتابخونه‌ی
        // SortableJS (چند issue واقعی روی گیت‌هابش) تأیید شد این یک
        // محدودیت شناخته‌شده‌ی خودِ کتابخونه‌ست: `evt.oldIndex`/`newIndex`
        // کل بچه‌های خام DOM (شامل `<template>`های خودِ Alpine) رو
        // می‌شمرن، نه فقط عناصر واقعاً قابل‌جابجایی — یعنی این دو عدد از
        // اول بی‌معنی بودن؛ ولی چون `syncOrderFromDOM()` اصلاً از این دو
        // عدد استفاده نمی‌کرد (مستقیم از DOM واقعی می‌خوند)، این خودش
        // توضیح‌دهنده‌ی «همیشه ته لیست» نبود — فقط یک ردِ گمراه‌کننده بود.
        // ریشه‌ی واقعی: موتور داخلی swap-preview خودِ SortableJS (حتی با
        // مقادیر پیش‌فرض، بعد از حذف تنظیمات حدسی ادامه ۱۱۶)، توی این
        // چیدمان خاص (RTL، بدون gap، `forceFallback`)، تصمیم نهایی‌ش رو
        // (جایی که واقعاً DOM رو دستکاری می‌کنه) گاهی با آخرین راهنمای
        // onMove که ما می‌بینیم یکی نیست — یعنی حتی خودِ DOM نهایی (نه
        // فقط عدد گزارش‌شده) می‌تونه غلط باشه، و `syncOrderFromDOM()`
        // فقط این DOM غلط رو با وفاداری کامل می‌خوند و ذخیره می‌کرد.
        //
        // رفع: به‌جای اعتماد به تصمیم نهایی SortableJS، موقعیت رهاسازی
        // مستقیماً از روی مختصات واقعی موس محاسبه می‌شه — دقیقاً همون
        // الگوریتم هندسی‌ای که برای خط راهنمای آبی (بالا) و برای افت از
        // پنل المان‌ها (`computeDropPosition`، پایین‌تر) قبلاً تأیید و
        // تست شده — و مستقیماً خودمون آرایه‌ی دیتا رو جابجا می‌کنیم.
        // SortableJS از این به بعد فقط مسئول جلوه‌ی بصری کشیدن (ghost،
        // نشون‌دادن اینکه درگ در جریانه) می‌مونه، نه تصمیم نهایی.
        // ادامه ۱۲۴ — کاربر تأیید کرد رفع ادامه ۱۲۳ جای نشستن نهایی رو
        // درست کرده، ولی خودِ خط راهنما هنوز حین کشیدن می‌پرید. دلیلش:
        // خط راهنما هنوز از `computeSortableDropLine` می‌اومد که به
        // `evt.related`/`evt.willInsertAfter` خودِ SortableJS وابسته‌ست —
        // دقیقاً همون سیگنال ناپایدار/نوسانی که ادامه ۱۲۳ برای *نتیجه‌ی
        // نهایی* دیگه بهش اعتماد نکرد، ولی خطِ *بصری* همچنان داشت. الان
        // این تابع هم ایندکس هم مختصات خط راهنما رو با هم، از یک منبع
        // واحد و پایدار (فقط مختصات واقعی موس) برمی‌گردونه — دیگه هیچ‌جای
        // این مسیر (نه نتیجه‌ی نهایی، نه خودِ خط) به evt.related/willInsertAfter
        // وابسته نیست، پس هر دو دقیقاً هم‌زمان و بدون تناقض حرکت می‌کنن.
        computeManualDropIndex(listEl, draggedId, clientX, clientY) {
            const kids = Array.from(listEl.children).filter(
                el => el.hasAttribute && el.hasAttribute('data-container-id') && el.getAttribute('data-container-id') !== draggedId
            );
            // ادامه ۱۲۵ — اندازه‌ی خودِ باکس راهنما همیشه از روی خودِ
            // کانتینری که در حال کشیدنشیم میاد (ثبت‌شده در onStart)، نه
            // از روی همسایه‌ها — این دقیقاً همون چیزیه که کاربر خواسته:
            // «همون اندازه‌ای که کانتینر هست». اگه به هر دلیلی هنوز ثبت
            // نشده باشه (حالت لبه‌ای/دفاعی)، یک مقدار fallback کوچیک.
            const size = this._draggedSize || { width: 60, height: 60 };
            const boxAt = (centerX, centerY) => ({
                left: centerX - size.width / 2,
                top: centerY - size.height / 2,
                width: size.width,
                height: size.height
            });
            // ادامه ۱۲۶ — فیلد debug (فقط برای لاگ تشخیصی، هیچ‌جای منطق
            // واقعی ازش استفاده نمی‌کنه) اضافه شد تا اگه نامتقارنی
            // چپ/راست بعد از رفع «onMove همیشه false» هم باقی موند،
            // دیتای واقعی کافی برای پیدا کردن ریشه‌ی بعدی در دسترس باشه —
            // بدون نیاز به یک دور دیگه اضافه‌کردن لاگ و صبر برای build/تست.
            if (kids.length === 0) {
                const r = listEl.getBoundingClientRect();
                return { index: 0, box: boxAt((r.left + r.right) / 2, (r.top + r.bottom) / 2), debug: { isRow: null, kidsCount: 0, rowGoesRightToLeft: null } };
            }
            const isRow = this.getListAxis(listEl) === 'horizontal';
            if (isRow) {
                let rowGoesRightToLeft = true;
                if (kids.length > 1) {
                    const firstR = kids[0].getBoundingClientRect();
                    const lastR = kids[kids.length - 1].getBoundingClientRect();
                    rowGoesRightToLeft = ((firstR.left + firstR.right) / 2) > ((lastR.left + lastR.right) / 2);
                }
                for (let i = 0; i < kids.length; i++) {
                    const r = kids[i].getBoundingClientRect();
                    const mid = (r.left + r.right) / 2;
                    const before = rowGoesRightToLeft ? (clientX > mid) : (clientX < mid);
                    if (before) {
                        const lineX = rowGoesRightToLeft ? r.right : r.left;
                        return { index: i, box: boxAt(lineX, (r.top + r.bottom) / 2), debug: { isRow: true, kidsCount: kids.length, rowGoesRightToLeft, matchedAt: i } };
                    }
                }
                const lastR = kids[kids.length - 1].getBoundingClientRect();
                const lineX = rowGoesRightToLeft ? lastR.left : lastR.right;
                return { index: kids.length, box: boxAt(lineX, (lastR.top + lastR.bottom) / 2), debug: { isRow: true, kidsCount: kids.length, rowGoesRightToLeft, matchedAt: 'after-last' } };
            }
            for (let i = 0; i < kids.length; i++) {
                const r = kids[i].getBoundingClientRect();
                const mid = (r.top + r.bottom) / 2;
                if (clientY < mid) {
                    return { index: i, box: boxAt((r.left + r.right) / 2, r.top), debug: { isRow: false, kidsCount: kids.length, matchedAt: i } };
                }
            }
            const lastR = kids[kids.length - 1].getBoundingClientRect();
            return { index: kids.length, box: boxAt((lastR.left + lastR.right) / 2, lastR.bottom), debug: { isRow: false, kidsCount: kids.length, matchedAt: 'after-last' } };
        },

        // نگاشت یک عنصر لیست (`.pb-children-area` یا خودِ `#pb-canvas`)
        // به آرایه‌ی واقعی دیتا که فرزندهاش رو نگه می‌داره — برای هر دو
        // مسیر (ریشه/تودرتو) که computeManualDropIndex/onEnd لازم دارن.
        getArrayForListEl(listEl) {
            if (!listEl) return null;
            if (listEl.id === 'pb-canvas') return this.config.containers;
            const parentId = listEl.dataset && listEl.dataset.parentId;
            if (!parentId) return null;
            const parent = this.findContainer(parentId);
            return parent ? parent.children : null;
        },

        computeSortableDropLine(evt) {
            if (!evt.related || !evt.to) return null;
            const list = evt.to;
            const isRow = this.getListAxis(list) === 'horizontal';
            const r = evt.related.getBoundingClientRect();
            if (isRow) {
                const kids = Array.from(list.children).filter(el => el.hasAttribute('data-container-id') && el !== evt.dragged);
                let rowGoesRightToLeft = true;
                if (kids.length > 1) {
                    const firstR = kids[0].getBoundingClientRect();
                    const lastR = kids[kids.length - 1].getBoundingClientRect();
                    rowGoesRightToLeft = ((firstR.left + firstR.right) / 2) > ((lastR.left + lastR.right) / 2);
                }
                const lineX = evt.willInsertAfter
                    ? (rowGoesRightToLeft ? r.left : r.right)
                    : (rowGoesRightToLeft ? r.right : r.left);
                return { vertical: true, x: lineX, top: r.top, bottom: r.bottom };
            }
            const lineY = evt.willInsertAfter ? r.bottom : r.top;
            return { vertical: false, y: lineY, left: r.left, right: r.right };
        },

        // ── ELEMENT PANEL DRAG ────────────────────────────────
        initElementPanelDrag() {
            if (this._panelDragInitialized) return;
            this._panelDragInitialized = true;

            const self = this;
            let draggedWidgetType = null;

            // منبع واحد محاسبه‌ی محل افت — هم برای نشون‌دادن خط زنده‌ی
            // dragover هم برای تصمیم واقعی insert در drop استفاده می‌شه
            // (قبلاً resolveDropIndex نامیده می‌شد، این‌بار علاوه‌بر ایندکس
            // خط تصویری هم برمی‌گردونه). همون منطق RTL-aware که برای رفع
            // «افزودن ویجت همیشه آخر لیست می‌رفت» ساخته شد — تشخیص جهت
            // واقعی رندرشده از موقعیت خودِ اولین/آخرین فرزند، نه حدس از
            // روی CSS.
            const computeDropPosition = (childrenArea, clientX, clientY) => {
                const kids = Array.from(childrenArea.children).filter(el => el.hasAttribute('data-container-id'));
                if (kids.length === 0) {
                    const r = childrenArea.getBoundingClientRect();
                    return { index: 0, line: { vertical: false, y: r.top, left: r.left, right: r.right } };
                }
                const dir = getComputedStyle(childrenArea).flexDirection;
                const isRow = dir === 'row' || dir === 'row-reverse';
                let rowGoesRightToLeft = true;
                if (isRow && kids.length > 1) {
                    const firstR = kids[0].getBoundingClientRect();
                    const lastR = kids[kids.length - 1].getBoundingClientRect();
                    rowGoesRightToLeft = ((firstR.left + firstR.right) / 2) > ((lastR.left + lastR.right) / 2);
                }
                for (let i = 0; i < kids.length; i++) {
                    const r = kids[i].getBoundingClientRect();
                    if (isRow) {
                        const mid = (r.left + r.right) / 2;
                        const before = rowGoesRightToLeft ? (clientX > mid) : (clientX < mid);
                        if (before) {
                            const lineX = rowGoesRightToLeft ? r.right : r.left;
                            return { index: i, line: { vertical: true, x: lineX, top: r.top, bottom: r.bottom } };
                        }
                    } else {
                        const mid = (r.top + r.bottom) / 2;
                        if (clientY < mid) {
                            return { index: i, line: { vertical: false, y: r.top, left: r.left, right: r.right } };
                        }
                    }
                }
                const lastR = kids[kids.length - 1].getBoundingClientRect();
                if (isRow) {
                    const lineX = rowGoesRightToLeft ? lastR.left : lastR.right;
                    return { index: kids.length, line: { vertical: true, x: lineX, top: lastR.top, bottom: lastR.bottom } };
                }
                return { index: kids.length, line: { vertical: false, y: lastR.bottom, left: lastR.left, right: lastR.right } };
            };

            document.querySelectorAll('#pb-panel-elements .pb-element-item').forEach(item => {
                item.addEventListener('dragstart', (e) => {
                    self.clearDragArtifacts();
                    draggedWidgetType = item.getAttribute('data-widget-type');
                    e.dataTransfer.effectAllowed = 'copy';
                    e.dataTransfer.setData('text/widget', draggedWidgetType);
                    if (window.__pbSortableInstances) {
                        window.__pbSortableInstances.forEach(s => { try { s.option('disabled', true); } catch(ex){} });
                    }
                });
                item.addEventListener('dragend', () => {
                    draggedWidgetType = null;
                    if (window.__pbSortableInstances) {
                        window.__pbSortableInstances.forEach(s => { try { s.option('disabled', false); } catch(ex){} });
                    }
                    self.clearDragArtifacts();
                });
            });

            // Safety net (capture phase, same pattern as BUG-01's context-menu
            // fix): native dragenter/dragleave firing order is unreliable
            // across nested/overlapping drop targets, so a fast or
            // interrupted drag can leave .pb-drop-active stuck on a
            // container even when the per-item 'dragend' above fires
            // normally on some other element. This document-level listener
            // guarantees cleanup regardless of which element the browser's
            // dragend actually lands on.
            document.addEventListener('dragend', () => self.clearDragArtifacts(), true);

            const canvas = document.getElementById('pb-canvas');
            if (!canvas) return;

            canvas.addEventListener('dragover', (e) => {
                if (!draggedWidgetType) return;
                const dropZone = e.target.closest('.pb-children-area, .pb-container-inner');
                if (dropZone) {
                    e.preventDefault();
                    e.dataTransfer.dropEffect = 'copy';
                    document.querySelectorAll('.pb-drop-active').forEach(el => el.classList.remove('pb-drop-active'));
                    dropZone.classList.add('pb-drop-active');
                    // خط نشانگر زنده — فقط برای ویجت‌های واقعی (نه container/
                    // grid، که popup باز می‌کنن، موقعیت دقیق معنی نداره).
                    if (draggedWidgetType !== 'container' && draggedWidgetType !== 'grid') {
                        const childrenArea = dropZone.classList.contains('pb-children-area') ? dropZone : dropZone.querySelector('.pb-children-area');
                        if (childrenArea) {
                            const pos = computeDropPosition(childrenArea, e.clientX, e.clientY);
                            self.showDropIndicatorLine(pos.line);
                        } else {
                            self.hideDropIndicatorLine();
                        }
                    } else {
                        self.hideDropIndicatorLine();
                    }
                } else if (e.target.closest('#pb-canvas') && (draggedWidgetType === 'container' || draggedWidgetType === 'grid' || draggedWidgetType === 'loop-grid' || draggedWidgetType === 'loop-carousel' || self.config.containers.length === 0)) {
                    // Fully empty canvas has no .pb-children-area yet for any
                    // widget type to land in — allow the drop directly on
                    // #pb-canvas (the drop-zone markup lives there) so the
                    // 'drop' handler's empty-canvas branch below can run.
                    e.preventDefault();
                    e.dataTransfer.dropEffect = 'copy';
                    self.hideDropIndicatorLine();
                } else {
                    self.hideDropIndicatorLine();
                }
            });

            canvas.addEventListener('dragleave', (e) => {
                const dropZone = e.target.closest('.pb-children-area, .pb-container-inner');
                if (dropZone && !dropZone.contains(e.relatedTarget)) {
                    dropZone.classList.remove('pb-drop-active');
                    self.hideDropIndicatorLine();
                }
            });

            canvas.addEventListener('drop', (e) => {
                if (!draggedWidgetType) return;
                const type = draggedWidgetType;
                draggedWidgetType = null;
                e.preventDefault();
                e.stopPropagation();
                document.querySelectorAll('.pb-drop-active').forEach(el => el.classList.remove('pb-drop-active'));
                self.hideDropIndicatorLine();

                // Empty-canvas auto-container: ANY widget (or the 'container'
                // element itself) dropped directly on a fully empty canvas
                // skips the structure picker entirely — single-column flex
                // container (same shape as the 'c100' preset), dropped
                // widget goes straight inside its one column, no popup.
                // 'grid' gets its own branch here (not folded into the
                // widget-push path below) since defaultWidget('grid') isn't
                // a real widget content type — dropping Grid on an empty
                // canvas creates a real grid container directly, same as
                // dropping it with existing siblings does via addGrid().
                if (self.config.containers.length === 0 && type === 'grid') {
                    const newGrid = self.defaultGrid();
                    self.config.containers.push(newGrid);
                    self.saveHistory('شبکه (Grid) افزوده‌شده');
                    self.isDirty = true;
                    self.refreshSortable();
                    self.$nextTick(() => self.selectContainer(newGrid.id));
                    if (typeof window.pbOpenEditTab === 'function') window.pbOpenEditTab();
                    return;
                }
                // ادامه ۱۴۵ — «شبکه حلقه» عیناً همون رفتار «شبکه‌ای» رو
                // روی کانواس کاملاً خالی می‌گیره (بدون preset، مستقیم).
                if (self.config.containers.length === 0 && type === 'loop-grid') {
                    self.addLoopGrid(null);
                    self.$nextTick(() => { if (typeof window.pbOpenEditTab === 'function') window.pbOpenEditTab(); });
                    return;
                }
                if (self.config.containers.length === 0 && type === 'loop-carousel') {
                    self.addLoopCarousel(null);
                    self.$nextTick(() => { if (typeof window.pbOpenEditTab === 'function') window.pbOpenEditTab(); });
                    return;
                }
                if (self.config.containers.length === 0) {
                    const newContainer = self.buildPresetContainer('c100');
                    const column = newContainer.children[0];
                    if (type !== 'container') {
                        column.children.push(self.defaultWidget(type));
                    }
                    self.config.containers.push(newContainer);
                    self.saveHistory(type === 'container' ? 'کانتینر افزوده‌شده' : self.widgetLabel({ widget: type }) + ' افزوده‌شده');
                    self.isDirty = true;
                    self.refreshSortable();
                    self.$nextTick(() => self.selectContainer(column.id));
                    if (typeof window.pbOpenEditTab === 'function') window.pbOpenEditTab();
                    return;
                }

                const resolveParentId = (target) => {
                    const childrenArea = target.closest('.pb-children-area');
                    if (childrenArea) {
                        const pid = childrenArea.getAttribute('data-parent-id') || childrenArea.dataset.parentId;
                        if (pid) return pid;
                    }
                    const nodeWrapper = target.closest('[data-node-id]');
                    if (nodeWrapper) {
                        return nodeWrapper.getAttribute('data-node-id') || null;
                    }
                    return null;
                };

                if (type === 'container') {
                    const parentId = resolveParentId(e.target);
                    if (parentId) {
                        self.openContainerChooser(parentId);
                    } else {
                        self.addContainer(null);
                    }
                    if (typeof window.pbOpenEditTab === 'function') window.pbOpenEditTab();
                    return;
                }

                if (type === 'grid') {
                    const parentId = resolveParentId(e.target);
                    if (parentId) {
                        self.openGridChooser(parentId);
                    } else {
                        self.addGrid(null);
                    }
                    if (typeof window.pbOpenEditTab === 'function') window.pbOpenEditTab();
                    return;
                }

                if (type === 'loop-grid') {
                    const parentId = resolveParentId(e.target);
                    self.addLoopGrid(parentId);
                    if (typeof window.pbOpenEditTab === 'function') window.pbOpenEditTab();
                    return;
                }
                if (type === 'loop-carousel') {
                    const parentId = resolveParentId(e.target);
                    self.addLoopCarousel(parentId);
                    if (typeof window.pbOpenEditTab === 'function') window.pbOpenEditTab();
                    return;
                }

                const parentId = resolveParentId(e.target);
                if (parentId) {
                    const childrenArea = e.target.closest('.pb-children-area');
                    const insertIndex = childrenArea ? computeDropPosition(childrenArea, e.clientX, e.clientY).index : null;
                    self.addWidget(parentId, type, insertIndex);
                    if (typeof window.pbOpenEditTab === 'function') window.pbOpenEditTab();
                }
            });
        },

        // ── WIDGETS ───────────────────────────────────────────
        openWidgetPicker(containerId) {
            this.widgetPickerFor = this.widgetPickerFor === containerId ? null : containerId;
        },

        addWidget(parentId, widgetType, insertIndex = null) {
            const parent = this.findContainer(parentId);
            if (!parent) return null;
            const widget = this.defaultWidget(widgetType);
            widgetType = widget.widget; // پیش‌تنظیم ('products:related') ⇒ نوع پایه برای پیش‌نمایش‌های پایین
            // insertIndex (اختیاری، از drop-handler پنل المان‌ها) — وقتی
            // یک موقعیت واقعی محاسبه شده، به‌جای همیشه push (آخر لیست)،
            // دقیقاً همون‌جا splice می‌شه. فراخوانی‌های قدیمی/دیگه (دکمه‌ی
            // + عادی، بدون drag) این پارامتر رو نمی‌فرستن، پس رفتارشون
            // (همیشه آخر) دقیقاً دست‌نخورده می‌مونه.
            if (insertIndex !== null && insertIndex !== undefined && insertIndex >= 0 && insertIndex <= parent.children.length) {
                parent.children.splice(insertIndex, 0, widget);
            } else {
                parent.children.push(widget);
            }
            this.widgetPickerFor = null;
            this.saveHistory(this.widgetLabel(widget) + ' افزوده‌شده');
            this.isDirty = true;
            this.$nextTick(() => this.selectContainer(widget.id));
            // ادامه ۱۷۸ — canvas-live-parity: برخلاف loop-grid (که تا وقتی
            // الگو انتخاب نشده چیزی برای پیش‌نمایش نداره)، ویجت «محصولات»
            // از همون لحظه‌ی ساخت با تنظیمات پیش‌فرضش (querySource:
            // 'current_query') واقعاً قابل‌کوئری‌ست — پس نباید منتظر اولین
            // تغییر تنظیمات (که watcher's debounced fetch رو trigger
            // می‌کنه) بمونه؛ همون لحظه‌ی ساخت هم باید پیش‌نمایش واقعی بگیره.
            if (widgetType === 'products') {
                this.fetchProductsPreview(widget);
            }
            if (widgetType === 'product-categories') {
                this.fetchProductCategoriesPreview(widget);
            }
            if (widgetType === 'cart-menu') {
                this.fetchCartMenuPreview(widget);
            }
            if (widgetType === 'posts') {
                this.fetchPostsPreview(widget);
            }
            if (widgetType === 'portfolio') {
                this.fetchPortfolioPreview(widget);
            }
            return widget.id;
        },

        defaultWidget(widgetType) {
            // «پیش‌تنظیم» پنل (۲۰۲۶-۱۲-۰۸، js/widgets/product-presets.js): 'پایه:پیش‌تنظیم' ⇒ همان ویجت پایه با چند
            // مقدار پیش‌فرض دیگر (مثلاً «عنوان محصول» = «عنوان» با منبع پویای عنوان) — نوع ویجت تازه‌ای ساخته نمی‌شود.
            const [presetBase, preset] = splitPreset(widgetType);
            if (presetBase !== widgetType) {
                const w = this.defaultWidget(presetBase);
                if (preset) Object.assign(w.content, JSON.parse(JSON.stringify(preset.content)));
                return w;
            }
            const base = {
                id: 'w_' + Date.now() + '_' + Math.random().toString(36).substr(2, 5),
                type: 'widget',
                widget: widgetType,
                // border/borderHover/shadow/shadowHover mirror defaultContainer()'s
                // shape exactly (width.linked, radius.linked, transitionDuration on
                // hover, inset on shadow) — the widget-side Border+Shadow section
                // (heading's Advanced tab) reads/writes these paths generically via
                // selected.style.*, same as the container Style-tab version it was
                // copied from, so the shapes must match or those bindings throw.
                style: {
                    // Advanced-tab "پس‌زمینه" (2026-08-25) — universal for
                    // every widget type, normal + hover, color or gradient
                    // only (no image/video, unlike the container's own
                    // Style-tab background — explicit user decision, kept
                    // to just the two types actually requested). gradient
                    // shape matches the container's own background.gradient
                    // exactly (type/angle/stops) for renderer/UI reuse.
                    background: { type: 'color', color: '', gradient: { type:'linear', angle:135, stops:[{color:'#1967d2',position:0},{color:'#8b5cf6',position:100}] }, image: styleBgImageDefault(), video: styleBgVideoDefault() },
                    backgroundHover: { type: 'color', color: '', gradient: { type:'linear', angle:135, stops:[{color:'#1967d2',position:0},{color:'#8b5cf6',position:100}] }, image: styleBgImageDefault(), video: styleBgVideoDefault() },
                    backgroundHoverTransitionDuration: 300,
                    // روکش پس‌زمینه + رنگ لینک‌ها (قانون ۳.۵) — همان شکل کانتینر
                    overlay: styleOverlayDefault(),
                    overlayHover: styleOverlayDefault(),
                    globalColors: { linkColor: '' },
                    border: { type: 'none', width: { top:0, right:0, bottom:0, left:0, linked:true }, color: '#e5e7eb', radius: { tl:'', tr:'', br:'', bl:'', unit:'px', linked:true } },
                    borderHover: { type: 'none', width: { top:0, right:0, bottom:0, left:0, linked:true }, color: '#e5e7eb', radius: { tl:'', tr:'', br:'', bl:'', unit:'px', linked:true }, transitionDuration: 300 },
                    // ادامه ۱۶۶ — x/y/blur/spread خالی (نه عدد واقعی)، مثل
                    // نسخه‌ی defaultContainer() بالاتر.
                    shadow: { enabled: false, x:'', y:'', blur:'', spread:'', color:'rgba(0,0,0,0.1)', inset:false },
                    shadowHover: { enabled: false, x:'', y:'', blur:'', spread:'', color:'rgba(0,0,0,0.1)', inset:false },
                    // ادامه ۱۳۶ — بخش «جدا کننده» تب استایل (طراحی‌شده برای
                    // کانتینر) روی selected.style.shapeDividers می‌خونه/می‌نویسه؛
                    // این فیلد هیچ‌وقت روی ویجت‌ها وجود نداشت (فقط
                    // defaultContainer() داشتش) — یعنی وقتی این بخش برای
                    // spacer نمایان شد (ادامه ۱۳۵)، ظاهرش درست بود ولی هر
                    // کنترلی داخلش روی undefined می‌خوند/می‌نوشت، پس کاملاً
                    // بی‌اثر بود («غیرفعال»). دقیقاً همون شکل
                    // defaultContainer().style.shapeDividers، برای هم‌خوانی
                    // کامل با کدِ به‌اشتراک‌رفته.
                    shapeDividers: {
                        top:    { type: 'none', color: '#ffffff', width: 100, height: 100, flip: false, front: false },
                        bottom: { type: 'none', color: '#ffffff', width: 100, height: 100, flip: false, front: false }
                    },
                    // Padding used to default to a forced 8px on every side for
                    // every widget type — but real Elementor's Advanced-tab
                    // padding defaults to unset/empty (verified via elementor.com
                    // docs), letting a fresh widget's content sit flush against
                    // its own selection outline until the user explicitly adds
                    // spacing. '' (not 0) matches the exact placeholder-vs-real-
                    // value convention containers already use for this same
                    // field (DIMENSION_PLACEHOLDERS/dimDisplayValue above) —
                    // both renderers (pbSpacingLonghand() in PHP, the `p.top||0`
                    // reads in generateWidgetStyle() below) already treat ''/null
                    // per-side as "no declaration" = 0px, so this is display-and-
                    // behavior consistent, not just a display tweak. Existing
                    // saved widgets keep whatever padding they already have —
                    // this only changes the default for widgets created from now on.
                    padding: { top:'', right:'', bottom:'', left:'', unit:'px', linked:true },
                    margin:  { top:0, right:0, bottom:0, left:0, unit:'px', linked:true }
                },
                advanced: { cssId:'', cssClass:'', customCss:'', hideDesktop:false, hideTablet:false, hideMobile:false }
            };
            const contents = {
                // Typography/shadow/blend fields mirror real Elementor's Heading
                // Style tab (minus Color, which the user keeps in Content).
                // '' for transform/style/decoration/lineHeight/letterSpacing/
                // wordSpacing means "unset" (CSS property omitted entirely by
                // the renderers) rather than a real forced value — same
                // empty-string-as-placeholder convention used for padding/
                // margin/radius elsewhere in this file.
                // fontSize/lineHeight/letterSpacing/wordSpacing are {value,unit}
                // objects (matching layout.width's shape) so each gets its own
                // unit dropdown + slider, mirroring real Elementor's Typography
                // panel exactly — see the Style tab markup and readSizeField()
                // in renderWidgetHTML(). value:'' means unset (CSS property
                // omitted), same empty-placeholder convention used for
                // padding/margin/radius elsewhere in this file. fontWeight has
                // no unit (never did) so it stays a plain number.
                // color:'' — no inline color, so the heading inherits the theme's
                // own text color via normal CSS cascade (see renderWidgetHTML()/
                // _render_functions.blade.php: the `color:` declaration is only
                // emitted when this is non-empty).
                heading: {
                    // align:'' (نه 'right') — همون قانون «تراز دکمه»: پیش‌فرض
                    // هیچ دکمه‌ای فعال نیست، فقط با flow طبیعی RTL راست‌چین
                    // می‌مونه.
                    text:'عنوان جدید', tag:'h2', color:'', colorHover:'', colorHoverTransitionDuration:300, align:'',
                    fontFamily:'', fontSize:{value:32,unit:'px'}, fontWeight:700,
                    textTransform:'', fontStyle:'', textDecoration:'',
                    lineHeight:{value:'',unit:'px'}, letterSpacing:{value:'',unit:'px'}, wordSpacing:{value:'',unit:'px'},
                    textShadow: { enabled:false, color:'rgba(0,0,0,0.3)', blur:0, offsetX:0, offsetY:0 },
                    blendMode:'',
                    // ادامه ۱۴۵ — منبع پویا (برای استفاده‌ی این ویجت به‌عنوان
                    // آیتم قالب داخل «شبکه حلقه»). '' یعنی همون متن ثابت
                    // بالا (رفتار عادی، بدون تغییر) — فقط وقتی این ویجت
                    // فرزند مستقیمِ قالبِ یک loop-grid باشه معنا پیدا می‌کنه.
                    dynamicSource: '',
                },
                text:    { text:'متن نمونه خود را اینجا وارد کنید.', color:'#374151', align:'right', fontSize:16, lineHeight:1.8 },
                // ادامه ۱۶۹ — طبق درخواست صریح کاربر، هیچ متن پیش‌فرضی
                // (نه value، نه placeholder) نباید داخل باکس باشه.
                html:    { html:'' },
                // Full Elementor Text-Editor parity (verified against the real
                // elementor/includes/widgets/text-editor.php source, not just
                // general recollection). Shape mirrors heading's own
                // convention exactly — every content-level style field lives
                // under `content`, not a separate `style` namespace, and
                // uses the same {value,unit} pattern for size fields so
                // getResponsiveField()/setResponsiveField() work for free.
                richtext: {
                    html: '<p>محتوای خود را اینجا وارد کنید.</p>',
                    // Style tab — Alignment (responsive, real Elementor has
                    // start/center/end/justify, RTL-aware — 'start' resolves
                    // to right in this RTL project via CSS text-align:start)
                    align: '', align_tablet: null, align_mobile: null,
                    // Style tab — Typography (identical shape/fields to
                    // heading's, minus fontWeight default since Elementor's
                    // Text Editor typography group has no forced default
                    // weight either)
                    fontFamily: '', fontSize: { value:'', unit:'px' }, fontWeight: '',
                    textTransform: '', fontStyle: '', textDecoration: '',
                    lineHeight: { value:'', unit:'px' }, letterSpacing: { value:'', unit:'px' }, wordSpacing: { value:'', unit:'px' },
                    // Style tab — Text Shadow (identical shape to heading's)
                    textShadow: { enabled:false, color:'rgba(0,0,0,0.3)', blur:0, offsetX:0, offsetY:0 },
                    // Style tab — Paragraph Spacing (space between <p> tags)
                    paragraphSpacing: { value:'', unit:'px' },
                    // Style tab — Text Color / Link Color / Link Hover Color
                    color: '', linkColor: '', linkHoverColor: '', linkHoverTransitionDuration: 300,
                    // Style tab — Blend Mode
                    blendMode: '',
                    // Content tab — Drop Cap (full Elementor-parity: 3 view
                    // modes, each with its own color/shadow/size/spacing/
                    // radius/border/typography sub-fields). typography here
                    // deliberately has no letterSpacing — real Elementor's
                    // drop_cap_typography group control explicitly excludes it.
                    dropCap: {
                        enabled: false,
                        view: 'default', // default | stacked | framed
                        primaryColor: '', secondaryColor: '',
                        shadow: { enabled:false, color:'rgba(0,0,0,0.3)', blur:0, offsetX:0, offsetY:0 },
                        size: { value:'', unit:'em' },
                        space: { value:'', unit:'px' },
                        borderRadius: { value:'', unit:'px' },
                        borderWidth: { top:'', right:'', bottom:'', left:'', unit:'px', linked:true },
                        typography: { fontFamily:'', fontSize:{value:'',unit:'px'}, fontWeight:'', textTransform:'', fontStyle:'', textDecoration:'', lineHeight:{value:'',unit:'px'} },
                    },
                    // Content tab — Columns (CSS multi-column text layout)
                    columns: '', columns_tablet: null, columns_mobile: null,
                    columnGap: { value:'', unit:'px' }, columnGap_tablet: null, columnGap_mobile: null,
                },
                // align:'' (نه 'center') — طبق دستور صریح کاربر (۲۰۲۶-۰۸-۲۳):
                // پیش‌فرض هر ویجتی بالا/راسته و هیچ‌کدوم از ۴ دکمه‌ی
                // تراز نباید بدون کلیک صریح کاربر فعال/آبی نشون داده بشه.
                // bgColor/textColor:'' (نه مقدار صریح) — طبق دستور کاربر
                // (2026-08-23): باکس‌های رنگ باید در حالت عادی هم خالی/
                // ترنسپرنت نشون داده بشن، ولی خودِ دکمه همچنان پیش‌فرض
                // آبی/سفید دیده بشه — این از طریق fallback در رندررها
                // (`c.bgColor||'#1967d2'` در JS، `bgColor ?: '#1967d2'`
                // در PHP) به دست میاد، نه یک مقدار ذخیره‌شده؛ همون قرارداد
                // «خالی پیش‌فرض، fallback در رندر» که برای padding/margin/
                // radius کانتینر هم استفاده شده.
                button:  { text:'کلیک کنید', url:'#', target:'_self', nofollow:false, customAttributes:'', id:'', align:'', bgColor:'', textColor:'', paddingX:24, paddingY:10, borderRadius:5, fontSize:14,
                    // Typography + Text Shadow — see backfillWidgetFields()'s
                    // button branch for why fontSize/paragraphSpacing are
                    // excluded and fontWeight defaults to 600, not ''.
                    fontFamily:'', fontWeight:600, textTransform:'', fontStyle:'', textDecoration:'',
                    lineHeight:{value:'',unit:'px'}, letterSpacing:{value:'',unit:'px'}, wordSpacing:{value:'',unit:'px'},
                    textShadow:{enabled:false,color:'rgba(0,0,0,0.3)',blur:0,offsetX:0,offsetY:0},
                    // Background color/gradient — normal + hover, each with
                    // its own type toggle (2026-08-23). bgColorHover/
                    // textColorHover deliberately default to '' (no hover
                    // override at all) — explicit user decision: "رنگ هاور
                    // پیش‌فرض ندارند". bgGradient/bgGradientHover mirror the
                    // container's own background.gradient shape exactly
                    // (type/angle/stops) for renderer/UI reuse, not a new
                    // invented shape.
                    bgType:'color', bgTypeHover:'color',
                    bgGradient:{type:'linear', angle:135, stops:[{color:'#1967d2',position:0},{color:'#8b5cf6',position:100}]},
                    bgGradientHover:{type:'linear', angle:135, stops:[{color:'#1967d2',position:0},{color:'#8b5cf6',position:100}]},
                    bgColorHover:'', textColorHover:'',
                    // 100ms, not the container/heading default of 300ms —
                    // explicit user decision (2026-08-23): hover should feel
                    // near-instant, not sluggish, specifically for buttons.
                    colorHoverTransitionDuration:100,
                    // ادامه ۱۴۵ — منبع پویا برای متن دکمه (همون قرارداد
                    // heading) + پیوند پویا مستقل برای href (چون متن و لینک
                    // دکمه دو نیاز جدان — مثلاً متن می‌تونه ثابت «بیشتر
                    // بخوانید» بمونه ولی لینک به صفحه‌ی همون آیتم بره).
                    dynamicSource:'', dynamicLink:'' },
                // captionSource/linkTo: نام و مقادیر دقیقاً از سورس واقعی
                // Widget_Image المنتور (includes/widgets/image.php،
                // 2026-08-25) — caption_source: none/attachment/custom،
                // link_to: none/file/custom. فقط شکل (دراپ‌داون‌ها) این
                // قدم ساخته می‌شه؛ رفتار واقعی هر گزینه (کپشن ضمیمه از
                // کجا میاد، لینک فایل رسانه چیکار می‌کنه) طبق درخواست
                // صریح کاربر به قدم بعد موکول شده — اینجا فقط دیتا و
                // UI دراپ‌داون، بدون منطق رندر اضافه.
                image:   { src:'', alt:'', align:'center', width:'100%', link:'', linkTarget:'_self', captionSource:'none', linkTo:'none', caption:'', nofollow:false, customAttributes:'', dynamicSource:'' },
                // پوشش روی تصویر (Image Overlay) — طبق سورس واقعی Widget_Video
                // المنتور (includes/widgets/video.php، خونده‌شده از GitHub،
                // 2026-08-25): overlayImage (=image_overlay)، showPlayIcon
                // (=show_play_icon، پیش‌فرض true مثل المنتور)، play_icon
                // واقعی المنتور یک ICONS control با ۳ حالته (هیچ/کتابخانه/
                // SVG آپلودی) — این‌جا playIconType('default'/'library'/
                // 'svg') + playIconClass + playIconSvg همون سه حالت رو
                // جدا نگه می‌دارن.
                video:   { src:'', type:'url', align:'center', autoplay:false, loop:false, muted:true, controls:true, width:100, aspectRatio:'16:9', poster:'', overlayEnabled:false, overlayImage:'', showPlayIcon:true, playIconType:'default', playIconClass:'', playIconSvg:'', playIconColor:'', playIconSize:{value:64,unit:'px'} },
                divider: { color:'#e5e7eb', thickness:1, style:'solid', width:'100%', align:'center' },
                // فاصله‌گذار — طبق «فرمول جدید» (همون قرارداد اندازه‌ی
                // واحددار که google-map/nav-menu هم دارن)، height به
                // {value,unit} تبدیل شد؛ backfillWidgetFields() دیتای
                // خیلی قدیمی (عدد خام) رو بدون گم‌کردن مقدار مهاجرت می‌ده.
                spacer:  { height: { value: 40, unit: 'px' } },
                // ── New Elementor-parity widgets ──────────────────
                // بازسازی کامل Elementor-parity (۲۰۲۶-۰۸-۲۶) — سورس واقعی
                // Widget_Icon المنتور (includes/widgets/icon.php): سه حالت
                // نمایش (پیش‌فرض/انباشته/قاب‌دار)، شکل (فقط غیر-پیش‌فرض)،
                // رنگ اصلی/ثانویه با حالت عادی/هاور، انیمیشن هاور (۲۶ نوع)،
                // اندازه/چرخش ریسپانسیو، پدینگ/ضخامت‌حاشیه/انحنای‌حاشیه
                // (فقط غیر-پیش‌فرض/قاب‌دار)، لینک کامل (مثل دکمه/تصویر).
                icon: {
                    icon:'fa-solid fa-star', view:'default', shape:'circle',
                    align:'', link:'', linkTarget:'_self', nofollow:false, customAttributes:'',
                    primaryColor:'#1967d2', secondaryColor:'',
                    primaryColorHover:'', secondaryColorHover:'',
                    hoverAnimation:'',
                    size:{value:48, unit:'px'},
                    padding:{value:'', unit:'px'},
                    rotate:{value:0, unit:'deg'},
                    borderWidth:{top:3, right:3, bottom:3, left:3, linked:true},
                    borderRadius:{tl:'', tr:'', br:'', bl:'', unit:'px', linked:true},
                },
                alert:         { type:'info', title:'توجه', text:'این یک پیام هشدار است.', dismissible:false },
                'star-rating': { rating:4, maxStars:5, color:'#f59e0b', size:24, align:'right', label:'', labelPos:'right' },
                counter:       { number:250, prefix:'', suffix:'+', title:'مشتری راضی', duration:2000, color:'#1967d2', titleColor:'#374151', fontSize:48, titleFontSize:16, align:'center' },
                audio:         { src:'', type:'url', controls:true, autoplay:false, loop:false, width:'100%' },
                'menu-anchor': { anchorId:'' },
                'image-box':   { src:'', alt:'', title:'عنوان جعبه', text:'توضیحات مختصر در مورد این آیتم را اینجا بنویسید.', titleTag:'h3', imgPos:'top', imgWidth:'100%', align:'center', titleColor:'#1e293b', textColor:'#6b7280', titleSize:20, textSize:14, link:'', linkTarget:'_self' },
                'icon-box':    { icon:'fa-solid fa-rocket', iconColor:'#1967d2', iconSize:40, iconBg:'', iconBgRadius:50, title:'عنوان جعبه', text:'توضیحات کوتاه را اینجا بنویسید.', titleTag:'h3', titleColor:'#1e293b', textColor:'#6b7280', titleSize:20, textSize:14, align:'center', link:'', linkTarget:'_self' },
                'icon-list':   { items:[{icon:'fa-solid fa-check', text:'آیتم اول', color:'#1967d2'},{icon:'fa-solid fa-check', text:'آیتم دوم', color:'#1967d2'},{icon:'fa-solid fa-check', text:'آیتم سوم', color:'#1967d2'}], iconSize:16, textColor:'#374151', textSize:14, spacing:10, divider:false, dividerColor:'#e5e7eb' },
                'progress-bar':{ items:[{label:'طراحی', value:85, color:'#1967d2'},{label:'توسعه', value:70, color:'#8b5cf6'}], height:12, borderRadius:6, bgColor:'#e5e7eb', labelColor:'#374151', labelSize:13, showPercent:true, animated:true },
                testimonial:   { text:'این یک نظر کاربر نمونه است. محصول عالی بود و از خریدم راضی هستم.', name:'نام کاربر', role:'مشتری', avatar:'', rating:5, showRating:true, align:'center', bgColor:'#f8fafc', borderColor:'#e2e8f0', textColor:'#374151', nameColor:'#1e293b', roleColor:'#6b7280' },
                'social-icons':{ items:[{platform:'instagram',url:'#',color:'#e1306c'},{platform:'telegram',url:'#',color:'#2CA5E0'},{platform:'whatsapp',url:'#',color:'#25D366'}], size:36, spacing:8, align:'center', style:'filled', borderRadius:8 },
                // ادامه ۱۴۱ — بازسازی کامل: بدون API key، فقط با آدرس متنی
                // (از طریق embed رایگان و بدون کلید maps.google.com/maps?q=...
                // &output=embed، همون چیزی که pbRenderWidget() از قبل به‌عنوان
                // fallback داشت). fieldهای قدیمی embedUrl/lat/lng حذف شدن —
                // هیچ‌جای UI ازشون استفاده نمی‌کرد و هیچ ویجت واقعی هم توی
                // دیتابیس از این نوع وجود نداشت (چک شد قبل از حذف).
                'google-map':  { address:'', zoom:14, height:{value:400,unit:'px'} },
                // ادامه ۱۴۴ — بر اساس بررسی واقعی ویجت Gallery خودِ المنتور
                // (نسخه‌ی Pro؛ کد سورس بسته‌ست، پس مستقیم از مستندات/توضیح
                // رسمی خودِ Elementor Academy — نه حدس): «نوع گالری» دو حالت
                // داره — Single (یک گالری تخت) و Multiple (چند زیرگالری
                // نام‌دار، هرکدوم مجموعه‌ی تصاویر خودشون، با یک نوار فیلتر
                // که بازدیدکننده می‌تونه بینشون سوییچ کنه). فیلدهای مشترک
                // (لینک/لایت‌باکس/زیرنویس) عیناً همون قرارداد ویجت «تصویر»
                // این پروژه (ادامه ۷۹/۸۰) — caption فقط سراسری «هیچ/پیوست»
                // است، نه per-image، دقیقاً مطابق رفتار واقعی Basic Gallery.
                gallery: {
                    galleryType: 'single',
                    images: [],
                    groups: [],
                    columns: 4,
                    gap: 10,
                    imageRatio: '1:1',
                    imageHeight: 200,
                    borderRadius: 6,
                    link: 'none',
                    lightbox: true,
                    captionSource: 'none',
                },
                countdown:     { targetDate:'', targetTime:'23:59', title:'تا رویداد مهم', showDays:true, showHours:true, showMinutes:true, showSeconds:true, bgColor:'#1967d2', textColor:'#ffffff', labelColor:'rgba(255,255,255,0.8)', digitSize:42, labelSize:12, gap:12, borderRadius:12 },
                'image-carousel':{ images:[], slidesPerView:3, gap:16, height:220, autoplay:true, autoplaySpeed:3000, pauseOnHover:true, infinite:true, showArrows:true, showDots:true, borderRadius:8, objectFit:'cover' },
                'slides':{
                    slides:[
                        { id:'s1', _open:true, _tab:'bg', backgroundColor:'#1967d2', backgroundImage:'',
                          title:'عنوان اسلاید یک', description:'توضیح کوتاهی درباره‌ی این اسلاید در همین‌جا نوشته می‌شود.', buttonText:'اطلاعات بیشتر', buttonLink:'',
                          customStyle:false, hAlign:'center', vAlign:'middle', textAlign:'center', contentColor:'',
                          textShadow:{enabled:false, color:'rgba(0,0,0,.3)', blur:4, offsetX:0, offsetY:2} },
                        { id:'s2', _open:false, _tab:'bg', backgroundColor:'#6e6e6e', backgroundImage:'',
                          title:'عنوان اسلاید دو', description:'توضیح کوتاهی درباره‌ی این اسلاید در همین‌جا نوشته می‌شود.', buttonText:'اطلاعات بیشتر', buttonLink:'',
                          customStyle:false, hAlign:'center', vAlign:'middle', textAlign:'center', contentColor:'',
                          textShadow:{enabled:false, color:'rgba(0,0,0,.3)', blur:4, offsetX:0, offsetY:2} },
                    ],
                    height:{value:100, unit:'vh'},
                    titleTag:'div', descriptionTag:'div',
                    transition:'fade', transitionSpeed:500, entranceAnimation:'up',
                    navigation:'arrows-dots',
                    autoplay:true, autoplaySpeed:5000, pauseOnHover:true, pauseOnInteraction:false, infinite:true,
                    // تب استایل ‹ آکاردئون «اسلایدها» (۲۰۲۶-۰۹-۲۰) — تنظیمات
                    // سراسریِ ظاهر بلوک محتوا، مستقل از فیلدهای per-slide
                    // (sl.hAlign/vAlign/textAlign/textShadow) که فقط زیر
                    // toggle «دلخواه» هر اسلاید فعالن.
                    slideStyleWidth: {value:66, unit:'%'},
                    slideStylePadding: {top:'', right:'', bottom:'', left:'', unit:'px', linked:true},
                    slideStyleHAlign:'center', slideStyleVAlign:'middle', slideStyleTextAlign:'center',
                    slideStyleTextShadow: {enabled:false, color:'rgba(0,0,0,.3)', blur:4, offsetX:0, offsetY:2},
                    // تب استایل ‹ «عنوان» — فقط روی خودِ عنصر عنوان اثر می‌ذاره
                    titleStyleSpacing: {value:'', unit:'px'},
                    titleStyleColor: '',
                    titleStyleTypography: {
                        fontFamily:'', fontWeight:'', textTransform:'', fontStyle:'', textDecoration:'',
                        fontSize:{value:'',unit:'px'}, lineHeight:{value:'',unit:'px'},
                        letterSpacing:{value:'',unit:'px'}, wordSpacing:{value:'',unit:'px'},
                    },
                    // تب استایل ‹ «توضیحات» — کپی دقیق «عنوان»، فقط روی خودِ
                    // عنصر توضیحات اثر می‌ذاره
                    descriptionStyleSpacing: {value:'', unit:'px'},
                    descriptionStyleColor: '',
                    descriptionStyleTypography: {
                        fontFamily:'', fontWeight:'', textTransform:'', fontStyle:'', textDecoration:'',
                        fontSize:{value:'',unit:'px'}, lineHeight:{value:'',unit:'px'},
                        letterSpacing:{value:'',unit:'px'}, wordSpacing:{value:'',unit:'px'},
                    },
                    // تب استایل ‹ «دکمه» — طبق عکس ۰۰۲۶۷؛ اندازه/تایپوگرافی/
                    // عرض‌کادر/حاشیه‌گرد غیر state-aware؛ رنگ‌متن/نوع‌پس‌زمینه/
                    // رنگ/رنگ‌کادر state-aware (عادی/هاور)، عیناً الگوی
                    // اثبات‌شده‌ی ویجت واقعی «دکمه».
                    buttonStyleSize: 'sm',
                    buttonStyleTypography: {
                        fontFamily:'', fontWeight:'', textTransform:'', fontStyle:'', textDecoration:'',
                        fontSize:{value:'',unit:'px'}, lineHeight:{value:'',unit:'px'},
                        letterSpacing:{value:'',unit:'px'}, wordSpacing:{value:'',unit:'px'},
                    },
                    buttonStyleBorderWidth: {value:'', unit:'px'},
                    buttonStyleBorderRadius: {value:'', unit:'px'},
                    buttonStyleColor: '', buttonStyleColorHover: '',
                    buttonStyleBgType: 'color', buttonStyleBgTypeHover: 'color',
                    buttonStyleBgColor: '', buttonStyleBgColorHover: '',
                    buttonStyleBgGradient: {type:'linear', angle:135, stops:[{color:'#1967d2',position:0},{color:'#8b5cf6',position:100}]},
                    buttonStyleBgGradientHover: {type:'linear', angle:135, stops:[{color:'#1967d2',position:0},{color:'#8b5cf6',position:100}]},
                    buttonStyleBorderColor: '', buttonStyleBorderColorHover: '',
                    // تب استایل ‹ «ناوبری» — طبق عکس ۰۰۲۶۸ + تأیید کاربر:
                    // «موقعیت» فقط روی پیکان‌ها، «صفحه‌گذاری» فقط روی
                    // نقطه‌ها اثر می‌ذاره؛ «فاصله بین نقاط» هم فقط نقطه‌ها.
                    navStyleArrowsPosition: 'inside',
                    navStyleDotsPosition: 'inside',
                    navStyleDotsSpacing: {value:'', unit:'px'},
                },
                toggle:        { items:[{title:'عنوان اول', content:'محتوای اول را اینجا بنویسید.', _open:false},{title:'عنوان دوم', content:'محتوای دوم را اینجا بنویسید.', _open:false}], iconOpen:'fa-solid fa-minus', iconClosed:'fa-solid fa-plus', headerBg:'#f8fafc', headerColor:'#1e293b', contentBg:'#ffffff', contentColor:'#374151', borderColor:'#e5e7eb', borderRadius:8 },
                'read-more':   { previewText:'این متن کوتاه در ابتدا نمایش داده می‌شود. برای مشاهده محتوای کامل روی دکمه کلیک کنید.', fullText:'این محتوای کامل است که پس از کلیک روی دکمه بیشتر بخوانید نمایش داده می‌شود. می‌توانید متن طولانی‌تری را اینجا قرار دهید.', btnText:'بیشتر بخوانید', lessText:'کمتر', btnColor:'#1967d2', btnTextColor:'#ffffff', textColor:'#374151', fontSize:14, align:'right', btnAlign:'right' },
                // ادامه ۱۴۷ (فالوآپ) — 🐛 یک نسخه‌ی دومِ همین کلید («toc:»)
                // از قبل توی همین آبجکت وجود داشت (پایین‌تر) — یک باگ
                // duplicate-key واقعی: در JS کلید دوم بی‌صدا کلید اول رو
                // override می‌کنه، پس collapsible/collapsedOnMobile که
                // این‌جا اضافه کرده بودم عملاً هیچ‌وقت توی defaultWidget()
                // اثری نداشت (فقط با backfill حین انتخاب اضافه می‌شد، نه
                // از همون لحظه‌ی ساخت). نسخه‌ی تکراری حذف شد، همه‌چیز اینجا
                // یکپارچه شد. رنگ‌ها (borderColor/linkColor/activeColor/
                // bgColor) طبق درخواست کاربر خالی/ترنسپرنت پیش‌فرضن —
                // fallback واقعی فقط توی رندرر (کانواس+PHP)، نه دیتا؛
                // levels هم خالی پیش‌فرضه (هیچ سطحی از قبل فعال نباشه).
                toc: { title:'فهرست مطالب', showTitle:true, levels:[], style:'bullets', indentH3:true, indentH4:true, sticky:false, stickyTop:20, borderLeft:true, borderColor:'', linkColor:'', activeColor:'', bgColor:'', titleColor:'#1e293b', titleSize:16, borderRadius:8, padding:16, collapsible:false, collapsedOnMobile:true },
                // ── المان‌های مطالب و محصولات ──────────────────────────────
                // ویجت «نوشته‌ها» — بازسازی کامل ویجت Posts واقعی المنتور (۳
                // پوسته، تصمیم کاربر 2026-10-20 بر اساس ویدیوی مرجع، مستقل از
                // «شبکه/لیست مطالب» قدیمی که از ۲۰۲۶-۱۲-۰۸ با LegacyWidgets به همین ویجت تبدیل می‌شوند). قدم ۲ («کلاسیک»، تأییدشده با کاربر
                // روی فریم‌های واقعی ویدیو + ۳ سؤال رفع‌ابهام): فیلدهای
                // «چیدمان»ِ کلاسیک. columns/imagePosition/masonry فقط کلاسیک؛
                // showImage/equalHeight (پوسته کارت‌ها) و rowGap/showThumbnail
                // (محتوای کامل) در تسک‌های بعدی اضافه می‌شن. imageResolution/
                // imageRatio/imageWidth/showTitle/titleTag/showExcerpt/
                // excerptLength/openInNewTab/metaItems مشترک کلاسیک+کارت‌هاست
                // (محتوای کامل بخشی از همین‌ها رو داره، بدون excerpt).
                // imageResolution چون این پروژه conversion واقعی وردپرسی
                // (thumbnail/medium/large) نداره، به‌جای دانلود فایل جدا،
                // یک محدودیت CSS واقعی (max-width) روی تگ <img> اعمال می‌شه —
                // تصمیم معماری، نه حدس روی محتوای ویدیو.
                // ویجت «نوشته‌ها» — بازسازی دوم تب المان‌ها طبق ۴ اسکرین‌شات
                // مرجع کاربر (Capture362-365، ۲۰۲۶-۱۰-۲۱): نسبت تصویر حذف
                // شد (در عکس نیست)، «طرح آجری»→«پازلی» تغییر نام داد،
                // «بیشتر بدانید» toggle مستقل اضافه شد، جداکننده‌ی متا یک
                // فیلد تکی شد (نه آیتم تو در توی repeater)، «نادیده گرفتن
                // نوشته‌های چسبان» اضافه شد، اسپینر/آیکون صفحه‌بندی به
                // toggle ساده‌ی شبکه حلقه برگشت (نه icon-picker — تصحیح
                // تصمیم قبلی طبق عکس جدید)، محل/فاصله‌ی آیکون دکمه اضافه شد.
                'posts': {
                    skin: 'classic',
                    columns: 3,
                    postsPerPage: 6,
                    imagePosition: 'top',
                    masonry: false,
                    showImage: true,
                    equalHeight: false,
                    rowGap: { value: 35, unit: 'px' },
                    showThumbnail: false,
                    imageResolution: 'medium',
                    imageWidth: 100,
                    // ۲۰۲۶-۱۲-۰۸ (ادغام «شبکه/لیست مطالب»): واحد عرض تصویر و ارتفاع ثابت؛ '' = ارتفاع طبیعی
                    imageWidthUnit: '%',
                    imageHeight: '',
                    showTitle: true,
                    titleTag: 'h3',
                    showExcerpt: true,
                    excerptLength: 25,
                    showReadMore: true,
                    readMoreText: 'مطالعه بیشتر این مقاله »',
                    openInNewTab: false,
                    metaItems: [{ type: 'date' }, { type: 'author' }],
                    // ۲۰۲۶-۱۱-۰۷ — فیلتر دسته‌ها/جستجو/نوشته‌ی ویژه/«بیشتر» (pbPostsFilterWrap)
                    filterBar: false, filterAllLabel: 'همه', searchBox: false, searchPlaceholder: 'جستجو',
                    relatedToCurrent: false, currentArchive: false, featuredFirst: false, clientPerPage: 0, moreText: 'بیشتر', emptyText: 'مطلبی با این مشخصات پیدا نشد.', cardTilt: false, cardGlareColor: 'rgba(255,210,170,.12)', cardEntrance: '',
                    metaSeparator: '',
                    // آکاردئون «کوئری» — عیناً شکل selected.loopGrid (شبکه
                    // حلقه) تا pbLoopGridQuery() PHP بدون تغییر مستقیم روی
                    // همین content هم کار کنه (source همیشه ضمنی 'posts').
                    // «شامل بر اساس» نوع term از /api/builder/post-terms
                    // می‌خونه که از قبل هم دسته‌بندی هم برچسب برمی‌گردونه —
                    // پس خواسته‌ی صریح کاربر («برچسب هم اضافه بشه») با همین
                    // endpoint موجود (بدون تغییر) برآورده می‌شه. ignoreSticky
                    // روی ستون واقعی is_featured پست سوار می‌شه (پروژه ستون
                    // جدای is_sticky نداره؛ همون مفهوم «سنجاق‌شده» رو پوشش
                    // می‌ده) — پیش‌فرض true یعنی طبق عکس مرجع، چسبان‌ها
                    // نادیده گرفته می‌شن.
                    includeExclude: 'include',
                    includeBy: [],
                    dateFilter: 'all',
                    dateFrom: '',
                    dateTo: '',
                    orderBy: 'date',
                    order: 'desc',
                    ignoreSticky: true,
                    // ۲۰۲۶-۱۲-۰۸ (ادغام «شبکه/لیست مطالب»): مرتب‌سازی «ویژه»ی قدیمی + «پیام عدم وجود نتیجه»
                    featuredOnly: false,
                    nothingFoundMessage: 'موردی یافت نشد',
                    queryId: '',
                    // آکاردئون «صفحه‌بندی» — عیناً شکل selected.loopGrid.pagination
                    // (شبکه حلقه) تا pbRenderPostsPagination() PHP بتونه از
                    // همون کمک‌تابع‌های تاریخ/ترازبندی مشترک استفاده کنه.
                    paginationType: 'none',
                    pagination: {
                        pageLimit: 5, shorten: false, prevLabel: 'قبلی', nextLabel: 'بعد',
                        align: 'center', loadType: 'reload', perInstance: false,
                        spinner: true,
                        buttonText: 'بیشتر بدانید در اینجا', showIcon: true,
                        iconPosition: 'end', iconGap: { value: 18, unit: 'px' },
                        buttonId: '',
                        noMoreAlign: 'center', noMoreCustomEnabled: false, noMoreMessage: 'پست دیگری برای نمایش وجود ندارد',
                    },
                    // تب استایل — طبق Capture366-371. رنگ‌ها عمداً بدون دکمه‌ی
                    // گلوب/ریست (همون قانون مستند شده بالای «دسته‌های
                    // محصولات»: باکس رنگ پیش‌فرض خالی/ترنسپرنت خودش معادل
                    // ریسته؛ grep کامل تأیید کرد این آیکون هیچ‌جای پروژه
                    // ساخته نشده). «باکس» = کارت تک‌تک پست (عکس+عنوان+...)،
                    // جدا از آکاردئون‌های مشترکِ «پس‌زمینه»/«حاشیه» که برای
                    // کل ویجت از قبل خودکار فعالن (posts توی exclusion آرایه‌ی
                    // اون بخش نیست).
                    postsStyle: {
                        // طرح‌بندی
                        columnGap: { value: 30, unit: 'px' },
                        rowGap: { value: 35, unit: 'px' },
                        align: 'center',
                        // باکس (کارت هر پست)
                        boxBorderWidth: { top: 0, right: 0, bottom: 0, left: 0, unit: 'px', linked: true },
                        boxBorderRadius: { value: '', unit: 'px' },
                        boxPadding: { top: '', right: '', bottom: '', left: '', unit: 'px', linked: true },
                        boxContentPadding: { top: '', right: '', bottom: '', left: '', unit: 'px', linked: true },
                        boxShadow: { enabled: false, x: 0, y: 0, blur: 0, spread: 0, color: 'rgba(0,0,0,.2)', inset: false },
                        boxShadowHover: { enabled: false, x: 0, y: 0, blur: 0, spread: 0, color: 'rgba(0,0,0,.2)', inset: false },
                        boxBgColor: '', boxBgColorHover: '',
                        boxBorderColor: '', boxBorderColorHover: '',
                        // تصویر
                        imageBorderRadius: { tl: '', tr: '', br: '', bl: '', linked: true, unit: 'px' },
                        imageSpacingStyle: { value: 20, unit: 'px' },
                        // محتوا — متا
                        metaColor: '', metaSeparatorColor: '',
                        metaTypography: { fontFamily: '', fontWeight: '', textTransform: '', fontStyle: '', textDecoration: '', fontSize: { value: '', unit: 'px' }, lineHeight: { value: '', unit: 'px' }, letterSpacing: { value: '', unit: 'px' }, wordSpacing: { value: '', unit: 'px' } },
                        metaSpacingStyle: { value: '', unit: 'px' },
                        // محتوا — بیشتر بدانید
                        readMoreColor: '',
                        readMoreTypography: { fontFamily: '', fontWeight: '', textTransform: '', fontStyle: '', textDecoration: '', fontSize: { value: '', unit: 'px' }, lineHeight: { value: '', unit: 'px' }, letterSpacing: { value: '', unit: 'px' }, wordSpacing: { value: '', unit: 'px' } },
                        readMoreSpacingStyle: { value: '', unit: 'px' },
                        // صفحه‌گذاری — دکمه
                        btnAlign: '',
                        btnTypography: { fontFamily: '', fontWeight: '', textTransform: '', fontStyle: '', textDecoration: '', fontSize: { value: '', unit: 'px' }, lineHeight: { value: '', unit: 'px' }, letterSpacing: { value: '', unit: 'px' }, wordSpacing: { value: '', unit: 'px' } },
                        btnTextShadow: { enabled: false, color: 'rgba(0,0,0,.3)', offsetX: 0, offsetY: 0, blur: 0 },
                        btnTextColor: '', btnTextColorHover: '',
                        btnBgType: 'color', btnBgTypeHover: 'color',
                        btnBgColor: '', btnBgColorHover: '',
                        btnBgGradient: { type: 'linear', angle: 90, stops: [{ color: '#1967d2', position: 0 }, { color: '#6e8efb', position: 100 }] },
                        btnBgGradientHover: { type: 'linear', angle: 90, stops: [{ color: '#1967d2', position: 0 }, { color: '#6e8efb', position: 100 }] },
                        btnBoxShadow: { enabled: false, x: 0, y: 0, blur: 0, spread: 0, color: 'rgba(0,0,0,.2)', inset: false },
                        btnBoxShadowHover: { enabled: false, x: 0, y: 0, blur: 0, spread: 0, color: 'rgba(0,0,0,.2)', inset: false },
                        // عادی/هاور، عیناً شکل selected.style.border/.borderHover ویجت
                        // «سبد خرید» (cartButtonStyle) — type هم جزو state است.
                        btnBorder: { type: 'none', color: '', width: { top: 0, right: 0, bottom: 0, left: 0, unit: 'px', linked: true } },
                        btnBorderHover: { type: 'none', color: '', width: { top: 0, right: 0, bottom: 0, left: 0, unit: 'px', linked: true } },
                        btnBorderRadius: { tl: '', tr: '', br: '', bl: '', linked: true, unit: 'px' },
                        btnPadding: { top: '', right: '', bottom: '', left: '', unit: 'px', linked: true },
                        // صفحه‌گذاری — پیام پایان
                        noMoreTypography: { fontFamily: '', fontWeight: '', textTransform: '', fontStyle: '', textDecoration: '', fontSize: { value: '', unit: 'px' }, lineHeight: { value: '', unit: 'px' }, letterSpacing: { value: '', unit: 'px' }, wordSpacing: { value: '', unit: 'px' } },
                        noMoreColor: '', noMoreSpinnerColor: '',
                        noMoreSpacingStyle: { value: '', unit: 'px' },
                    },
                },
                // ویجت «دسته‌های محصولات» — بازسازی کامل (نسخه‌ی قبلی فقط
                // یک placeholder ساده بود). columns دقیقاً همون الگوی
                // ریسپانسیوِ محصولات (عدد ساده + _tablet/_mobile خودکار،
                // نه {value,unit}). منبع واقعی: Modules\Shop\Models\
                // ProductCategory (نه App\Models\ProductCategory — دومی
                // قدیمی/ناقصه، فاقد is_active/order_column که واقعاً روی
                // جدول product_categories وجود دارن، تأییدشده مستقیم از
                // Schema).
                'product-categories':{
                    columns:3, categoryCount:6, source:'all', hideEmpty:false, orderBy:'name', order:'asc', manualCategoryItems:[],
                    // تب استایل — طبق Capture192. رنگ‌ها عمداً بدون دکمه‌ی
                    // ریست/گلوب (قانون دائمی پروژه: باکس رنگ پیش‌فرض خالی/
                    // ترنسپرنته، خودش معادل ریسته).
                    columnGap:{value:16,unit:'px'}, rowGap:{value:16,unit:'px'}, align:'center',
                    imageBorder:{type:'none', color:'', width:{top:0,right:0,bottom:0,left:0,linked:true}},
                    imageBorderRadius:{tl:'',tr:'',br:'',bl:'',linked:true,unit:'px'},
                    imageSpacing:{value:'',unit:'px'},
                    titleColor:'', titleFontFamily:'', titleFontSize:{value:'',unit:'px'}, titleFontWeight:700,
                    countColor:'', countFontFamily:'', countFontSize:{value:'',unit:'px'}, countFontWeight:400,
                },
                // ویجت «افزودن به سبد خرید» — واقعاً روی
                // Modules\Shop\Services\CartService (POST /cart/add) و
                // Modules\Shop\Http\Controllers\Front\WishlistController
                // (POST /account/wishlist/{id}/toggle — نیازمند لاگین) سوار
                // می‌شه، نه یک شبیه‌سازی. «مقایسه» چون هیچ backend واقعی‌ای
                // توی این پروژه نداره (تأییدشده با جست‌وجوی کامل کدبیس)،
                // فقط آیکونش ساخته می‌شه؛ کلیکش پیام واقعی می‌ده، ادعای
                // دروغ نمی‌کنه.
                'add-to-cart': {
                    // «تولید» — target: 'all' (پیش‌فرض، یعنی رکورد فعلیِ
                    // شبکه‌حلقه اگه داخل اون context باشه) | 'product' |
                    // 'category' (هرکدوم با id/label مشخص از پیکر).
                    target: { type: 'all', id: null, label: '' },
                    showQuantity: false, quantityDefault: 1,
                    showVariations: '', // '' خودکار (فقط محصولِ همین صفحه) | show | hide
                    variationStyle: 'select', // select | buttons
                    stickyMobile: true, // نوار خرید چسبان موبایل (فقط صفحه‌ی خود محصول)
                    buttonType: 'default', buttonText: 'افزودن به سبد خرید',
                    iconType: 'none', iconSvg: '', iconClass: '',
                    iconPosition: 'start', iconGap: { value: 8, unit: 'px' },
                    buttonId: '',
                    layout: 'inline',
                    // ── تب استایل (Capture193) — همه‌ی فیلدهای زیر مستقیم
                    // روی خودِ <button> اعمال می‌شن (نه wrapper بیرونی)، عیناً
                    // همون معماری «دکمه» widget (ادامه ۶۸/۶۹): border/shadow
                    // مشترک (style.border/.borderHover/.shadow/.shadowHover
                    // که هر ویجتی از قبل داره) روی wrapper skip می‌شه
                    // (generateWidgetStyle/pbRenderWidget) و به‌جاش اینجا،
                    // مستقیم روی <button>، اعمال می‌شه. «جایگاه» = تراز خودِ
                    // دکمه داخل کانتینرش (دقیقاً الگوی «تراز دکمه» ویجت
                    // دکمه، فقط این‌بار لیبلش «جایگاه»ه — تأییدشده با کاربر).
                    align: '',
                    fontFamily: '', fontWeight: '', textTransform: '', fontStyle: '', textDecoration: '',
                    fontSize: { value: '', unit: 'px' },
                    lineHeight: { value: '', unit: 'em' },
                    letterSpacing: { value: '', unit: 'px' },
                    wordSpacing: { value: '', unit: 'px' },
                    textShadow: { enabled: false, color: 'rgba(0,0,0,0.3)', blur: 0, offsetX: 0, offsetY: 0 },
                    // رنگ متن/پس‌زمینه — state-aware، عیناً الگوی content.bgColor/
                    // textColor ویجت دکمه (نه style.background مشترک، چون این
                    // فیلدها مستقیم روی <button> اعمال می‌شن، نه wrapper).
                    textColor: '', textColorHover: '',
                    bgType: 'color', bgTypeHover: 'color',
                    bgGradient: { type: 'linear', angle: 135, stops: [{ color: '#1967d2', position: 0 }, { color: '#8b5cf6', position: 100 }] },
                    bgGradientHover: { type: 'linear', angle: 135, stops: [{ color: '#1967d2', position: 0 }, { color: '#8b5cf6', position: 100 }] },
                    bgColor: '', bgColorHover: '',
                    // «فاصله داخلی» — پدینگ خودِ <button> (نه style.padding
                    // مشترک که پدینگ wrapper بیرونیه، یک مفهوم کاملاً جدا) —
                    // همون شکل style.padding، ریسپانسیو با getResponsiveField.
                    buttonPadding: { top: '', right: '', bottom: '', left: '', unit: 'px', linked: true },
                },
                // ویجت «سبد خرید منو» (cart-menu) — Elementor «Menu Cart»
                // واقعی، پیاده‌سازی روی بک‌اند واقعی CartService/CartController
                // همین پروژه. جدول محتوا (تب المان‌ها) طبق درخواست دقیق کاربر:
                //   آکاردئون ۱ «آیکون منو»: icon fields (خانواده iconType/
                //     iconSvg/iconClass، عیناً الگوی add-to-cart بالا)،
                //     showCount، hideIfEmpty، showSubtotal («زیرمجموعه»)،
                //     align (ریسپانسیو).
                //   آکاردئون ۲ «سبد خرید»: نوع/تریگر بازشدن/موقعیت پنل،
                //     آیکون بستن (شرطی)، آیکون حذف مورد (شرطی)، موقعیت
                //     قیمت‌ومقدار، تقسیم‌کننده، دکمه‌های مشاهده/وارسی (هرکدوم
                //     toggle+align معکوس، طبق متن دقیق کاربر)، موقعیت عمودی
                //     دکمه‌ها.
                //   آکاردئون ۳ «گزینه‌های اضافی»: باز/بروزرسانی خودکار.
                // تب استایل هنوز طراحی نشده — طبق دستور کاربر، سؤالاتش موقع
                // شروع اون تب پرسیده می‌شه.
                'cart-menu': {
                    // ── آکاردئون ۱: آیکون منو ──────────────────────────
                    iconType: 'library', iconSvg: '', iconClass: 'ti ti-shopping-cart',
                    showCount: 'bubble',      // 'none' | 'bubble' | 'simple'
                    hideIfEmpty: false,
                    showSubtotal: true,       // «زیرمجموعه»
                    align: '',                // ریسپانسیو: '' | 'right' | 'center' | 'left'

                    // ── آکاردئون ۲: سبد خرید ───────────────────────────
                    cartType: 'side',         // 'side' (جانبی) | 'mini' (کوچک)
                    openTrigger: 'click',     // 'click' | 'hover'
                    cartPosition: 'right',    // 'left' | 'right'

                    closeIconEnabled: false,
                    closeIconType: 'library', closeIconSvg: '', closeIconClass: 'mdi mdi-close',
                    closeIconPosition: 'left',   // 'left' | 'right'

                    removeItemIconEnabled: false,
                    removeItemIconPlacement: 'middle',   // 'top' | 'middle' | 'bottom'

                    priceQtyPosition: 'top',  // 'top' | 'bottom'

                    cartDivider: false,

                    // «مشاهده سبد خرید»/«وارسی» — طبق متن دقیق کاربر: وقتی
                    // toggle خاموشه، ردیف ترازِ ۴تایی (راست/وسط/چپ/کشیده)
                    // نمایش داده می‌شه؛ وقتی روشنه، هیچی نشون داده نمی‌شه.
                    viewCartEnabled: true, viewCartAlign: '',
                    checkoutEnabled: true, checkoutAlign: '',
                    buttonsVerticalPosition: 'top',   // 'top' | 'bottom'

                    // ── آکاردئون ۳: گزینه‌های اضافی ────────────────────
                    autoOpenCart: false,
                    autoUpdateCart: true,

                    // ۲۰۲۶-۱۲-۰۸ — از «سبد خرید» هدر (header-cart) ادغام‌شده. خالی = ظاهر قبلی همین ویجت.
                    cartUrl: '',              // فقط cartType==='link'؛ خالی = صفحه‌ی سبد فروشگاه
                    iconSize: '', iconColor: '', badgeColor: '',
                    showLabel: false,
                },
                // ویجت «محصولات» — کنترل Query واقعی المنتور (منبع + مشمول/
                // محروم + شرط/نویسنده)، طبق دستور کاربر روی ماژول Shop واقعی
                // این پروژه (دسته‌بندی+برچسب+seller_id — تأییدشده از خودِ
                // Modules\Shop\Models\Product، نه حدس). columns ریسپانسیوـه
                // (طبق دستور صریح کاربر، عیناً الگوی gridCols شبکه حلقه)؛
                // rows عمداً غیرریسپانسیوـه (کاربر آیکون ریسپانسیو رو فقط
                // برای ستون‌ها خواسته بود).
                products: {
                    columns: 4, columns_tablet: null, columns_mobile: null,
                    rows: 4,
                    paginationEnabled: false,
                    // «کوئری فعلی» طبق تصمیم کاربر فعلاً دقیقاً معادل
                    // «آخرین محصولات» رفتار می‌کنه (این پروژه صفحه‌ی
                    // آرشیو/دسته‌بندیِ قابل‌بیلد نداره تا معنای واقعی
                    // Current Query المنتور رو داشته باشه).
                    querySource: 'current_query',
                    queryMode: 'include',            // 'include' | 'exclude'
                    activeFilterRows: [],            // subset of ['term','author'] — کدوم ردیف با + اضافه شده
                    termItems: [],                   // [{type:'category'|'tag', id, label}]
                    authorItems: [],                 // [{id, label}] — seller_id
                    manualProductItems: [],          // فقط querySource==='manual'
                    relatedRefProductId: null,       // فقط querySource==='related'
                    relatedRefProductLabel: '',
                    // ── ادغام ۲۰۲۶-۱۲-۰۸: «محصولات حرفه‌ای» و «شبکه محصولات» در همین ویجت ──
                    // orderBy خالی = ترتیب پیش‌فرض هر منبع (ویجت‌های قدیمی همان می‌مانند).
                    orderBy: '',                     // ''|date|id|title|price|popularity|random|rating
                    order: 'desc',                   // asc|desc
                    showAddToCart: false,            // دکمه‌ی «افزودن به سبد خرید» زیر قیمت (از «شبکه محصولات»)
                    // تب استایل — پاپ‌آپ عمومیِ استایلِ ۱۹ بخش کارت/چرخ‌وفلک (یک کپی مستقل برای هر ویجت).
                    partStyles: this.buildDefaultPartStyles(),
                    // «چرخ و فلک» — موتور مشترک .pb-loop-carousel-* (render.blade.php)؛ اسلاید = کارت محصول.
                    carouselEnabled: false,
                    carouselType: 'default',       // default|panorama3d
                    carousel: {
                        slidesPerView: 4,
                        slidesToScroll: 1,
                        infiniteLoop: true,
                        autoplay: true,
                        autoplaySpeed: 6000,
                        gap: 36,
                        centerMode: false,
                        // ادامه ۱۸۲ — آکاردئون «فلش‌ها» (Capture176). دیفالت
                        // آیکون‌ها عیناً همون گلیفی که خودِ عکس نشون می‌داد
                        // (قبلی="chevron-left"، بعدی="chevron-right") —
                        // نه چیزی که قبلاً خودم حدس زده بودم؛ جهت واقعی
                        // (کدوم سمت صفحه می‌شینه) کاملاً از arrowsPosition
                        // جداست، نه از خودِ گلیف.
                        arrowsPosition: 'middle-split', // none|top-left-both|top-center-both|top-right-both|top-split|middle-split|bottom-split|bottom-left-both|bottom-center-both|bottom-right-both
                        arrowsInside: false,
                        arrowsHoverOnly: true,
                        arrowIconPrev: 'fa-solid fa-chevron-left',
                        arrowIconNext: 'fa-solid fa-chevron-right',
                        // ادامه ۱۸۳ — آکاردئون «نقطه‌ها» (Capture177). طبق
                        // خودِ عکس، پیش‌فرض واقعی این‌بار «هیچکدام»‌ه (نقطه‌ها
                        // اصلاً خاموش)، برخلاف فلش‌ها که پیش‌فرضش «وسط
                        // چپ/راست» بود.
                        dotsPosition: 'none', // none|top-left|top-center|top-right|bottom-left|bottom-center|bottom-right|v-top-left|v-middle-left|v-bottom-left|v-top-right|v-middle-right|v-bottom-right
                        dotsPreset: 'default', // default|circle|circle2|ring|square|diamond|line
                        dotsInside: false,
                        dotsHoverOnly: false,
                        // ادامه ۱۸۵ — آکاردئون «تنظیمات بیشتر» (Capture178).
                        // «موقعیت دلخواه» طبق تأیید صریح کاربر کلاً حذف شد
                        // (زوج/فرد افست عمودی — یک فیچر جدا که فعلاً لازم
                        // نبود). «طلق موس؟» در واقع «غلطک موس؟» (Mouse
                        // Wheel) بود، نه Mouse Drag.
                        showOverflow: false,      // «نمایش سرریز» — پیک+کم‌رنگ‌شدن اسلایدهای قبل‌از‌اول/بعد‌از‌آخر
                        fadeEffect: false,        // «حالت محوشدگی»
                        mouseWheel: false,        // «غلطک موس»
                        disableSlideLinks: false, // «غیرفعال‌سازی لینک‌های اسلاید»
                        autoWidth: false,         // «یافتن عرض به‌صورت اتوماتیک»
                        vertical: false,          // «عمودی»
                        rows: 1,                  // «تعداد ردیف‌ها»
                        parallax: 'none',         // ادامه ۱۸۸ — «افکت پارالاکس»: none/vertical/vertical-mouse/horizontal/horizontal-mouse/mouse
                    },
                },
                // ── المان‌های جدید: Form / CTA / Price Table / Testimonial Carousel ──
                // ۲۰۲۶-۰۹-۲۷ — شکل fields.* بازطراحی شد تا با آکاردئون واقعی
                // «زمینه‌های فرم» (طبق عکس مرجع) کار کنه: هر آیتم حالا `open`
                // (جمع‌شده/جزئیات) و `tab` (محتوا/پیشرفته) هم داره. مقادیر
                // پیش‌فرض (formName/inputSize/showLabels/requiredMark) هم
                // اضافه شدن. submitText/toEmail/... عمداً دست‌نخورده موندن —
                // متعلق به آکاردئون‌های بعدی («دکمه‌ها»/«اقدامات پس از ثبت»)ن
                // که هنوز خالی‌ان؛ رندرر فعلی هنوز همینا رو می‌خونه.
                form: {
                    formName: 'فرم جدید',
                    fields:[
                        {id:'f1',type:'text',    label:'نام',   name:'name',    placeholder:'نام',   required:false, width:'100', open:false, tab:'content', defaultValue:'', customId:'', shortcode:''},
                        {id:'f2',type:'text',    label:'مقدار', name:'value',   placeholder:'مقدار', required:false, width:'100', open:false, tab:'content', defaultValue:'', customId:'', shortcode:''},
                        {id:'f3',type:'textarea',label:'پیام',  name:'message', placeholder:'پیام',  required:false, width:'100', open:false, tab:'content', defaultValue:'', customId:'', shortcode:''},
                    ],
                    inputSizePreset: 'sm', // xs | sm | md | lg | xl — «اندازه ورودی» (فیلد نو، جدا از inputSize عددی قدیمی زیر — تا تداخل کلید نداشته باشن)
                    showLabels: true,      // «برچسب»
                    requiredMark: false,   // «علامت‌گذاری مورد نیاز است»
                    // ── آکاردئون «دکمه‌ها» (۲۰۲۶-۰۹-۲۷) ──
                    buttonSize: 'sm',       // xs | sm | md | lg | xl — «اندازه»
                    buttonColumnWidth: '',  // '' = پیش‌فرض؛ وگرنه 100/80/.../20 — «عرض ستون»
                    nextText: 'بعد', prevText: 'قبلی',
                    submitIconType: 'none', submitIconSvg: '', submitIconClass: '',
                    submitButtonId: '',
                    postSubmitActions: ['collect_submissions'], // «اقدامات پس از ثبت»
                    submissionsMetadata: ['ip', 'user'], // «ارسالی‌ها را جمع‌آوری کنید» › Metadata
                    submitText:'ارسال پیام', submitBg:'#1967d2', submitColor:'#ffffff', submitAlign:'right',
                    // «مقدار» (اقدام ایمیل) — toEmail/subject همون کلیدهای قدیمیِ
                    // واقعاً وایرشده به FormSubmitController هستن (نه دکوراتیو)؛
                    // subject حالا دینامیک با اسم واقعیِ سایت پر می‌شه، نه یک
                    // اسم سایت تستیِ هاردکد. بقیه (emailMessage/emailFromEmail/
                    // .../emailSendAs) فعلاً فقط UI+ذخیره‌ان — هنوز به
                    // FormSubmitController/FormSubmissionMail وایر نشدن.
                    toEmail:'', subject:'پیام جدید از "' + (this.siteName || 'سایت') + '"',
                    emailMessage:'[all-fields]',
                    emailFromEmail: this.siteEmail || '', emailFromName: this.siteName || '',
                    emailReplyTo:'site_email', emailCc:'', emailBcc:'',
                    emailMetadata:['date','time','page_url','user','remote_ip','credit'],
                    emailSendAs:'html',
                    // «ایمیل» (اقدام دوم/مستقل ایمیل) — دقیقاً همون شکل «مقدار»،
                    // با پیشوند email2 تا کاملاً مستقل بمونه (چون هر دو اقدام
                    // می‌تونن هم‌زمان فعال باشن). ⚠️ برخلاف toEmail/subjectِ
                    // «مقدار»، این‌ها هنوز به FormSubmitController وایر نشدن —
                    // بک‌اند واقعی فعلاً فقط یک گیرنده/موضوع رو پشتیبانی می‌کنه.
                    email2To:'', email2Subject:'پیام جدید از "' + (this.siteName || 'سایت') + '"',
                    email2Message:'[all-fields]',
                    email2FromEmail: this.siteEmail || '', email2FromName: this.siteName || '',
                    email2ReplyTo:'site_email', email2Cc:'', email2Bcc:'',
                    email2Metadata:[], // طبق تصریح کاربر پیش‌فرض خالی (برخلاف «مقدار» که پیش‌فرض هر ۶ فعاله)
                    email2SendAs:'html',
                    // «پاپ‌آپ»
                    popupAction:'none', // none(انتخاب) | open(باز شدن) | close(بستن)
                    // «تنظیمات مراحل»
                    stepType:'none',  // none|text|icon|number|progressbar|number-text|icon-text
                    stepShape:'none', // none|round|square|rounded
                    // «گزینه‌های اضافی»
                    formId:'', // placeholder «new_form_id» — خالی، مثل الگوی «به»
                    formValidation:'browser', // browser(پیشفرض مرورگر) | custom(دلخواه)
                    customImplementation:false,
                    // ── تب استایل › آکاردئون «فرم» (اولین آکاردئون) ──
                    formColumnGap:{value:10,unit:'px'}, formRowGap:{value:10,unit:'px'},
                    labelSpacing:{value:0,unit:'px'},
                    labelColor:'', // ⚠️ قبلاً '#374151' هاردکد بود — طبق قانون همیشگیِ
                    // رنگ‌های تب استایل (خالی=ارثی از تم، نه هاردکد)، به '' اصلاح شد
                    labelTypographyOpen:false,
                    labelFontFamily:'', labelFontWeight:400, labelTextTransform:'', labelFontStyle:'', labelTextDecoration:'',
                    labelFontSize:{value:'',unit:'px'}, labelLineHeight:{value:'',unit:'px'},
                    labelLetterSpacing:{value:'',unit:'px'}, labelWordSpacing:{value:'',unit:'px'},
                    htmlFieldSpacing:{value:0,unit:'px'}, htmlFieldColor:'', htmlFieldTypographyOpen:false,
                    htmlFieldFontFamily:'', htmlFieldFontWeight:400, htmlFieldTextTransform:'', htmlFieldFontStyle:'', htmlFieldTextDecoration:'',
                    htmlFieldFontSize:{value:'',unit:'px'}, htmlFieldLineHeight:{value:'',unit:'px'},
                    htmlFieldLetterSpacing:{value:'',unit:'px'}, htmlFieldWordSpacing:{value:'',unit:'px'},
                    // ── تب استایل › آکاردئون «فیلد» (دومین آکاردئون) — عیناً
                    // همون شکلِ رنگ/تایپوگرافیِ برچسب/زمینه‌HTML بالا، +
                    // رنگ پس‌زمینه/رنگ کادر دور/عرض کادر/حاشیه‌گرد که شکل
                    // داده‌شون عیناً کپیِ borderWidth/borderRadius ویجت آیکونه
                    fieldColor:'',
                    fieldTypographyOpen:false,
                    fieldFontFamily:'', fieldFontWeight:400, fieldTextTransform:'', fieldFontStyle:'', fieldTextDecoration:'',
                    fieldFontSize:{value:'',unit:'px'}, fieldLineHeight:{value:'',unit:'px'},
                    fieldLetterSpacing:{value:'',unit:'px'}, fieldWordSpacing:{value:'',unit:'px'},
                    fieldBgColor:'',
                    fieldBorderColor:'',
                    fieldBorderWidth:{top:1, right:1, bottom:1, left:1, unit:'px', linked:true},
                    fieldBorderRadius:{tl:'', tr:'', br:'', bl:'', unit:'px', linked:true},
                    // ── تب استایل › آکاردئون «دکمه‌ها» (سومین آکاردئون) — موقعیت/
                    // ترازبندی عیناً کپیِ الگوی «موقعیت (Align self)»/«تراز»ی
                    // کانتینر؛ تایپوگرافی عیناً همون ۹فیلدیِ برچسب/فیلد؛ نوع‌حاشیه
                    // عیناً کپیِ دراپ‌داون مشترک «نوع حاشیه»؛ رنگ‌ها state-aware
                    // (stateTab.formButtonColor، کلید مستقل از stateTab.buttonColor
                    // ویجت واقعی «دکمه» تا تداخل نداشته باشن) و per-button مستقل
                    // (نکست/بعدی جدا از قبلی)؛ حاشیه‌گرد/فاصله‌داخلی‌متن عیناً کپیِ
                    // borderRadius/borderWidth ویجت آیکون، مشترک بین هر دو دکمه.
                    buttonPosition:'', buttonAlign:'',
                    buttonsTypographyOpen:false,
                    buttonFontFamily:'', buttonFontWeight:400, buttonTextTransform:'', buttonFontStyle:'', buttonTextDecoration:'',
                    buttonFontSize:{value:'',unit:'px'}, buttonLineHeight:{value:'',unit:'px'},
                    buttonLetterSpacing:{value:'',unit:'px'}, buttonWordSpacing:{value:'',unit:'px'},
                    buttonBorderType:'none',
                    buttonBorderColor:'', buttonBorderWidth:{top:1, right:1, bottom:1, left:1, unit:'px', linked:true},
                    nextBtnBgColor:'', nextBtnBgColorHover:'', nextBtnTextColor:'', nextBtnTextColorHover:'',
                    prevBtnBgColor:'', prevBtnBgColorHover:'', prevBtnTextColor:'', prevBtnTextColorHover:'',
                    buttonBorderRadius:{tl:'', tr:'', br:'', bl:'', unit:'px', linked:true},
                    buttonTextPadding:{top:'', right:'', bottom:'', left:'', unit:'px', linked:true},
                    // ── تب استایل › آکاردئون «پیام‌ها» (چهارمین آکاردئون) — فقط
                    // یک تایپوگرافیِ مشترک (عیناً همون ۹فیلدی) + ۳ رنگ مستقل،
                    // بدون position/align/border/state-tabs — طبق عکس مرجع
                    messagesTypographyOpen:false,
                    messageFontFamily:'', messageFontWeight:400, messageTextTransform:'', messageFontStyle:'', messageTextDecoration:'',
                    messageFontSize:{value:'',unit:'px'}, messageLineHeight:{value:'',unit:'px'},
                    messageLetterSpacing:{value:'',unit:'px'}, messageWordSpacing:{value:'',unit:'px'},
                    successMsgColor:'', errorMsgColor:'', inlineMsgColor:'',
                    // ── تب استایل › آکاردئون «مراحل» (پنجمین آکاردئون) — تایپوگرافی
                    // مشترک (عیناً همون ۹فیلدی)؛ فاصله/فاصله‌داخلی/عرض‌تقسیم‌کننده/
                    // فاصله‌تقسیم‌کننده هرکدوم ریسپانسیو (پیش‌فرض‌ها دقیقاً طبق
                    // عکس: ۲۰/۳۰/۱/۱۰، چون این چهارتا برخلاف رنگ‌های نمونه‌ای، واقعاً
                    // معنی «پیش‌فرض معقول» دارن)؛ رنگ اولیه/دوم سه‌حالته
                    // (غیرفعال/فعال/تکمیل‌شد، با stateTab.formStepColor مستقل).
                    stepsTypographyOpen:false,
                    stepFontFamily:'', stepFontWeight:400, stepTextTransform:'', stepFontStyle:'', stepTextDecoration:'',
                    stepFontSize:{value:'',unit:'px'}, stepLineHeight:{value:'',unit:'px'},
                    stepLetterSpacing:{value:'',unit:'px'}, stepWordSpacing:{value:'',unit:'px'},
                    stepSpacing:{value:20,unit:'px'},
                    stepInnerSpacing:{value:30,unit:'px'},
                    stepPrimaryColor:'', stepPrimaryColorActive:'', stepPrimaryColorCompleted:'',
                    stepSecondaryColor:'', stepSecondaryColorActive:'', stepSecondaryColorCompleted:'',
                    stepDividerWidth:{value:1,unit:'px'},
                    stepDividerSpacing:{value:10,unit:'px'},
                    successMsg:'پیام شما با موفقیت ارسال شد.', errorMsg:'خطایی رخ داد. لطفاً دوباره تلاش کنید.',
                    // ⚠️ labelColor از این‌جا حذف شد — کلید تکراری بود و بی‌صدا
                    // مقدار درستِ خط ۸۱۹۹ (''، برای باکس رنگ ترنسپرنت تب استایل)
                    // رو override می‌کرد. inputBg/inputBorderColor/inputRadius/
                    // labelSize/inputSize فقط توسط رندرر PHP قدیمی‌تر (و هنوز
                    // sync‌نشده با مدل جدید ریپیتر فیلدها) خونده می‌شن — دست‌نخورده موندن.
                    inputBg:'#ffffff', inputBorderColor:'#e5e7eb',
                    inputRadius:8, labelSize:14, inputSize:14,
                },
                // ── ویجت جدید «ورود» (login) — ۲۰۲۶-۰۹-۲۷. تب محتوا سه آکاردئون
                // داره: «زمینه‌های فرم» (همین‌جا، طبق عکس مرجع)، «دکمه»،
                // «گزینه‌های اضافی» — این دو تای آخر هنوز منتظر عکس بعدی‌ان.
                login: {
                    // «زمینه‌های فرم»
                    showLabels: true, // «برچسب» — toggle متنی نمایش/عدم‌نمایش
                    inputSizePreset: 'sm', // xs|sm|md|lg|xl — «اندازه ورودی»، عیناً کپیِ الگوی فرم
                    // «دکمه» (Capture329)
                    buttonText: 'ورود به سایت',
                    buttonSizePreset: 'sm', // xs|sm|md|lg|xl
                    buttonAlign: '', // ''|right|center|left|justify — «ترازبندی» (قرارگیری دکمه)
                    // «گزینه‌های اضافی» (Capture330) — هر ۶ toggle با متن نمایش/خاموش
                    redirectAfterLogin: false, redirectAfterLogout: false,
                    showForgotPassword: true, showRememberMe: true,
                    showLoggedInMessage: true, customLabels: false,
                    usernameLabel: 'نام کاربری', passwordLabel: 'رمز عبور',
                },
                cta: {
                    title:'آماده شروع هستید؟', subtitle:'همین امروز با ما تماس بگیرید و از خدمات ما بهره‌مند شوید.',
                    btnText:'شروع کنید', btnUrl:'#', btnBg:'#1967d2', btnColor:'#ffffff',
                    btnStyle:'filled', btnSize:'lg', align:'center',
                    bgType:'color', bgColor:'#1e293b', bgImage:'',
                    overlay:0.4, overlayColor:'#000000',
                    titleColor:'#ffffff', subtitleColor:'#94a3b8', titleSize:30, subtitleSize:16,
                    padding:60, borderRadius:12,
                },
                // طبق قانون ۴.۷ RULES.md — دیتای پیش‌فرض این ویجت به
                // modules/ArtMentor/Resources/js/widgets/price-table.js منتقل شده.
                'price-table': PriceTableWidget.defaultContent(),
                // تب‌بندی/آکاردئون/کاروسل تودرتو — پنل‌ها (children) پایین‌تر، بعد از ساخت base
                tabs: NestedWidget.defaultContent('tabs'),
                accordion: NestedWidget.defaultContent('accordion'),
                'nested-carousel': NestedWidget.defaultContent('nested-carousel'),
                popup: NestedWidget.defaultContent('popup'),
                'off-canvas': NestedWidget.defaultContent('off-canvas'),
                'mega-menu': NestedWidget.defaultContent('mega-menu'),
                'portfolio': PortfolioWidget.defaultContent(),
                'scroll-sequence': ScrollSequenceWidget.defaultContent(),
                'gallery-3d': Gallery3dWidget.defaultContent(),
                'stacked-cards': StackedCardsWidget.defaultContent(),
                'dot-globe': DotGlobeWidget.defaultContent(),
                'back-to-top': BackToTopWidget.defaultContent(),
                'post-content': PostContentWidget.defaultContent(),
                'reading-progress': ReadingProgressWidget.defaultContent(),
                'comments': CommentsWidget.defaultContent(),
                'aparat-video': AparatVideoWidget.defaultContent(),
                'breadcrumb': BreadcrumbWidget.defaultContent(),
                'language-switcher': LanguageSwitcherWidget.defaultContent(),
                'post-meta': PostMetaWidget.defaultContent(),
                'share-buttons': ShareButtonsWidget.defaultContent(),
                'media-carousel': MediaCarouselWidget.defaultContent(),
                'taxonomy-filter': TaxonomyFilterWidget.defaultContent(),
                'post-navigation': PostNavigationWidget.defaultContent(),
                'product-images': ProductImagesWidget.defaultContent(),
                'product-price': ProductPriceWidget.defaultContent(),
                'product-rating': ProductRatingWidget.defaultContent(),
                'product-stock': ProductStockWidget.defaultContent(),
                'product-meta': ProductMetaWidget.defaultContent(),
                'product-tabs': ProductTabsWidget.defaultContent(),
                'product-attributes': ProductAttributesWidget.defaultContent(),
                'testimonial-carousel': {
                    items:[
                        {name:'علی محمدی',  role:'مدیرعامل',        avatar:'', text:'این محصول کاملاً کار ما را متحول کرد. کیفیت بی‌نظیر و پشتیبانی عالی دارد.', rating:5},
                        {name:'سارا احمدی', role:'مدیر بازاریابی',  avatar:'', text:'بهترین سرمایه‌گذاری که تا به حال انجام داده‌ایم. به همه توصیه می‌کنم.', rating:5},
                        {name:'رضا کریمی',  role:'توسعه‌دهنده',     avatar:'', text:'ابزار فوق‌العاده‌ای برای تیم‌های توسعه. کار با آن بسیار لذت‌بخش است.', rating:4},
                    ],
                    autoplay:true, interval:4000, showArrows:true, showDots:true, showRating:true, showAvatar:true,
                    bgColor:'#f8fafc', cardBg:'#ffffff',
                    textColor:'#374151', nameColor:'#1e293b', roleColor:'#6b7280', starColor:'#f59e0b',
                    borderRadius:12, cardShadow:true, _slide:0,
                },
                // ── Header Widgets ────────────────────────────────────
                // Elementor's real Site Logo widget has no "site name" text
                // fallback (that's a separate "Site Title" widget) — an empty
                // logoUrl here means "auto-sync with the site's configured
                // logo" (see renderWidgetHTML()/site-logo and the PHP
                // renderer's Setting::get('site_logo') fallback), not a
                // request for placeholder text. linkType mirrors Elementor's
                // Home/Custom/None link control.
                'site-logo':    { logoUrl:'', alt:'لوگوی سایت', width:140, linkType:'home', link:'' },
                // بازسازی کامل بر اساس رفتار واقعی «Nav Menu» المنتور.
                //
                // ادامه ۱۵۴ — بازسازی دوم و کامل‌تر: بعد از دیدن اسکرین‌شات
                // واقعی تب محتوای المنتور، مشخص شد تصمیم قبلی («انیمیشن
                // Pointer ساده، بدون گزینه‌ی جدا») اشتباه بود — المنتور واقعی
                // یک فیلد «انیمیشن» جدا داره که گزینه‌هاش به نوع Pointer
                // بستگی داره (زیرخط/روخط/دوخط: fade/slide/grow/drop-in/
                // drop-out؛ قاب‌دار: fade/grow/shrink/draw/corners؛
                // پس‌زمینه: fade/grow/shrink/sweep-{4جهت}/shutter-{4جهت}؛
                // متن: grow/shrink/sink/float/skew/rotate) — این‌بار کامل
                // پیاده‌سازی شد (`POINTER_ANIMATIONS`، پایین همین فایل).
                // همچنین «نشانگر زیرمنو» از یک enum ساده به آیکون‌پیکر واقعی
                // تبدیل شد (subIndicator حالا خودِ کلاس آیکونه، نه یک کلید)،
                // و «آیکون همبرگر» به یک زیربخش state-aware (عادی/هاور/فعال)
                // با «ترازبندی دکمه» مستقل (toggleAlign، جدا از align که
                // فقط برای چیدمان خودِ آیتم‌های منوئه) تبدیل شد.
                'nav-menu': {
                    // ۲۰۲۶-۱۱-۰۸ — حالت موبایل: 'dropdown' (قبلی) | 'drawer' «کشوی کناری» (widgets/nav-menu-drawer.blade.php)
                    mobileMode: 'dropdown', drawerSide: 'right', drawerLogo: '', drawerLogo2: '', drawerLogoLink: '/',
                    drawerCtaText: '', drawerCtaUrl: '', drawerBg: '#160a04', drawerAccent: '#ff6a00', drawerLinkColor: 'rgba(255,255,255,.82)',
                    menuName: '',              // «Menu Name» ⇒ aria-label خودِ <nav>
                    menuLocation: 'main_menu',
                    layout: 'horizontal', align: 'right',
                    pointer: 'underline', pointerAnimation: 'grow',
                    // نشانگر زیرمنو: خودِ کلاس آیکون (نه یک enum) — خالی یعنی
                    // غیرفعال. مقدار پیش‌فرض دقیقاً معادل enum قدیمی 'chevron'.
                    subIndicator: 'fa-solid fa-chevron-down',
                    breakpoint: 'mobile',
                    toggleIcon: 'fa-solid fa-bars',
                    toggleIconHover: '', // خالی = همون toggleIcon (بدون تغییر آیکون در هاور)
                    toggleIconClose: 'fa-solid fa-xmark',
                    toggleIconType: 'library', toggleIconSvg: '',
                    // ادامه ۱۷۰ — طبق رفتار واقعی المنتور، تب «هاور»ِ «دکمه
                    // تغییر» دیگه آیکون-پیکر نداره؛ فقط یک دراپ‌داون
                    // «انیمیشن هاور» (همون ۲۶ گزینه‌ی تأییدشده‌ی ویجت آیکون —
                    // reuse مستقیم همون کلاس‌های CSS پس‌زمینه، نه فرمول جدید).
                    toggleHoverAnimation: '',
                    toggleButton: 'burger', // «دکمه تغییر»: burger «همبرگر» | none «هیچکدام» (کرکره‌ای همیشه باز)
                    toggleAlign: 'center', // ترازبندی مستقل خودِ دکمه همبرگر — جدا از align
                    toggleFullWidth: true, mobileItemAlign: 'right',
                    // ادامه ۱۶۷ — پیش‌فرض هاور/فعال دیگه آبی نیست؛ فقط رنگ
                    // عادی (linkColor) پیش‌فرض واقعی داره.
                    linkColor: '#1e293b', linkColorHover: '', linkColorActive: '',
                    itemBg: '', itemBgHover: '', itemBgActive: '',
                    // ادامه ۱۵۰ — fontSize/itemPaddingX/itemPaddingY به
                    // {value,unit} تبدیل شدن (۶ واحد، غیرریسپانسیو).
                    fontSize: { value: 14, unit: 'px' }, fontWeight: 500,
                    itemPaddingX: { value: 16, unit: 'px' }, itemPaddingY: { value: 10, unit: 'px' },
                    // ادامه ۱۵۶ — بازسازی کامل آکاردئون «منوی اصلی» طبق
                    // اسکرین‌شات واقعی تب استایل المنتور: «تایپوگرافی» (پنل
                    // سفارشیِ ۹فیلدی، عیناً همون ست heading — فقط پشت یک
                    // pencil-toggle)، رنگ متن state-aware (روی همون
                    // linkColor/Hover/Active که از قبل وجود داشت، فقط UI
                    // برگشت)، «تقسیم‌کننده»، «عرض اشاره‌گر» (اندازه‌ی خودِ
                    // آیکون ساب‌ایندیکیتور)، و itemGap که از یک عدد ساده به
                    // {value,unit} ریسپانسیو-پذیر ارتقا یافت.
                    fontFamily: '', textTransform: '', fontStyle: '', textDecoration: '',
                    lineHeight: { value: '', unit: 'em' },
                    letterSpacing: { value: '', unit: 'px' },
                    wordSpacing: { value: '', unit: 'px' },
                    itemDivider: false,
                    // ادامه ۱۵۷ — بازسازی کامل «تقسیم‌کننده» طبق Capture167
                    // (رفتار واقعی المنتور Pro: Style/Width/Height/Color —
                    // تأییدشده با WebSearch، نه حدس). به‌جای border ساده‌ی
                    // تمام‌ارتفاع/تمام‌عرض قبلی، یک خط با طول/ضخامت/رنگ/سبک
                    // مستقل و وسط‌چین.
                    itemDividerStyle: 'solid',
                    itemDividerWidth: { value: 1, unit: 'px' },
                    itemDividerHeight: { value: 100, unit: '%' },
                    itemDividerColor: '',
                    indicatorSize: { value: 10, unit: 'px' },
                    itemGap: { value: 8, unit: 'px' },
                    // ادامه ۱۶۱ — طبق قرارداد سراسری پروژه (باکس رنگ
                    // پیش‌فرض ترنسپرنت)، مثل itemDividerColor/
                    // dropdownIndicatorColor کنارش خالی شد؛ رندرر همچنان
                    // با `|| '#1967d2'` روی مقدار واقعی fallback می‌کنه.
                    pointerColor: '',
                    dropdownBg: '#ffffff', dropdownDistance: 8, dropdownIndicatorColor: '',
                    dropdownItemPadding: 10, dropdownRadius: 8, dropdownShadow: true, dropdownMinWidth: 200,
                    toggleColor: '#1e293b', toggleColorActive: '#1967d2',
                    // ادامه ۱۶۳ — toggleSize از عدد ساده به {value,unit}
                    // ارتقا یافت (طبق عکس ۷۰، دراپ‌داون واحد واقعی داره).
                    toggleSize: { value: 22, unit: 'px' },
                    mobileBg: '#ffffff',
                    // ادامه ۱۶۲ — آکاردئون «موبایل» (دومین آکاردئون تب استایل):
                    // استایل هر ردیفِ زیرمنو/پنل موبایل — روی دسکتاپ فقط
                    // ساب‌منوها (depth>0) رو تحت‌تأثیر می‌ذاره، توی موبایل
                    // (چیدمان کشویی/زیر breakpoint) کل منو رو (چون همه‌چیز
                    // اونجا داخل همون یک پنل «ردیف»ه). عمداً از linkColor/
                    // itemDividerColor/... موجودِ «منوی اصلی» جدا نگه داشته
                    // شد — این‌ها مستقل، مخصوص همین ردیف‌هان.
                    dropdownTextColor: '', dropdownTextColorHover: '', dropdownTextColorActive: '',
                    dropdownItemBg: '', dropdownItemBgHover: '', dropdownItemBgActive: '',
                    dropdownFontFamily: '', dropdownFontWeight: 400,
                    dropdownFontSize: { value: 14, unit: 'px' },
                    dropdownTextTransform: '', dropdownFontStyle: '', dropdownTextDecoration: '',
                    dropdownLineHeight: { value: '', unit: 'em' },
                    dropdownLetterSpacing: { value: '', unit: 'px' },
                    dropdownWordSpacing: { value: '', unit: 'px' },
                    // نوع/رنگ/ضخامت حاشیه — عیناً همون شکلِ selected.style.border
                    // که در تب پیشرفته برای هر ویجتی استفاده می‌شه (نوع/رنگ/
                    // ضخامتِ عادی+هاور)، این‌بار مخصوص ردیف‌های دراپ‌داون.
                    dropdownBorder: { type: 'none', color: '#e5e7eb', width: { top: 0, right: 0, bottom: 0, left: 0, linked: true } },
                    dropdownBorderHover: { type: 'none', color: '#e5e7eb', width: { top: 0, right: 0, bottom: 0, left: 0, linked: true } },
                    dropdownBorderRadius: { tl: '', tr: '', br: '', bl: '', unit: 'px', linked: true },
                    // ادامه ۱۶۶ — همون قرارداد خالی‌بودن x/y/blur/spread.
                    dropdownItemShadow: { enabled: false, x: '', y: '', blur: '', spread: '', color: 'rgba(0,0,0,0.1)', inset: false },
                    dropdownItemShadowHover: { enabled: false, x: '', y: '', blur: '', spread: '', color: 'rgba(0,0,0,0.1)', inset: false },
                    dropdownPaddingX: { value: '', unit: 'px' },
                    dropdownPaddingY: { value: '', unit: 'px' },
                    // تقسیم‌کننده — دقیقاً همون itemDivider بالا، اما مستقل
                    // برای ردیف‌های دراپ‌داون/موبایل (طبق دستور صریح کاربر:
                    // «دقیقا همون تقسیم‌کننده‌ای که توی منوی اصلی ساختیم»).
                    dropdownItemDivider: false,
                    dropdownItemDividerStyle: 'solid',
                    dropdownItemDividerWidth: { value: 1, unit: 'px' },
                    dropdownItemDividerHeight: { value: 100, unit: '%' },
                    dropdownItemDividerColor: '',
                    // ادامه ۱۶۳ — آکاردئون «دکمه همبرگر» (سومین آکاردئون
                    // تب استایل)، طبق عکس ۷۰: رنگ/رنگ‌پس‌زمینه/عرض‌کادر
                    // state-aware (نرمال/هاور)، اندازه/حاشیه‌گرد ساده
                    // (بدون state، مثل بقیه‌ی فیلدهای اندازه‌ی این ویجت).
                    toggleBg: '', toggleBgHover: '',
                    toggleBorderWidth: { value: 0, unit: 'px' },
                    toggleBorderWidthHover: { value: 0, unit: 'px' },
                    toggleBorderRadius: { value: 0, unit: 'px' },
                },
                // ۲۰۲۶-۱۲-۰۹ — «نوار جستجو» ارتقا یافت به «جستجو»ی المنتور با نتایج زنده (js/widgets/search-bar.js)
                'search-bar':   SearchBarWidget.defaultContent(),
                'header-button':{ text:'تماس با ما', url:'#', target:'_self', bgColor:'#1967d2', textColor:'#ffffff', fontSize:14, borderRadius:8, paddingX:20, paddingY:10, icon:'' },
                // «صفحه‌های فروشگاه» — دراپ‌داون «برگه» با ۶ حالت (منوی
                // بازشو + ۵ لینک ثابت واقعی). singleProductId/Label/Slug
                // فقط وقتی pageType یکی از dropdown/single-product باشه
                // استفاده می‌شن (باکس جستجوی محصول واقعی، همون الگوی
                // «محصول مرجع»ی querySource==='related').
                'shop-pages': { pageType: 'dropdown', singleProductId: null, singleProductLabel: '', singleProductSlug: '' },
            };
            const built = { ...base, content: contents[widgetType] || {} };
            // base.style.borderHover.transitionDuration is 300ms for every
            // widget type (the shared base object) — button needs its own
            // faster 100ms default instead (explicit user decision,
            // 2026-08-23: "سریع‌تر، مکث نداشته باشه"), so it's overridden
            // here after the merge rather than changing the shared base
            // (which would also speed up heading/container hover transitions
            // no one asked to change).
            if (widgetType === 'button') built.style.borderHover.transitionDuration = 100;
            if (NestedWidget.isNested(built)) {
                built.children = NestedWidget.defaultPanes(widgetType, () => this.defaultContainer());
            }
            // شناسه‌ی واحدی که هنوز در این برگه نیست (popup-1، popup-2، …)
            if (widgetType === 'popup') {
                built.content.popupId = PopupWidget.uniqueId(this.config.containers);
                PopupWidget.boxStyleDefaults(built.style);
            }
            if (widgetType === 'off-canvas') {
                built.content.ocName = OffCanvasWidget.uniqueName(this.config.containers);
                OffCanvasWidget.boxStyleDefaults(built.style);
                OffCanvasWidget.backfillStyle(built.style);
            }
            // «فیلتر طبقه‌بندی»: اولین شبکه حلقه‌ی طبقه‌بندی‌دار برگه از پیش انتخاب می‌شود
            if (widgetType === 'taxonomy-filter') TaxonomyFilterWidget.autoTarget(built, this.config.containers);
            return built;
        },

        generateWidgetStyle(widget) {
            const s = widget.style || {};
            const p = s.padding || {};
            const m = s.margin  || {};
            const css = [];
            if (p.unit !== undefined) {
                const pu = p.unit || 'px';
                css.push(`padding:${p.top||0}${pu} ${p.right||0}${pu} ${p.bottom||0}${pu} ${p.left||0}${pu}`);
            }
            if (m.unit !== undefined) {
                const mu = m.unit || 'px';
                css.push(`margin:${m.top||0}${mu} ${m.right||0}${mu} ${m.bottom||0}${mu} ${m.left||0}${mu}`);
            }
            // Advanced-tab "پس‌زمینه" (2026-08-25) — universal for every
            // widget type (unlike border/shadow above, this does NOT skip
            // for button; a background panel behind the whole widget area
            // is a different concept from button's own fill color, and
            // doesn't have the "empty rectangle" problem border/shadow had,
            // since a background filling the wrapper's full-width row is
            // exactly what this feature is for). Hover-preview-aware, same
            // hoverPreviewId mechanism as button/heading's colors.
            // 🐛 رفع باگ واقعی (۲۰۲۶-۰۸-۲۶): قبلاً وقتی هاور فعال بود، منبع
            // کاملاً عوض می‌شد به backgroundHover — حتی اگه backgroundHover
            // هیچ مقداری نداشت (نه رنگ نه گرادیانت)، یعنی هاور بی‌رنگ باعث
            // می‌شد پس‌زمینه‌ی *عادی* هم موقع هاور ناپدید بشه (بدون هیچ
            // fallback ای)، در حالی که سایت منتشرشده (پایین‌تر همین فایل،
            // pbBuildCustomCss) وقتی backgroundHover.color خالیه اصلاً هیچ
            // قانون :hover ای تولید نمی‌کنه — یعنی پس‌زمینه‌ی عادی همیشه سرِ
            // جاش می‌مونه. الان کانواس هم دقیقاً همون رفتار رو داره: فقط
            // وقتی backgroundHover واقعاً مقدار داره (رنگ یا گرادیانت)
            // جایگزین می‌شه، وگرنه fallback به پس‌زمینه‌ی عادی.
            const wbgHoverPreview = this.hoverPreviewId === widget.id;
            const wbgHoverRaw = s.backgroundHover || {};
            const wbgHoverHasValue = wbgHoverRaw.type === 'gradient' || !!wbgHoverRaw.color;
            const wbg = (wbgHoverPreview && wbgHoverHasValue) ? wbgHoverRaw : (s.background || {});
            if (wbg.type === 'gradient' && wbg.gradient && wbg.gradient.stops) {
                const wbgStops = wbg.gradient.stops.map(st => `${st.color} ${st.position}%`).join(', ');
                const wbgCss = wbg.gradient.type === 'radial' ? `radial-gradient(circle, ${wbgStops})` : `linear-gradient(${wbg.gradient.angle || 135}deg, ${wbgStops})`;
                css.push(`background:${wbgCss}`);
            } else if (wbg.color) {
                css.push(`background-color:${wbg.color}`);
            }
            if (wbg.color || wbg.type === 'gradient') css.push(`transition:background-color ${s.backgroundHoverTransitionDuration ?? 300}ms ease, background ${s.backgroundHoverTransitionDuration ?? 300}ms ease`);

            // Border + Shadow (heading's Advanced tab, 3rd item) — mirrors
            // the same block in _render_functions.blade.php's widget-wrapper
            // renderer, just against the reactive widget object instead of
            // the saved array. Reads generically off any widget's
            // style.border/.shadow; harmless no-op for widgets that don't
            // expose UI for them (type stays 'none'/enabled stays false).
            // button is explicitly excluded here (return before this block
            // ever runs, see the .pb-widget-preview wrapper skip below) —
            // its own Style tab now has a "حاشیه" section too, but applies
            // it to the actual <span> box inside renderWidgetHTML(), not
            // this outer wrapper. The wrapper is always the row's full
            // width (see the width:100% note further down), so a border
            // drawn on IT would render as an empty rectangle spanning the
            // whole row instead of hugging the visible button.
            // add-to-cart هم عیناً همون استثنای button رو داره — تب استایل
            // «دکمه»‌اش border/radius/shadow/padding رو مستقیم روی خودِ
            // <button> اعمال می‌کنه (داخل renderWidgetHTML)، نه این wrapper
            // بیرونی که همیشه تمام‌عرض ردیفه.
            if (widget.widget === 'button' || widget.widget === 'add-to-cart') return css.join(';');
            const b = s.border || {};
            if ((b.type || 'none') !== 'none') {
                const bw = b.width || {};
                css.push(`border-style:${b.type}`);
                css.push(`border-color:${b.color || '#e5e7eb'}`);
                css.push(`border-top-width:${bw.top||0}px`);
                css.push(`border-right-width:${bw.right||0}px`);
                css.push(`border-bottom-width:${bw.bottom||0}px`);
                css.push(`border-left-width:${bw.left||0}px`);
            }
            const r = b.radius || {};
            const rtl = r.tl !== '' && r.tl != null ? r.tl : 0;
            const rtr = r.tr !== '' && r.tr != null ? r.tr : 0;
            const rbr = r.br !== '' && r.br != null ? r.br : 0;
            const rbl = r.bl !== '' && r.bl != null ? r.bl : 0;
            if ((rtl + rtr + rbr + rbl) > 0) {
                const ru = r.unit || 'px';
                css.push(`border-radius:${rtl}${ru} ${rtr}${ru} ${rbr}${ru} ${rbl}${ru}`);
                // فقط ویدیو (آینه‌ی دقیق _render_functions.blade.php): بدون
                // overflow:hidden، خودِ <video> (دو سطح داخل‌تر از این
                // wrapper) گوشه‌ی گردشده رو نادیده می‌گیره و مستطیلی می‌مونه.
                if (widget.widget === 'video') css.push('overflow:hidden');
            }
            const sh = s.shadow || {};
            if (sh.enabled) {
                const inset = sh.inset ? 'inset ' : '';
                css.push(`box-shadow:${inset}${sh.x||0}px ${sh.y||4}px ${sh.blur||16}px ${sh.spread||0}px ${sh.color||'rgba(0,0,0,0.1)'}`);
            }

            // ⚠️ عمداً برگردانده شد (۲۰۲۶-۰۸-۲۳) — قانون قبلی «هر ویجتی
            // جز متن، هم افقی هم عمودی وسط کانتینرش» طبق دستور صریح
            // کاربر لغو شد؛ رفتار درست حالا پیش‌فرض معمولیه: بالا و
            // سمت راست (بدون flex/center، دقیقاً حالت قبل از آن قانون).
            // این تغییر هم یک عارضه‌ی جانبی مهم رفع کرد: وقتی این باکس
            // flex بود، فرزندش (مثلاً wrapper تراز دکمه) به‌اندازه‌ی
            // محتواش جمع می‌شد و text-align راست/وسط/چپ خودِ دکمه هیچ
            // فضایی برای جابه‌جایی نداشت — با برگشتن به block معمولی،
            // فرزند دوباره طبیعتاً ۱۰۰٪ عرض می‌گیره و text-align واقعاً
            // اثر می‌ذاره.

            return css.join(';');
        },

        // ── Canvas preview helpers (used by container-node.blade.php via x-html) ──
        // richtext widget (Elementor Text-Editor parity) — content-level
        // style, mirroring pbRenderRichTextCss()'s identical logic in PHP
        // (_render_functions.blade.php). Returns the inline style for the
        // wrapper div plus a scoped <style> block for the handful of things
        // that genuinely can't be expressed inline (link color/hover,
        // paragraph spacing, drop cap's ::first-letter, since a pseudo-
        // element and a descendant selector both require a real stylesheet
        // rule, not a style="" attribute).
        generateRichTextContentStyle(widget) {
            const c = widget.content;
            const bp = this.activeBreakpoint;
            const css = [];
            const align = this.resolveResponsive(widget, 'content.align', bp);
            if (align) css.push('text-align:' + align);
            if (c.color) css.push('color:' + c.color);
            if (c.fontFamily) css.push(`font-family:'${c.fontFamily}',Vazirmatn,sans-serif`);
            if (c.fontWeight !== '' && c.fontWeight != null) css.push('font-weight:' + c.fontWeight);
            if (c.textTransform) css.push('text-transform:' + c.textTransform);
            if (c.fontStyle) css.push('font-style:' + c.fontStyle);
            if (c.textDecoration) css.push('text-decoration:' + c.textDecoration);
            const fs = c.fontSize; if (fs && fs.value !== '' && fs.value != null) css.push('font-size:' + fs.value + fs.unit);
            const lh = c.lineHeight; if (lh && lh.value !== '' && lh.value != null) css.push('line-height:' + lh.value + lh.unit);
            const ls = c.letterSpacing; if (ls && ls.value !== '' && ls.value != null) css.push('letter-spacing:' + ls.value + ls.unit);
            const ws = c.wordSpacing; if (ws && ws.value !== '' && ws.value != null) css.push('word-spacing:' + ws.value + ws.unit);
            if (c.blendMode) css.push('mix-blend-mode:' + c.blendMode);
            if (c.textShadow && c.textShadow.enabled) {
                const sh = c.textShadow;
                css.push(`text-shadow:${sh.offsetX||0}px ${sh.offsetY||0}px ${sh.blur||0}px ${sh.color||'rgba(0,0,0,0.3)'}`);
            }
            const cols = this.resolveResponsive(widget, 'content.columns', bp);
            if (cols) {
                css.push('column-count:' + cols);
                const gap = this.resolveResponsive(widget, 'content.columnGap', bp);
                if (gap && gap.value !== '' && gap.value != null) css.push('column-gap:' + gap.value + gap.unit);
            }

            let extraCss = '';
            const sel = `[data-container-id="${widget.id}"] .pb-richtext`;
            if (c.linkColor) extraCss += `${sel} a{color:${c.linkColor}}`;
            if (c.linkHoverColor) extraCss += `${sel} a:hover{color:${c.linkHoverColor};transition:color ${c.linkHoverTransitionDuration||300}ms}`;
            const ps = c.paragraphSpacing;
            if (ps && ps.value !== '' && ps.value != null) extraCss += `${sel} p:not(:last-child){margin-bottom:${ps.value}${ps.unit}}`;
            if (c.dropCap && c.dropCap.enabled) {
                const dc = c.dropCap;
                const dcCss = [];
                dcCss.push('float:right', 'line-height:1', 'text-transform:none');
                const dSize = dc.size; if (dSize && dSize.value !== '' && dSize.value != null) dcCss.push('font-size:' + dSize.value + dSize.unit);
                else dcCss.push('font-size:3.75em'); // real Elementor's own default
                const dSpace = dc.space; if (dSpace && dSpace.value !== '' && dSpace.value != null) dcCss.push('margin-left:' + dSpace.value + dSpace.unit);
                else dcCss.push('margin-left:10px');
                const dt = dc.typography || {};
                if (dt.fontFamily) dcCss.push(`font-family:'${dt.fontFamily}',Vazirmatn,sans-serif`);
                if (dt.fontWeight !== '' && dt.fontWeight != null) dcCss.push('font-weight:' + dt.fontWeight);
                if (dt.textTransform) dcCss.push('text-transform:' + dt.textTransform);
                if (dt.fontStyle) dcCss.push('font-style:' + dt.fontStyle);
                if (dt.textDecoration) dcCss.push('text-decoration:' + dt.textDecoration);
                const dtLh = dt.lineHeight; if (dtLh && dtLh.value !== '' && dtLh.value != null) dcCss.push('line-height:' + dtLh.value + dtLh.unit);
                if (dc.shadow && dc.shadow.enabled) {
                    const sh = dc.shadow;
                    dcCss.push(`text-shadow:${sh.offsetX||0}px ${sh.offsetY||0}px ${sh.blur||0}px ${sh.color||'rgba(0,0,0,0.3)'}`);
                }
                if (dc.view === 'stacked' || dc.view === 'framed') {
                    dcCss.push('display:inline-block', 'padding:0.15em 0.2em', 'text-align:center');
                    if (dc.primaryColor) dcCss.push(dc.view === 'framed' ? 'border-color:' + dc.primaryColor : 'background-color:' + dc.primaryColor);
                    if (dc.secondaryColor) dcCss.push('color:' + dc.secondaryColor);
                    const dr = dc.borderRadius; if (dr && dr.value !== '' && dr.value != null) dcCss.push('border-radius:' + dr.value + dr.unit);
                    if (dc.view === 'framed') {
                        const bw = dc.borderWidth || {};
                        const bu = bw.unit || 'px';
                        const bTop = bw.top !== '' && bw.top != null ? bw.top : 2;
                        const bRight = bw.right !== '' && bw.right != null ? bw.right : 2;
                        const bBottom = bw.bottom !== '' && bw.bottom != null ? bw.bottom : 2;
                        const bLeft = bw.left !== '' && bw.left != null ? bw.left : 2;
                        dcCss.push(`border-style:solid`, `border-width:${bTop}${bu} ${bRight}${bu} ${bBottom}${bu} ${bLeft}${bu}`);
                    }
                }
                extraCss += `${sel} > *:first-child::first-letter{${dcCss.join(';')}}`;
            }

            return { wrapperStyle: css.join(';'), extraCss };
        },

        renderAlertHTML(c) {
            const cfgs = {
                info:    {bg:'#eff6ff',border:'#3b82f6',text:'#1d4ed8',icon:'fa-solid fa-circle-info'},
                success: {bg:'#f0fdf4',border:'#22c55e',text:'#15803d',icon:'fa-solid fa-circle-check'},
                warning: {bg:'#fffbeb',border:'#f59e0b',text:'#b45309',icon:'fa-solid fa-triangle-exclamation'},
                danger:  {bg:'#fef2f2',border:'#ef4444',text:'#b91c1c',icon:'fa-solid fa-circle-xmark'},
            };
            const t = cfgs[c.type||'info'] || cfgs.info;
            return `<div style="background:${t.bg};border-right:4px solid ${t.border};border-radius:6px;padding:10px 14px;display:flex;gap:10px;align-items:flex-start"><i class="${t.icon}" style="color:${t.border};font-size:15px;margin-top:2px"></i><div><div style="font-weight:700;color:${t.text};font-size:13px">${c.title||'توجه'}</div><div style="color:${t.text};font-size:12px;margin-top:3px;opacity:.85">${c.text||''}</div></div></div>`;
        },

        renderSocialHTML(c) {
            const iconMap = {instagram:'fa-brands fa-instagram',telegram:'fa-brands fa-telegram',whatsapp:'fa-brands fa-whatsapp',twitter:'fa-brands fa-x-twitter',facebook:'fa-brands fa-facebook-f',linkedin:'fa-brands fa-linkedin-in',youtube:'fa-brands fa-youtube',github:'fa-brands fa-github'};
            const size = c.size||36, spacing = c.spacing||8, style = c.style||'filled', radius = c.borderRadius||8;
            const justify = c.align==='left'?'flex-start':(c.align==='right'?'flex-end':'center');
            const icons = (c.items||[]).map(it=>{
                const fa = iconMap[it.platform||'instagram']||'fa-brands fa-instagram';
                let bg, border, clr;
                if (style === 'filled') {
                    bg = `background:${it.color||'#1967d2'}`;
                    border = ';border:none';
                    clr = '#fff';
                } else if (style === 'outline') {
                    bg = 'background:transparent';
                    border = `;border:2px solid ${it.color||'#1967d2'}`;
                    clr = it.color||'#1967d2';
                } else {
                    // minimal — icon only, no bg, no border
                    bg = 'background:transparent';
                    border = ';border:none';
                    clr = it.color||'#1967d2';
                }
                return `<a href="${it.url||'#'}" style="display:inline-flex;align-items:center;justify-content:center;width:${size}px;height:${size}px;${bg}${border};border-radius:${radius}px;color:${clr};text-decoration:none"><i class="${fa}" style="font-size:${Math.round(size*.45)}px"></i></a>`;
            }).join('');
            return `<div style="display:flex;gap:${spacing}px;flex-wrap:wrap;justify-content:${justify};padding:6px">${icons}</div>`;
        },

        widgetLabel(w) {
            // پیش‌تنظیم پنل (مثلاً 'heading:product-title') ⇒ برچسب خودش؛ ویجت ذخیره‌شده نوع پایه دارد
            if (String(w.widget).includes(':')) {
                const [presetBase, preset] = splitPreset(w.widget);
                return preset ? preset.label : this.widgetLabel({ widget: presetBase });
            }
            return {
                heading:'عنوان', text:'متن (قدیمی)', html:'HTML', richtext:'متن', button:'دکمه', image:'تصویر',
                video:'ویدیو', divider:'جداکننده', spacer:'فاصله‌گذار',
                icon:'آیکون', alert:'هشدار', 'star-rating':'ستاره‌بندی',
                counter:'شمارنده', audio:'صدا', 'menu-anchor':'لنگر',
                'image-box':'جعبه تصویر', 'icon-box':'جعبه آیکون',
                'icon-list':'لیست آیکون', 'progress-bar':'نوار پیشرفت',
                testimonial:'نظر کاربر', 'social-icons':'شبکه‌های اجتماعی',
                'google-map':'نقشه', gallery:'گالری', tabs:'زبانه‌ها', accordion:'آکاردئون', 'nested-carousel':'کاروسل', popup:'پاپ‌آپ', 'off-canvas':'پنل کناری', 'mega-menu':'مگامنو', 'taxonomy-filter':'فیلتر طبقه‌بندی',
                countdown:'شمارش معکوس',
                'image-carousel':'کاروسل تصویر', 'media-carousel':'کاروسل رسانه', slides:'اسلاید', toggle:'تغییر وضعیت', 'read-more':'بیشتر بخوانید',
                posts:'نوشته‌ها', portfolio:'نمونه کار',
                'product-categories':'دسته‌های محصولات', 'add-to-cart':'افزودن به سبد خرید',
                'cart-menu':'سبد خرید منو', 'shop-pages':'صفحه‌های فروشگاه',
                products:'محصولات',
                form:'فرم تماس', login:'ورود', cta:'CTA', 'price-table':'جدول قیمت', 'testimonial-carousel':'کاروسل نظرات',
                'scroll-sequence':'سکانس اسکرول', 'gallery-3d':'گالری سه‌بعدی', 'stacked-cards':'کارت‌های پشته‌ای', 'dot-globe':'کره‌ی نقطه‌ای', 'back-to-top':'بازگشت به بالا', 'post-content':'محتوای نوشته', 'reading-progress':'نوار پیشرفت مطالعه', comments:'دیدگاه‌ها', 'aparat-video':'ویدیوی آپارات', breadcrumb:'بردکرامب', 'post-meta':'مشخصات نوشته', 'language-switcher':'سوییچر زبان', 'share-buttons':'دکمه‌های اشتراک‌گذاری', 'post-navigation':'ناوبری نوشته',
                toc:'فهرست مطالب',
                'product-images':'تصاویر محصول', 'product-price':'قیمت محصول', 'product-rating':'امتیاز محصول',
                'product-stock':'موجودی محصول', 'product-meta':'متای محصول', 'product-tabs':'زبانه‌های محصول',
                'product-attributes':'اطلاعات تکمیلی',
                'site-logo':'لوگو سایت', 'nav-menu':'منوی سایت',
                'search-bar':'نوار جستجو',
                'header-button':'دکمه هدر'
            }[w.widget] || w.widget;
        },

        // ── TINYMCE RICH TEXT EDITOR ──────────────────────────
        /**
         * مقداردهی اولیه TinyMCE برای المان ویرایشگر متن
         * این متد وقتی selected.widget === 'richtext' می‌شود فراخوانی می‌شود
         */
        _pbInitTinyMCE() {
            if (typeof tinymce === 'undefined') return;
            const el = document.getElementById('pb-richtext-editor');
            if (!el) return;

            // اگر نمونه قبلی وجود دارد حذف می‌کنیم
            const existing = tinymce.get('pb-richtext-editor');
            if (existing) existing.remove();

            const self = this;
            tinymce.init({
                selector: '#pb-richtext-editor',
                license_key: 'gpl',
                language: 'fa',
                language_url: '/tinymce/langs/fa.js',
                directionality: 'rtl',
                base_url: '/tinymce',
                suffix: '.min',
                height: 450,
                // کاربر خواست بتونه با کشیدن دستگیره‌ی گوشه‌ی کادر، اندازه‌ش
                // رو دستی تغییر بده — 'both' هم عرض هم ارتفاع رو با یک
                // دستگیره‌ی گوشه فعال می‌کنه (نه فقط ارتفاع). قبلاً
                // (سشن‌های اولیه‌ی همین پروژه) resize:false شده بود چون
                // CSS خودِ .tox-tinymce بدون display:flex بود و کل تولبار
                // فضای ادیتور رو می‌خورد؛ اون مشکل جدا با override های CSS
                // موجود همین فایل رفع شده، پس فعال‌کردن دوباره‌ی resize
                // ایمنه.
                resize: 'both',
                menubar: false,
                plugins: [
                    'lists', 'link', 'image', 'table', 'code', 'fullscreen',
                    'searchreplace', 'wordcount', 'charmap', 'help', 'directionality'
                ],
                // Rebuilding this toolbar row by row against the user's own
                // real WordPress-classic-editor screenshot, confirmed one
                // line at a time rather than guessed all at once. Row 1
                // spec: [Format dropdown] rightmost, then left of it Bold,
                // then Italic, then Underline, then Bullet list (leftmost).
                //
                // ⚠️ Corrected a wrong assumption from the previous pass:
                // directionality:'rtl' only flips the EDITOR CONTENT's own
                // text direction — it does NOT mirror the toolbar chrome's
                // own button order. Confirmed by direct pixel measurement
                // (getBoundingClientRect on every button): with 'styles'
                // listed FIRST in the string, it rendered as the LEFTMOST
                // control and bold/italic/underline ran off to its right —
                // the exact opposite of what was asked for. The toolbar
                // simply renders left-to-right in plain string order
                // regardless of directionality, so getting "rightmost" means
                // listing it LAST, not first.
                // Row 2 spec (confirmed by the user against their own
                // reference image): numlist(rightmost), link, unlink, ltr,
                // rtl, indent(right-pointing arrow), outdent(left-pointing
                // arrow), charmap/Ω(leftmost). Verified via
                // getBoundingClientRect() on a live widget that the first
                // attempt ('charmap outdent indent rtl ltr unlink link
                // numlist') actually rendered EXACTLY that — numlist
                // rightmost, charmap leftmost — but the user reported the
                // real on-screen result as backwards and asked for a full
                // mirror regardless of which direction it currently was.
                // So this string is the first attempt's tokens in reverse
                // order (numlist now first/leftmost, charmap now last/
                // rightmost) — a direct, literal flip, not a re-guess.
                //
                // The keyboard-icon "kitchen-sink toggle" button from the
                // reference image is intentionally NOT included — its only
                // job (per the user) is to show/hide a second toolbar row,
                // which is unnecessary here since every row is already
                // always visible via this fixed multi-row `toolbar` array.
                // In its place, an `ltr` button was added next to `rtl` (as
                // the user asked), landing in the same slot the toggle
                // vacated.
                // Row 3 spec (confirmed by the user against their own
                // reference image, and since the image itself directly
                // shows left-to-right pixel order — no right-to-left
                // description to translate this time — the string below is
                // a direct 1:1 copy of that order): Font Family dropdown,
                // then Font Size dropdown, then a custom "ساختارها"
                // (Structures) dropdown.
                // Row 4 spec (confirmed by the user, item-by-item, against
                // their reference image — left-to-right exactly as listed):
                // Horizontal Rule, Background Color, Text Color, Blockquote,
                // Clear Formatting, Paste as Text, Help. No separators (`|`)
                // between them — user confirmed explicitly.
                //
                // ⚠️ "Help" was dropped entirely (not deferred to another
                // row) per the user's own explicit call, after a real math
                // constraint was found and reported rather than silently
                // resolved: forecolor/backcolor each render as TWO buttons
                // (a swatch + a separate chevron, TinyMCE's own default
                // split-button behavior) — with Help that was 9 buttons at
                // the project's fixed 26px each (234px), but the row's real
                // measured usable width is only ~216px. Asked whether to
                // shrink below 26px, wrap to 2 lines, or drop Help — user
                // picked dropping Help, which alone closes the gap (8×26 =
                // 208px, fits). 'removeformat'/'pastetext' were removed
                // from the old row-4 placeholder below (now row 5) since
                // this row owns them; 'help' is gone from there too since
                // it's not used anywhere anymore.
                // Row 5 spec (confirmed by the user, item-by-item, against
                // their reference image — left-to-right exactly as given):
                // Justify, Align Left, Align Center, Align Right, Redo,
                // Undo, Help. No separators (`|`) — user confirmed
                // explicitly. Help (item 7) was initially left out because
                // the user's first confirmation reply only covered items
                // 1-6 — they've now explicitly confirmed it belongs here.
                toolbar: [
                    'bullist underline italic bold styles',
                    'numlist link unlink ltr rtl indent outdent charmap',
                    'fontfamily fontsize structures',
                    'hr backcolor forecolor blockquote removeformat pastetext',
                    'alignjustify alignleft aligncenter alignright redo undo help'
                ],
                toolbar_mode: 'wrap',
                toolbar_sticky: false,
                // Row 1's Format dropdown — real Elementor's Text Editor
                // (via WordPress's classic editor) shows exactly these 8
                // entries in exactly this order, not TinyMCE's much longer
                // stock list (which also includes inline styles like Bold/
                // Italic/Code that don't belong in a block-format menu at
                // all). "بند" (Paragraph) is deliberately listed first so it
                // renders as the default/first item.
                style_formats: [
                    { title: 'بند', format: 'p' },
                    { title: 'تیتر 1', format: 'h1' },
                    { title: 'تیتر 2', format: 'h2' },
                    { title: 'تیتر 3', format: 'h3' },
                    { title: 'تیتر 4', format: 'h4' },
                    { title: 'تیتر 5', format: 'h5' },
                    { title: 'تیتر 6', format: 'h6' },
                    { title: 'پیش‌ساختار', format: 'pre' },
                ],
                style_formats_autohide: false,
                // Row 3's Font Family dropdown — mirrors the exact same
                // approved, self-hosted font list already used for the
                // heading widget's "انتخاب فونت" field (FONT_FAMILIES,
                // above), not a new invented list. "Vazirmatn" (not
                // "Tahoma") is listed first/default since that's the site's
                // actual real default font (confirmed in CLAUDE.md) and
                // matches the exact stack already set in content_style
                // below, so the dropdown shows it as the real current value
                // rather than the placeholder "Tahoma" from the reference
                // screenshot.
                font_family_formats: [
                    'Vazirmatn=Vazirmatn,Tahoma,Arial,sans-serif',
                    'Roboto=Roboto,sans-serif',
                    'Open Sans=\'Open Sans\',sans-serif',
                    'Lato=Lato,sans-serif',
                    'Montserrat=Montserrat,sans-serif',
                    'Poppins=Poppins,sans-serif',
                    'Inter=Inter,sans-serif',
                    'Playfair Display=\'Playfair Display\',serif'
                ].concat(
                    // ۲۰۲۶-۱۰-۱۶ (دستور صریح کاربر برای همین فهرست قفل‌شده — RULES.md ۵): فونت‌های «تایپوگرافی» کاستومایزر
                    // (دلخواه آپلودی/گوگل/«افزودن فونت به Arta CMS») — App\Support\CustomFonts::editorFamilies.
                    (window.pbExtraFonts || [])
                        .filter(f => !['Vazirmatn', 'Roboto', 'Open Sans', 'Lato', 'Montserrat', 'Poppins', 'Inter', 'Playfair Display'].includes(f))
                        .map(f => f + "='" + f + "',Vazirmatn,sans-serif")
                ).join(';'),
                // Row 3's Font Size dropdown — every integer from 5px to
                // 200px (not skipping by 2), then every integer em from 1em
                // to 20em, exactly as specified. Built programmatically
                // (not a hand-typed 216-item string) so there's no
                // transcription risk.
                font_size_formats: [
                    ...Array.from({ length: 196 }, (_, i) => (i + 5) + 'px'),
                    ...Array.from({ length: 20 }, (_, i) => (i + 1) + 'em')
                ].join(' '),
                content_style: [
                    'body { font-family: Vazirmatn, Tahoma, Arial, sans-serif;',
                    '       font-size: 15px; line-height: 1.8; direction: rtl;',
                    '       text-align: right; margin: 8px 12px; color: #1e293b; }',
                    'img { max-width: 100%; height: auto; }',
                    'table { border-collapse: collapse; width: 100%; }',
                    'td, th { border: 1px solid #e5e7eb; padding: 6px 10px; }',
                    'blockquote { border-right: 4px solid #1967d2; margin: 0; padding: 8px 16px; background: #f8fafc; }',
                    // ۲۰۲۶-۱۱-۲۴ — تیتر/بند/لینک با اندازه و رنگ واقعی سایت (همان CSS بوم؛ ویرایش نوشته ⇒ قالب تک‌نوشته)
                    // — App\Support\EditorContentCss، ریشه = body
                    window.pbEditorContentCss || '',
                    'img[data-mce-selected] { outline: 2px solid #1967d2; }',
                    // @font-face فونت‌های دلخواه داخل iframe خودِ TinyMCE (استایل صفحه به آن ارث نمی‌رسد)
                    window.pbFontFaceCss || ''
                ].join(''),
                skin: 'oxide',
                // لینک فونت‌های گوگل (فقط اگر «بارگذاری فونت‌های گوگل» روشن باشد) داخل iframe ویرایشگر؛ وگرنه بدون CSS بیرونی
                content_css: window.pbGoogleFontsUrl ? [window.pbGoogleFontsUrl] : false,
                promotion: false,
                branding: false,
                setup(editor) {
                    // Swap TinyMCE's own default (thicker) toolbar icons for
                    // the exact MDI glyphs used everywhere else in ArtMentor
                    // — must run before the toolbar itself renders, so this
                    // is the first thing setup() does. Icon names ('bold',
                    // 'italic', 'underline', 'unordered-list') are TinyMCE 6's
                    // own internal identifiers for these built-in toolbar
                    // buttons — addIcon() overrides only the glyph, the
                    // button's actual behavior/command is untouched.
                    const mdiIcon = (pathData) => `<svg width="24" height="24" viewBox="0 0 24 24"><path fill="currentColor" d="${pathData}"/></svg>`;
                    editor.ui.registry.addIcon('bold', mdiIcon(mdiFormatBold));
                    editor.ui.registry.addIcon('italic', mdiIcon(mdiFormatItalic));
                    editor.ui.registry.addIcon('underline', mdiIcon(mdiFormatUnderline));
                    editor.ui.registry.addIcon('unordered-list', mdiIcon(mdiFormatListBulleted));
                    // Row 2 icons — same MDI-swap treatment, same reasoning.
                    // 'ordered-list'/'link'/'unlink'/'indent'/'outdent'/
                    // 'insert-character' are TinyMCE 6's own internal icon
                    // keys for the numlist/link/unlink/indent/outdent/
                    // charmap buttons (verified directly against
                    // public/tinymce/icons/default/icons.js, not assumed).
                    editor.ui.registry.addIcon('ordered-list', mdiIcon(mdiFormatListNumbered));
                    editor.ui.registry.addIcon('link', mdiIcon(mdiLink));
                    editor.ui.registry.addIcon('unlink', mdiIcon(mdiLinkOff));
                    editor.ui.registry.addIcon('indent', mdiIcon(mdiFormatIndentIncrease));
                    editor.ui.registry.addIcon('outdent', mdiIcon(mdiFormatIndentDecrease));
                    editor.ui.registry.addIcon('insert-character', mdiIcon(mdiOmega));
                    // ⚠️ 'ltr'/'rtl' (icon keys, confirmed via the same
                    // icons.js file) are deliberately left as TinyMCE's own
                    // native icons — the installed @mdi/js (v7.4.47) has no
                    // format-textdirection-l-to-r/r-to-l icon at all
                    // (confirmed by listing every exported constant, not by
                    // memory), and drawing one by hand would be exactly the
                    // kind of guessed SVG path this project's absolute rule
                    // forbids. Flagged to the user rather than guessed.

                    // Row 4 icons — same MDI-swap treatment. Keys
                    // ('horizontal-rule', 'quote', 'remove-formatting',
                    // 'paste-text', 'text-color', 'highlight-bg-color')
                    // verified directly against icons.js, not assumed. No
                    // 'help' override — that button was dropped from the
                    // toolbar entirely (see the toolbar array comment).
                    editor.ui.registry.addIcon('horizontal-rule', mdiIcon(mdiMinus));
                    editor.ui.registry.addIcon('quote', mdiIcon(mdiFormatQuoteClose));
                    editor.ui.registry.addIcon('remove-formatting', mdiIcon(mdiEraser));
                    editor.ui.registry.addIcon('paste-text', mdiIcon(mdiClipboardTextOutline));
                    // 'text-color'/'highlight-bg-color' are compound icons
                    // — TinyMCE's own JS reads the actual current color off
                    // a specific child <path class="tox-icon-*__color">
                    // (confirmed by inspecting a live button's real
                    // outerHTML: `<path class="tox-icon-text-color__color"
                    // ... fill="#000000">`) and rewrites its `fill`
                    // attribute whenever a color is picked. A plain
                    // single-path MDI swap would silently break that
                    // live-color indicator, so the required bar path (with
                    // its exact class, reusing the same real geometry
                    // TinyMCE already uses for it — not an invented shape)
                    // is kept, with only the glyph path replaced by MDI.
                    const mdiColorIcon = (glyphPath, colorClass) =>
                        `<svg width="24" height="24" viewBox="0 0 24 24"><g fill-rule="evenodd"><path class="${colorClass}" d="M3 18h18v3H3z" fill="#000000"/><path fill="currentColor" d="${glyphPath}"/></g></svg>`;
                    editor.ui.registry.addIcon('text-color', mdiColorIcon(mdiFormatColorText, 'tox-icon-text-color__color'));
                    editor.ui.registry.addIcon('highlight-bg-color', mdiColorIcon(mdiFormatColorHighlight, 'tox-icon-highlight-bg-color__color'));

                    // Row 5 icons — same MDI-swap treatment. Keys
                    // ('align-justify', 'align-left', 'align-center',
                    // 'align-right', 'redo', 'undo') verified directly
                    // against icons.js, not assumed.
                    editor.ui.registry.addIcon('align-justify', mdiIcon(mdiFormatAlignJustify));
                    editor.ui.registry.addIcon('align-left', mdiIcon(mdiFormatAlignLeft));
                    editor.ui.registry.addIcon('align-center', mdiIcon(mdiFormatAlignCenter));
                    editor.ui.registry.addIcon('align-right', mdiIcon(mdiFormatAlignRight));
                    editor.ui.registry.addIcon('redo', mdiIcon(mdiRedo));
                    editor.ui.registry.addIcon('undo', mdiIcon(mdiUndo));
                    // «راهنما» — که در «ادامه ۵۶» به‌خاطر یک تناقض ریاضی
                    // واقعی (۹ دکمه در ~۲۱۶px) از ردیف ۴ حذف شده بود، حالا
                    // که کاربر صریح تأیید کرد جاش همینجا (انتهای ردیف ۵)
                    // هست، دوباره برگشت.
                    editor.ui.registry.addIcon('help', mdiIcon(mdiHelpCircleOutline));
                    // «chevron-down» کلید مشترک TinyMCE برای فلش کوچیک
                    // کنار **هر** دراپ‌داونیه (فرمت بند ردیف ۱، فونت‌فمیلی/
                    // فونت‌سایز ردیف ۳، فلش رنگ متن/پس‌زمینه ردیف ۴) —
                    // تأیید شد با مقایسه‌ی مستقیم مسیر SVG هر کدوم که همه
                    // دقیقاً یک مسیرن. یک override اینجا خودکار روی همه‌شون
                    // اثر می‌ذاره، نیازی به override جدا برای هرکدوم نیست.
                    editor.ui.registry.addIcon('chevron-down', mdiIcon(mdiMenuDown));

                    // ── اندازه/تراز تصویر (۲۰۲۶-۱۱-۲۴) ─────────────────
                    // کاربر: «عکس رو هم بشه اندازه‌ش رو بزرگ و کوچیک کرد». کشیدن دستگیره‌های تصویر در این کادر باریکِ
                    // پنل عملاً ممکن نیست ⇒ با کلیک روی تصویر یک نوار شناور (contextToolbar رسمی TinyMCE) می‌آید:
                    // عرض ۲۵/۵۰/۷۵/۱۰۰٪ (نسبت به عرض متن؛ ارتفاع خودکار تا تصویر کش نیاید) + تراز راست/وسط/چپ +
                    // «ویژگی‌های تصویر» (پنجره‌ی رسمی افزونه‌ی image: متن جایگزین و ابعاد دقیق به پیکسل).
                    // درصدی و نه پیکسلی: روی موبایل هم همان نسبت می‌ماند (max-width:100% سایت هم سر جایش است).
                    const pbImgWidth = (pct) => () => {
                        const img = editor.selection.getNode();
                        if (!img || img.nodeName !== 'IMG') return;
                        editor.undoManager.transact(() => {
                            // width/height صفت‌ها برداشته می‌شوند تا با عرض درصدی ناسازگار نباشند (سایت خودش
                            // ابعاد واقعی فایل را برای CLS دوباره می‌گذارد — ContentImages::optimize)
                            editor.dom.setAttribs(img, { width: null, height: null });
                            editor.dom.setStyles(img, { width: pct + '%', height: 'auto' });
                        });
                        editor.nodeChanged();
                    };
                    [25, 50, 75, 100].forEach((pct) => {
                        editor.ui.registry.addButton('pbimg' + pct, {
                            text: pct + '٪',
                            tooltip: 'عرض تصویر ' + pct + '٪',
                            onAction: pbImgWidth(pct),
                        });
                    });
                    editor.ui.registry.addContextToolbar('pbimagesize', {
                        predicate: (node) => node.nodeName === 'IMG',
                        items: 'pbimg25 pbimg50 pbimg75 pbimg100 | alignright aligncenter alignleft | image',
                        position: 'node',
                        scope: 'node',
                    });

                    // ── «ساختارها» (Row 3's 3rd dropdown) ──────────────
                    // TinyMCE only has ONE native style_formats-driven
                    // dropdown (the "بند/تیتر..." one on row 1) — a second,
                    // independent dropdown with different content needs
                    // TinyMCE's own documented addMenuButton() + a custom
                    // formatter.register()/toggle() per item (the standard,
                    // supported way to do this, not a workaround).
                    //
                    // Only the fully-unambiguous items from the user's list
                    // are included here — every numeric value below (font-
                    // weight, line-height, letter-spacing, margin-bottom)
                    // was given explicitly by the user, nothing invented.
                    // The remaining items from their list (plain "حاشیه"
                    // without a stated direction, "هایلایت", "نیمه برجسته",
                    // the 3 border variants, "دراپ کپ"/"حاشیه دراپ کپ")
                    // need a color/width/direction the user didn't specify
                    // — deliberately left out of this menu for now rather
                    // than guessed, per the project's absolute rule.
                    const STRUCTURE_FORMATS = [];
                    [['100', 'نازک'], ['200', 'خیلی سبک'], ['300', 'سبک'], ['400', 'عادی'],
                     ['600', 'نیمه ضخیم'], ['700', 'ضخیم'], ['800', 'خیلی ضخیم'], ['900', 'شدیداً ضخیم']]
                        .forEach(([w, label]) => STRUCTURE_FORMATS.push({
                            name: 'fw' + w, title: w + ' | ' + label,
                            def: { inline: 'span', styles: { 'font-weight': w } }
                        }));
                    [0.6, 0.8, 1, 1.1, 1.2, 1.3, 1.4, 1.5, 1.6, 1.7, 1.8, 1.9, 2].forEach(v => STRUCTURE_FORMATS.push({
                        name: 'lh' + v, title: 'ارتفاع خط ' + v,
                        def: { selector: 'p,h1,h2,h3,h4,h5,h6,li,blockquote,div', styles: { 'line-height': String(v) } }
                    }));
                    for (let v = -2; v <= 10; v++) {
                        STRUCTURE_FORMATS.push({
                            name: 'ls' + v, title: 'فاصله بین حروف ' + v + 'px',
                            def: { inline: 'span', styles: { 'letter-spacing': v + 'px' } }
                        });
                    }
                    // "حاشیه پائین" — direction explicitly stated by the
                    // user ("bottom"), so unlike the plain "حاشیه" items
                    // this one is unambiguous.
                    [10, 20, 30].forEach(v => STRUCTURE_FORMATS.push({
                        name: 'mb' + v, title: 'حاشیه پائین ' + v + 'px',
                        def: { selector: 'p,h1,h2,h3,h4,h5,h6,li,blockquote,div', styles: { 'margin-bottom': v + 'px' } }
                    }));
                    // «هایلایت» — تینت آبی برند (طبق تأیید کاربر)، همون
                    // #eaf2fc که برای هاور آیتم‌های پنل المان‌ها هم استفاده
                    // می‌شه (ادامه ۹) — رنگ جدید اختراع نشد.
                    STRUCTURE_FORMATS.push({ name: 'highlight', title: 'هایلایت', def: { inline: 'span', styles: { 'background-color': '#eaf2fc' } } });
                    // «نیمه برجسته» — طبق تأیید کاربر دقیقاً همون فرمت
                    // fw600 رو دوباره لینک می‌کنه (فقط یک ورودی منو با اسم
                    // دیگه، بدون register جدا).
                    STRUCTURE_FORMATS.push({ name: 'fw600', title: 'نیمه برجسته', builtin: true });
                    // سه نوع حاشیه‌ی دور متن — طبق تأیید کاربر: رنگ آبی
                    // برند سایت (#1967d2) + ضخامت ۱px.
                    STRUCTURE_FORMATS.push({ name: 'border_solid', title: 'حاشیه ممتد', def: { inline: 'span', styles: { border: '1px solid #1967d2' } } });
                    STRUCTURE_FORMATS.push({ name: 'border_dotted', title: 'حاشیه نقطه چین', def: { inline: 'span', styles: { border: '1px dotted #1967d2' } } });
                    STRUCTURE_FORMATS.push({ name: 'border_dashed', title: 'حاشیه خط چین', def: { inline: 'span', styles: { border: '1px dashed #1967d2' } } });
                    // "خط زیر" reuses TinyMCE's own pre-registered
                    // 'underline' format (same one Bold/Italic/Underline in
                    // row 1 already use) rather than re-registering it.
                    STRUCTURE_FORMATS.push({ name: 'underline', title: 'خط زیر', builtin: true });
                    STRUCTURE_FORMATS.push({ name: 'underline_dashed', title: 'خط‌چین زیر', def: { inline: 'span', styles: { 'text-decoration-line': 'underline', 'text-decoration-style': 'dashed' } } });
                    STRUCTURE_FORMATS.push({ name: 'overline', title: 'خط بالا', def: { inline: 'span', styles: { 'text-decoration-line': 'overline' } } });
                    STRUCTURE_FORMATS.push({ name: 'overline_dashed', title: 'خط‌چین بالا', def: { inline: 'span', styles: { 'text-decoration-line': 'overline', 'text-decoration-style': 'dashed' } } });
                    STRUCTURE_FORMATS.push({ name: 'bq_center', title: 'نقل قول وسط چین', def: { block: 'blockquote', styles: { 'text-align': 'center' } } });
                    STRUCTURE_FORMATS.push({ name: 'bq_left', title: 'نقل قول چپ', def: { block: 'blockquote', styles: { 'text-align': 'left' } } });
                    STRUCTURE_FORMATS.push({ name: 'bq_right', title: 'نقل قول راست', def: { block: 'blockquote', styles: { 'text-align': 'right' } } });
                    STRUCTURE_FORMATS.push({ name: 'float_right', title: 'شناور راست', def: { inline: 'span', styles: { float: 'right' } } });
                    // «دراپ کپ»/«حاشیه دراپ کپ» — طبق تأیید کاربر، همون
                    // مقادیر واقعی المنتور که قبلاً برای Drop Cap ویجت متن
                    // (حالت «پیش‌فرض»، نه framed/stacked) تأیید و مستند شده
                    // بودن (generateRichTextContentStyle، بالاتر همین فایل:
                    // فونت‌سایز پیش‌فرض 3.75em، فاصله پیش‌فرض 10px) — نه
                    // عدد جدید. «حاشیه دراپ کپ» همون رنگ/ضخامت آبی
                    // برند+۱px بالاست، چون کاربر همون‌جا با «بله برای دراپ
                    // کپ» تأییدش کرد.
                    STRUCTURE_FORMATS.push({ name: 'dropcap', title: 'دراپ کپ', def: { inline: 'span', styles: { float: 'right', 'font-size': '3.75em', 'line-height': '1', 'margin-left': '10px' } } });
                    STRUCTURE_FORMATS.push({ name: 'dropcap_border', title: 'حاشیه دراپ کپ', def: { inline: 'span', styles: { border: '1px solid #1967d2' } } });
                    // "بالانویس"/"زیرنویس" reuse TinyMCE's pre-registered
                    // 'superscript'/'subscript' formats, same reasoning as
                    // 'underline' above.
                    STRUCTURE_FORMATS.push({ name: 'superscript', title: 'بالانویس', builtin: true });
                    STRUCTURE_FORMATS.push({ name: 'subscript', title: 'زیرنویس', builtin: true });
                    STRUCTURE_FORMATS.push({ name: 'small', title: 'کوچک', def: { inline: 'small' } });
                    // ⚠️ ۴ آیتم «حاشیه 0px/10px/20px/30px» (بدون جهت مشخص)
                    // عمداً هنوز اضافه نشدن — کاربر صریح گفت فعلاً نسازم و
                    // برای آخر نگه دارم، نه این‌که حدس بزنم بالاست یا هر ۴
                    // طرف.

                    // ⚠️ editor.formatter doesn't exist yet this early in
                    // setup() (confirmed by an actual crash: "Cannot read
                    // properties of undefined (reading 'register')") — the
                    // Formatter API is only ready once the editor fires
                    // 'init'. addMenuButton() itself IS safe to call here
                    // (same as addIcon above), only the formatter.register
                    // calls needed to move into the 'init' handler below.
                    editor.ui.registry.addMenuButton('structures', {
                        text: 'ساختارها',
                        fetch: (callback) => {
                            callback(STRUCTURE_FORMATS.map(f => ({
                                type: 'togglemenuitem',
                                text: f.title,
                                active: editor.formatter.match(f.name),
                                onAction: () => { editor.formatter.toggle(f.name); editor.nodeChanged(); }
                            })));
                        }
                    });

                    editor.on('init', () => {
                        STRUCTURE_FORMATS.forEach(f => { if (!f.builtin) editor.formatter.register(f.name, f.def); });
                        // محتوای فعلی را در ادیتور بارگذاری می‌کنیم
                        if (self.selected && self.selected.widget === 'richtext') {
                            editor.setContent(self.selected.content.html || '');
                        }
                    });
                    // همگام‌سازی محتوا با Alpine هر بار که تغییر می‌کند
                    editor.on('change keyup input NodeChange', () => {
                        if (self.selected && self.selected.widget === 'richtext') {
                            self.selected.content.html = editor.getContent();
                            self.isDirty = true;
                        }
                    });
                    // Real WordPress classic-editor block-format shortcuts —
                    // Alt+Shift+1..6 for Heading 1-6, Alt+Shift+7 for
                    // Paragraph. TinyMCE has no built-in equivalent for
                    // these (that binding is WordPress's own addition on
                    // top of vanilla TinyMCE), so they're registered by
                    // hand here to match exactly.
                    const formatShortcuts = { '1':'h1', '2':'h2', '3':'h3', '4':'h4', '5':'h5', '6':'h6', '7':'p' };
                    Object.entries(formatShortcuts).forEach(([digit, blockFormat]) => {
                        editor.addShortcut('alt+shift+' + digit, blockFormat === 'p' ? 'بند' : 'تیتر ' + digit, () => {
                            editor.execCommand('FormatBlock', false, blockFormat);
                        });
                    });
                }
            });
        },

        /**
         * حذف TinyMCE و ذخیره محتوا قبل از حذف
         */
        _pbDestroyTinyMCE(widgetToSave) {
            if (typeof tinymce === 'undefined') return;
            const ed = tinymce.get('pb-richtext-editor');
            if (ed) {
                if (widgetToSave && widgetToSave.widget === 'richtext') {
                    widgetToSave.content.html = ed.getContent();
                }
                ed.remove();
            }
        },

        // ── CODEMIRROR HTML EDITOR (ویجت HTML) ─────────────────
        // ادامه ۱۶۹ — عیناً همون چرخه‌حیات TinyMCE بالا (init/destroy روی
        // انتخاب‌شدن ویجت + برگشت به تب محتوا)، این‌بار برای CodeMirror.
        /**
         * مقداردهی اولیه CodeMirror برای ویجت HTML — شماره‌خط واقعی
         * (نه یک overlay دستی)، دقیقاً همون کتابخونه‌ای که ویجت HTML
         * خودِ المنتور هم زیرِ پوسته استفاده می‌کنه.
         */
        _pbInitCodeMirror() {
            const el = document.getElementById('pb-html-editor');
            const wrap = document.getElementById('pb-html-editor-wrap');
            if (!el || !wrap) return;
            const widget = this.selected;
            if (!widget || widget.widget !== 'html') return;

            // اگر نمونه‌ی قبلی هنوز destroy نشده (احتیاط، مثل _pbInitTinyMCE)
            if (this._codeMirrorInstance) {
                try { this._codeMirrorInstance.toTextArea(); } catch (e) {}
                this._codeMirrorInstance = null;
            }
            if (this._codeMirrorResizeObserver) {
                this._codeMirrorResizeObserver.disconnect();
                this._codeMirrorResizeObserver = null;
            }

            const cm = CodeMirror.fromTextArea(el, {
                mode: 'htmlmixed',
                lineNumbers: true,
                lineWrapping: true,
                theme: 'default',
            });
            cm.setValue(widget.content.html || '');
            cm.on('change', () => {
                widget.content.html = cm.getValue();
                this.isDirty = true;
            });

            // خودِ wrapper با CSS resize:vertical قابل کشیدن‌اندازه‌ست
            // (طبق درخواست کاربر)؛ CodeMirror خودکار با تغییر اندازه‌ی
            // parent هماهنگ نمی‌شه، پس با ResizeObserver هر بار اندازه‌ی
            // واقعی wrapper عوض شد، صریح cm.setSize صدا زده می‌شه.
            const applySize = () => { cm.setSize('100%', wrap.clientHeight); cm.refresh(); };
            applySize();
            const ro = new ResizeObserver(applySize);
            ro.observe(wrap);
            this._codeMirrorResizeObserver = ro;
            this._codeMirrorInstance = cm;

            // یک تیک صبر برای اطمینان از layout نهایی، بعد یک refresh
            // دیگه (دقیقاً همون احتیاط رایج CodeMirror برای المان‌هایی که
            // تازه از یک حالت مخفی/در-حال-ساخت وارد DOM دیده شدن).
            setTimeout(() => cm.refresh(), 50);
        },
        _pbDestroyCodeMirror(widgetToSave) {
            const cm = this._codeMirrorInstance;
            if (!cm) return;
            if (widgetToSave && widgetToSave.widget === 'html') {
                widgetToSave.content.html = cm.getValue();
            }
            if (this._codeMirrorResizeObserver) {
                this._codeMirrorResizeObserver.disconnect();
                this._codeMirrorResizeObserver = null;
            }
            try { cm.toTextArea(); } catch (e) {}
            this._codeMirrorInstance = null;
        },

        // ── UPLOAD ────────────────────────────────────────────
        async pbUploadFile(file, type, widget) {
            if (!file) return;

            // حجم فایل را قبل از آپلود چک کن (100MB)
            const maxBytes = 100 * 1024 * 1024;
            if (file.size > maxBytes) {
                alert('حجم فایل بیشتر از ۱۰۰ مگابایت است.');
                return;
            }

            this.pbUploadProgress = 2;
            this.pbUploadTarget = widget.id;

            return new Promise((resolve, reject) => {
                const form = new FormData();
                form.append('file', file);

                const xhr = new XMLHttpRequest();
                xhr.open('POST', '/api/builder/upload');
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.upload.onprogress = (e) => {
                    if (e.lengthComputable) {
                        this.pbUploadProgress = Math.round((e.loaded / e.total) * 90) + 5;
                    }
                };
                xhr.onload = () => {
                    this.pbUploadProgress = 0;
                    this.pbUploadTarget = null;

                    // وقتی post_max_size از سرور رد میشه، 413 برمیگردونه
                    if (xhr.status === 413) {
                        alert('حجم فایل از محدودیت سرور بیشتر است. لطفاً فایل کوچک‌تری انتخاب کنید.');
                        reject(new Error('413'));
                        return;
                    }

                    // گاهی PHP یک warning HTML قبل از JSON اضافه میکنه — JSON را extract میکنیم
                    let res = null;
                    const raw = xhr.responseText;
                    const jsonStart = raw.indexOf('{');
                    try {
                        res = JSON.parse(jsonStart >= 0 ? raw.slice(jsonStart) : raw);
                    } catch (e) {
                        alert('خطای سرور — لطفاً مجدد تلاش کنید.');
                        reject(e);
                        return;
                    }

                    if (xhr.status >= 200 && xhr.status < 300 && res.success) {
                        // gallery-image: push to images array instead of setting src
                        if (type === 'gallery-image') {
                            if (!Array.isArray(widget.content.images)) widget.content.images = [];
                            widget.content.images.push({ src: res.url, alt: '' });
                        } else if (type === 'avatar') {
                            widget.content.avatar = res.url;
                        } else if (type === 'site-logo') {
                            widget.content.logoUrl = res.url;
                        } else if (type === 'play-icon-svg') {
                            widget.content.playIconSvg = res.url;
                            widget.content.playIconType = 'svg';
                        } else if (type === 'toggle-icon-svg') {
                            widget.content.toggleIconSvg = res.url;
                            widget.content.toggleIconType = 'svg';
                        } else if (type === 'cart-btn-icon-svg') {
                            widget.content.iconSvg = res.url;
                            widget.content.iconType = 'svg';
                        } else if (type === 'form-submit-icon-svg') {
                            widget.content.submitIconSvg = res.url;
                            widget.content.submitIconType = 'svg';
                        } else if (type === 'cart-menu-icon-svg') {
                            widget.content.iconSvg = res.url;
                            widget.content.iconType = 'svg';
                        } else if (type === 'cart-menu-close-icon-svg') {
                            widget.content.closeIconSvg = res.url;
                            widget.content.closeIconType = 'svg';
                        } else {
                            widget.content.src = res.url;
                        }
                        this.pbUploadProgress = 100;
                        this.isDirty = true;
                        setTimeout(() => { this.pbUploadProgress = 0; }, 1500);
                        resolve(res.url);
                    } else {
                        const msg = res.message || res.errors?.file?.[0] || 'خطا در آپلود';
                        alert(msg);
                        reject(new Error(msg));
                    }
                };
                xhr.onerror = () => {
                    this.pbUploadProgress = 0;
                    this.pbUploadTarget = null;
                    alert('خطای شبکه — مجدد تلاش کنید');
                    reject(new Error('network error'));
                };
                xhr.send(form);
            });
        },

        // ── MEDIA PICKER METHODS ──────────────────────────────────

        /** باز کردن media picker برای یک المان */
        openMediaPicker(widget, field = 'src', fileType = 'image') {
            this.mediaPicker._widget   = widget;
            this.mediaPicker._field    = field;
            this.mediaPicker._callback = null;
            this.mediaPicker.fileType  = fileType;
            this.mediaPicker.open      = true;
            this.mediaPicker.tab       = 'library';
            this.mediaPicker.search    = '';
            this.fetchMediaFiles();
        },

        /**
         * دکمه‌ی «افزودن پرونده چندرسانه‌ای» بالای ویجت متن (Elementor
         * Text-Editor parity — دقیقاً همون دکمه‌ای که کاربر توی اسکرین‌شات
         * ویرایشگر کلاسیک وردپرس نشون داد). برخلاف openMediaPicker() که یک
         * فیلد ثابت روی یک widget می‌نویسه، اینجا نتیجه باید مستقیم توی
         * محتوای TinyMCE، سرِ همون جایی که مکان‌نما هست درج بشه — همون
         * الگوی callback که selectMediaFile() از قبل پشتیبانی می‌کرد
         * (_callback)، فقط تا حالا هیچ‌جا واقعاً ست نمی‌شد.
         */
        openMediaPickerForRichtext() {
            if (!this.selected || this.selected.widget !== 'richtext') return;
            const widget = this.selected;
            this.mediaPicker._widget = null;
            this.mediaPicker._field  = null;
            this.mediaPicker._callback = (url) => {
                const isVideo = /\.(mp4|webm|ogv|mov)$/i.test(url);
                const html = isVideo
                    ? `<video src="${url}" controls style="max-width:100%"></video>`
                    : `<img src="${url}" alt="" style="max-width:100%;height:auto">`;
                const ed = (typeof tinymce !== 'undefined') ? tinymce.get('pb-richtext-editor') : null;
                if (ed && this.richtextViewMode === 'visual') {
                    ed.insertContent(html);
                    widget.content.html = ed.getContent();
                } else {
                    widget.content.html = (widget.content.html || '') + html;
                }
                this.isDirty = true;
            };
            this.mediaPicker.fileType = 'all';
            this.mediaPicker.open     = true;
            this.mediaPicker.tab      = 'library';
            this.mediaPicker.search   = '';
            this.fetchMediaFiles();
        },

        // «دیداری»/«کد» — Visual/Text، همون دو تبی که خودِ WordPress Classic
        // Editor داره (که Elementor Text Editor هم ازش استفاده می‌کنه).
        // سوییچ به «دیداری» باید HTML خام (که ممکنه توی حالت «کد» دستی
        // ویرایش شده باشه) رو مستقیم توی TinyMCE بریزه — برعکسش لازم نیست،
        // چون content.html همیشه با هر تایپ توی TinyMCE زنده sync می‌شه
        // (رویداد change/keyup/input در _pbInitTinyMCE())، پس textarea حالت
        // «کد» (که مستقیم x-model روی همون content.html هست) از قبل به‌روزه.
        switchRichtextView(mode) {
            if (mode === this.richtextViewMode || !this.selected) return;
            if (mode === 'visual') {
                const ed = (typeof tinymce !== 'undefined') ? tinymce.get('pb-richtext-editor') : null;
                if (ed) ed.setContent(this.selected.content.html || '');
            }
            this.richtextViewMode = mode;
        },

        closeMediaPicker() {
            this.mediaPicker.open      = false;
            this.mediaPicker._callback = null;
        },

        // ── ICON PICKER METHODS ──────────────────────────────────
        /**
         * باز کردن Icon Picker — callback با کلاس FA انتخابی صدا می‌شود
         * مثال: openIconPicker(cls => selected.content.icon = cls)
         */
        openIconPicker(callback) {
            this.iconPicker.callback = callback;
            this.iconPicker.search   = '';
            this.iconPicker.category = 'all';
            this.iconPicker.open     = true;
        },

        /** انتخاب آیکون و بستن پاپ‌آپ */
        selectIcon(cls) {
            if (typeof this.iconPicker.callback === 'function') {
                this.iconPicker.callback(cls);
                this.isDirty = true;
            }
            this.iconPicker.open     = false;
            this.iconPicker.callback = null;
        },

        /** بستن Icon Picker بدون انتخاب */
        closeIconPicker() {
            this.iconPicker.open     = false;
            this.iconPicker.callback = null;
        },

        /** باز کردن پاپ‌آپ عمومی استایل یکی از ۱۹ بخش ویجت «محصولات» */
        openPartStyleEditor(widget, partKey) {
            widget.content.partStyles ??= this.buildDefaultPartStyles();
            widget.content.partStyles[partKey] ??= this.newPartStyleDefault();
            // 🐛 backfill — این بخش شاید از قبل (قبل از اضافه‌شدن align/
            // fontStyle/textTransform/lineHeight/letterSpacing به
            // typoSide()) ساخته شده باشه؛ چون بالا فقط ??= روی کل شیءِ
            // بخشه، نه تک‌تک فیلدهای typography، فیلدهای تازه رو هیچ‌وقت
            // اضافه نمی‌کنه. اینجا هر فیلد غایب رو با مقدار پیش‌فرض واقعی
            // پر می‌کنیم (هم normal هم hover)، دقیقاً همون الگوی
            // backfillWidgetFields() سراسری پروژه.
            const part = widget.content.partStyles[partKey];
            const freshTypo = this.newPartStyleDefault().typography.normal;
            ['normal', 'hover'].forEach(state => {
                part.typography[state] ??= {};
                Object.keys(freshTypo).forEach(k => {
                    if (part.typography[state][k] === undefined) {
                        part.typography[state][k] = typeof freshTypo[k] === 'object' && freshTypo[k] !== null
                            ? JSON.parse(JSON.stringify(freshTypo[k]))
                            : freshTypo[k];
                    }
                });
            });
            // پس‌زمینه از قدیم شکل کاملاً متفاوتی داشت (type/color/gradient.type
            // با ۲ استاپ) — چون فیلدهای جدید (priority/image/size/mode/position/
            // repeat + گرادیانت ۳استاپه) مفهوماً جایگزین کامل اون شکلن، نه فقط
            // فیلد اضافه، اینجا به‌جای backfill سطح-فیلد، اگه هنوز کلید priority
            // رو نداره (یعنی شکل قدیمیه)، کل بخش رو با پیش‌فرض تازه جایگزین می‌کنیم.
            const freshBg = this.newPartStyleDefault().background.normal;
            ['normal', 'hover'].forEach(state => {
                if (part.background[state] === undefined || part.background[state].priority === undefined) {
                    part.background[state] = JSON.parse(JSON.stringify(freshBg));
                }
            });
            // «حاشیه» (border) کاملاً جدیده (Capture187) — روی هر بخشی که قبل از
            // این تغییر ساخته/باز شده، part.border اصلاً وجود نداره. سطح-فیلد
            // backfill می‌کنیم (نه فقط سطح-بخش) چون خودِ فیلد «رنگ» یک قدم بعدتر
            // اضافه شد — یک part.border که قبلاً یک‌بار ذخیره شده (فقط type/
            // radius) رو باید بدون گم‌کردن مقادیرِ از‌قبل‌تنظیم‌شده تکمیل کنیم،
            // دقیقاً همون الگوی typography بالا.
            const freshBorder = this.newPartStyleDefault().border.normal;
            part.border ??= { normal: {}, hover: {} };
            ['normal', 'hover'].forEach(state => {
                part.border[state] ??= {};
                Object.keys(freshBorder).forEach(k => {
                    if (part.border[state][k] === undefined) {
                        part.border[state][k] = typeof freshBorder[k] === 'object' && freshBorder[k] !== null
                            ? JSON.parse(JSON.stringify(freshBorder[k]))
                            : freshBorder[k];
                    }
                });
            });
            // «سایه جعبه» (Capture188) — همون الگوی backfill سطح-فیلدِ بالا.
            const freshShadow = this.newPartStyleDefault().shadow.normal;
            part.shadow ??= { normal: {}, hover: {} };
            ['normal', 'hover'].forEach(state => {
                part.shadow[state] ??= {};
                Object.keys(freshShadow).forEach(k => {
                    if (part.shadow[state][k] === undefined) {
                        part.shadow[state][k] = freshShadow[k];
                    }
                });
            });
            // «نمایش و موقعیت» — همون الگوی backfill سطح-فیلدِ بالا.
            const freshDisplay = this.newPartStyleDefault().display.normal;
            part.display ??= { normal: {}, hover: {} };
            ['normal', 'hover'].forEach(state => {
                part.display[state] ??= {};
                Object.keys(freshDisplay).forEach(k => {
                    if (part.display[state][k] === undefined) {
                        part.display[state][k] = freshDisplay[k];
                    }
                });
            });
            // «CSS دلخواه» — یک فیلد تخت (نه normal/hover)، پس backfill‌ش
            // فقط یک ??= ساده‌ست.
            part.customCss ??= '';
            this.partStyleEditor.widget = widget;
            this.partStyleEditor.part   = partKey;
            this.stateTab.partStyle     = 'normal';
            this.partStyleEditor.open   = true;
        },

        /** بستن پاپ‌آپ استایل بخش */
        closePartStyleEditor() {
            this.partStyleEditor.open   = false;
            this.partStyleEditor.widget = null;
            this.partStyleEditor.part   = null;
        },

        /** اسم فارسیِ بخش جاریِ باز‌شده در پاپ‌آپ (برای عنوان هدر) */
        partStyleEditorLabel() {
            const p = this.partStyleEditor.part;
            const all = [...this.PART_STYLE_KEYS.layout, ...this.PART_STYLE_KEYS.carousel];
            const found = all.find(x => x.key === p);
            return found ? found.label : '';
        },

        // نسخهٔ generic از dimDisplayValue (که hard-code به style./advanced.
        // هست، pagebuilder.js دیگه‌جا) برای هر شیءِ ۴طرفهٔ دلخواه —
        // همون قرارداد «صفر/خالی → نمایش خالی» برای padding/margin بخش‌ها.
        partDimDisplayValue(fourSideObj, side) {
            if (!fourSideObj) return '';
            const v = fourSideObj[side];
            if (v === '' || v === null || v === undefined) return '';
            if (Number(v) === 0) return '';
            return v;
        },
        /**
         * مسیر dot-path واقعیِ یک فیلد داخل پاپ‌آپ استایل بخش —
         * content.partStyles.{part}.{section}.{عادی|هاور}.{field} — برای
         * پاس‌دادن مستقیم به getResponsiveField/setResponsiveField/
         * updateSpacingField (که همه‌شون کاملاً generic روی هر مسیرن،
         * نیازی به تغییر خودشون نبود).
         */
        partStylePath(section, field) {
            const p = this.partStyleEditor.part;
            const state = this.stateTab.partStyle === 'hover' ? 'hover' : 'normal';
            return `content.partStyles.${p}.${section}.${state}.${field}`;
        },
        /**
         * یک کپیِ عمیقِ امن از گرادیانتِ ریسپانسیوِ فعلیِ پاپ‌آپ می‌گیره،
         * mutatorFn رو روی همون کپی اجرا می‌کنه، بعد نتیجه رو با
         * setResponsiveField می‌نویسه — تا push/splice/ویرایشِ یک stop
         * هیچ‌وقت مستقیم روی شیءِ fallback دسکتاپ (وقتی بازه‌ی جاری هنوز
         * override واقعی نداره و getResponsiveField همون شیء دسکتاپ رو
         * برمی‌گردونه) اعمال نشه — بدون این، mutation مستقیم روی reference
         * برگشتی می‌تونست به‌جای بازه‌ی جاری، خودِ دیتای دسکتاپ رو خراب کنه.
         */
        partStyleMutateGradient(mutatorFn) {
            const path  = this.partStylePath('background', 'gradient');
            const cur   = this.getResponsiveField(this.partStyleEditor.widget, path);
            const clone = JSON.parse(JSON.stringify(cur));
            mutatorFn(clone);
            this.setResponsiveField(this.partStyleEditor.widget, path, clone);
        },

        /** لیست آیکون‌های فیلترشده بر اساس جستجو و دسته */
        filteredIcons() {
            const q   = (this.iconPicker.search || '').toLowerCase().trim();
            const cat = this.iconPicker.category;
            return FA_ICONS.filter(ic => {
                if (cat !== 'all' && ic.cat !== cat) return false;
                if (q && !ic.name.includes(q) && !ic.cls.includes(q))  return false;
                return true;
            });
        },

        /** باز کردن media picker با callback (برای مسیرهای nested مثل style.background.image.src) */
        openMediaPickerWithCallback(callback, fileType = 'image') {
            this.mediaPicker._callback = callback;
            this.mediaPicker._widget   = null;
            this.mediaPicker._field    = null;
            this.mediaPicker.fileType  = fileType;
            this.mediaPicker.open      = true;
            this.mediaPicker.tab       = 'library';
            this.mediaPicker.search    = '';
            this.fetchMediaFiles();
        },

        /** انتخاب یک فایل از کتابخانه و اعمال روی المان */
        selectMediaFile(url) {
            const { _widget, _field, _callback } = this.mediaPicker;
            if (_callback) {
                // حالت callback — مستقیم تابع را صدا می‌زنیم
                _callback(url);
                this.mediaPicker._callback = null;
                this.isDirty = true;
            } else if (_widget) {
                if (_field === 'avatar') {
                    _widget.content.avatar = url;
                } else if (_field === 'gallery') {
                    if (!Array.isArray(_widget.content.images)) _widget.content.images = [];
                    _widget.content.images.push({ src: url, alt: '' });
                } else {
                    _widget.content[_field] = url;
                }
                this.isDirty = true;
            }
            this.closeMediaPicker();
        },

        /** بارگذاری لیست فایل‌ها از API با فیلتر نوع */
        async fetchPostCategories() {
            try {
                const res = await fetch('/api/builder/post-categories');
                this.postCategories = await res.json();
            } catch (e) {
                // در صورت خطا، آرایه خالی باقی می‌ماند
            }
        },

        /** بارگذاری لیست منوهای واقعی (location/name/items) برای ویجت نوار
         *  ناوبری — دقیقاً معادل «WordPress menu picker» خودِ المنتور. */
        async fetchMenus() {
            try {
                const res = await fetch('/api/builder/menus');
                this.menus = await res.json();
            } catch (e) {
                this.menus = [];
            }
        },

        /** آیتم‌های واقعیِ منوی انتخاب‌شده (بر اساس location) — برای هم
         *  کانواس (پیش‌نمایش زنده) هم منطق مشترکی که تب محتوا لازم داره. */
        navMenuItems(location) {
            const m = (this.menus || []).find(x => x.location === location);
            return (m && Array.isArray(m.items)) ? m.items : [];
        },

        // ادامه ۱۵۹ — canvas-live-parity برای رنگ «فعال» منو: آینه‌ی دقیق
        // $isActiveUrl سمت PHP (_render_functions.blade.php)، این‌بار روی
        // this.currentPagePath (مسیر واقعی صفحه‌ای که همین الان ویرایش
        // می‌شه — pageBuilder() از builderPreviewUrl پر می‌شه). قبلاً کانواس
        // یک شبیه‌سازی جعلی داشت (کلیک روی تب «فعال» → همیشه فقط اولین
        // آیتم رنگ می‌گرفت، فارغ از URL واقعی) که دقیقاً همون چیزی بود که
        // باعث می‌شد «با کلیک روی تب هاور/فعال، همه‌ی متن منو با هم رنگ
        // عوض بشه» — یک رفتار که هیچ‌وقت روی سایت منتشرشده وجود نداشت.
        isActiveUrl(url) {
            if (!url || url === '#') return false;
            const path = String(url).replace(/^\/+/, '');
            const current = String(this.currentPagePath || '').replace(/^\/+/, '');
            return path === '' ? current === '' : current.startsWith(path);
        },

        /** گزینه‌های فیلد «انیمیشن» — وابسته به نوع Pointer فعلی */
        pointerAnimationOptions(pointer) {
            return POINTER_ANIMATION_OPTIONS[pointer] || [];
        },

        async fetchMediaFiles() {
            this.mediaPicker.loading = true;
            try {
                const url = `/api/builder/media-files?type=${this.mediaPicker.fileType}`;
                const res = await fetch(url, {
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                });
                this.mediaPicker.files = await res.json();
            } catch (e) {
                console.error('media-files fetch error', e);
            }
            this.mediaPicker.loading = false;
        },

        /** آپلود از تب upload در media picker و بازگشت به library */
        async pbMediaPickerUpload(file) {
            if (!file) return;
            this.mediaPicker._uploadProgress = 2;
            const form = new FormData();
            form.append('file', file);
            form.append('_token', this.csrf);
            return new Promise((resolve) => {
                const xhr = new XMLHttpRequest();
                xhr.open('POST', '/api/builder/media-upload');
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.upload.onprogress = (e) => {
                    if (e.lengthComputable) {
                        this.mediaPicker._uploadProgress = Math.round((e.loaded / e.total) * 90) + 5;
                    }
                };
                xhr.onload = async () => {
                    this.mediaPicker._uploadProgress = 0;
                    let res = null;
                    try { res = JSON.parse(xhr.responseText); } catch {}
                    if (res && res.success) {
                        // رفرش کتابخانه و انتخاب فایل آپلودشده
                        await this.fetchMediaFiles();
                        this.mediaPicker.tab = 'library';
                        this.selectMediaFile(res.url);
                    }
                    resolve(res);
                };
                xhr.onerror = () => { this.mediaPicker._uploadProgress = 0; resolve(null); };
                xhr.send(form);
            });
        },

        pbYoutubeEmbed(url) {
            if (!url) return '';
            const match = url.match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|shorts\/))([A-Za-z0-9_-]{11})/);
            return match ? 'https://www.youtube.com/embed/' + match[1] : url;
        },

        /**
         * متن زیرنویس ویجت تصویر — مطابق درخواست کاربر (2026-08-25):
         * «پیوست کپشن» = نام فایل عکس (این پروژه، برخلاف وردپرس، کپشن
         * جدای هر فایل رو ذخیره نمی‌کنه؛ خودِ کاربر تأیید کرد منظورش
         * دقیقاً نام فایله)، «کپشن دلخواه» = متن آزاد `content.caption`.
         * مستقیم توسط هم رندرر کانواس (این تابع) هم رندرر PHP
         * (`pbImageCaptionText()` در _render_functions.blade.php،
         * منطق آینه) استفاده می‌شه — طبق قانون دائمی canvas/site parity.
         */
        imageCaptionText(widget) {
            const c = widget.content || {};
            if (!c.src) return '';
            if (c.captionSource === 'custom') return c.caption || '';
            if (c.captionSource === 'attachment') {
                try {
                    return decodeURIComponent(new URL(c.src, window.location.origin).pathname.split('/').pop() || '');
                } catch (e) {
                    return (c.src.split('/').pop() || '').split('?')[0];
                }
            }
            return '';
        },

        /**
         * آیکون پخش روی «پوشش روی تصویر» ویجت ویدیو — آینه‌ی دقیق
         * pbVideoPlayIconHtml() سمت PHP. سه حالت دقیقاً مطابق ICONS
         * control واقعی Widget_Video المنتور: پیش‌فرض/کتابخانه/SVG آپلودی.
         */
        videoPlayIconHtml(widget) {
            const c = widget.content || {};
            if (!c.showPlayIcon) return '';
            // اندازه ریسپانسیوه (تب استایل، «پوشش روی تصویر»)؛ رنگ فقط روی
            // حالت‌های آیکون‌فونت (پیش‌فرض/کتابخانه) معنی داره — تصویر SVG
            // آپلودی از قبل رنگ‌آمیزی‌شده، با CSS color قابل تغییر نیست.
            const rawSize = this.getResponsiveField(widget, 'content.playIconSize');
            const sizeCss = (rawSize && typeof rawSize === 'object' && rawSize.value !== '' && rawSize.value != null)
                ? `${rawSize.value}${rawSize.unit || 'px'}`
                : '64px';
            const color = c.playIconColor || '#fff';
            if (c.playIconType === 'svg' && c.playIconSvg) {
                return `<img src="${c.playIconSvg}" style="width:${sizeCss};height:${sizeCss};display:block">`;
            }
            if (c.playIconType === 'library' && c.playIconClass) {
                return `<i class="${c.playIconClass}" style="font-size:${sizeCss};color:${color}"></i>`;
            }
            return `<i class="mdi mdi-play-circle" style="font-size:${sizeCss};color:${color}"></i>`;
        },

        /**
         * کلیک روی «پوشش روی تصویر» ویجت ویدیو (کانواس) — آینه‌ی دقیق
         * click handler واقعی سایت منتشرشده (render.blade.php's
         * data-pb-video-overlay). ویدیو/آیفریم کناری رو واقعاً پخش می‌کنه
         * و پوشش رو (فقط برای همین session ویرایشگر، بدون ذخیره در دیتا —
         * videoOverlayDismissed خارج از config است) مخفی می‌کنه تا نوار
         * کنترل واقعی زیرش کاملاً در دسترس بشه.
         */
        pbPlayVideoOverlay(event, widget) {
            const wrap  = event.currentTarget.parentElement;
            const media = wrap ? wrap.querySelector('video, iframe') : null;
            this.videoOverlayDismissed[widget.id] = true;
            if (!media) return;
            if (media.tagName === 'VIDEO') {
                media.play().catch(() => {});
            } else if (media.tagName === 'IFRAME') {
                try {
                    const url = new URL(media.src);
                    url.searchParams.set('autoplay', '1');
                    media.src = url.toString();
                } catch (e) { /* noop */ }
            }
        },

        // ── HOVER CSS INJECTION (Part A — file 02, extended file 03/06) ─
        generateHoverCSS(container, depth = 0) {
            const hoverStyles = this.generateContainerStyle(container, this.activeBreakpoint, 'hover', depth);
            let css = '';
            if (hoverStyles) {
                css += `[data-container-id="${container.id}"]:hover .pb-container-inner { ${hoverStyles} }`;
            }
            const gc = container.style.globalColors;
            if (gc && gc.linkColor) {
                css += `\n[data-container-id="${container.id}"] a { color: ${gc.linkColor}; }`;
            }
            // Hover transform (Part E — file 06)
            const th = container.advanced && container.advanced.transformHover;
            if (th) {
                const ht = [];
                if (th.rotate) ht.push(`rotate(${th.rotate}deg)`);
                if (th.rotateX) ht.push(`rotateX(${th.rotateX}deg)`);
                if (th.rotateY) ht.push(`rotateY(${th.rotateY}deg)`);
                if (th.skewX) ht.push(`skewX(${th.skewX}deg)`);
                if (th.skewY) ht.push(`skewY(${th.skewY}deg)`);
                if (th.scaleX !== 1 || th.scaleY !== 1) ht.push(`scale(${th.scaleX}, ${th.scaleY})`);
                if (th.offsetX || th.offsetY) ht.push(`translate(${th.offsetX}px, ${th.offsetY}px)`);
                if (th.flipH) ht.push('scaleX(-1)');
                if (th.flipV) ht.push('scaleY(-1)');
                if (ht.length) {
                    css += `\n[data-container-id="${container.id}"]:hover { transform: ${ht.join(' ')}; transition: transform ${th.transitionDuration || 300}ms ease; }`;
                }
            }
            return css;
        },

        generateHoverCSSRecursive(container, depth = 0) {
            let css = this.generateHoverCSS(container, depth);
            if (container.children) {
                container.children.forEach(child => {
                    if (child.type !== 'widget') {
                        css += '\n' + this.generateHoverCSSRecursive(child, depth + 1);
                    }
                });
            }
            return css;
        },

        // ── CUSTOM CSS INJECTION (Part D/E — file 06) ─────────
        generateCustomCSS(container) {
            const customCss = container.advanced && container.advanced.customCss;
            if (!customCss || !customCss.trim()) return '';
            return customCss.replace(/\bselector\b/g, `[data-container-id="${container.id}"]`);
        },

        generateCustomCSSRecursive(container) {
            let css = this.generateCustomCSS(container);
            if (container.children) {
                container.children.forEach(child => {
                    if (child.type !== 'widget') {
                        css += '\n' + this.generateCustomCSSRecursive(child);
                    }
                });
            }
            return css;
        },

        // ── CUSTOM ATTRIBUTES (Phase 7.3 — Elementor's key|value-per-line
        // textarea convention: the designer types the FULL attribute name
        // themselves, one per line, so a `data-` prefix is only present when
        // they actually typed it — this function must NOT add one on top).
        customAttrsObject(container) {
            const attrs = container.advanced && container.advanced.customAttributes;
            if (!attrs || !attrs.length) return {};
            const result = {};
            attrs.forEach(attr => {
                if (attr.key && attr.key.trim()) {
                    result[attr.key.trim()] = attr.value || '';
                }
            });
            return result;
        },

        // Bare `x-bind="obj"` (Alpine's multi-attribute form) only evaluates
        // once at mount — Alpine's own directive source wraps the `x-bind:foo`
        // single-attribute form in a reactive `effect()`, but NOT the bare
        // object form, so it never re-applies attributes after the initial
        // render. That's fine for attributes fixed at creation time, but the
        // whole point of Phase 7.3's textarea is editing this live and seeing
        // it reflected immediately — so this container-node's custom
        // attributes go through `x-effect` (genuinely reactive) calling this,
        // which manually diffs and re-applies data-* mounts to the target
        // element instead of relying on x-bind's one-shot object binding.
        applyCustomAttrs(el, container) {
            const next = this.customAttrsObject(container);
            const prevKeys = el._pbCustomAttrKeys || [];
            prevKeys.forEach(key => { if (!(key in next)) el.removeAttribute(key); });
            Object.entries(next).forEach(([key, value]) => el.setAttribute(key, value));
            el._pbCustomAttrKeys = Object.keys(next);
        },

        // Textarea getter/setter pair (same pattern as conditionalRulesText/
        // setConditionalRulesText): the array of {key,value} stays the real
        // stored shape (unchanged from before this phase, so nothing about
        // persistence/save format changes), the textarea is just a derived
        // one-line-per-entry text view of it.
        customAttributesText(container) {
            const attrs = (container.advanced && container.advanced.customAttributes) || [];
            return attrs.map(a => `${a.key || ''}|${a.value || ''}`).join('\n');
        },
        setCustomAttributesText(container, text) {
            container.advanced.customAttributes = text.split('\n')
                .map(line => {
                    const idx = line.indexOf('|');
                    if (idx === -1) return { key: line.trim(), value: '' };
                    return { key: line.slice(0, idx).trim(), value: line.slice(idx + 1).trim() };
                })
                .filter(a => a.key);
        },

        // ── SHAPE DIVIDERS (Part B/D — file 03) ───────────────
        renderShapeDividers(container) {
            const dividers = container.style.shapeDividers;
            if (!dividers) return '';
            const render = (cfg, position) => {
                if (!cfg || cfg.type === 'none' || !SHAPE_DIVIDERS[cfg.type]) return '';
                const path = SHAPE_DIVIDERS[cfg.type];
                const posStyle = position === 'top' ? 'top:0' : 'bottom:0';
                const isTop = position === 'top';
                const flipX = cfg.flip ? 'scaleX(-1)' : '';
                const flipY = isTop ? 'scaleY(-1)' : '';
                const transform = [flipX, flipY].filter(Boolean).join(' ') || 'none';
                const zIndex = cfg.front ? 2 : 0;
                return `<div style="position:absolute;left:0;right:0;${posStyle};height:${cfg.height || 100}px;width:100%;overflow:hidden;z-index:${zIndex};transform:${transform};line-height:0"><svg viewBox="0 0 1000 100" preserveAspectRatio="none" style="display:block;margin:0 auto;width:${cfg.width || 100}%;height:100%;fill:${cfg.color || '#ffffff'}"><path d="${path}"/></svg></div>`;
            };
            return render(dividers.top, 'top') + render(dividers.bottom, 'bottom');
        },

        // ادامه ۱۳۷ — کاربر گزارش داد جدا کننده‌ی ویجت فاصله‌گذار می‌تونه
        // از خودِ کادر ویجت بزرگ‌تر باشه و بیرون بزنه (مثلاً فاصله‌گذار
        // ۴۰px با یک جدا کننده‌ی ۱۰۰px ارتفاع — که چون position:absolute
        // است، هیچ محدودیت طبیعی‌ای از ارتفاع واقعی wrapper نداره). این
        // متد فقط تشخیص می‌ده آیا وضعیت کلیپ (overflow:hidden) لازمه یا نه
        // — نه فقط برای spacer، برای هر گره‌ای (کانتینر یا ویجت) که واقعاً
        // یک جدا کننده‌ی فعال داره، تا اگه در آینده ویجت دیگه‌ای هم این
        // فیچر رو گرفت همین رفتار درست رو داشته باشه.
        hasActiveShapeDivider(node) {
            const d = node && node.style && node.style.shapeDividers;
            if (!d) return false;
            return (d.top && d.top.type && d.top.type !== 'none') || (d.bottom && d.bottom.type && d.bottom.type !== 'none');
        },

        getShapeDividerKeys() {
            return Object.keys(SHAPE_DIVIDERS);
        },

        getShapePath(key) {
            return SHAPE_DIVIDERS[key] || '';
        },

        getShapeDividerName(key) {
            return SHAPE_DIVIDER_NAMES[key] || key;
        },

        // ── MOTION EFFECTS (Part B — file 05) ────────────────
        initEntranceAnimations() {
            if (this._entranceObserver) {
                this._entranceObserver.disconnect();
                this._entranceObserver = null;
            }
            const root = document.getElementById('pb-canvas-wrap');
            if (!root) return;

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (!entry.isIntersecting) return;
                    const el = entry.target;
                    const cid = el.dataset.containerId;
                    if (!cid) return;
                    const container = this.findContainer(cid);
                    if (!container || !container.advanced) return;

                    const entrance = container.advanced.motionEffects && container.advanced.motionEffects.entrance;
                    if (entrance && entrance.animation !== 'none') {
                        el.style.animationDuration = (entrance.duration || 1000) + 'ms';
                        el.style.animationDelay   = (entrance.delay   || 0)    + 'ms';
                        el.classList.add('pb-anim-' + entrance.animation);
                    }

                    const blockReveal = container.advanced.blockReveal;
                    if (blockReveal && blockReveal.enabled) {
                        const panel = el.querySelector('.pb-reveal-left,.pb-reveal-right,.pb-reveal-top,.pb-reveal-bottom');
                        if (panel) panel.classList.add('pb-reveal-active');
                    }

                    observer.unobserve(el);
                });
            }, { threshold: 0.2, root });

            document.querySelectorAll('[data-container-id]').forEach(el => {
                const cid = el.dataset.containerId;
                const container = this.findContainer(cid);
                if (!container || !container.advanced) return;
                const entrance = container.advanced.motionEffects && container.advanced.motionEffects.entrance;
                const blockReveal = container.advanced.blockReveal;
                if ((entrance && entrance.animation !== 'none') || (blockReveal && blockReveal.enabled)) {
                    observer.observe(el);
                }
            });

            this._entranceObserver = observer;
        },

        initScrollParallax() {
            const wrap = document.getElementById('pb-canvas-wrap');
            if (!wrap || this._scrollListenerAttached) return;
            let ticking = false;
            wrap.addEventListener('scroll', () => {
                if (!ticking) {
                    requestAnimationFrame(() => {
                        this.applyScrollParallax(wrap);
                        ticking = false;
                    });
                    ticking = true;
                }
            });
            this._scrollListenerAttached = true;
        },

        applyScrollParallax(wrap) {
            const wrapRect = wrap.getBoundingClientRect();
            document.querySelectorAll('[data-container-id]').forEach(el => {
                const cid = el.dataset.containerId;
                const container = this.findContainer(cid);
                if (!container || !container.advanced) return;
                const scroll = container.advanced.motionEffects && container.advanced.motionEffects.scroll;
                if (!scroll || !scroll.enabled) return;

                const elRect = el.getBoundingClientRect();
                const elTop = elRect.top - wrapRect.top;
                const progress = 1 - (elTop + elRect.height) / (wrapRect.height + elRect.height);
                const clamped = Math.max(0, Math.min(1, progress));

                const start = (scroll.viewportStart || 0)   / 100;
                const end   = (scroll.viewportEnd   || 100) / 100;
                if (clamped < start || clamped > end) return;

                const scrollProgress = (clamped - start) / Math.max(end - start, 0.001);
                const offset = (scrollProgress - 0.5) * (scroll.speed || 4) * 50;
                const inner = el.querySelector('.pb-container-inner');
                if (!inner) return;
                inner.style.transform = scroll.direction === 'horizontal'
                    ? `translateX(${offset}px)`
                    : `translateY(${offset}px)`;
            });
        },

        initMouseTrack() {
            const wrap = document.getElementById('pb-canvas-wrap');
            if (!wrap || this._mouseListenerAttached) return;
            wrap.addEventListener('mousemove', (e) => this.applyMouseTrack(e, wrap));
            wrap.addEventListener('mouseleave', () => {
                document.querySelectorAll('[data-container-id]').forEach(el => {
                    const inner = el.querySelector('.pb-container-inner');
                    if (inner) inner.style.transform = '';
                });
            });
            this._mouseListenerAttached = true;
        },

        applyMouseTrack(e, wrap) {
            document.querySelectorAll('[data-container-id]').forEach(el => {
                const cid = el.dataset.containerId;
                const container = this.findContainer(cid);
                if (!container || !container.advanced) return;
                const mouse = container.advanced.motionEffects && container.advanced.motionEffects.mouse;
                if (!mouse || !mouse.enabled) return;

                const rect = el.getBoundingClientRect();
                const x = (e.clientX - (rect.left + rect.width  / 2)) / (rect.width  / 2);
                const y = (e.clientY - (rect.top  + rect.height / 2)) / (rect.height / 2);
                const speed = mouse.speed || 1;
                const inner = el.querySelector('.pb-container-inner');
                if (!inner) return;

                if (mouse.effect === 'tilt') {
                    inner.style.transform = `perspective(1000px) rotateX(${y * speed * 10}deg) rotateY(${x * speed * 10}deg)`;
                } else if (mouse.effect === 'move') {
                    inner.style.transform = `translate(${x * speed * 10}px, ${y * speed * 10}px)`;
                } else if (mouse.effect === 'scale') {
                    inner.style.transform = `scale(${1 + Math.abs(x) * speed * 0.05})`;
                }
            });
        },

        _forEachContainer(list, fn) {
            for (const c of list) {
                fn(c);
                if (c.children) this._forEachContainer(c.children, fn);
            }
        },

        initParticles() {
            if (typeof tsParticles === 'undefined') return;
            clearTimeout(this._particlesTimer);
            this._particlesTimer = setTimeout(() => {
                this._forEachContainer(this.config.containers, container => {
                    if (!container.advanced || !container.advanced.particles) return;
                    const p = container.advanced.particles;
                    if (!p.enabled) return;
                    const elId = 'particles-' + container.id;
                    const el = document.getElementById(elId);
                    if (!el) return;
                    tsParticles.load(elId, {
                        fullScreen: { enable: false },
                        particles: {
                            number:  { value: p.density || 80 },
                            color:   { value: p.color   || '#1967d2' },
                            move:    { enable: true, speed: p.speed || 1 },
                            opacity: { value: p.opacity ?? 1 },
                            shape:   { type: p.shape || 'circle' },
                            size:    { value: { min: p.sizeMin ?? 2, max: p.sizeMax ?? 5 } }
                        },
                        background: { color: 'transparent' }
                    });
                });
            }, 300);
        },

        // ── STRUCTURE PICKER ─────────────────────────────────
        applyStructurePreset(containerId, presetIndex) {
            const container = this.findContainer(containerId);
            if (!container) return;

            const presets = [
                [50, 50],
                [33.33, 33.33, 33.34],
                [33.33, 66.67],
                [25, 25, 25, 25],
                [100],
                [66.67, 33.33]
            ];
            const gridColsMap = [2, 3, 2, 4, 1, 2];

            if (container.layout.containerType === 'grid') {
                container.layout.gridCols = gridColsMap[presetIndex];
                container.structurePickerDismissed = true;
            } else {
                if (!container.layout.direction) container.layout.direction = 'row';
                // No Wrap, matching real Elementor's default — see the note
                // in childrenAreaStyle().
                container.layout.wrap = false;
                presets[presetIndex].forEach(w => {
                    const child = this.defaultContainer();
                    child.layout.width = { value: w, unit: '%' };
                    child.layout.flexGrow = true;
                    child.structurePickerDismissed = true;
                    container.children.push(child);
                });
            }

            this.isDirty = true;
            this.saveHistory('ساختار کانتینر تغییر کرد');
            this.$nextTick(() => {
                this.refreshSortable();
                this.refreshResize();
            });
        },

        addFlexColumn() {
            if (!this.selected || this.selected.layout.containerType === 'grid') return;
            if (this.selected.children.length >= 12) return;

            const child = this.defaultContainer();
            child.structurePickerDismissed = true;
            this.selected.children.push(child);

            const count = this.selected.children.length;
            const equalWidth = Math.round((100 / count) * 100) / 100;
            this.selected.children.forEach(c => {
                if (c.layout && c.layout.width) {
                    c.layout.width = { value: equalWidth, unit: '%' };
                }
            });

            this.isDirty = true;
            this.saveHistory('ستون افزوده‌شده');
            this.$nextTick(() => {
                this.refreshSortable();
                this.refreshResize();
            });
        },

        removeFlexColumn() {
            if (!this.selected || this.selected.layout.containerType === 'grid') return;
            if (this.selected.children.length === 0) return;

            this.selected.children.pop();

            if (this.selected.children.length > 0) {
                const count = this.selected.children.length;
                const equalWidth = Math.round((100 / count) * 100) / 100;
                this.selected.children.forEach(c => {
                    if (c.layout && c.layout.width) {
                        c.layout.width = { value: equalWidth, unit: '%' };
                    }
                });
            }

            this.isDirty = true;
            this.saveHistory('ستون حذف شد');
            this.$nextTick(() => {
                this.refreshSortable();
                this.refreshResize();
            });
        },

        // ── OVERLAY STYLE (Part D — file 02) ──────────────────
        generateOverlayStyle(container) {
            const ov = container.style.overlay;
            // Visibility used to be a separate x-show="...overlay.enabled" on
            // the element in container-node.blade.php, alongside this :style
            // binding. After undo()/redo() replace this.config wholesale,
            // that x-show could go stale and keep the layer visible even
            // though .enabled had gone back to false in the real data — a
            // container showing a dark rgba(0,0,0,0.5) tint that no longer
            // matched its own stored overlay.enabled:false (confirmed live:
            // config showed enabled:false on every container while the
            // canvas still rendered the overlay). Returning 'display:none'
            // from THIS single already-reactive binding, instead of relying
            // on a second independently-tracked directive, removes the
            // second reactive dependency that was going stale.
            if (!ov || !ov.enabled) return 'display:none';
            // Positioning lives HERE now, not as a separate static style="" on
            // the element in container-node.blade.php — Alpine's :style (string
            // form) replaces the whole cssText, so a static style="" sitting
            // next to it on the same element gets silently wiped (documented
            // rule in CLAUDE.md, first found on the shape-divider grid).
            const styles = ['position:absolute', 'inset:0', 'pointer-events:none', 'z-index:1'];
            if (ov.type === 'gradient' && ov.gradient) {
                const g = ov.gradient;
                const stops = g.stops.map(s => `${s.color} ${s.position}%`).join(', ');
                const bg = g.type === 'linear'
                    ? `linear-gradient(${g.angle || 135}deg, ${stops})`
                    : `radial-gradient(circle, ${stops})`;
                styles.push(`background:${bg}`);
            } else if (ov.type === 'image' && ov.image && ov.image.src) {
                styles.push(`background-image:url('${ov.image.src}')`);
                styles.push(`background-position:${ov.image.position || 'center center'}`);
                styles.push(`background-size:${ov.image.size || 'cover'}`);
                styles.push(`background-repeat:${ov.image.repeat || 'no-repeat'}`);
                styles.push(`background-attachment:${ov.image.attachment || 'scroll'}`);
            } else {
                styles.push(`background:${ov.color || 'rgba(0,0,0,0.5)'}`);
            }
            styles.push(`opacity:${(ov.opacity || 0) / 100}`);
            return styles.join(';');
        }
    };
}

window.pageBuilder = pageBuilder;
