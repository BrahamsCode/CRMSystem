import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            // publico/reserva.css: reserva web pública (r/, reserve/), sin el CSS del panel
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/css/publico/reserva.css'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        // Dentro del contenedor «node»: escucha en todas las interfaces y avisa al
        // navegador del puerto del host (docker/.env → VITE_PORT)
        host: true,
        port: 5173,
        hmr: { clientPort: Number(process.env.VITE_PORT ?? 5173) },
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
