import { defineConfig } from 'vitest/config'
import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'
import { TanStackRouterVite } from '@tanstack/router-plugin/vite'
import path from 'path'

export default defineConfig({
  // Production : l'application est servie sous /admin/ (VITE_BASE=/admin/) ; en dev elle reste à la racine.
  base: process.env.VITE_BASE ?? '/',
  plugins: [
    TanStackRouterVite({ routesDirectory: './src/routes', generatedRouteTree: './src/routeTree.gen.ts', autoCodeSplitting: true }),
    tailwindcss(),
    react(),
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
