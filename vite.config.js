import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { local } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                // Fichier dans le dépôt : pas de téléchargement au moment du build.
                local('Instrument Sans', {
                    optimizedFallbacks: false,
                    variants: [{ src: 'resources/fonts/InstrumentSans-Variable.woff2', weight: '400 700' }],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
