# Backend PHP - Sistema Educación Cochabamba

## 📋 Resumen de Migración

Este proyecto migra el backend de **Node.js a PHP** para resolver problemas de compatibilidad con el servidor de la empresa.

### ✅ Migración Completada

**Funcionalidades migradas:**

- ✅ Conexión a base de datos MySQL (PDO)
- ✅ Sistema de autenticación JWT
- ✅ CRUD de usuarios
- ✅ CRUD de noticias/contenidos
- ✅ Sistema de uploads (imágenes y PDFs)
- ✅ Middleware de autenticación y autorización
- ✅ Validación de datos
- ✅ Manejo de errores
- ✅ CORS configurado

---

## 🗂️ Estructura del Proyecto

```
backend-php/
├── index.php              # Punto de entrada principal (router)
├── .htaccess              # Configuración Apache
├── .env                   # Variables de entorno
├── src/
│   ├── Database.php       # Conexión PDO a MySQL
│   ├── EnvLoader.php      # Cargador de .env
│   ├── JWT.php            # Manejo de tokens JWT
│   ├── middleware/
│   │   └── AuthMiddleware.php  # Autenticación y autorización
│   ├── models/
│   │   ├── UsuariosModel.php   # Modelo de usuarios
│   │   └── NoticiasModel.php   # Modelo de noticias
│   └── routes/
│       ├── auth.php       # Rutas de autenticación
│       ├── usuarios.php   # Rutas de usuarios
│       ├── noticias.php   # Rutas de noticias
│       └── uploads.php    # Rutas de uploads
└── uploads/
    ├── images/            # Archivos de imagen
    └── pdf/               # Archivos PDF
```

---

## 🚀 Instalación y Configuración

### 1. Requisitos del Servidor

```
- PHP 7.4+ (recomendado 8.0+)
- MySQL 5.7+ / MariaDB 10.2+
- Apache con mod_rewrite habilitado
- Extensiones PHP: PDO, pdo_mysql, json, fileinfo
```

### 2. Configuración Apache

Asegúrate de que el `.htaccess` esté funcionando y mod_rewrite esté habilitado:

```bash
# Habilitar mod_rewrite (Ubuntu/Debian)
sudo a2enmod rewrite
sudo systemctl restart apache2
```

### 3. Configuración de Variables de Entorno

Edita el archivo `.env` con tus datos:

```env
# Base de datos
DB_HOST=localhost
DB_PORT=3306
DB_NAME=ddecocha_educacion_cochabamba
DB_USER=tu_usuario
DB_PASSWORD=tu_password

# JWT
JWT_SECRET=tu_secreto_jwt_super_seguro

# Uploads
UPLOAD_MAX_SIZE=10485760  # 10MB
```

### 4. Permisos de Carpetas

```bash
# Hacer escritura la carpeta uploads
chmod 755 uploads/
chmod 755 uploads/images/
chmod 755 uploads/pdf/

# Solo si es necesario (no recomendado en producción)
chmod 777 uploads/
```

---

## 📡 API Endpoints

### Autenticación

```
POST /api/auth/login      # Iniciar sesión
GET  /api/auth/me         # Info usuario actual
POST /api/auth/logout     # Cerrar sesión
```

### Usuarios

```
GET    /api/usuarios      # Listar usuarios
GET    /api/usuarios/:id  # Obtener usuario
POST   /api/usuarios      # Crear usuario
PUT    /api/usuarios/:id  # Actualizar usuario
DELETE /api/usuarios/:id  # Eliminar usuario
```

### Noticias

```
GET    /api/noticias      # Listar noticias
GET    /api/noticias/:id  # Obtener noticia
POST   /api/noticias      # Crear noticia
PUT    /api/noticias/:id  # Actualizar noticia
DELETE /api/noticias/:id  # Eliminar noticia
```

### Uploads

```
POST /api/upload/image    # Subir imagen
POST /api/upload/pdf      # Subir PDF
```

---

## 🔧 Diferencias con Node.js

| Aspecto           | Node.js                  | PHP                        |
| ----------------- | ------------------------ | -------------------------- |
| **Servidor**      | Express.js + Puerto 3001 | Apache + mod_rewrite       |
| **Base de datos** | mysql2 con pool          | PDO con singleton          |
| **JWT**           | jsonwebtoken library     | Implementación custom      |
| **Uploads**       | Multer middleware        | $\_FILES nativo            |
| **Routing**       | Express router           | Router custom en index.php |
| **Environment**   | dotenv package           | EnvLoader custom           |
| **Password**      | bcryptjs                 | password_hash() nativo     |

---

## 🔄 Migración del Frontend

El frontend ha sido actualizado para usar el nuevo backend PHP:

**Cambios realizados:**

- ✅ `login_usuarios.html`: URL API actualizada
- ✅ `dashboard.html`: URL API actualizada
- ✅ Configuración centralizada en `src/utils/apiConfig.js`

**URLs actualizadas:**

```javascript
// Antes (Node.js)
const API_BASE_URL = 'https://www.ddecochabamba.gob.bo/web_dde/backend/api';

// Ahora (PHP)
const API_BASE_URL = '/web_dde/backend-php';
```

---

## ⚡ Pruebas y Verificación

### 1. Probar Conectividad

```bash
curl http://localhost/web_dde/backend-php/
```

### 2. Probar Login

```bash
curl -X POST http://localhost/web_dde/backend-php/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"password"}'
```

### 3. Probar con Token

```bash
curl -X GET http://localhost/web_dde/backend-php/api/auth/me \
  -H "Authorization: Bearer TU_TOKEN_JWT"
```

---

## 🚨 Solución de Problemas

### Problema: Error 500 - Internal Server Error

**Solución:**

```bash
# Verificar logs de Apache
tail -f /var/log/apache2/error.log

# Verificar permisos
ls -la backend-php/
```

### Problema: No funciona el .htaccess

**Solución:**

```bash
# Verificar mod_rewrite
apache2ctl -M | grep rewrite

# Configurar AllowOverride en Apache
<Directory "/var/www/html">
    AllowOverride All
</Directory>
```

### Problema: Error de conexión a base de datos

**Solución:**

```bash
# Verificar credenciales en .env
# Verificar que MySQL esté corriendo
systemctl status mysql
```

---

## 📈 Ventajas de la Migración a PHP

1. **✅ Compatibilidad**: Funciona en cualquier servidor con Apache/PHP
2. **✅ Simplicidad**: No requiere Node.js ni npm install
3. **✅ Hosting**: Compatible con hosting compartido estándar
4. **✅ Mantenimiento**: Más fácil de mantener para equipos PHP
5. **✅ Recursos**: Menor consumo de memoria que Node.js

---

## 🔄 Rollback a Node.js

Si necesitas volver al backend Node.js temporalmente:

```javascript
// En src/utils/apiConfig.js
const ACTIVE_BACKEND = 'NODE'; // Cambiar de 'PHP' a 'NODE'
```

O actualizar directamente en los HTML:

```javascript
const API_BASE_URL = 'https://www.ddecochabamba.gob.bo/web_dde/backend/api';
```

---

## 📞 Soporte

Para problemas técnicos o consultas sobre la migración, revisar:

1. Logs de Apache: `/var/log/apache2/error.log`
2. Logs de PHP: `/var/log/php_errors.log`
3. Variables de entorno en `.env`
4. Permisos de carpetas y archivos
