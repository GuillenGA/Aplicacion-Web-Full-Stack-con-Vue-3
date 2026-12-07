<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { useContactsStore } from '@/stores/contacts'
import { useToastStore } from '@/stores/toast'
import UserAvatar from '@/components/UserAvatar.vue'
import ConfirmModal from '@/components/ConfirmModal.vue'

const contactsStore = useContactsStore()
const toastStore = useToastStore()

const searchQuery = ref('')
const loadError = ref('')
const contactToDelete = ref(null)
const deleting = ref(false)

const filteredContacts = computed(() => {
  const q = searchQuery.value.trim().toLowerCase()
  if (!q) return contactsStore.items

  return contactsStore.items.filter((c) => {
    const fullName = `${c.nombre || ''} ${c.apellido || ''}`.toLowerCase()
    const phone = (c.telefono || '').toLowerCase()
    const email = (c.email || '').toLowerCase()
    return fullName.includes(q) || phone.includes(q) || email.includes(q)
  })
})

async function loadContacts() {
  loadError.value = ''
  try {
    await contactsStore.fetchContacts()
  } catch (err) {
    loadError.value = err.message || 'No se pudieron cargar los contactos.'
    toastStore.error(loadError.value)
  }
}

function askDelete(contact) {
  contactToDelete.value = contact
}

function cancelDelete() {
  if (!deleting.value) {
    contactToDelete.value = null
  }
}

async function confirmDelete() {
  if (!contactToDelete.value) return
  deleting.value = true
  try {
    const res = await contactsStore.deleteContact(contactToDelete.value.id)
    toastStore.success(res.message || 'Contacto eliminado correctamente')
    contactToDelete.value = null
  } catch (err) {
    toastStore.error(err.message || 'No se pudo eliminar el contacto.')
  } finally {
    deleting.value = false
  }
}

onMounted(() => {
  loadContacts()
})
</script>

<template>
  <section>
    <div class="page-header">
      <div>
        <h1 class="page-title">Mis contactos</h1>
        <p class="page-subtitle">
          Administra tu libreta personal de contactos
          <span class="badge-count" style="margin-left: 0.45rem">
            {{ contactsStore.items.length }}
          </span>
        </p>
      </div>

      <RouterLink to="/contactos/nuevo" class="btn btn-primary">
        + Nuevo contacto
      </RouterLink>
    </div>

    <div class="toolbar">
      <div class="search-box">
        <span class="search-icon" aria-hidden="true">&#128269;</span>
        <input
          v-model="searchQuery"
          type="search"
          class="search-input"
          placeholder="Buscar por nombre, teléfono o correo..."
        />
      </div>

      <button
        type="button"
        class="btn btn-secondary btn-sm"
        :disabled="contactsStore.loading"
        @click="loadContacts"
      >
        Actualizar lista
      </button>
    </div>

    <div v-if="contactsStore.loading && contactsStore.items.length === 0" class="state-box">
      <div class="spinner"></div>
      <p class="state-text">Cargando tus contactos...</p>
    </div>

    <div v-else-if="loadError" class="state-box">
      <h2 class="state-title">No se pudo cargar la lista</h2>
      <p class="state-text">{{ loadError }}</p>
      <button type="button" class="btn btn-primary" @click="loadContacts">Reintentar</button>
    </div>

    <div v-else-if="contactsStore.items.length === 0" class="state-box">
      <h2 class="state-title">Aún no tienes contactos</h2>
      <p class="state-text">Comienza agregando tu primer contacto con foto y datos principales.</p>
      <RouterLink to="/contactos/nuevo" class="btn btn-primary">Crear mi primer contacto</RouterLink>
    </div>

    <div v-else-if="filteredContacts.length === 0" class="state-box">
      <h2 class="state-title">Sin coincidencias</h2>
      <p class="state-text">No se encontraron contactos para "{{ searchQuery }}".</p>
      <button type="button" class="btn btn-secondary" @click="searchQuery = ''">Limpiar búsqueda</button>
    </div>

    <div v-else class="contacts-grid">
      <article v-for="contact in filteredContacts" :key="contact.id" class="contact-card">
        <div class="contact-card-top">
          <UserAvatar
            :src="contact.foto || ''"
            :name="`${contact.nombre} ${contact.apellido || ''}`"
            :size="58"
            square
          />
          <div class="contact-meta">
            <h2 class="contact-name">
              {{ contact.nombre }} {{ contact.apellido }}
            </h2>
            <p class="contact-phone">{{ contact.telefono }}</p>
            <p v-if="contact.email" class="contact-email">{{ contact.email }}</p>
          </div>
        </div>

        <div class="contact-actions">
          <RouterLink :to="`/contactos/${contact.id}`" class="btn btn-secondary btn-sm">
            Ver detalle
          </RouterLink>
          <RouterLink :to="`/contactos/${contact.id}/editar`" class="btn btn-secondary btn-sm">
            Editar
          </RouterLink>
          <button
            type="button"
            class="btn btn-danger-soft btn-sm"
            @click="askDelete(contact)"
          >
            Eliminar
          </button>
        </div>
      </article>
    </div>

    <ConfirmModal
      :open="Boolean(contactToDelete)"
      title="Eliminar contacto"
      :message="`¿Estás seguro de que deseas eliminar a ${contactToDelete?.nombre || ''} ${contactToDelete?.apellido || ''}? Esta acción no se puede deshacer.`"
      confirm-text="Sí, eliminar"
      :loading="deleting"
      @confirm="confirmDelete"
      @cancel="cancelDelete"
    />
  </section>
</template>
