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
    <ToastContainer />
  </div>
</template>
