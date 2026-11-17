import { fileURLToPath, URL } from 'node:url'

import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

// https://vite.dev/config/
export default defineConfig({
  base: process.env.VITE_BASE || '/',
  plugins: [vue()],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url)),
    },
  },
  server: {
    host: '127.0.0.1',
    port: 5173,
    strictPort: true,
    watch: {
      ignored: ['**/CategoriesList.vue'],
    },
    proxy: {
      '/api': {
        target: 'http://127.0.0.1',
        changeOrigin: true,
      },
      '/uploads': {
        target: 'http://127.0.0.1',
        changeOrigin: true,
      },
    },
  },
})

