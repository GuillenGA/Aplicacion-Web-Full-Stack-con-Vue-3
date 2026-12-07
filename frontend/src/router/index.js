import { createRouter, createWebHashHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const LoginView = () => import('@/views/LoginView.vue')
const RegisterView = () => import('@/views/RegisterView.vue')
const ContactsListView = () => import('@/views/ContactsListView.vue')
const ContactDetailView = () => import('@/views/ContactDetailView.vue')
const ContactFormView = () => import('@/views/ContactFormView.vue')
const ProfileView = () => import('@/views/ProfileView.vue')

const routes = [
  {
    path: '/',
    redirect: '/contactos'
  },
  {
    path: '/login',
    name: 'login',
    component: LoginView,
    meta: { guestOnly: true, title: 'Iniciar sesión' }
  },
  {
    path: '/registro',
    name: 'registro',
    component: RegisterView,
    meta: { guestOnly: true, title: 'Crear cuenta' }
  },
  {
    path: '/contactos',
    name: 'contactos',
    component: ContactsListView,
    meta: { requiresAuth: true, title: 'Mis contactos' }
  },
  {
    path: '/contactos/nuevo',
    name: 'contacto-nuevo',
    component: ContactFormView,
    meta: { requiresAuth: true, title: 'Nuevo contacto' }
  },
  {
    path: '/contactos/:id',
    name: 'contacto-detalle',
    component: ContactDetailView,
    meta: { requiresAuth: true, title: 'Detalle de contacto' }
  },
  {
    path: '/contactos/:id/editar',
    name: 'contacto-editar',
    component: ContactFormView,
    meta: { requiresAuth: true, title: 'Editar contacto' }
  },
  {
    path: '/perfil',
    name: 'perfil',
    component: ProfileView,
    meta: { requiresAuth: true, title: 'Mi perfil' }
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: '/contactos'
  }
]

const router = createRouter({
  history: createWebHashHistory(),
  routes
})

router.beforeEach((to) => {
  const authStore = useAuthStore()

  if (to.meta.title) {
    document.title = `${to.meta.title} — Agenda de Contactos`
  }

  if (to.meta.requiresAuth && !authStore.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  if (to.meta.guestOnly && authStore.isAuthenticated) {
    return { name: 'contactos' }
  }

  return true
})

export default router
