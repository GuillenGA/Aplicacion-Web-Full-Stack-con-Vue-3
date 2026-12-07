<script setup>
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import { validateImageFile, validatePassword, validateUsername } from '@/utils/validators'
import UserAvatar from '@/components/UserAvatar.vue'

const authStore = useAuthStore()
const toastStore = useToastStore()

const loadingProfile = ref(true)
const saving = ref(false)
const serverError = ref('')

const form = reactive({
  nombre_de_usuario: '',
  password: '',
  confirmar_password: ''
})

const errors = reactive({
  nombre_de_usuario: '',
  password: '',
  confirmar_password: '',
  foto: ''
})

const photoFile = ref(null)
const photoInput = ref(null)
const photoPreview = ref('')
const currentPhotoUrl = ref('')

const displayPhoto = computed(() => photoPreview.value || currentPhotoUrl.value)

function revokePreview() {
  if (photoPreview.value) {
    URL.revokeObjectURL(photoPreview.value)
    photoPreview.value = ''
  }
}

async function loadProfile() {
  loadingProfile.value = true
  serverError.value = ''
  try {
    const res = await authStore.fetchProfile()
    const profile = res?.data || authStore.usuario
    if (profile) {
      form.nombre_de_usuario = profile.nombre_de_usuario || ''
      currentPhotoUrl.value = profile.foto || ''
    }
  } catch (err) {
    serverError.value = err.message || 'No se pudo cargar tu perfil.'
    toastStore.error(serverError.value)
  } finally {
    loadingProfile.value = false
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

  const fileError = validateImageFile(file, { required: false })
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
  errors.nombre_de_usuario = validateUsername(form.nombre_de_usuario)
  errors.password = validatePassword(form.password, { required: false })
  errors.confirmar_password =
    form.password && form.confirmar_password !== form.password
      ? 'Las contraseñas no coinciden.'
      : ''
  errors.foto = validateImageFile(photoFile.value, { required: false })

  return (
    !errors.nombre_de_usuario &&
    !errors.password &&
    !errors.confirmar_password &&
    !errors.foto
  )
}

async function handleSubmit() {
  serverError.value = ''
  if (!validate()) return

  const formData = new FormData()
  formData.append('nombre_de_usuario', form.nombre_de_usuario.trim())
  if (form.password) {
    formData.append('password', form.password)
  }
  if (photoFile.value) {
    formData.append('foto', photoFile.value)
  }

  saving.value = true
  try {
    const res = await authStore.updateProfile(formData)
    currentPhotoUrl.value = authStore.usuario?.foto || currentPhotoUrl.value
    form.password = ''
    form.confirmar_password = ''
    photoFile.value = null
    if (photoInput.value) {
      photoInput.value.value = ''
    }
    revokePreview()
    toastStore.success(res.message || 'Perfil actualizado correctamente')
  } catch (err) {
    serverError.value = err.message || 'No se pudo actualizar el perfil.'
    toastStore.error(serverError.value)
  } finally {
    saving.value = false
  }
}

onMounted(() => {
  loadProfile()
})

onUnmounted(() => {
  revokePreview()
})
</script>

<template>
  <section>
    <div class="page-header">
      <div>
        <h1 class="page-title">Mi perfil</h1>
        <p class="page-subtitle">Actualiza tu nombre de usuario, contraseña o foto de perfil</p>
      </div>
    </div>

    <div v-if="loadingProfile" class="state-box">
      <div class="spinner"></div>
      <p class="state-text">Cargando información de perfil...</p>
    </div>

    <div v-else class="detail-layout">
      <div class="card detail-photo-box">
        <img
          v-if="displayPhoto"
          :src="displayPhoto"
          :alt="form.nombre_de_usuario || 'Usuario'"
          class="detail-photo"
        />
        <UserAvatar
          v-else
          :name="form.nombre_de_usuario || 'U'"
          :size="150"
          square
          style="margin: 0 auto 1rem"
        />
        <h2 style="margin: 0 0 0.25rem; font-size: 1.2rem">
          {{ authStore.usuario?.nombre_de_usuario || form.nombre_de_usuario }}
        </h2>
        <p style="margin: 0; color: var(--text-muted); font-size: 0.88rem">
          Sesión autenticada con Bearer Token
        </p>
      </div>

      <div class="card card-body">
        <form novalidate @submit.prevent="handleSubmit">
          <div class="form-group">
            <label class="form-label" for="perfil-usuario">
              Nombre de usuario <span class="required-mark">*</span>
            </label>
            <input
              id="perfil-usuario"
              v-model="form.nombre_de_usuario"
              type="text"
              class="form-input"
              :class="{ 'is-invalid': errors.nombre_de_usuario }"
              maxlength="50"
            />
            <span v-if="errors.nombre_de_usuario" class="field-error">
              {{ errors.nombre_de_usuario }}
            </span>
          </div>

          <div class="form-grid" style="margin-bottom: 1rem">
            <div class="form-group">
              <label class="form-label" for="perfil-password">Nueva contraseña (opcional)</label>
              <input
                id="perfil-password"
                v-model="form.password"
                type="password"
                class="form-input"
                :class="{ 'is-invalid': errors.password }"
                placeholder="Déjalo vacío para no cambiarla"
                autocomplete="new-password"
              />
              <span v-if="errors.password" class="field-error">{{ errors.password }}</span>
            </div>

            <div class="form-group">
              <label class="form-label" for="perfil-confirm-password">Confirmar nueva contraseña</label>
              <input
                id="perfil-confirm-password"
                v-model="form.confirmar_password"
                type="password"
                class="form-input"
                :class="{ 'is-invalid': errors.confirmar_password }"
                placeholder="Repite la nueva contraseña"
                autocomplete="new-password"
              />
              <span v-if="errors.confirmar_password" class="field-error">
                {{ errors.confirmar_password }}
              </span>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="perfil-foto">Cambiar foto de perfil (opcional)</label>
            <div class="photo-uploader" :class="{ 'is-invalid': errors.foto }">
              <img
                v-if="displayPhoto"
                :src="displayPhoto"
                alt="Vista previa de perfil"
                class="photo-preview"
              />
              <UserAvatar
                v-else
                :name="form.nombre_de_usuario || 'U'"
                :size="72"
                square
              />
              <div class="photo-upload-controls">
                <input
                  id="perfil-foto"
                  ref="photoInput"
                  type="file"
                  accept="image/jpeg,image/png,image/webp"
                  class="file-input"
                  @change="handleFileChange"
                />
                <span class="field-hint">Formatos permitidos: JPG, PNG o WEBP (máx. 5 MB).</span>
              </div>
            </div>
            <span v-if="errors.foto" class="field-error">{{ errors.foto }}</span>
          </div>

          <p v-if="serverError" class="field-error" style="margin-top: 0.75rem">
            {{ serverError }}
          </p>

          <div class="form-actions">
            <button type="submit" class="btn btn-primary" :disabled="saving">
              {{ saving ? 'Actualizando...' : 'Actualizar perfil' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </section>
</template>
