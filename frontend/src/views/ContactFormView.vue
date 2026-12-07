<script setup>
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { useContactsStore } from '@/stores/contacts'
import { useToastStore } from '@/stores/toast'
import { validateContactForm, validateImageFile } from '@/utils/validators'
import UserAvatar from '@/components/UserAvatar.vue'

const route = useRoute()
const router = useRouter()
const contactsStore = useContactsStore()
const toastStore = useToastStore()

const isEditMode = computed(() => Boolean(route.params.id))
const loadingInitial = ref(false)
const submitting = ref(false)
const serverError = ref('')

const form = reactive({
  nombre: '',
  apellido: '',
  telefono: '',
  email: '',
  direccion: '',
  notas: ''
})

const errors = reactive({
  nombre: '',
  apellido: '',
  telefono: '',
  email: '',
  direccion: '',
  foto: ''
})

const currentPhotoUrl = ref('')
const photoFile = ref(null)
const photoPreview = ref('')

const displayPhoto = computed(() => photoPreview.value || currentPhotoUrl.value)

function revokePreview() {
  if (photoPreview.value) {
    URL.revokeObjectURL(photoPreview.value)
    photoPreview.value = ''
  }
}

function resetForm() {
  form.nombre = ''
  form.apellido = ''
  form.telefono = ''
  form.email = ''
  form.direccion = ''
  form.notas = ''
  currentPhotoUrl.value = ''
  photoFile.value = null
  revokePreview()
  Object.keys(errors).forEach((k) => {
    errors[k] = ''
  })
  serverError.value = ''
}

async function loadContactForEdit() {
  if (!isEditMode.value) {
    resetForm()
    return
  }

  loadingInitial.value = true
  serverError.value = ''
  try {
    const contact = await contactsStore.fetchContactDetail(route.params.id)
    if (!contact) {
      throw new Error('No se encontró el contacto solicitado.')
    }
    form.nombre = contact.nombre || ''
    form.apellido = contact.apellido || ''
    form.telefono = contact.telefono || ''
    form.email = contact.email || ''
    form.direccion = contact.direccion || ''
    form.notas = contact.notas || ''
    currentPhotoUrl.value = contact.foto || ''
  } catch (err) {
    serverError.value = err.message || 'No se pudo cargar el contacto.'
    toastStore.error(serverError.value)
  } finally {
    loadingInitial.value = false
  }
}

function handleFileChange(event) {
  const file = event.target.files?.[0] || null
  errors.foto = ''
  revokePreview()

  if (!file) {
    photoFile.value = null
    return
  }

  const fileError = validateImageFile(file, { required: !isEditMode.value })
  if (fileError) {
    errors.foto = fileError
    photoFile.value = null
    event.target.value = ''
    return
  }

  photoFile.value = file
  photoPreview.value = URL.createObjectURL(file)
}

function validate() {
  Object.keys(errors).forEach((k) => {
    errors[k] = ''
  })

  const { valid, errors: validationErrors } = validateContactForm(form, {
    photoFile: photoFile.value,
    isEdit: isEditMode.value
  })

  Object.assign(errors, validationErrors)
  return valid
}

async function handleSubmit() {
  serverError.value = ''
  if (!validate()) return

  const formData = new FormData()
  if (isEditMode.value) {
    formData.append('id', String(route.params.id))
  }
  formData.append('nombre', form.nombre.trim())
  formData.append('apellido', form.apellido.trim())
  formData.append('telefono', form.telefono.trim())
  formData.append('email', form.email.trim())
  formData.append('direccion', form.direccion.trim())
  formData.append('notas', form.notas.trim())

  if (photoFile.value) {
    formData.append('foto', photoFile.value)
  }

  submitting.value = true
  try {
    if (isEditMode.value) {
      const res = await contactsStore.updateContact(formData)
      toastStore.success(res.message || 'Contacto actualizado correctamente')
      router.push(`/contactos/${route.params.id}`)
    } else {
      const res = await contactsStore.createContact(formData)
      toastStore.success(res.message || 'Contacto creado correctamente')
      router.push({ name: 'contactos' })
    }
  } catch (err) {
    serverError.value = err.message || 'Ocurrió un error al guardar el contacto.'
    toastStore.error(serverError.value)
  } finally {
    submitting.value = false
  }
}

watch(
  () => route.params.id,
  () => {
    loadContactForEdit()
  }
)

onMounted(() => {
  loadContactForEdit()
})

onUnmounted(() => {
  revokePreview()
})
</script>

<template>
  <section>
    <div class="page-header">
      <div>
        <h1 class="page-title">{{ isEditMode ? 'Editar contacto' : 'Nuevo contacto' }}</h1>
        <p class="page-subtitle">
          {{
            isEditMode
              ? 'Actualiza los datos del contacto. Si no eliges nueva foto, se conservará la actual.'
              : 'Completa los campos obligatorios y sube una fotografía del contacto.'
          }}
        </p>
      </div>

      <RouterLink to="/contactos" class="btn btn-secondary">&larr; Volver</RouterLink>
    </div>

    <div v-if="loadingInitial" class="state-box">
      <div class="spinner"></div>
      <p class="state-text">Cargando datos del contacto...</p>
    </div>

    <div v-else class="card card-body">
      <form novalidate @submit.prevent="handleSubmit">
        <div class="form-grid">
          <div class="form-group">
            <label class="form-label" for="cnt-nombre">
              Nombre <span class="required-mark">*</span>
            </label>
            <input
              id="cnt-nombre"
              v-model="form.nombre"
              type="text"
              class="form-input"
              :class="{ 'is-invalid': errors.nombre }"
              placeholder="Ej. Ana"
              maxlength="100"
            />
            <span v-if="errors.nombre" class="field-error">{{ errors.nombre }}</span>
          </div>

          <div class="form-group">
            <label class="form-label" for="cnt-apellido">Apellido</label>
            <input
              id="cnt-apellido"
              v-model="form.apellido"
              type="text"
              class="form-input"
              :class="{ 'is-invalid': errors.apellido }"
              placeholder="Ej. López"
              maxlength="100"
            />
            <span v-if="errors.apellido" class="field-error">{{ errors.apellido }}</span>
          </div>

          <div class="form-group">
            <label class="form-label" for="cnt-telefono">
              Teléfono <span class="required-mark">*</span>
            </label>
            <input
              id="cnt-telefono"
              v-model="form.telefono"
              type="tel"
              class="form-input"
              :class="{ 'is-invalid': errors.telefono }"
              placeholder="Ej. 9611234567"
              maxlength="20"
            />
            <span v-if="errors.telefono" class="field-error">{{ errors.telefono }}</span>
          </div>

          <div class="form-group">
            <label class="form-label" for="cnt-email">Correo electrónico</label>
            <input
              id="cnt-email"
              v-model="form.email"
              type="email"
              class="form-input"
              :class="{ 'is-invalid': errors.email }"
              placeholder="Ej. ana@correo.com"
              maxlength="120"
            />
            <span v-if="errors.email" class="field-error">{{ errors.email }}</span>
          </div>

          <div class="form-group full-width">
            <label class="form-label" for="cnt-direccion">Dirección</label>
            <input
              id="cnt-direccion"
              v-model="form.direccion"
              type="text"
              class="form-input"
              :class="{ 'is-invalid': errors.direccion }"
              placeholder="Ej. Av. Central #123"
              maxlength="255"
            />
            <span v-if="errors.direccion" class="field-error">{{ errors.direccion }}</span>
          </div>

          <div class="form-group full-width">
            <label class="form-label" for="cnt-notas">Notas</label>
            <textarea
              id="cnt-notas"
              v-model="form.notas"
              class="form-textarea"
              placeholder="Notas adicionales sobre el contacto..."
            ></textarea>
          </div>

          <div class="form-group full-width">
            <label class="form-label" for="cnt-foto">
              Fotografía del contacto
              <span v-if="!isEditMode" class="required-mark">*</span>
            </label>
            <div class="photo-uploader" :class="{ 'is-invalid': errors.foto }">
              <img
                v-if="displayPhoto"
                :src="displayPhoto"
                alt="Vista previa del contacto"
                class="photo-preview"
              />
              <UserAvatar
                v-else
                :name="`${form.nombre || 'C'} ${form.apellido || ''}`"
                :size="72"
                square
              />
              <div class="photo-upload-controls">
                <input
                  id="cnt-foto"
                  type="file"
                  accept="image/jpeg,image/png,image/webp"
                  class="file-input"
                  @change="handleFileChange"
                />
                <span class="field-hint">
                  {{
                    isEditMode
                      ? 'Opcional al editar: deja vacío para conservar la imagen actual. Formatos JPG, PNG o WEBP (máx. 5 MB).'
                      : 'Obligatoria al crear. Formatos permitidos: JPG, PNG o WEBP (máx. 5 MB).'
                  }}
                </span>
              </div>
            </div>
            <span v-if="errors.foto" class="field-error">{{ errors.foto }}</span>
          </div>
        </div>

        <p v-if="serverError" class="field-error" style="margin-top: 1rem">
          {{ serverError }}
        </p>

        <div class="form-actions">
          <RouterLink to="/contactos" class="btn btn-secondary">Cancelar</RouterLink>
          <button type="submit" class="btn btn-primary" :disabled="submitting">
            {{
              submitting
                ? 'Guardando...'
                : isEditMode
                  ? 'Guardar cambios'
                  : 'Crear contacto'
            }}
          </button>
        </div>
      </form>
    </div>
  </section>
</template>
