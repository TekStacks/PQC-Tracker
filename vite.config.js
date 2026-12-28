import { defineConfig, loadEnv } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

// Built assets are the default. While `sail npm run dev` runs, the browser still talks only to APP_URL's host over
// HTTPS: the web server in front proxies Vite's asset paths and its HMR websocket to VITE_PORT.
export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), '');
    const port = Number(env.VITE_PORT || 5200);
    const host = new URL(env.APP_URL || 'http://localhost').hostname;

    return {
        plugins: [
            laravel({
                input: ['resources/css/app.css', 'resources/js/app.js'],
                refresh: true,
                fonts: [
                    bunny('Inter', {
                        weights: [400, 500, 600, 700],
                    }),
                ],
            }),
            tailwindcss(),
        ],
        server: {
            host: '0.0.0.0',
            port,
            strictPort: true,
            origin: `https://${host}`,
            cors: { origin: `https://${host}` },
            hmr: {
                host,
                protocol: 'wss',
                clientPort: 443,
            },
            watch: {
                ignored: ['**/storage/framework/views/**'],
            },
        },
    };
});
