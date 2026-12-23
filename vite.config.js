import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/css/v2/workspaces.css', 'resources/js/v2/workspaces.js', 'resources/css/v2/base.css', 'resources/css/v2/shell.css', 'resources/js/v2/shell.js', 'resources/css/v2/dashboard.css', 'resources/js/v2/dashboard.js', 'resources/css/v2/ghyarak.css', 'resources/css/v2/ghyarak-host.css', 'resources/js/v2/gk.js'],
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
