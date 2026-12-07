import { apiRequest } from './http'

export const contactsService = {
  list(token) {
    return apiRequest('/contactos/listar.php', {
      method: 'GET',
      token,
      requiresAuth: true
    })
  },

  detail(token, id) {
    return apiRequest(`/contactos/detalle.php?id=${encodeURIComponent(id)}`, {
      method: 'GET',
      token,
      requiresAuth: true
    })
  },

  create(token, formData) {
    return apiRequest('/contactos/crear.php', {
      method: 'POST',
      body: formData,
      token,
      isFormData: true,
      requiresAuth: true
    })
  },

  update(token, formData) {
    return apiRequest('/contactos/actualizar.php', {
      method: 'POST',
      body: formData,
      token,
      isFormData: true,
      requiresAuth: true
    })
  },

  remove(token, id) {
    return apiRequest('/contactos/eliminar.php', {
      method: 'POST',
      body: { id: Number(id) },
      token,
      requiresAuth: true
    })
  }
}
