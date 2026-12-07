const ALLOWED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp']
const MAX_IMAGE_BYTES = 5 * 1024 * 1024 // 5 MB

export function validateImageFile(file, { required = false } = {}) {
  if (!file) {
    return required ? 'La imagen es obligatoria.' : ''
  }

  if (!ALLOWED_IMAGE_TYPES.includes(file.type)) {
    return 'Formato no permitido. Usa únicamente imágenes JPG, PNG o WEBP.'
  }

  if (file.size > MAX_IMAGE_BYTES) {
    return 'La imagen supera el límite permitido de 5 MB.'
  }

  return ''
}

export function validateUsername(value) {
  const trimmed = (value || '').trim()
  if (!trimmed) {
    return 'El nombre de usuario es obligatorio.'
  }
  if (trimmed.length < 3 || trimmed.length > 50) {
    return 'El nombre de usuario debe tener entre 3 y 50 caracteres.'
  }
  return ''
}

export function validatePassword(value, { required = true } = {}) {
  const pwd = value || ''
  if (!pwd) {
    return required ? 'La contraseña es obligatoria.' : ''
  }
  if (pwd.length < 6) {
    return 'La contraseña debe tener al menos 6 caracteres.'
  }
  return ''
}

export function validateContactForm(fields, { photoFile = null, isEdit = false } = {}) {
  const errors = {}

  const nombre = (fields.nombre || '').trim()
  const apellido = (fields.apellido || '').trim()
  const telefono = (fields.telefono || '').trim()
  const email = (fields.email || '').trim()
  const direccion = (fields.direccion || '').trim()

  if (!nombre) {
    errors.nombre = 'El nombre es obligatorio.'
  } else if (nombre.length > 100) {
    errors.nombre = 'El nombre no puede superar los 100 caracteres.'
  }

  if (apellido.length > 100) {
    errors.apellido = 'El apellido no puede superar los 100 caracteres.'
  }

  if (!telefono) {
    errors.telefono = 'El teléfono es obligatorio.'
  } else if (!/^[0-9+\-\s()]{7,20}$/.test(telefono)) {
    errors.telefono = 'Ingresa un teléfono válido (7 a 20 caracteres numéricos).'
  }

  if (email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
    if (email.length > 120 || !emailRegex.test(email)) {
      errors.email = 'Ingresa un correo electrónico válido.'
    }
  }

  if (direccion.length > 255) {
    errors.direccion = 'La dirección no puede superar los 255 caracteres.'
  }

  const photoError = validateImageFile(photoFile, { required: !isEdit })
  if (photoError) {
    errors.foto = photoError
  }

  return {
    valid: Object.keys(errors).length === 0,
    errors
  }
}
