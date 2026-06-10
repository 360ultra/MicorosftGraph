import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

const apiPortRaw = Number(process.env.VITE_API_PORT || process.env.API_PORT || 3099);
const apiPort = Number.isFinite(apiPortRaw) && apiPortRaw > 0 ? apiPortRaw : 3099;
const uiPortRaw = Number(process.env.UI_PORT || 5173);
const uiPort = Number.isFinite(uiPortRaw) && uiPortRaw > 0 ? uiPortRaw : 5173;

export default defineConfig({
  plugins: [react()],
  resolve: {
    alias: {
      react: 'react',
      'react-dom': 'react-dom',
    },
  },
  build: {
    outDir: 'dist/public'
  },
  server: {
    host: '0.0.0.0',
    port: uiPort,
    proxy: {
      '/api': {
        target: `http://localhost:${apiPort}`,
        changeOrigin: true
      }
    }
  }
});
