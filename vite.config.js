import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

// The "summit" theme assets. Fonts are bundled locally (no Google Fonts / CDN).
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/summit.css', 'resources/js/summit.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
