import { defineStore } from 'pinia'
import { ref } from 'vue'
import { contactsService } from '@/services/contactsService'
import { useAuthStore } from './auth'

export const useContactsStore = defineStore('contacts', () => {
  const items = ref([])
  const currentContact = ref(null)
  const loading = ref(false)

  function getToken() {
    const authStore = useAuthStore()
    return authStore.token
  }

  async function fetchContacts() {
    loading.value = true
    try {
      const response = await contactsService.list(getToken())
      items.value = Array.isArray(response?.data) ? response.data : []
      return items.value
    } finally {
      loading.value = false
    }
  }

  async function fetchContactDetail(id) {
    loading.value = true
    try {
      const response = await contactsService.detail(getToken(), id)
      currentContact.value = response?.data || null
      return currentContact.value
    } finally {
      loading.value = false
    }
  }

  async function createContact(formData) {
    loading.value = true
    try {
      return await contactsService.create(getToken(), formData)
    } finally {
      loading.value = false
    }
  }

  async function updateContact(formData) {
    loading.value = true
    try {
      return await contactsService.update(getToken(), formData)
    } finally {
      loading.value = false
    }
  }

  async function deleteContact(id) {
    loading.value = true
    try {
      const response = await contactsService.remove(getToken(), id)
      items.value = items.value.filter((c) => Number(c.id) !== Number(id))
      if (currentContact.value && Number(currentContact.value.id) === Number(id)) {
        currentContact.value = null
      }
      return response
    } finally {
      loading.value = false
    }
  }

  function reset() {
    items.value = []
    currentContact.value = null
  }

  return {
    items,
    currentContact,
    loading,
    fetchContacts,
    fetchContactDetail,
    createContact,
    updateContact,
    deleteContact,
    reset
  }
})
