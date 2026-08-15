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

window.Alpine = Alpine;
window.Sortable = Sortable;

Alpine.start();
