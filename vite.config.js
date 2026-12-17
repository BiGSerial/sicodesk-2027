import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [laravel({ input: ['resources/sass/app.scss', 'resources/js/app.js'], refresh: true })],
    css: {
        // O Bootstrap 5 e o SCSS do SICODE2 ainda usam @import.
        preprocessorOptions: { scss: { quietDeps: true, silenceDeprecations: ['import', 'global-builtin', 'color-functions', 'if-function'] } },
    },
});
