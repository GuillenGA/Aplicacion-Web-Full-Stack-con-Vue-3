<script setup>
import { onUnmounted, reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import { validateImageFile, validatePassword, validateUsername } from '@/utils/validators'
import UserAvatar from '@/components/UserAvatar.vue'

const router = useRouter()
const authStore = useAuthStore()
const toastStore = useToastStore()

const form = reactive({
  nombre_de_usuario: '',
  password: '',
  confirmar_password: ''
})

const photoFile = ref(null)
const photoPreview = ref('')
const serverError = ref('')

const errors = reactive({
  nombre_de_usuario: '',
  password: '',
  confirmar_password: '',
  foto: ''
})

function revokePreview() {
  if (photoPreview.value) {
    URL.revokeObjectURL(photoPreview.value)
    photoPreview.value = ''
  }
}

onUnmounted(() => {
  revokePreview()
})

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
  errors.password = validatePassword(form.password, { required: true })
  errors.confirmar_password =
    form.confirmar_password !== form.password ? 'Las contraseñas no coinciden.' : ''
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
  formData.append('password', form.password)
  if (photoFile.value) {
    formData.append('foto', photoFile.value)
  }

  try {
    const res = await authStore.register(formData)
    toastStore.success(res.message || 'Usuario registrado correctamente. Ahora inicia sesión.')
    router.push({ name: 'login' })
  } catch (err) {
    serverError.value = err.message || 'No se pudo completar el registro.'
    toastStore.error(serverError.value)
  }
}
</script>

<template>
  <section class="auth-card">
    <div class="auth-header">
      <div class="brand-icon">AC</div>
      <h1 class="auth-title">Crear cuenta</h1>
      <p class="auth-subtitle">Regístrate para gestionar tus contactos de forma segura</p>
    </div>

    <form novalidate @submit.prevent="handleSubmit">
      <div class="form-group">
        <label class="form-label" for="reg-usuario">
          Nombre de usuario <span class="required-mark">*</span>
        </label>
        <input
          id="reg-usuario"
          v-model="form.nombre_de_usuario"
          type="text"
          class="form-input"
          :class="{ 'is-invalid': errors.nombre_de_usuario }"
          placeholder="Mínimo 3 caracteres"
          autocomplete="username"
        />
        <span v-if="errors.nombre_de_usuario" class="field-error">{{ errors.nombre_de_usuario }}</span>
      </div>

      <div class="form-group">
        <label class="form-label" for="reg-password">
          Contraseña <span class="required-mark">*</span>
        </label>
        <input
          id="reg-password"
          v-model="form.password"
          type="password"
          class="form-input"
          :class="{ 'is-invalid': errors.password }"
          placeholder="Mínimo 6 caracteres"
          autocomplete="new-password"
        />
        <span v-if="errors.password" class="field-error">{{ errors.password }}</span>
      </div>

      <div class="form-group">
        <label class="form-label" for="reg-confirm-password">
          Confirmar contraseña <span class="required-mark">*</span>
        </label>
        <input
          id="reg-confirm-password"
          v-model="form.confirmar_password"
          type="password"
          class="form-input"
          :class="{ 'is-invalid': errors.confirmar_password }"
          placeholder="Repite tu contraseña"
          autocomplete="new-password"
        />
        <span v-if="errors.confirmar_password" class="field-error">{{ errors.confirmar_password }}</span>
      </div>

      <div class="form-group">
        <label class="form-label" for="reg-foto">Foto de perfil (opcional)</label>
        <div class="photo-uploader" :class="{ 'is-invalid': errors.foto }">
          <img v-if="photoPreview" :src="photoPreview" alt="Vista previa" class="photo-preview" />
          <UserAvatar v-else :name="form.nombre_de_usuario || 'U'" :size="72" square />
          <div class="photo-upload-controls">
            <input
              id="reg-foto"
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

      <p v-if="serverError" class="field-error" style="margin: 0 0 1rem">
        {{ serverError }}
      </p>

      <button type="submit" class="btn btn-primary btn-block" :disabled="authStore.loading">
        {{ authStore.loading ? 'Registrando...' : 'Crear cuenta' }}
      </button>
    </form>

    <p class="auth-footer">
      ¿Ya tienes una cuenta?
      <RouterLink to="/login">Inicia sesión</RouterLink>
    </p>
  </section>
</template>
