import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css', 'resources/js/app.js',
                // Keep PerfectLum markup and column definitions on the same release.
                'public/assets/dashboard-workspace.css',
                'public/assets/lum-qa-status.css',
                'public/assets/table-workspace.js',
                'public/assets/table-editorial.js',
                'public/assets/history-report-actions.js',
                'public/assets/manual-task-panes.css',
                'public/assets/modal-navigation.js',
                'public/assets/workstation-editor.js',
                'resources/css/lum-settings-drawer.css',
                'resources/js/lib/lum-report-preview.js',
                'resources/css/lum-report-preview.css',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
    build: {
        rollupOptions: {
            output: {
                manualChunks(id) {
                    if (id.includes('node_modules/@fullcalendar')) {
                        return 'vendor-calendar';
                    }

                    if (id.includes('node_modules/gridjs') || id.includes('node_modules/lucide')) {
                        return 'vendor-ui';
                    }
                },
            },
        },
    },
});
