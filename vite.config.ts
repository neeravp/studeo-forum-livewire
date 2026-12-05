import { resolve } from 'node:path';

import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [
        {
            name: 'forum-livewire-without-build-paths',
            renderChunk: (code: string) => code.replace(/^\/\/ (?:\.\.\/)*node_modules\/.*\n/gm, ''),
        },
    ],
    build: {
        lib: {
            entry: resolve(import.meta.dirname, 'resources/js/forum-livewire.ts'),
            formats: ['es'],
            fileName: () => 'forum-livewire.js',
        },
        outDir: 'dist',
        emptyOutDir: true,
        minify: false,
        rollupOptions: { external: ['alpinejs'] },
    },
});
