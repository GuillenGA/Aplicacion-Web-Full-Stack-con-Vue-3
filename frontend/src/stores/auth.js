import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { authService } from '@/services/authService'

const TOKEN_STORAGE_KEY = 'agenda_auth_token'
const USER_STORAGE_KEY = 'agenda_auth_user'

function readStoredUser() {
  try {
    const raw = localStorage.getItem(USER_STORAGE_KEY)
    return raw ? JSON.parse(raw) : null
  } catch {
    return null
  }
}

export const useAuthStore = defineStore('auth', () => {
  const token = ref(localStorage.getItem(TOKEN_STORAGE_KEY) || '')
  const usuario = ref(readStoredUser())
  const loading = ref(false)

  const isAuthenticated = computed(() => Boolean(token.value))

  function persistSession(newToken, newUser) {
    token.value = newToken || ''
    usuario.value = newUser || null

    if (token.value) {
      localStorage.setItem(TOKEN_STORAGE_KEY, token.value)
    } else {
      localStorage.removeItem(TOKEN_STORAGE_KEY)
    }

    if (usuario.value) {
      localStorage.setItem(USER_STORAGE_KEY, JSON.stringify(usuario.value))
    } else {
      localStorage.removeItem(USER_STORAGE_KEY)
    }
  }

  function clearSession() {
    persistSession('', null)
  }

  async function login(credentials) {
    loading.value = true
    try {
      const response = await authService.login(credentials)
      persistSession(response.token, response.usuario || null)
      return response
    } finally {
      loading.value = false
    }
  }

  async function register(formData) {
    loading.value = true
    try {
      return await authService.register(formData)
    } finally {
      loading.value = false
    }
  }

  async function fetchProfile() {
    if (!token.value) return null
    loading.value = true
    try {
      const response = await authService.getProfile(token.value)
      if (response?.data) {
        persistSession(token.value, response.data)
      }
      return response
    } finally {
      loading.value = false
    }
  }

  async function updateProfile(formData) {
    loading.value = true
    try {
      const response = await authService.updateProfile(token.value, formData)
      // Sincroniza el usuario desde la respuesta o consultando perfil.php (máxima interoperabilidad)
      const updatedUser = response?.data || response?.usuario
      if (updatedUser) {
        persistSession(token.value, {
          ...(usuario.value || {}),
          ...updatedUser
        })
      } else {
        await fetchProfile()
      }
      return response
    } finally {
      loading.value = false
    }
  }

  async function logout() {
    loading.value = true
    const currentToken = token.value
    try {
      if (currentToken) {
        await authService.logout(currentToken)
      }
    } catch {
      // Incluso si el token ya expiró en servidor, limpiamos la sesión local
    } finally {
      clearSession()
      loading.value = false
    }
  }

  return {
    token,
    usuario,
    loading,
    isAuthenticated,
    login,
    register,
    fetchProfile,
    updateProfile,
    logout,
    clearSession
  }
})
