import { createApp } from 'vue'

// Self-hosted modern typography (zero CDN — verified U+20B1 Peso glyph)
import '@fontsource-variable/plus-jakarta-sans'
import '@fontsource-variable/inter'
import '@fontsource/geist-mono/400.css'
import '@fontsource/geist-mono/500.css'
import '@fontsource/geist-mono/600.css'

import { registerPlugins } from '@/plugins'
import router from '@/router'
import { useAuthStore } from '@/stores/auth'
import App from './App.vue'
import './tailwind.css'

const app = createApp(App)

registerPlugins(app)

// Re-verify persisted auth token/role on startup (clears stale or tampered sessions)
const authStore = useAuthStore()
if (authStore.isAuthenticated) {
  void authStore.verifySession().then((ok) => {
    if (!ok && router.currentRoute.value.meta.requiresAuth) {
      void router.replace('/login')
    } else if (ok && authStore.mustChangePassword && router.currentRoute.value.path !== '/login') {
      void router.replace('/login')
    }
  })
}

app.mount('#app')
