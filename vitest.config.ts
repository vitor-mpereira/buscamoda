import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vitest/config'

export default defineConfig({
  plugins: [vue()],
  test: {
    include: ['resources/js/**/*.test.ts'],
    pool: 'threads',
  },
})
