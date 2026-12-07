let cachedApiUrl = null

/**
 * Lee dinámicamente la URL base del API desde ./config.json (ruta relativa
 * compatible con GitHub Pages y subdirectorios).
 */
export async function getApiUrl() {
  if (cachedApiUrl) {
    return cachedApiUrl
  }

  const response = await fetch('./config.json', { cache: 'no-store' })
  if (!response.ok) {
    throw new Error('No se pudo cargar el archivo de configuración ./config.json')
  }

  const config = await response.json()
  if (!config?.API_URL || typeof config.API_URL !== 'string') {
    throw new Error('La propiedad API_URL no está definida correctamente en config.json')
  }

  cachedApiUrl = config.API_URL.trim().replace(/\/+$/, '')
  return cachedApiUrl
}
