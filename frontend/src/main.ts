import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import router from './router'
import { initI18n } from './composables/useI18n'
import { initTheme } from './composables/useTheme'
import { configureApi } from './services/api'
import { useAuthStore } from './stores/auth'
import './styles/app.css'

initI18n()
initTheme()

const app = createApp(App)
const pinia = createPinia()
app.use(pinia)

configureApi({
  getToken: () => useAuthStore(pinia).token,
  onUnauthorized: () => {
    const auth = useAuthStore(pinia)
    auth.clearSession()
    const current = router.currentRoute.value
    if (current.name !== 'login') {
      const query =
        current.fullPath && current.fullPath !== '/' ? { redirect: current.fullPath } : {}
      void router.replace({ name: 'login', query })
    }
  },
})

app.use(router)
app.mount('#app')

if ('serviceWorker' in navigator && import.meta.env.PROD) {
  window.addEventListener('load', () => {
    void navigator.serviceWorker.register('/sw.js')
  })
}
