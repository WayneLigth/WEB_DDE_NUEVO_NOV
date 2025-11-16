<?php
/**
 * Script para crear una base de datos SQLite temporal para pruebas
 */

echo "=== CREANDO BASE DE DATOS SQLITE TEMPORAL ===\n\n";

try {
    // Crear base de datos SQLite
    $pdo = new PDO('sqlite:temp_database.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✅ Base de datos SQLite creada: temp_database.db\n\n";
    
    // Crear tabla usuarios
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS usuarios (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username VARCHAR(50) UNIQUE NOT NULL,
            email VARCHAR(100),
            password_hash VARCHAR(255) NOT NULL,
            role VARCHAR(50) NOT NULL DEFAULT 'direccion_departamental',
            nombre VARCHAR(100),
            apellido VARCHAR(100),
            area_responsabilidad VARCHAR(100),
            activo TINYINT(1) DEFAULT 1,
            fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
            ultimo_acceso DATETIME
        )
    ");
    
    echo "✅ Tabla usuarios creada\n";
    
    // Crear tabla contenidos
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS contenidos (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            titulo VARCHAR(255) NOT NULL,
            descripcion TEXT,
            tipo_contenido VARCHAR(50) NOT NULL DEFAULT 'circulares',
            area_origen VARCHAR(100) NOT NULL,
            usuario_creador_id INTEGER NOT NULL,
            fecha_publicacion DATE NOT NULL,
            fecha_modificacion DATETIME DEFAULT CURRENT_TIMESTAMP,
            activo TINYINT(1) DEFAULT 1,
            destacado TINYINT(1) DEFAULT 0,
            visualizaciones INTEGER DEFAULT 0,
            archivo_adjunto VARCHAR(255),
            FOREIGN KEY (usuario_creador_id) REFERENCES usuarios(id)
        )
    ");
    
    echo "✅ Tabla contenidos creada\n\n";
    
    // Insertar usuarios de prueba
    $usuarios = [
        ['super_admin', 'admin@dde.gob.bo', password_hash('admin123', PASSWORD_DEFAULT), 'super_admin', 'Super', 'Administrador', 'Administración General'],
        ['direccion_depto', 'direccion@dde.gob.bo', password_hash('direccion123', PASSWORD_DEFAULT), 'direccion_depto', 'Director', 'Departamental', 'Dirección Departamental'],
        ['sub_regular', 'regular@dde.gob.bo', password_hash('regular123', PASSWORD_DEFAULT), 'subdireccion_regular', 'Subdirector', 'Regular', 'Subdirección Regular'],
        ['sub_alternativa', 'alternativa@dde.gob.bo', password_hash('alternativa123', PASSWORD_DEFAULT), 'subdireccion_alternativa', 'Subdirector', 'Alternativa', 'Subdirección Alternativa'],
        ['sub_superior', 'superior@dde.gob.bo', password_hash('superior123', PASSWORD_DEFAULT), 'subdireccion_superior', 'Subdirector', 'Superior', 'Subdirección Superior']
    ];
    
    $stmt = $pdo->prepare("INSERT INTO usuarios (username, email, password_hash, role, nombre, apellido, area_responsabilidad) VALUES (?, ?, ?, ?, ?, ?, ?)");
    
    foreach ($usuarios as $usuario) {
        $stmt->execute($usuario);
        echo "👤 Usuario creado: {$usuario[0]} (role: {$usuario[3]})\n";
    }
    
    echo "\n";
    
    // Insertar contenidos de prueba
    $contenidos = [
        ['Circular 001/2025 - Inicio de Año Escolar', 'Disposiciones para el inicio del año escolar 2025 en todas las unidades educativas del departamento.', 'circulares', 'direccion_depto', 2],
        ['Comunicado - Reunión Directores', 'Convocatoria a reunión extraordinaria de directores de unidades educativas.', 'comunicados', 'direccion_depto', 2],
        ['Instructivo - Evaluaciones Trimestre I', 'Lineamientos para la aplicación de evaluaciones del primer trimestre.', 'instructivos', 'subdireccion_regular', 3],
        ['Convocatoria - Capacitación Docente', 'Convocatoria a capacitación en nuevas metodologías educativas.', 'convocatorias', 'subdireccion_alternativa', 4],
        ['Noticia - Inauguración Laboratorio', 'Se inaugura nuevo laboratorio de ciencias en la Unidad Educativa Central.', 'noticias', 'direccion_depto', 2],
        ['Evento - Feria Científica Departamental', 'Organización de la Feria Científica Departamental 2025.', 'eventos', 'subdireccion_superior', 5]
    ];
    
    $stmt = $pdo->prepare("INSERT INTO contenidos (titulo, descripcion, tipo_contenido, area_origen, usuario_creador_id, fecha_publicacion) VALUES (?, ?, ?, ?, ?, date('now'))");
    
    foreach ($contenidos as $contenido) {
        $stmt->execute($contenido);
        echo "📄 Contenido creado: {$contenido[0]} (tipo: {$contenido[2]}, área: {$contenido[3]})\n";
    }
    
    echo "\n=== BASE DE DATOS TEMPORAL LISTA ===\n";
    echo "🔧 Para usar esta base temporal, actualiza el .env con:\n";
    echo "DB_TYPE=sqlite\n";
    echo "DB_PATH=temp_database.db\n\n";
    
    // Mostrar estadísticas
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM usuarios");
    $total_usuarios = $stmt->fetch()['total'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM contenidos");
    $total_contenidos = $stmt->fetch()['total'];
    
    echo "📊 ESTADÍSTICAS:\n";
    echo "   Usuarios: {$total_usuarios}\n";
    echo "   Contenidos: {$total_contenidos}\n";
    
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
}
?>