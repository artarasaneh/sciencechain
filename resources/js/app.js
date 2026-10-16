import './bootstrap';

import Alpine from 'alpinejs';
import Sortable from 'sortablejs';

// Font Awesome 7 Free — صفحات ادمین
import '@fortawesome/fontawesome-free/css/fontawesome.css';
import '@fortawesome/fontawesome-free/css/solid.css';
import '@fortawesome/fontawesome-free/css/regular.css';
import '@fortawesome/fontawesome-free/css/brands.css';

// Tabler Icons — self-hosted (فقط وزن پایه؛ وزن‌های ۲۰۰/۳۰۰ فقط توی
// pagebuilder.js لازمن). برای آیکون‌هایی مثل ti-app-window/ti-shopping-cart
// که در صفحات ادمین (نه فقط خودِ ویرایشگر) استفاده می‌شن.
import '@tabler/icons-webfont/dist/tabler-icons.css';

// فونت توپر Tabler فقط برای فلش caret-left پنل «سفارشی‌سازی قالب»
// (ر.ک. توضیح کامل در خودِ فایل — چرا کل tabler-icons-filled.css import نشد)
import '../css/tabler-icons-filled-caret.css';

// Material Design Icons — self-hosted، برای پاپ‌آپ «استایل کلی سایت»ی
// bootstrap-customizer.blade.php (پورت از پاپ‌آپ عمومی partStyleEditor
// در ArtMentor، که از همین آیکون‌ست استفاده می‌کنه: chevron/vector-link/
// image-outline/format-*/arrow-expand-*).
import '@mdi/font/css/materialdesignicons.min.css';

// Vazirmatn — self-hosted (builder صفحه و کل پنل مدیریت از این entry بارگذاری می‌کنند). ۳۰۰/۵۰۰/۶۰۰ جای لینک
// fonts.googleapis.com ِ admin/layouts/app (که این وزن‌ها را هم می‌داد) — تا font-light/medium/semibold پنل عوض نشود.
import '@fontsource/vazirmatn/300.css';
import '@fontsource/vazirmatn/400.css';
import '@fontsource/vazirmatn/500.css';
import '@fontsource/vazirmatn/600.css';
import '@fontsource/vazirmatn/700.css';

// انتخاب فونت ویجت‌ها (Arta Builder، تب استایل) — لیست کوتاه، همه self-hosted
// از npm/@fontsource (بدون CDN گوگل)، طبق تأیید کاربر. هر فونت جدید هم اینجا
// هم در resources/js/frontend.js اضافه شود (اولی برای پیش‌نمایش کانواس، دومی
// برای سایت منتشرشده) — وگرنه فقط توی ویرایشگر درست دیده می‌شه.
import '@fontsource/roboto/400.css';
import '@fontsource/roboto/700.css';
import '@fontsource/open-sans/400.css';
import '@fontsource/open-sans/700.css';
import '@fontsource/lato/400.css';
import '@fontsource/lato/700.css';
import '@fontsource/montserrat/400.css';
import '@fontsource/montserrat/700.css';
import '@fontsource/poppins/400.css';
import '@fontsource/poppins/700.css';
import '@fontsource/inter/400.css';
import '@fontsource/inter/700.css';
import '@fontsource/playfair-display/400.css';
import '@fontsource/playfair-display/700.css';

window.Alpine = Alpine;
window.Sortable = Sortable;

// Arta Builder (ArtMentor) — recursive canvas node scope. window.pbMountNode()
// (modules/ArtMentor/Resources/js/pagebuilder.js) clones the shared #pb-node-tpl
// template per container/widget node and hands the clone its own {node, depth,
// parentNode} via x-data="pbNodeScope('kN')"; the actual payload is stashed on
// window._pbPendingNodeData[key] right before the clone is mounted, since Alpine
// data() factories only receive the string passed in the x-data expression.
Alpine.data('pbNodeScope', (key) => {
    const pending = (window._pbPendingNodeData && window._pbPendingNodeData[key]) || {};
    if (window._pbPendingNodeData) delete window._pbPendingNodeData[key];
    return {
        node: pending.node ?? null,
        depth: pending.depth ?? 0,
        parentNode: pending.parentNode ?? null,
    };
});

Alpine.start();
