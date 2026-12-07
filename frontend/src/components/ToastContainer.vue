<script setup>
import { useToastStore } from '@/stores/toast'

const toastStore = useToastStore()
</script>

<template>
  <div class="toast-stack" aria-live="polite">
    <div
      v-for="toast in toastStore.toasts"
      :key="toast.id"
      class="toast"
      :class="`toast-${toast.type}`"
      role="status"
    >
      <span>{{ toast.message }}</span>
      <button
        type="button"
        class="toast-close"
        aria-label="Cerrar notificación"
        @click="toastStore.remove(toast.id)"
      >
        &times;
      </button>
    </div>
  </div>
</template>
