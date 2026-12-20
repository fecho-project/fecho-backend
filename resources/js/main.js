import { createApp } from 'vue'
import { createPinia } from 'pinia'

import '@/assets/styles/main.scss'
import '@fontsource-variable/inter'
import App from './App.vue'
import router from './router'
import { initStreamAuth } from '@/shared/api/stream'
import { useAuthStore } from '@/stores/auth'
import { useAppearanceStore } from '@/stores/appearance'

const app = createApp(App)

app.use(createPinia())
app.use(router)

useAppearanceStore()

initStreamAuth(useAuthStore().token)

document.addEventListener('contextmenu', (event) => {
  if (!event.target.closest('input, textarea, [contenteditable="true"]')) event.preventDefault()
})

app.mount('#app')
