import { defineStore } from 'pinia'
import { ref } from 'vue'

let nextToastId = 1

export const useToastStore = defineStore('toast', () => {
  const toasts = ref([])

  function show(message, type = 'info', duration = 4000) {
    const id = nextToastId++
    toasts.value.push({ id, message, type })

    if (duration > 0) {
      setTimeout(() => {
        remove(id)
      }, duration)
    }
  }

  function success(message, duration = 3500) {
    show(message, 'success', duration)
  }

  function error(message, duration = 5000) {
    show(message, 'error', duration)
  }

  function info(message, duration = 3500) {
    show(message, 'info', duration)
  }

  function remove(id) {
    toasts.value = toasts.value.filter((item) => item.id !== id)
  }

  return {
    toasts,
    show,
    success,
    error,
    info,
    remove
  }
})
