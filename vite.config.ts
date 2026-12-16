import { defineConfig } from 'vite'
import laravel from 'laravel-vite-plugin'
import vue from '@vitejs/plugin-vue'
import tailwindcss from '@tailwindcss/vite'

export default defineConfig({
  plugins: [
    laravel({ input: ['resources/js/app.ts', 'resources/css/admin.css', 'resources/js/admin-media.ts'], refresh: true }),
    vue(),
    tailwindcss(),
  ],
})
