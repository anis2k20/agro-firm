import { createApp } from 'vue'
import { createPinia } from 'pinia'
import Toast, { POSITION, useToast, type PluginOptions } from 'vue-toastification'

import App from './App.vue'
import router from './router'
import { initI18n, useI18n } from './composables/useI18n'
import { initTheme } from './composables/useTheme'
import { configureApi } from './services/api'
import { useAuthStore } from './stores/auth'
import './styles/app.css'

const toastOptions: PluginOptions = {
  position: POSITION.TOP_RIGHT,
  timeout: 4000,
  closeOnClick: true,
  pauseOnFocusLoss: true,
  pauseOnHover: true,
  draggable: true,
  draggablePercent: 0.6,
  showCloseButtonOnHover: false,
  hideProgressBar: false,
  newestOnTop: true,
  maxToasts: 5,
  containerClassName: 'portal-toast-container',
}

initI18n()
initTheme()

const app = createApp(App)
const pinia = createPinia()
const { t } = useI18n()
const toast = useToast()

app.use(pinia)
app.use(Toast, toastOptions)

configureApi({
  getToken: () => useAuthStore(pinia).token,
  onUnauthorized: () => {
    const auth = useAuthStore(pinia)
    auth.clearSession()
    toast.error(t('toast.sessionExpired'))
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
