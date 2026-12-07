import { createApp } from 'vue'
import { createPinia } from 'pinia'
import App from './App.vue'
import router from './router'
import { setUnauthorizedHandler } from '@/services/http'
import { useAuthStore } from '@/stores/auth'
import { useContactsStore } from '@/stores/contacts'
import { useToastStore } from '@/stores/toast'
import './assets/main.css'

const app = createApp(App)
const pinia = createPinia()

app.use(pinia)
app.use(router)

setUnauthorizedHandler((message) => {
  const authStore = useAuthStore(pinia)
  const contactsStore = useContactsStore(pinia)
  const toastStore = useToastStore(pinia)

  authStore.clearSession()
  contactsStore.reset()
  toastStore.error(message)

  if (router.currentRoute.value.name !== 'login') {
    router.push({ name: 'login' })
  }
})

app.mount('#app')
