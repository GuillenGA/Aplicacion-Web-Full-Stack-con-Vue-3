# API REST — Agenda de Contactos (PHP + PDO + MySQL)

Documentación técnica del Back-End. Describe el contrato de cada endpoint, el formato de las respuestas, los códigos HTTP utilizados, las medidas de seguridad implementadas y cómo ejecutar las pruebas de la API.

- **URL base en producción:** `https://agenda-gabriel.alwaysdata.net/api`
- **URL base en local (XAMPP/Laragon):** `http://localhost/<carpeta>/api`
- **Formato de respuesta:** JSON (`Content-Type: application/json; charset=UTF-8`)
- **Autenticación:** token propietario enviado como `Authorization: Bearer <token>`

---

## Índice

1. [Formato estándar de respuesta](#formato-estándar-de-respuesta)
2. [Códigos de estado HTTP](#códigos-de-estado-http)
3. [Autenticación](#autenticación)
4. [Endpoints de autenticación](#endpoints-de-autenticación)
5. [Endpoints de contactos](#endpoints-de-contactos)
6. [Reglas de validación](#reglas-de-validación)
7. [Seguridad implementada](#seguridad-implementada)
8. [Pruebas de la API](#pruebas-de-la-api)

---

## Formato estándar de respuesta

Todas las respuestas incluyen la propiedad `success`.

**Éxito**

```json
{
    "success": true,
    "message": "Contacto creado correctamente",
    "data": { "...": "..." }
}
```

**Error**

```json
{
    "success": false,
    "message": "Los campos nombre y teléfono son obligatorios."
}
```

Los errores internos (base de datos, excepciones no controladas) nunca exponen detalles técnicos al cliente: se registran con `error_log()` en el servidor y se responde un mensaje genérico con HTTP 500.

---

## Códigos de estado HTTP

| Código | Significado en esta API |
| :--- | :--- |
| `200` | Operación exitosa (consulta, actualización, eliminación, login, logout) |
| `201` | Recurso creado (registro de usuario, creación de contacto) |
| `400` | Datos faltantes o inválidos (validaciones, formato de imagen, JSON mal formado) |
| `401` | Token ausente, con formato inválido, inexistente o expirado; credenciales incorrectas |
| `403` | Acceso denegado por el servidor (carpeta `config/`, scripts dentro de `uploads/`) |
| `404` | El contacto no existe **o pertenece a otro usuario** |
| `405` | Método HTTP no permitido para el endpoint |
| `409` | El nombre de usuario ya está registrado |
| `500` | Error interno del servidor (mensaje genérico) |

---

## Autenticación

1. El cliente envía usuario y contraseña a `POST /auth/login.php`.
2. El servidor genera un token aleatorio de 64 caracteres hexadecimales (`bin2hex(random_bytes(32))`), lo guarda en la tabla `usuarios` con una expiración de **24 horas** y lo devuelve.
3. En cada petición protegida el cliente envía la cabecera:

```http
Authorization: Bearer 3f9a...c41e
```

4. `config/auth.php` (`autenticarUsuario()`) busca el token en la base de datos y verifica que `token_expiracion > NOW()`. Si no es válido responde `401`.
5. `POST /auth/logout.php` elimina el token de la base de datos, por lo que deja de funcionar inmediatamente.

> En Apache, el archivo `api/.htaccess` reenvía la cabecera `Authorization` a PHP, ya que algunos servidores CGI/FastCGI la descartan por defecto.

---

## Endpoints de autenticación

### `POST /auth/registrar.php`

Registra un nuevo usuario. **Formato:** `multipart/form-data` · **Token:** no requerido

| Campo | Tipo | Obligatorio | Regla |
| :--- | :--- | :---: | :--- |
| `nombre_de_usuario` | texto | Sí | 3 a 50 caracteres, único |
| `password` | texto | Sí | Mínimo 6 caracteres (se guarda con `password_hash`) |
| `foto` | archivo | No | JPG, PNG o WEBP, máximo 5 MB |

```bash
curl -X POST "$API/auth/registrar.php" \
  -F "nombre_de_usuario=ricardo" \
  -F "password=Secreta123" \
  -F "foto=@perfil.png"
```

```json
{ "success": true, "message": "Usuario registrado correctamente" }
```

Errores: `400` (validación o imagen inválida), `409` (usuario ya registrado).

---

### `POST /auth/login.php`

Inicia sesión y genera el token. **Formato:** `application/json` · **Token:** no requerido

```bash
curl -X POST "$API/auth/login.php" \
  -H "Content-Type: application/json" \
  -d '{"nombre_de_usuario": "ricardo", "password": "Secreta123"}'
```

```json
{
    "success": true,
    "message": "Inicio de sesión exitoso",
    "token": "3f9a5d0c...c41e",
    "usuario": {
        "id": 1,
        "nombre_de_usuario": "ricardo",
        "foto": "https://agenda-gabriel.alwaysdata.net/api/uploads/usuarios/usr_9b1c....png"
    }
}
```

Errores: `400` (campos vacíos), `401` (`Usuario o clave incorrectos.`). El mensaje es el mismo si el usuario no existe o si la contraseña es incorrecta, para no revelar qué cuentas existen.

---

### `GET /auth/perfil.php`

Devuelve el perfil del usuario autenticado. **Token:** requerido

```bash
curl "$API/auth/perfil.php" -H "Authorization: Bearer $TOKEN"
```

```json
{
    "success": true,
    "data": {
        "id": 1,
        "nombre_de_usuario": "ricardo",
        "foto": "https://.../uploads/usuarios/usr_9b1c....png",
        "fecha_registro": "2026-12-07 10:15:00"
    }
}
```

---

### `POST /auth/editar.php`

Actualiza el perfil. **Formato:** `multipart/form-data` · **Token:** requerido

| Campo | Obligatorio | Regla |
| :--- | :---: | :--- |
| `nombre_de_usuario` | Sí | 3 a 50 caracteres, no usado por otra cuenta |
| `password` | No | Si se envía, mínimo 6 caracteres |
| `foto` | No | Si se envía, reemplaza (y elimina del disco) la foto anterior |

```bash
curl -X POST "$API/auth/editar.php" \
  -H "Authorization: Bearer $TOKEN" \
  -F "nombre_de_usuario=ricardo_pinto" \
  -F "foto=@nueva.jpg"
```

Respuesta `200` con `data` (perfil actualizado). Errores: `400`, `401`, `409`.

---

### `POST /auth/logout.php`

Invalida el token actual en la base de datos. **Token:** requerido

```bash
curl -X POST "$API/auth/logout.php" -H "Authorization: Bearer $TOKEN"
```

```json
{ "success": true, "message": "Sesión cerrada correctamente" }
```

---

## Endpoints de contactos

Todos requieren token. Cada consulta filtra por el `usuario_id` obtenido del token, por lo que un usuario **solo puede ver y modificar sus propios contactos**.

### `GET /contactos/listar.php`

```bash
curl "$API/contactos/listar.php" -H "Authorization: Bearer $TOKEN"
```

```json
{
    "success": true,
    "data": [
        {
            "id": 3,
            "nombre": "Ana",
            "apellido": "López",
            "telefono": "9611234567",
            "email": "ana@correo.com",
            "direccion": "Av. Central #123",
            "notas": "",
            "foto": "https://.../uploads/contactos/cnt_51ad....jpg",
            "fecha_creacion": "2026-12-07 08:18:00"
        }
    ]
}
```

Los campos opcionales vacíos se devuelven como cadena vacía (`""`), nunca como `null`.

---

### `GET /contactos/detalle.php?id={id}`

```bash
curl "$API/contactos/detalle.php?id=3" -H "Authorization: Bearer $TOKEN"
```

Respuesta `200` con el objeto del contacto en `data`. Errores: `400` (id no numérico), `404` (no existe o es de otro usuario).

---

### `POST /contactos/crear.php`

**Formato:** `multipart/form-data`

| Campo | Obligatorio | Regla |
| :--- | :---: | :--- |
| `nombre` | Sí | Máximo 100 caracteres |
| `telefono` | Sí | 7 a 20 caracteres: dígitos, espacios, `+`, `-`, `(`, `)` |
| `foto` | Sí | JPG, PNG o WEBP, máximo 5 MB |
| `apellido` | No | Máximo 100 caracteres |
| `email` | No | Formato de correo válido, máximo 120 caracteres |
| `direccion` | No | Máximo 255 caracteres |
| `notas` | No | Texto libre |

```bash
curl -X POST "$API/contactos/crear.php" \
  -H "Authorization: Bearer $TOKEN" \
  -F "nombre=Ana" -F "apellido=López" \
  -F "telefono=9611234567" -F "email=ana@correo.com" \
  -F "foto=@ana.jpg"
```

Respuesta `201` con el contacto creado (incluye `id` y la URL pública de `foto`).

---

### `POST /contactos/actualizar.php`

**Formato:** `multipart/form-data`. Mismos campos que `crear.php` más `id` (obligatorio). La `foto` es **opcional**: si no se envía se conserva la anterior; si se envía, la anterior se elimina del servidor.

```bash
curl -X POST "$API/contactos/actualizar.php" \
  -H "Authorization: Bearer $TOKEN" \
  -F "id=3" -F "nombre=Ana María" -F "telefono=9611234567"
```

Respuesta `200` con el contacto actualizado. Errores: `400`, `404`.

---

### `POST /contactos/eliminar.php`

**Formato:** `application/json`

```bash
curl -X POST "$API/contactos/eliminar.php" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"id": 3}'
```

```json
{ "success": true, "message": "Contacto eliminado correctamente" }
```

También elimina la imagen asociada del directorio `uploads/contactos/`. Errores: `400`, `404`.

---

## Reglas de validación

Todas las validaciones del Front-End se repiten en el servidor, ya que la API puede recibir peticiones de cualquier cliente.

| Dato | Validación en PHP |
| :--- | :--- |
| Textos | `sanitizarTexto()`: `trim` + `htmlspecialchars(ENT_QUOTES, 'UTF-8')`; arreglos u objetos se descartan |
| Longitudes | `mb_strlen()` (cuenta correctamente acentos y ñ) |
| Teléfono | `preg_match('/^[0-9+\-\s()]{7,20}$/')` |
| Email | `filter_var(..., FILTER_VALIDATE_EMAIL)` |
| Identificadores | `filter_input(..., FILTER_VALIDATE_INT)` / `filter_var()` y mayor que 0 |
| Imágenes | Tipo MIME real con `finfo_file()` (no se confía en la extensión), máximo 5 MB, `is_uploaded_file()` |

---

## Seguridad implementada

| Riesgo | Medida | Archivo |
| :--- | :--- | :--- |
| Inyección SQL | Sentencias preparadas con parámetros nombrados y `ATTR_EMULATE_PREPARES => false` | Todos los endpoints, `config/database.php` |
| Contraseñas expuestas | `password_hash()` / `password_verify()`; la contraseña nunca se devuelve | `auth/registrar.php`, `auth/login.php` |
| Acceso sin sesión | Token Bearer validado contra la BD con expiración de 24 h | `config/auth.php` |
| Acceso a datos ajenos | `WHERE id = :id AND usuario_id = :usuario_id` en todas las operaciones | `contactos/*.php` |
| XSS | Escapado con `htmlspecialchars()` al guardar + interpolación segura de Vue | `config/helpers.php` |
| Fuga de errores | `display_errors = 0`, `try/catch (PDOException)` y manejador global de excepciones con respuesta JSON genérica | `config/database.php`, `config/helpers.php` |
| Datos manipulados | Campos enviados como arreglo (`campo[]=x`) se descartan en lugar de provocar un error 500 | `config/helpers.php` (`obtenerCadena()`) |
| Subida de archivos maliciosos | Validación del MIME real, nombre aleatorio (`random_bytes`) y extensión según el MIME detectado | `config/helpers.php` |
| Ejecución de scripts subidos | `.htaccess` bloquea con 403 cualquier `.php`, `.phtml`, `.phar`, etc. dentro de `uploads/` | `uploads/.htaccess` |
| Acceso directo a configuración | `.htaccess` responde 403 a cualquier petición HTTP a `config/` | `config/.htaccess` |
| Listado de directorios | `Options -Indexes` | `api/.htaccess` |
| Cabeceras de seguridad | `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: no-referrer`, `Cache-Control: no-store` | `config/cors.php` |
| Credenciales en el repositorio | Variables de entorno `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | `config/database.php` |

---

## Pruebas de la API

### Pruebas automatizadas (PHP CLI)

El script [`tests/api_test.php`](tests/api_test.php) recorre el flujo completo de la API y verifica 49 casos: CORS, registro, login, perfil, CRUD de contactos, validaciones, aislamiento entre usuarios, seguridad del servidor y logout.

Requisitos: PHP 7.4 o superior con la extensión `curl`.

```bash
# Desde la raíz del repositorio
php backend/tests/api_test.php http://localhost/agenda/api

# Contra el servidor publicado
php backend/tests/api_test.php https://agenda-gabriel.alwaysdata.net/api
```

Salida esperada (resumen):

```text
1. CORS y métodos HTTP
  ✔ Preflight OPTIONS responde 200
  ...
6. Aislamiento entre usuarios (el usuario B intenta acceder a datos de A)
  ✔ B no ve los contactos de A en su listado
  ✔ B no puede ver el detalle de un contacto de A (404)
  ...
Resultado: 49/49 pruebas aprobadas
```

El script termina con código de salida `0` si todas las pruebas pasan y `1` si alguna falla. Crea dos usuarios de prueba (`prueba_a_xxxx`, `prueba_b_xxxx`) que permanecen en la base de datos; los contactos de prueba se eliminan al finalizar. Las pruebas de `.htaccess` solo se ejecutan cuando el servidor es Apache.

### Pruebas manuales (Postman)

Importa [`tests/Agenda_Contactos.postman_collection.json`](tests/Agenda_Contactos.postman_collection.json) en Postman:

1. Ajusta la variable de colección `baseUrl` (por defecto apunta al servidor publicado).
2. Ejecuta **Registrar usuario** (selecciona una imagen en el campo `foto` si quieres probar la subida) y después **Login**: el token se guarda automáticamente en la variable `token`.
3. Ejecuta el resto de peticiones en orden. **Crear contacto** guarda el `id` en la variable `contactoId` para usarlo en detalle, actualizar y eliminar.
4. Cada petición incluye tests que validan el código HTTP y la estructura de la respuesta (pestaña *Test Results*).
