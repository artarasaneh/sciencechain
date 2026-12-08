import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/frontend.css',
                // فونت‌های اختیاری «انتخاب فونت» ویجت‌ها — ورودی جدا تا قالب بتواند
                // غیرمسدودکننده لودش کند (۲۰۲۶-۱۱-۱۴، بهینه‌سازی PageSpeed)
                'resources/css/frontend-fonts.css',
                'resources/js/app.js',
                'resources/js/admin-dashboard.js',
                'resources/js/frontend.js',
                'resources/js/bs-particles.js',
                'resources/js/bootstrap-customizer.js',
                'resources/js/redshop-customizer.js',
                'modules/ArtMentor/Resources/js/pagebuilder.js',
                // کانواس iframe ویرایشگر (۲۰۲۶-۱۲-۰۸) — فقط داخل صفحه‌ی canvas-frame لود می‌شود
                'modules/ArtMentor/Resources/js/canvas-frame.js',
            ],
            refresh: true,
        }),
    ],
});
