import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/dashboard.css',
                'resources/css/landing.css',
                'resources/css/auth.css',
                'resources/js/app.js',
                'resources/js/dashboard.js',
                'resources/js/landing.js',
                'resources/js/auth.js',
            ],
            refresh: true,
        }),
    ],
});
