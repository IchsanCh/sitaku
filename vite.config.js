import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";
import tailwindcss from "@tailwindcss/vite";

export default defineConfig({
    build: {
        rollupOptions: {
            output: {
                // Worker pdf.js (pratinjau lampiran tiket) berekstensi .mjs, dan tidak semua
                // nginx memetakan .mjs ke MIME JavaScript -- worker module bakal ditolak browser.
                // Dikeluarkan sebagai .js biar MIME-nya pasti benar di server mana pun.
                assetFileNames: (asset) => {
                    const name = asset.names?.[0] ?? asset.name ?? "";
                    return name.endsWith(".mjs")
                        ? "assets/[name]-[hash].js"
                        : "assets/[name]-[hash][extname]";
                },
            },
        },
    },
    plugins: [
        laravel({
            input: [
                "resources/css/app.css",
                "resources/css/exavro.css",
                "resources/css/exavro-auth.css",
                "resources/css/exavro-panel.css",
                "resources/css/exavro-docs.css",
                "resources/js/public.js",
                "resources/js/auth.js",
                "resources/js/panel.js",
                "resources/js/exavro-docs.js",
                "resources/css/support.css",
                "resources/js/support.js",
                "resources/css/billing.css",
                "resources/js/billing.js",
                "resources/css/billing-payment.css",
                "resources/js/billing-payment.js",
                "resources/css/tickets.css",
                "resources/js/ticket-viewer.js",
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
