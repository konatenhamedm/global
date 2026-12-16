import { defineConfig } from 'vitest/config'
import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'
import { TanStackRouterVite } from '@tanstack/router-plugin/vite'
import { VitePWA } from 'vite-plugin-pwa'
import path from 'path'

export default defineConfig({
  // Production : l'application est servie sous /admin/ (VITE_BASE=/admin/) ; en dev elle reste à la racine.
  base: process.env.VITE_BASE ?? '/',
  plugins: [
    TanStackRouterVite({ routesDirectory: './src/routes', generatedRouteTree: './src/routeTree.gen.ts', autoCodeSplitting: true }),
    tailwindcss(),
    react(),
    VitePWA({
      registerType: 'autoUpdate',
      injectRegister: false, // enregistrement manuel (src/lib/pwa.ts)
      includeAssets: ['favicon.svg', 'apple-touch-icon.png'],
      manifest: {
        name: 'Global Outdoor — Backoffice', short_name: 'Global Outdoor', description: 'Gestion des panneaux, contrats, poses et rapports de Global Outdoor Systems.',
        lang: 'fr', dir: 'ltr', display: 'standalone', orientation: 'any', background_color: '#0d1f3e', theme_color: '#0d1f3e',
        start_url: './', scope: './', id: './',
        icons: [
          { src: 'icon-192.png', sizes: '192x192', type: 'image/png' },
          { src: 'icon-512.png', sizes: '512x512', type: 'image/png' },
          { src: 'icon-maskable-512.png', sizes: '512x512', type: 'image/png', purpose: 'maskable' },
        ],
        shortcuts: [
          { name: 'Panneaux', url: './panneaux', icons: [{ src: 'icon-192.png', sizes: '192x192' }] },
          { name: 'Impressions & poses', url: './impressions', icons: [{ src: 'icon-192.png', sizes: '192x192' }] },
        ],
      },
      workbox: {
        globPatterns: ['**/*.{js,css,html,svg,png,woff2}'],
        maximumFileSizeToCacheInBytes: 3 * 1024 * 1024,
        navigateFallback: 'index.html',
        navigateFallbackDenylist: [/^\/api\//, /^\/uploads\//],
        cleanupOutdatedCaches: true,
        runtimeCaching: [
          // Données de l'API : le réseau d'abord (toujours à jour), le cache en secours hors connexion. Jamais la connexion ni les écritures.
          { urlPattern: ({ url, request }) => request.method === 'GET' && url.pathname.startsWith('/api/') && !url.pathname.startsWith('/api/login'),
            handler: 'NetworkFirst', options: { cacheName: 'go-api', networkTimeoutSeconds: 6, expiration: { maxEntries: 150, maxAgeSeconds: 24 * 3600 }, cacheableResponse: { statuses: [200] } } },
          { urlPattern: ({ url }) => url.pathname.startsWith('/uploads/'), handler: 'StaleWhileRevalidate', options: { cacheName: 'go-photos', expiration: { maxEntries: 200, maxAgeSeconds: 7 * 24 * 3600 }, cacheableResponse: { statuses: [200] } } },
        ],
      },
    }),
  ],
  resolve: { alias: { '@/components': path.resolve(__dirname, './src/presentation/components/shared'), '@': path.resolve(__dirname, './src') } },
  build: {
    rollupOptions: {
      output: { manualChunks: { charts: ['recharts'] } },
    },
  },
  server: { port: 5174 },
  test: { environment: 'node', include: ['src/**/*.test.ts'] },
})
