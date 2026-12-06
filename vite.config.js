import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/js/main.js',
                'resources/js/three-hero.js',
                'resources/js/kanban-dnd.jsx',
                'resources/js/dashboard-table.jsx',
                'resources/js/courier-route-panel.jsx',
                'resources/js/chat-center.jsx',
            ],
            refresh: true,
        }),
        react(),
    ],
});
