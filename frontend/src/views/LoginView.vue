<script setup>
import { reactive, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'

const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()
const toastStore = useToastStore()

const form = reactive({
  nombre_de_usuario: '',
  password: ''
})

const errors = reactive({
  nombre_de_usuario: '',
  password: ''
})

const serverError = ref('')

function validate() {
  errors.nombre_de_usuario = form.nombre_de_usuario.trim()
    ? ''
    : 'Ingresa tu nombre de usuario.'
  errors.password = form.password ? '' : 'Ingresa tu contraseña.'

  return !errors.nombre_de_usuario && !errors.password
}

async function handleSubmit() {
  serverError.value = ''
  if (!validate()) return

  try {
    const res = await authStore.login({
      nombre_de_usuario: form.nombre_de_usuario.trim(),
      password: form.password
    })
    toastStore.success(res.message || 'Inicio de sesión exitoso')
    const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '/contactos'
    router.push(redirect)
  } catch (err) {
    serverError.value = err.message || 'Usuario o clave incorrectos.'
    toastStore.error(serverError.value)
  }
}
</script>

<template>
  <section class="auth-card">
    <div class="auth-header">
      <div class="brand-icon">AC</div>
      <h1 class="auth-title">Iniciar sesión</h1>
      <p class="auth-subtitle">Accede a tu agenda personal de contactos</p>
    </div>

    <form novalidate @submit.prevent="handleSubmit">
      <div class="form-group">
        <label class="form-label" for="login-usuario">
          Nombre de usuario <span class="required-mark">*</span>
        </label>
        <input
          id="login-usuario"
          v-model="form.nombre_de_usuario"
          type="text"
          class="form-input"
          :class="{ 'is-invalid': errors.nombre_de_usuario }"
          placeholder="Ej. admin"
          autocomplete="username"
        />
        <span v-if="errors.nombre_de_usuario" class="field-error">{{ errors.nombre_de_usuario }}</span>
      </div>

      <div class="form-group">
        <label class="form-label" for="login-password">
          Contraseña <span class="required-mark">*</span>
        </label>
        <input
          id="login-password"
          v-model="form.password"
          type="password"
          class="form-input"
          :class="{ 'is-invalid': errors.password }"
          placeholder="Ingresa tu contraseña"
          autocomplete="current-password"
        />
        <span v-if="errors.password" class="field-error">{{ errors.password }}</span>
      </div>

      <p v-if="serverError" class="field-error" style="margin: 0 0 1rem">
        {{ serverError }}
      </p>

      <button type="submit" class="btn btn-primary btn-block" :disabled="authStore.loading">
        {{ authStore.loading ? 'Ingresando...' : 'Iniciar sesión' }}
      </button>
    </form>

    <p class="auth-footer">
      ¿No tienes cuenta?
      <RouterLink to="/registro">Regístrate aquí</RouterLink>
    </p>
  </section>
</template>
