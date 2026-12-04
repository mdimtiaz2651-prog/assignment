import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

const backend = 'http://127.0.0.1:12000'

export default defineConfig({
  plugins: [vue()],
  server: {
    host: '0.0.0.0',
    port: 12001,
    allowedHosts: ['.prod-runtime.all-hands.dev'],
    proxy: {
      '/api': { target: backend, changeOrigin: true },
    },
  },
  preview: {
    host: '0.0.0.0',
    port: 12001,
    allowedHosts: ['.prod-runtime.all-hands.dev'],
    proxy: {
      '/api': { target: backend, changeOrigin: true },
    },
  },
})
