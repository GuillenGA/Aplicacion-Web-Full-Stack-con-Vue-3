<script setup>
import { onMounted, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { useContactsStore } from '@/stores/contacts'
import { useToastStore } from '@/stores/toast'
import UserAvatar from '@/components/UserAvatar.vue'
import ConfirmModal from '@/components/ConfirmModal.vue'

const route = useRoute()
const router = useRouter()
const contactsStore = useContactsStore()
const toastStore = useToastStore()

const contact = ref(null)
const loading = ref(true)
const errorMessage = ref('')
const showDeleteModal = ref(false)
const deleting = ref(false)

async function loadDetail() {
  loading.value = true
  errorMessage.value = ''
  try {
    contact.value = await contactsStore.fetchContactDetail(route.params.id)
  } catch (err) {
    errorMessage.value = err.message || 'No se pudo cargar el detalle del contacto.'
    toastStore.error(errorMessage.value)
  } finally {
    loading.value = false
  }
}

async function confirmDelete() {
  if (!contact.value) return
  deleting.value = true
  try {
    const res = await contactsStore.deleteContact(contact.value.id)
    toastStore.success(res.message || 'Contacto eliminado correctamente')
    router.push({ name: 'contactos' })
  } catch (err) {
    toastStore.error(err.message || 'No se pudo eliminar el contacto.')
  } finally {
    deleting.value = false
    showDeleteModal.value = false
  }
}

onMounted(() => {
  loadDetail()
})
</script>

<template>
  <section>
    <div class="page-header">
      <div>
        <h1 class="page-title">Detalle de contacto</h1>
        <p class="page-subtitle">Información completa del registro seleccionado</p>
      </div>
      <RouterLink to="/contactos" class="btn btn-secondary">
        &larr; Volver a contactos
      </RouterLink>
    </div>

    <div v-if="loading" class="state-box">
      <div class="spinner"></div>
      <p class="state-text">Cargando información del contacto...</p>
    </div>

    <div v-else-if="errorMessage || !contact" class="state-box">
      <h2 class="state-title">Contacto no disponible</h2>
      <p class="state-text">{{ errorMessage || 'El contacto solicitado no existe.' }}</p>
      <RouterLink to="/contactos" class="btn btn-primary">Regresar a mis contactos</RouterLink>
    </div>

    <div v-else class="detail-layout">
      <div class="card detail-photo-box">
        <img
          v-if="contact.foto"
          :src="contact.foto"
          :alt="`${contact.nombre} ${contact.apellido || ''}`"
          class="detail-photo"
        />
        <UserAvatar
          v-else
          :name="`${contact.nombre} ${contact.apellido || ''}`"
          :size="160"
          square
          style="margin: 0 auto 1rem"
        />

        <h2 style="margin: 0 0 0.25rem; font-size: 1.25rem">
          {{ contact.nombre }} {{ contact.apellido }}
        </h2>
        <p style="margin: 0 0 1.25rem; color: var(--text-muted); font-size: 0.92rem">
          {{ contact.telefono }}
        </p>

        <div style="display: flex; flex-direction: column; gap: 0.55rem">
          <RouterLink :to="`/contactos/${contact.id}/editar`" class="btn btn-primary btn-block">
            Editar contacto
          </RouterLink>
          <button
            type="button"
            class="btn btn-danger-soft btn-block"
            @click="showDeleteModal = true"
          >
            Eliminar contacto
          </button>
        </div>
      </div>

      <div class="card card-body">
        <div class="detail-list">
          <div class="detail-item">
            <div class="detail-label">Nombre</div>
            <div class="detail-value">{{ contact.nombre }}</div>
          </div>

          <div class="detail-item">
            <div class="detail-label">Apellido</div>
            <div class="detail-value">{{ contact.apellido || 'No especificado' }}</div>
          </div>

          <div class="detail-item">
            <div class="detail-label">Teléfono</div>
            <div class="detail-value">
              <a :href="`tel:${contact.telefono}`" style="color: var(--primary); font-weight: 600">
                {{ contact.telefono }}
              </a>
            </div>
          </div>

          <div class="detail-item">
            <div class="detail-label">Correo electrónico</div>
                        <div class="detail-value">
              <a v-if="contact.email" :href="`mailto:${contact.email}`" style="color: var(--primary); font-weight: 600">
                {{ contact.email }}
              </a>
              <span v-else>No especificado</span>
            </div>
          </div>

          <div class="detail-item full-width">
            <div class="detail-label">Dirección</div>
            <div class="detail-value">{{ contact.direccion || 'No especificada' }}</div>
          </div>

          <div class="detail-item full-width">
            <div class="detail-label">Notas</div>
            <div class="detail-value">{{ contact.notas || 'Sin notas adicionales' }}</div>
          </div>
        </div>
      </div>
    </div>

    <ConfirmModal
      :open="showDeleteModal"
      title="Eliminar contacto"
      :message="`¿Deseas eliminar definitivamente a ${contact?.nombre || ''} ${contact?.apellido || ''}?`"
      confirm-text="Sí, eliminar"
      :loading="deleting"
      @confirm="confirmDelete"
      @cancel="showDeleteModal = false"
    />
  </section>
</template>
