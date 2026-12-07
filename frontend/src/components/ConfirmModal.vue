<script setup>
defineProps({
  open: {
    type: Boolean,
    default: false
  },
  title: {
    type: String,
    default: 'Confirmar acción'
  },
  message: {
    type: String,
    default: '¿Deseas continuar con esta operación?'
  },
  confirmText: {
    type: String,
    default: 'Confirmar'
  },
  cancelText: {
    type: String,
    default: 'Cancelar'
  },
  loading: {
    type: Boolean,
    default: false
  }
})

const emit = defineEmits(['confirm', 'cancel'])
</script>

<template>
  <div v-if="open" class="modal-backdrop" role="dialog" aria-modal="true" @click.self="emit('cancel')">
    <div class="modal-panel">
      <h3 class="modal-title">{{ title }}</h3>
      <p class="modal-message">{{ message }}</p>
      <div class="modal-actions">
        <button type="button" class="btn btn-secondary" :disabled="loading" @click="emit('cancel')">
          {{ cancelText }}
        </button>
        <button type="button" class="btn btn-danger" :disabled="loading" @click="emit('confirm')">
          {{ loading ? 'Procesando...' : confirmText }}
        </button>
      </div>
    </div>
  </div>
</template>
