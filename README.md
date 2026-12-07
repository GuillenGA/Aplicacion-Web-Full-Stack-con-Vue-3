# Agenda de Contactos Full Stack (Vue 3 + PHP + MySQL)

Aplicación web Full Stack desacoplada desarrollada como Proyecto Final de **Programación Web**, cumpliendo estrictamente el contrato de interoperabilidad entre equipos.

- **Front-End (`/frontend`)**: Vue 3 (`<script setup>` / Composition API), Vue Router, Pinia, Vite.
- **Back-End (`/backend`)**: API REST en PHP 7.4+/8+ nativo con PDO (sentencias preparadas) y MySQL/MariaDB.
- **Autenticación**: Token propietario (`Bearer Token`) generado con `bin2hex(random_bytes(32))` y validado con fecha de expiración en base de datos.

---

## Integrantes del Equipo

| Integrante | Usuario de GitHub | Rol / Responsabilidad |
| :--- | :--- | :--- |
| Gabriel Alejandro Cruz Guillén | `@GuillenGA` | Arquitectura Full Stack, Base de Datos, API REST y Despliegue |
| Sebastian Ali Fernandez Culebro | `@zombei122S` | Front-End (Vue 3, Vistas, Diseño y Mejoras UI/UX) |
| Ricardo Francisco Pinto Velasco | `@RicardoPVX` | Back-End (PHP, Seguridad, Documentación y Pruebas API) |

---

## Enlaces Públicos de Entrega

- **Repositorio Monorepo:** `https://github.com/GuillenGA/Aplicacion-Web-Full-Stack-con-Vue-3`
- **Front-End (GitHub Pages):** `https://guillenga.github.io/Aplicacion-Web-Full-Stack-con-Vue-3/`
- **Back-End (API pública):** `https://agenda-gabriel.alwaysdata.net/api`

---

## Arquitectura del Monorepo

```text
/
├── frontend/
│   ├── public/
│   │   └── config.json            # URL dinámica del API (sin recompilar)
│   ├── src/
│   │   ├── assets/main.css
│   │   ├── components/            # AppNavbar, ConfirmModal, ToastContainer, UserAvatar
│   │   ├── config/api.js          # Lectura dinámica de ./config.json
│   │   ├── router/index.js        # Vue Router con Hash History y guards de sesión
│   │   ├── services/              # http.js, authService.js, contactsService.js
│   │   ├── stores/                # Pinia: auth.js, contacts.js, toast.js
│   │   ├── utils/validators.js    # Validaciones de campos e imágenes
│   │   └── views/                 # Login, Registro, Listado, Detalle, Crear/Editar, Perfil
│   └── vite.config.js             # base: './' para GitHub Pages
├── backend/
│   ├── README.md                  # Documentación detallada de la API REST
│   ├── database.sql               # Script SQL de tablas usuarios y contactos
│   ├── tests/
│   │   ├── api_test.php           # Pruebas automatizadas de la API (PHP CLI)
│   │   └── Agenda_Contactos.postman_collection.json
│   └── api/
│       ├── .htaccess              # Preserva Authorization header en Apache
│       ├── auth/
│       │   ├── login.php
│       │   ├── registrar.php
│       │   ├── perfil.php
│       │   ├── editar.php
│       │   └── logout.php
│       ├── contactos/
│       │   ├── listar.php
│       │   ├── detalle.php
│       │   ├── crear.php
│       │   ├── actualizar.php
│       │   └── eliminar.php
│       ├── config/
│       │   ├── .htaccess          # Bloquea el acceso HTTP directo a la configuración
│       │   ├── cors.php
│       │   ├── database.php
│       │   ├── auth.php
│       │   └── helpers.php
│       └── uploads/
│           ├── .htaccess          # Impide ejecutar scripts dentro de uploads/
│           ├── usuarios/
│           └── contactos/
└── README.md
```

---

## Configuración y Despliegue

### 1. Base de Datos MySQL / MariaDB

Importa el archivo `backend/database.sql` en tu servidor MySQL (phpMyAdmin, AlwaysData, Railway o VPS). Esto crea las tablas `usuarios` y `contactos` con su llave foránea `usuario_id`.

### 2. Back-End en Hosting PHP / VPS (ej. AlwaysData)

1. Sube el contenido de `backend/api/` a la carpeta pública del servidor (por ejemplo `www/api/`).
2. Asegúrate de que las carpetas `api/uploads/usuarios/` y `api/uploads/contactos/` tengan permisos de escritura (`755` o `775`).
3. Configura las credenciales de base de datos mediante variables de entorno en el hosting (o edita los valores por defecto en `backend/api/config/database.php`):
   - `DB_HOST`
   - `DB_PORT`
   - `DB_NAME`
   - `DB_USER`
   - `DB_PASS`
   - *(Opcional)* `API_BASE_URL` (si no se define, se detecta automáticamente desde el host y HTTPS).

### 3. Front-End en Desarrollo Local

```bash
cd frontend
npm install
npm run dev
```

Edita `frontend/public/config.json` para apuntar a tu API (local o en producción):

```json
{
    "API_URL": "https://api-equipo1.alwaysdata.net/api"
}
```

### 4. Publicación en GitHub Pages

1. Actualiza `frontend/public/config.json` con la URL pública de tu Back-End y compila con `npm run build` dentro de `/frontend`.
2. Publica el contenido de `frontend/dist` en la rama `gh-pages` (en GitHub **Settings → Pages → Source: Deploy from a branch → `gh-pages` / `(root)`**).
3. **Prueba de interoperabilidad:** El archivo `config.json` queda publicado directamente en la raíz de la rama `gh-pages` junto a `index.html` y se consulta dinámicamente con `fetch('./config.json', { cache: 'no-store' })`. Durante la evaluación basta editar `config.json` en `gh-pages` sin recompilar ni modificar código fuente.

---

## Endpoints de la API REST

> La documentación completa (campos, reglas de validación, ejemplos `curl`, respuestas y códigos de error) está en [`backend/README.md`](backend/README.md).

| Método | Endpoint | Formato | Descripción |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/auth/login.php` | `application/json` | Inicia sesión y genera token con expiración (24 h) |
| `POST` | `/api/auth/registrar.php` | `multipart/form-data` | Registra usuario con contraseña hasheada y foto opcional |
| `GET` | `/api/auth/perfil.php` | `Bearer Token` | Devuelve el perfil del usuario autenticado |
| `POST` | `/api/auth/editar.php` | `multipart/form-data` | Actualiza nombre de usuario, contraseña opcional y foto opcional |
| `POST` | `/api/auth/logout.php` | `application/json` + Token | Invalida el token en base de datos |
| `GET` | `/api/contactos/listar.php` | `Bearer Token` | Lista únicamente los contactos del usuario autenticado |
| `GET` | `/api/contactos/detalle.php?id=1` | Query + Token | Obtiene un contacto específico del usuario |
| `POST` | `/api/contactos/crear.php` | `multipart/form-data` | Crea contacto (`nombre`, `telefono`, `foto` obligatorios) |
| `POST` | `/api/contactos/actualizar.php` | `multipart/form-data` | Actualiza contacto (`foto` opcional; conserva la anterior) |
| `POST` | `/api/contactos/eliminar.php` | `application/json` + Token | Elimina contacto del usuario y su imagen asociada |

---

## Pruebas de la API

- **Automatizadas:** `php backend/tests/api_test.php <URL_BASE_API>` ejecuta 49 pruebas del flujo completo (registro, login, perfil, CRUD de contactos, validaciones, aislamiento entre usuarios, seguridad y logout).

```bash
php backend/tests/api_test.php https://agenda-gabriel.alwaysdata.net/api
```

- **Manuales:** importa `backend/tests/Agenda_Contactos.postman_collection.json` en Postman; el token y el id del contacto se guardan automáticamente en variables de la colección.

---

## Mapa de Referencia para el Reporte de 15 Evidencias (PDF)

1. **Arquitectura y colaboración:** Raíz del repositorio (`/frontend`, `/backend`) + pestaña *Insights → Contributors* y *Commits* en GitHub.
2. **Conexión BD y CORS:** `backend/api/config/database.php` y `backend/api/config/cors.php`.
3. **Sentencias preparadas:** `prepare()` y `execute()` en cualquier endpoint (ej. `backend/api/contactos/crear.php`).
4. **Registro de usuario:** `frontend/src/views/RegisterView.vue` + `backend/api/auth/registrar.php` (`password_hash`).
5. **Login y token:** `backend/api/auth/login.php` + `frontend/src/stores/auth.js` + `frontend/src/services/http.js`.
6. **Listado de contactos:** `backend/api/contactos/listar.php` (`WHERE usuario_id = :usuario_id`) + `frontend/src/views/ContactsListView.vue`.
7. **Detalle y creación:** `backend/api/contactos/crear.php`, `detalle.php` + `ContactFormView.vue` y `ContactDetailView.vue`.
8. **Actualización:** `backend/api/contactos/actualizar.php` + `frontend/src/views/ContactFormView.vue`.
9. **Eliminación:** `frontend/src/components/ConfirmModal.vue` + `backend/api/contactos/eliminar.php`.
10. **Subida de imagen de usuario:** `backend/api/config/helpers.php` (`guardarImagenSubida(..., 'usuarios')`) + `ProfileView.vue` / `RegisterView.vue`.
11. **Subida de imagen de contacto:** `backend/api/contactos/crear.php` / `actualizar.php` + `ContactFormView.vue`.
12. **Validaciones:** `frontend/src/utils/validators.js` + validaciones en endpoints PHP.
13. **Sanitización y seguridad:** `sanitizarTexto()` (`htmlspecialchars`) en `helpers.php`, bloques `try/catch (PDOException)` sin exponer errores SQL, cabeceras de seguridad en `cors.php` y reglas `.htaccess` en `config/` y `uploads/`.
14. **Protección de rutas y aislamiento:** `backend/api/config/auth.php`, consultas `WHERE id = :id AND usuario_id = :usuario_id` y guards en `frontend/src/router/index.js`.
15. **Publicación real:** Captura de la app en GitHub Pages con DevTools (Network) mostrando las peticiones hacia la URL pública del Back-End.
