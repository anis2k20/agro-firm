import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import router from './router'
import { initI18n } from './composables/useI18n'
import './styles/app.css'

initI18n()

const app = createApp(App)

app.use(createPinia())
app.use(router)

app.mount('#app')
