import './bootstrap';

import Alpine from 'alpinejs';
import Sortable from 'sortablejs';

// Font Awesome 7 Free — صفحات ادمین
import '@fortawesome/fontawesome-free/css/fontawesome.css';
import '@fortawesome/fontawesome-free/css/solid.css';
import '@fortawesome/fontawesome-free/css/regular.css';
import '@fortawesome/fontawesome-free/css/brands.css';

// Vazirmatn — self-hosted (builder صفحه از این entry بارگذاری می‌کند)
import '@fontsource/vazirmatn/400.css';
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

Alpine.start();
