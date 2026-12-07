import { getApiUrl } from '@/config/api'

let onUnauthorizedCallback = null

export function setUnauthorizedHandler(handler) {
  onUnauthorizedCallback = handler
}

/**
 * Cliente HTTP centralizado con fetch.
 * - Lee la URL base dinámicamente desde ./config.json
 * - Agrega Authorization: Bearer TOKEN en peticiones protegidas
 * - Nunca fija Content-Type manualmente cuando el cuerpo es FormData
 */
export async function apiRequest(endpoint, options = {}) {
  const {
    method = 'GET',
    body = null,
    token = null,
    isFormData = false,
    requiresAuth = false
  } = options

  const baseUrl = await getApiUrl()
  const normalizedEndpoint = endpoint.startsWith('/') ? endpoint : `/${endpoint}`
  const url = `${baseUrl}${normalizedEndpoint}`

  const headers = {}

  if (token) {
    headers.Authorization = `Bearer ${token}`
  }

  if (!isFormData && method !== 'GET') {
    headers['Content-Type'] = 'application/json'
  }

  const fetchOptions = {
    method,
    headers
  }

  if (body !== null && method !== 'GET') {
    fetchOptions.body = isFormData ? body : JSON.stringify(body)
  }

  let response
  try {
    response = await fetch(url, fetchOptions)
  } catch {
    throw new Error(
      'No se pudo conectar con el servidor API. Verifica la URL en config.json o tu conexión a internet.'
    )
  }

  let data = null
  try {
    data = await response.json()
  } catch {
    throw new Error(`Respuesta inválida del servidor (HTTP ${response.status}).`)
  }

  if (response.status === 401 && requiresAuth && typeof onUnauthorizedCallback === 'function') {
    onUnauthorizedCallback(data?.message || 'Tu sesión ha expirado. Inicia sesión nuevamente.')
  }

  if (!response.ok || data?.success === false) {
    const error = new Error(data?.message || `Error en la petición (HTTP ${response.status}).`)
    error.status = response.status
    error.payload = data
    throw error
  }

  return data
}
