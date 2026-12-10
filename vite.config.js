import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            // tokens.css is the single design-token contract, shared by the panel and the public pages.
            input: [
                'resources/css/app.css',
                'resources/css/tokens.css',
                'resources/css/filament/vet/theme.css',
                'resources/js/app.js',
            ],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
                // DESIGN.md §2.4: Montserrat for the UI, Cinzel only for the clinic name.
                bunny('Montserrat', {
                    weights: [400, 500, 600, 700],
                }),
                bunny('Cinzel', {
                    weights: [600, 700],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
        host: '0.0.0.0',
        hmr: { host: process.env.VITE_HMR_HOST },
    },
});
