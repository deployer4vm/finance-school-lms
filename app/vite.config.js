import {
    defineConfig
} from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from "@tailwindcss/vite";
import { viteStaticCopy } from 'vite-plugin-static-copy';
import { glob } from 'glob';

export default defineConfig(({ command, mode }) => {
    const isWatch = process.argv.includes('--watch');

    return {
    resolve: {
        preserveSymlinks: true,
    },
    plugins: [
        laravel({
            input: [
                'resources/css/base.css',
                'resources/css/app.css',
                'resources/css/frontend.css',
                'resources/css/guest.css',
                'resources/js/base.js',
                'resources/js/app.js',
                'resources/js/frontend.js',
                'resources/js/guest.js',
            ],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        tailwindcss(),
// Only enable static copy in production builds, not in watch mode
        ...(!isWatch ? [
            viteStaticCopy({
                targets: [
                    // TinyMCE (synmod-cms) — static assets (skins, themes, icons, plugins)
                    { src: 'node_modules/tinymce', dest: 'tinymce' },
                    // Copy from synapps/resources/assets
                    {
                        src: 'synapps/resources/assets/**/*',
                        dest: '../assets',
                    },
                    // Copy theme assets (images, fonts, etc. - NOT css/js, those are compiled)
                    ...glob.sync('synapps/resources/themes/*/assets').map(dir => {
                        const normalizedDir = dir.replace(/\\/g, '/');
                        return {
                            src: `${normalizedDir}/**/*`,
                            dest: `../assets/themes/${normalizedDir.split('/')[3]}`
                        };
                    }),
                    // Copy from vendor/*/synmod-*/resources/assets
                    ...glob.sync('vendor/*/synmod-*/resources/assets').map(dir => {
                        const normalizedDir = dir.replace(/\\/g, '/');
                        return {
                            src: `${normalizedDir}/**/*`,
                            dest: '../assets',
                        };
                    }),
                    // Copy from vendor/vm-engine/synapps-*/resources/assets
                    ...glob.sync('vendor/vm-engine/synapps-*/resources/assets').map(dir => {
                        const normalizedDir = dir.replace(/\\/g, '/');
                        return {
                            src: `${normalizedDir}/**/*`,
                            dest: '../assets',
                        };
                    }),
                ],
            })
        ] : []),
    ],
    server: {
        cors: true,
        watch: {
            usePolling: true,
            interval: 1000,
            ignored: [
                "**/.git/**",
                "**/node_modules/**",
                "**/public/assets/**",
                "**/public/build/**",
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/storage/framework/views/**',
                '**/vendor/**',
            ],
        },
    },
}});
