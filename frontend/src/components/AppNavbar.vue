<script setup>
import { RouterLink, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useContactsStore } from '@/stores/contacts'
import { useToastStore } from '@/stores/toast'
import UserAvatar from './UserAvatar.vue'

const router = useRouter()
const authStore = useAuthStore()
const contactsStore = useContactsStore()
const toastStore = useToastStore()

async function handleLogout() {
  await authStore.logout()
  contactsStore.reset()
  toastStore.info('Sesión cerrada correctamente.')
  router.push({ name: 'login' })
}
</script>

<template>
  <header class="navbar">
    <div class="navbar-inner">
      <RouterLink to="/contactos" class="brand">
        <span class="brand-icon">AC</span>
        <span>Agenda Contactos</span>
      </RouterLink>

      <nav class="nav-links" aria-label="Navegación principal">
        <RouterLink to="/contactos" class="nav-link">Contactos</RouterLink>
        <RouterLink to="/contactos/nuevo" class="nav-link">Nuevo contacto</RouterLink>
        <RouterLink to="/perfil" class="nav-link">Mi perfil</RouterLink>
      </nav>

      <div class="nav-user">
        <RouterLink to="/perfil" class="user-pill" title="Ir a mi perfil">
          <UserAvatar
            :src="authStore.usuario?.foto || ''"
            :name="authStore.usuario?.nombre_de_usuario || 'Usuario'"
            :size="30"
          />
          <span class="user-pill-name">
            {{ authStore.usuario?.nombre_de_usuario || 'Usuario' }}
          </span>
        </RouterLink>

        <button
          type="button"
          class="btn btn-secondary btn-sm"
          :disabled="authStore.loading"
          @click="handleLogout"
        >
          Cerrar sesión
        </button>
      </div>
    </div>
  </header>
</template>
