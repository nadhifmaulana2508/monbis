import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'
import { defineConfig } from 'vite'
import path from 'node:path'

const localApiPath = (process.env.MONBIS_LOCAL_API_PATH || '/report-dpk/api').replace(/\/+$/, '')

const apiProxy = {
  '/api': {
    target: 'http://localhost',
    changeOrigin: false,
    cookiePathRewrite: '/',
    rewrite: (requestPath: string) => requestPath.replace(/^\/api/, localApiPath),
  },
}

const localApiProxy = {
  [localApiPath]: {
    target: 'http://localhost',
    changeOrigin: false,
    cookiePathRewrite: '/',
  },
}

// https://vite.dev/config/
export default defineConfig(({ command, mode }) => ({
  base: command !== 'build' ? '/' : './',
  plugins: [react(), tailwindcss()],
  build: {
    outDir: mode === 'tv' ? '../tv-react' : '../v2-react',
    emptyOutDir: true,
    ...(mode === 'tv' ? {
      rollupOptions: {
        input: { index: path.resolve(process.cwd(), 'tv.html') },
      },
    } : {}),
  },
  server: { proxy: { ...apiProxy, ...localApiProxy } },
  preview: { host: 'localhost', port: 4173, strictPort: true, proxy: { ...apiProxy, ...localApiProxy } },
  resolve: {
    alias: {
      '@': path.resolve(process.cwd(), 'src'),
    },
  },
}))
