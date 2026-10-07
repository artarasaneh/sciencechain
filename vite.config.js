import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/frontend.css',
                'resources/js/app.js',
                'resources/js/admin-dashboard.js',
                'resources/js/frontend.js',
                'resources/js/bs-particles.js',
                'resources/js/bootstrap-customizer.js',
                'resources/js/redshop-customizer.js',
                'modules/ArtMentor/Resources/js/pagebuilder.js',
            ],
            refresh: true,
        }),
    ],
});
