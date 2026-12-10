import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

const codespaceHost = process.env.CODESPACE_NAME && process.env.GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN
    ? `${process.env.CODESPACE_NAME}-5173.${process.env.GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN}`
    : null;
const codespaceAppHost = process.env.CODESPACE_NAME && process.env.GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN
    ? `${process.env.CODESPACE_NAME}-8000.${process.env.GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN}`
    : null;

export default defineConfig({
    plugins: [
        laravel({
            // Each page only loads what it needs:
            //  - app.js / app.css   → every page (small: Alpine + theme toggle)
            //  - tree-shelf.js      → the bookshelf tree (drag & drop + book popup)
            //  - pdf-reader.js      → only the PDF reader page (pdf.js is ~1 MB)
            //  - reader.css         → reader styles, linked in <head> so the page never shows unstyled
            input: [
                'resources/css/app.css',
                'resources/css/posts.css',
                'resources/css/barnaby.css',
                'resources/css/shelves.css',
                'resources/js/app.js',
                'resources/js/tree-shelf.js',
                'resources/js/pdf-reader.js',
                'resources/js/epub-reader.js',
                'resources/js/year-story.js',
                'resources/js/rooms.js',
                'resources/css/reader.css',
            ],
            refresh: true,
        }),
    ],
    build: {
        // pdf.js is intentionally large and isolated in its own chunk.
        chunkSizeWarningLimit: 1200,
        rollupOptions: {
            output: {
                // Ship the pdf.js worker as ".js", not ".mjs": many web servers (nginx's default
                // mime.types included) send .mjs with a non-JavaScript type, and browsers then
                // refuse to start the worker, so PDFs would never open.
                assetFileNames: (asset) => ((asset.names?.[0] ?? asset.name ?? '').endsWith('.mjs')
                    ? 'assets/[name]-[hash].js'
                    : 'assets/[name]-[hash][extname]'),
            },
        },
    },
    // On your own computer: serve on "localhost" (not the IPv6 address [::1] Windows often picks),
    // so pages can load the dev server's styles and scripts.
    ...(!codespaceHost && {
        server: { host: 'localhost' },
    }),
    ...(codespaceHost && {
        server: {
            host: '0.0.0.0',
            origin: `https://${codespaceHost}`,
            cors: { origin: `https://${codespaceAppHost}` },
            allowedHosts: [codespaceHost],
            hmr: {
                protocol: 'wss',
                host: codespaceHost,
                clientPort: 443,
            },
        },
    }),
});
