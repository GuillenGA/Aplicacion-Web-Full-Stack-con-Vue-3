<script setup>
import { RouterView } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import AppNavbar from '@/components/AppNavbar.vue'
import ToastContainer from '@/components/ToastContainer.vue'

const authStore = useAuthStore()
</script>

<template>
  <div class="app-shell">
    <AppNavbar v-if="authStore.isAuthenticated" />
    <main :class="authStore.isAuthenticated ? 'app-main' : 'auth-main'">
      <RouterView />
    </main>
        <main :class="authStore.isAuthenticated ? 'app-main' : 'auth-main'">
      <RouterView />
    </main>
    <footer style="text-align: center; padding: 1.25rem; font-size: 0.85rem; color: var(--text-muted); border-top: 1px solid var(--border-color); background: var(--bg-surface);">
      Agenda de Contactos Full Stack — Proyecto Final Programación Web (Vue 3 + PHP + MySQL)
    </footer>
    <ToastContainer />
  </div>
</template>
    <ToastContainer />
  </div>
</template>
