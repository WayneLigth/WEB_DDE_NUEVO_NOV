# 🔧 CONFIGURACIÓN FINAL - EDUCACIÓN COCHABAMBA

## ✅ **MIGRACIÓN COMPLETADA:**

- ✅ Backend migrado de Node.js a PHP
- ✅ Directorios `uploads/pdf` y `uploads/images` creados
- ✅ Frontend actualizado para usar PHP backend
- ✅ Configuración optimizada para servidor estándar 

## 🚀 **CONFIGURACIÓN DEL SERVIDOR (PASO A PASO)lol**

### 1. **REQUISITOS DEL SERVIDOR**

```
- PHP 7.4+ con extensiones: PDO, pdo_mysql, json, fileinfo
- MySQL 5.7+ / MariaDB 10.2+
- Apache con mod_rewrite habilitado
- Espacio en disco: 500MB mínimo
```

### 2. **CONFIGURACIÓN APACHE**

```
1. Habilitar mod_rewrite:
   sudo a2enmod rewrite

2. Configurar AllowOverride:
   <Directory "/var/www/html">
       AllowOverride All
   </Directory>

3. Reiniciar Apache:
   sudo systemctl restart apache2
```

### 3. **CONFIGURACIÓN MYSQL**

```sql
1. Crear base de datos: ddecocha_educacion_cochabamba
2. Crear usuario: ddecocha
3. Asignar permisos completos a la base de datos
4. Cotejamiento: utf8mb4_general_ci
```

### 4. **IMPORTAR ESQUEMA Y DATOS**

#### **Paso 4.1: Importar Estructura**

```
1. Seleccionar base de datos "educacion_cochabamba"
2. Ir a pestaña "Importar"
3. Seleccionar archivo: mysql_schema.sql
4. Clic en "Continuar"
```

#### **Paso 4.2: Importar Datos**

```
1. Ir nuevamente a "Importar"
2. Seleccionar archivo: mysql_data.sql
3. Clic en "Continuar"
```

### 5. **VERIFICAR IMPORTACIÓN**

```sql
-- Ejecutar en phpMyAdmin > SQL para verificar:

-- Ver usuarios creados
SELECT usuario, rol, nombre_completo FROM usuarios;

-- Ver contenidos
SELECT titulo, tipo_contenido, area_origen FROM contenidos;

-- Contar registros
SELECT
    (SELECT COUNT(*) FROM usuarios) as usuarios,
    (SELECT COUNT(*) FROM contenidos) as contenidos;
```

### 4. **CONFIGURAR BACKEND PHP**

```bash
1. Editar archivo: backend-php/.env
2. Configurar credenciales de base de datos:
   DB_HOST=localhost
   DB_USER=root
   DB_PASSWORD=(vacío para XAMPP)
   DB_NAME=ddecocha_educacion_cochabamba

3. Verificar permisos de uploads:
   chmod 755 backend-php/uploads/
```

### 5. **IMPORTAR ESTRUCTURA DE BASE DE DATOS**

```sql
-- En phpMyAdmin, importar archivos SQL del proyecto original
-- O usar los scripts de migración en: backend/database/migrations/
```

### 6. **PROBAR LA APLICACIÓN**

#### **Probar Backend PHP:**

```
URL: http://localhost/web_dde/backend-php/
Esperado: {"success": true, "message": "API Backend Educación Cochabamba - PHP"}
```

#### **Probar Frontend:**

```
URL: http://localhost/web_dde/index.html
Esperado: Página principal carga correctamente
```

#### **Probar Sistema de Login:**

```
URL: http://localhost/web_dde/login_usuarios.html
Usuario: super_admin
Contraseña: super123
Esperado: Redirección al dashboard
```

### 7. **SOLUCIÓN DE PROBLEMAS**

#### **🔴 Error: "No se puede conectar a MySQL"**

```
Solución:
1. Verificar que MySQL esté "Running" en XAMPP
2. Verificar puerto 3306 no esté ocupado
3. Reiniciar MySQL en XAMPP
4. Verificar credenciales en .env
```

#### **🔴 Error: "mod_rewrite no habilitado"**

```
Solución XAMPP:
1. Abrir: xampp/apache/conf/httpd.conf
2. Descomentar: LoadModule rewrite_module modules/mod_rewrite.so
3. Reiniciar Apache
```

#### **🔴 Error: "Acceso denegado uploads"**

```
Solución:
1. chmod 755 backend-php/uploads/
2. chmod 755 backend-php/uploads/images/
3. chmod 755 backend-php/uploads/pdf/
```

### 8. **COMANDOS DE VERIFICACIÓN**

#### **Verificar PHP:**

```bash
php -v
php -m | grep pdo
```

#### **Verificar base de datos:**

```sql
-- En phpMyAdmin > SQL
SHOW DATABASES;
USE ddecocha_educacion_cochabamba;
SHOW TABLES;
```

### 9. **ESTRUCTURA FINAL (SIN NODE.JS)**

```
📁 web_dde/
├── 📄 index.html           (✅ Página principal)
├── 📄 login_usuarios.html  (✅ Sistema de login)
├── 📄 dashboard.html       (✅ Panel administrativo)
├── � backend-php/         (✅ Backend PHP completo)
│   ├── 📄 index.php       (✅ API Router)
│   ├── 📄 .htaccess       (✅ Configuración Apache)
│   ├── � .env            (✅ Variables de entorno)
│   └── 📁 uploads/        (✅ Archivos subidos)
├── 📁 src/                 (✅ Frontend assets)
└── � config/             (✅ Configuraciones)
```

---

## 🎯 **PASOS FINALES**

Con el backend migrado a PHP, ya no necesitas:

- ❌ Node.js
- ❌ npm install
- ❌ package.json
- ❌ Servidor separado en puerto 3001

Solo necesitas:

- ✅ Apache + PHP + MySQL
- ✅ Configurar .env
- ✅ Acceder vía http://localhost/web_dde/

**¡La migración está completa y el proyecto es mucho más simple de desplegar!**
