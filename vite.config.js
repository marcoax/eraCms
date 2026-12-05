import { defineConfig, loadEnv } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import path from 'path';
import tailwindcss from '@tailwindcss/vite';
/**
 * Serve the dev server over HTTPS with the Valet/Herd certificate of the APP_URL host,
 * so an https site can load assets and HMR without mixed-content errors.
 */
function tlsHostFromAppUrl(appUrl) {
  if (!URL.canParse(appUrl ?? '')) {
    return false;
  }

  const url = new URL(appUrl);

  return url.protocol === 'https:' ? url.hostname : false;
}

export default defineConfig(({ mode }) => ({
  plugins: [
    laravel({
      input: [
        "resources/js/website/app.js",
        "resources/js/website/vendor.js",
        "resources/js/website/support.js",
        "resources/js/website/eraCms.js",
        "resources/sass/website/app.scss",
        "resources/css/website/app.css",
        //cms section
        "resources/css/admin/app.css",
        "resources/js/admin/cms-vendor.js",
        "resources/js/admin/cms-app.js",
        "resources/js/admin/auth.js",
        "resources/js/admin/api-docs.js",
      ],
      refresh: true,
      detectTls: tlsHostFromAppUrl(loadEnv(mode, process.cwd(), "").APP_URL),
    }),
    vue({
      template: {
        transformAssetUrls: {
          base: null,
          includeAbsolute: false,
        },
      },
    }),
    tailwindcss(),
  ],
  resolve: {
    alias: {
      "~bootstrap": path.resolve(__dirname, "node_modules/bootstrap"),
      "~@fortawesome": path.resolve(__dirname, "node_modules/@fortawesome"),
      "~swiper": path.resolve(__dirname, "node_modules/swiper"),
      bootbox: path.resolve(__dirname, "node_modules/bootbox"),
      filepond: path.resolve(__dirname, "node_modules/filepond"),
    },
  },
}));
