import { apiRequest } from './http'

export const authService = {
  login(credentials) {
    return apiRequest('/auth/login.php', {
      method: 'POST',
      body: {
        nombre_de_usuario: credentials.nombre_de_usuario,
        password: credentials.password
      }
    })
  },

  register(formData) {
    return apiRequest('/auth/registrar.php', {
      method: 'POST',
      body: formData,
      isFormData: true
    })
  },

  getProfile(token) {
    return apiRequest('/auth/perfil.php', {
      method: 'GET',
      token,
      requiresAuth: true
    })
  },

  updateProfile(token, formData) {
    return apiRequest('/auth/editar.php', {
      method: 'POST',
      body: formData,
      token,
      isFormData: true,
      requiresAuth: true
    })
  },

  logout(token) {
    return apiRequest('/auth/logout.php', {
      method: 'POST',
      body: {},
      token,
      requiresAuth: true
    })
  }
}
