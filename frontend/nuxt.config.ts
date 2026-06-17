// https://nuxt.com/docs/api/configuration/nuxt-config
import tailwindcss from '@tailwindcss/vite'

export default defineNuxtConfig({
  compatibilityDate: '2025-07-15',
  devtools: { enabled: true },

    vite: {
        plugins: [
            tailwindcss(),
        ],
    },

    runtimeConfig: {
        public: {
            apiBase: 'http://127.0.0.1:8000/api',
            midtransClientKey: process.env.NUXT_PUBLIC_MIDTRANS_CLIENT_KEY,
        }
    },

    css: ['~/assets/css/main.css'],
})
