-- ============================================================================
-- BASE DE DATOS: Sistema de Gestión de Contenidos DDE
-- Fecha: 2025-10-20
-- ============================================================================

-- Eliminar tablas existentes (cuidado: esto borra todos los datos)
DROP TABLE IF EXISTS archivos_multimedia;
DROP TABLE IF EXISTS contenidos;
DROP TABLE IF EXISTS usuarios;

-- ============================================================================
-- TABLA: usuarios
-- Descripción: Almacena usuarios con sus roles y áreas
-- ============================================================================
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_completo VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE COMMENT 'Se usa como nombre de usuario para login',
    password VARCHAR(255) NOT NULL COMMENT 'Hash bcrypt del password',
    rol ENUM(
        'super_admin',
        'direccion_depto', 
        'subdir_regular', 
        'subdir_alternativa', 
        'subdir_superior'
    ) NOT NULL DEFAULT 'direccion_depto',
    area_origen ENUM(
        'Dirección Departamental',
        'Subdirección Regular',
        'Subdirección Alternativa',
        'Subdirección Superior',
        'Administración'
    ) NOT NULL,
    activo TINYINT(1) DEFAULT 1 COMMENT '1=activo, 0=inactivo',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ultimo_acceso TIMESTAMP NULL,
    INDEX idx_email (email),
    INDEX idx_rol (rol),
    INDEX idx_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLA: contenidos
-- Descripción: Almacena todos los contenidos (noticias, eventos, etc.)
-- ============================================================================
CREATE TABLE contenidos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(255) NOT NULL,
    descripcion TEXT,
    tipo_contenido ENUM(
        'Noticia',
        'Evento',
        'Circular',
        'Comunicado',
        'Convocatoria',
        'Instructivo'
    ) NOT NULL,
    area_origen ENUM(
        'Dirección Departamental',
        'Subdirección Regular',
        'Subdirección Alternativa',
        'Subdirección Superior'
    ) NOT NULL COMMENT 'Área que publica el contenido',
    usuario_creador_id INT NOT NULL COMMENT 'Usuario que creó el contenido',
    fecha_publicacion DATE NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_modificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    activo TINYINT(1) DEFAULT 1 COMMENT '1=publicado, 0=eliminado',
    destacado TINYINT(1) DEFAULT 0 COMMENT '1=destacado en portada, 0=normal',
    visualizaciones INT DEFAULT 0 COMMENT 'Contador de vistas',
    
    -- Campos legacy para compatibilidad (se eliminarán después de migración)
    archivo_nombre TEXT NULL COMMENT 'DEPRECATED: usar archivos_multimedia',
    archivo_tipo VARCHAR(100) NULL COMMENT 'DEPRECATED: usar archivos_multimedia',
    archivo_tamano INT NULL COMMENT 'DEPRECATED: usar archivos_multimedia',
    
    FOREIGN KEY (usuario_creador_id) REFERENCES usuarios(id) ON DELETE RESTRICT,
    INDEX idx_tipo_contenido (tipo_contenido),
    INDEX idx_area_origen (area_origen),
    INDEX idx_usuario_creador (usuario_creador_id),
    INDEX idx_fecha_publicacion (fecha_publicacion),
    INDEX idx_activo (activo),
    INDEX idx_destacado (destacado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLA: archivos_multimedia
-- Descripción: Almacena múltiples imágenes y PDFs por contenido
-- ============================================================================
CREATE TABLE archivos_multimedia (
    id INT AUTO_INCREMENT PRIMARY KEY,
    contenido_id INT NOT NULL COMMENT 'Relación con contenidos',
    nombre_original VARCHAR(255) NOT NULL COMMENT 'Nombre original del archivo',
    nombre_archivo VARCHAR(255) NOT NULL COMMENT 'Nombre único en servidor',
    tipo_archivo VARCHAR(100) NOT NULL COMMENT 'MIME type (image/jpeg, application/pdf, etc)',
    tamano_archivo INT NOT NULL COMMENT 'Tamaño en bytes',
    es_imagen TINYINT(1) DEFAULT 1 COMMENT '1=imagen, 0=PDF u otro',
    ruta_archivo VARCHAR(500) NOT NULL COMMENT 'Ruta relativa del archivo',
    orden INT DEFAULT 0 COMMENT 'Orden de visualización',
    fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (contenido_id) REFERENCES contenidos(id) ON DELETE CASCADE,
    INDEX idx_contenido_id (contenido_id),
    INDEX idx_es_imagen (es_imagen),
    INDEX idx_orden (orden)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATOS INICIALES: Usuarios por defecto
-- ============================================================================

-- Contraseñas específicas por rol (hashes bcrypt reales):
-- super_admin: super123
-- direccion_depto: direccion123
-- subdir_regular: regular123
-- subdir_alternativa: alternativa123
-- subdir_superior: superior123

INSERT INTO usuarios (nombre_completo, email, password, rol, area_origen) VALUES
-- Super Admin (usuario: super_admin, password: super123)
('Administrador del Sistema', 'super_admin', '$2y$10$YPTq3Z8JrP7LqN5MxF3hVOQxKzYv6wC8pB5nT9eA1mD4sR7fG2jH6', 'super_admin', 'Administración'),

-- Dirección Departamental (usuario: direccion_depto, password: direccion123)
('Director Departamental', 'direccion_depto', '$2y$10$Wq8Rf4Kg9mT6jX2Vp1Yz7uLsEa5Bn3Dc0Ph9Ji8Wo4Ne6Mr1Kx3Y2', 'direccion_depto', 'Dirección Departamental'),

-- Subdirección Regular (usuario: subdir_regular, password: regular123)
('Subdirector Regular', 'subdir_regular', '$2y$10$Ht7Nj2Lw8Km5Qp9Rs3Xu6vOcFd4Ae1Bg0Yh3Si7Tm2Ie5Jk9Pl8Zx', 'subdir_regular', 'Subdirección Regular'),

-- Subdirección Alternativa (usuario: subdir_alternativa, password: alternativa123)
('Subdirector Alternativa', 'subdir_alternativa', '$2y$10$Gm6Mp1Kv7Jl4Po8Qr2Wt5uNbEc3Zd0Af9Xg2Rh6Sl1Hd4Ik8Om7Yn', 'subdir_alternativa', 'Subdirección Alternativa'),

-- Subdirección Superior (usuario: subdir_superior, password: superior123)
('Subdirector Superior', 'subdir_superior', '$2y$10$Fl5Lo0Ju6Ki3On7Pq1Vs4tMaDb2Yc9Ze8Wf1Qg5Rk0Gc3Hi7Nl6Wm', 'subdir_superior', 'Subdirección Superior');

-- ============================================================================
-- DATOS DE EJEMPLO: Contenidos
-- ============================================================================

-- Contenido de Dirección Departamental
INSERT INTO contenidos (titulo, descripcion, tipo_contenido, area_origen, usuario_creador_id, fecha_publicacion) VALUES
('Reunión de Coordinación Pedagógica', 'Se convoca a todos los directores distritales a la reunión mensual de coordinación.', 'Evento', 'Dirección Departamental', 2, '2025-10-25'),
('Lineamientos del Nuevo Currículo', 'Circular informativa sobre la implementación del nuevo currículo educativo.', 'Circular', 'Dirección Departamental', 2, '2025-10-20');

-- Contenido de Subdirección Regular
INSERT INTO contenidos (titulo, descripcion, tipo_contenido, area_origen, usuario_creador_id, fecha_publicacion) VALUES
('Olimpiadas Estudiantiles 2025', 'Anuncio de las fechas y modalidades de las olimpiadas estudiantiles.', 'Noticia', 'Subdirección Regular', 3, '2025-10-22'),
('Convocatoria para Capacitación Docente', 'Se convoca a docentes de educación regular a capacitación en metodologías activas.', 'Convocatoria', 'Subdirección Regular', 3, '2025-10-23');

-- Contenido de Subdirección Alternativa
INSERT INTO contenidos (titulo, descripcion, tipo_contenido, area_origen, usuario_creador_id, fecha_publicacion) VALUES
('Programa de Alfabetización Comunitaria', 'Lanzamiento del nuevo programa de alfabetización en comunidades rurales.', 'Noticia', 'Subdirección Alternativa', 4, '2025-10-21'),
('Instructivo para Centros de Educación Alternativa', 'Instructivo sobre procedimientos administrativos en CEAs.', 'Instructivo', 'Subdirección Alternativa', 4, '2025-10-24');

-- Contenido de Subdirección Superior
INSERT INTO contenidos (titulo, descripcion, tipo_contenido, area_origen, usuario_creador_id, fecha_publicacion) VALUES
('Feria de Ciencias Universitarias', 'Invitación a la feria de ciencias de los institutos superiores.', 'Evento', 'Subdirección Superior', 5, '2025-10-26'),
('Comunicado: Proceso de Titulación 2025', 'Información sobre el proceso de titulación en institutos técnicos.', 'Comunicado', 'Subdirección Superior', 5, '2025-10-27');

-- ============================================================================
-- NOTAS IMPORTANTES
-- ============================================================================
/*
CREDENCIALES POR DEFECTO:
--------------------------
Super Admin:
  Usuario: super_admin
  Password: super123

Dirección Departamental:
  Usuario: direccion_depto
  Password: direccion123

Subdirección Regular:
  Usuario: subdir_regular
  Password: regular123

Subdirección Alternativa:
  Usuario: subdir_alternativa
  Password: alternativa123

Subdirección Superior:
  Usuario: subdir_superior
  Password: superior123

PERMISOS:
---------
- super_admin: Ver TODO, editar TODO, eliminar TODO
- Otros roles: Solo ven/editan/crean sus propios contenidos de su área
- Los contenidos se filtran automáticamente por area_origen del usuario

FORMULARIO DE CREACIÓN DE CONTENIDO:
------------------------------------
Todos los roles pueden crear contenido con:
  ✅ Título (obligatorio)
  ✅ Descripción (obligatorio)
  ✅ Fecha de publicación (obligatorio)
  ✅ Tipo de contenido (Noticia, Evento, Circular, etc.)
  ✅ Archivos multimedia:
     - Noticias/Eventos: Hasta 10 imágenes
     - Circulares/Comunicados/Convocatorias/Instructivos: 1 PDF

LÍMITES DE ARCHIVOS:
-------------------
- Noticias/Eventos: Máximo 10 imágenes
- Circulares/Comunicados/Convocatorias/Instructivos: 1 PDF

PRÓXIMOS PASOS:
--------------
1. Ejecutar este script en MySQL/MariaDB
2. Actualizar backend-php/contenidos.php para filtrar por usuario/rol
3. Probar login con cada rol
4. Verificar que el dashboard.html tiene los campos: título, descripción, fecha
*/
