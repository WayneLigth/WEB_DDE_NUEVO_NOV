<?php
/**
 * Script para crear la base de datos y usuarios de prueba
 */

require_once __DIR__ . '/src/EnvLoader.php';

try {
    EnvLoader::load(__DIR__ . '/.env');
    
    echo "=== CREANDO BASE DE DATOS LOCAL ===\n\n";
    
    // Conectar sin especificar base de datos
    $dsn = "mysql:host=" . $_ENV['DB_HOST'] . ";port=" . $_ENV['DB_PORT'] . ";charset=utf8mb4";
    $pdo = new PDO($dsn, $_ENV['DB_USER'], $_ENV['DB_PASSWORD']);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✅ Conectado a MySQL\n";
    
    // Crear base de datos
    $dbName = $_ENV['DB_NAME'];
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
    echo "✅ Base de datos '{$dbName}' creada\n";
    
    // Seleccionar base de datos
    $pdo->exec("USE `{$dbName}`");
    
    // Crear tabla usuarios
    $sqlUsuarios = "
    CREATE TABLE IF NOT EXISTS usuarios (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) UNIQUE NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        email VARCHAR(150) UNIQUE NOT NULL,
        nombre_completo VARCHAR(200) NOT NULL,
        role ENUM('super_admin', 'direccion_departamental', 'subdireccion_regular', 'subdireccion_alternativa', 'subdireccion_superior') NOT NULL,
        area_responsabilidad VARCHAR(100) NULL,
        descripcion_area TEXT NULL,
        activo BOOLEAN DEFAULT TRUE,
        ultimo_acceso DATETIME NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";
    $pdo->exec($sqlUsuarios);
    echo "✅ Tabla 'usuarios' creada\n";
    
    // Crear tabla noticias/contenidos
    $sqlNoticias = "
    CREATE TABLE IF NOT EXISTS noticias (
        id VARCHAR(36) PRIMARY KEY,
        titulo VARCHAR(255) NOT NULL,
        slug VARCHAR(255) UNIQUE NOT NULL,
        resumen TEXT NULL,
        contenido LONGTEXT NOT NULL,
        categoria_id INT NULL,
        autor_id INT NOT NULL,
        imagen_principal VARCHAR(255) NULL,
        estado ENUM('borrador', 'publicado', 'archivado') DEFAULT 'borrador',
        destacado BOOLEAN DEFAULT FALSE,
        fecha_evento DATETIME NULL,
        ubicacion VARCHAR(200) NULL,
        tags JSON NULL,
        fecha_publicacion DATETIME NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (autor_id) REFERENCES usuarios(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";
    $pdo->exec($sqlNoticias);
    echo "✅ Tabla 'noticias' creada\n";
    
    // Insertar usuarios de prueba
    $usuarios = [
        [
            'username' => 'super_admin',
            'password' => 'admin123',
            'email' => 'admin@ddecochabamba.gob.bo',
            'nombre_completo' => 'Administrador del Sistema',
            'role' => 'super_admin'
        ],
        [
            'username' => 'direccion',
            'password' => 'direccion123',
            'email' => 'direccion@ddecochabamba.gob.bo',
            'nombre_completo' => 'Director Departamental',
            'role' => 'direccion_departamental'
        ],
        [
            'username' => 'regular',
            'password' => 'regular123',
            'email' => 'regular@ddecochabamba.gob.bo',
            'nombre_completo' => 'Subdirector Educación Regular',
            'role' => 'subdireccion_regular'
        ]
    ];
    
    $insertUser = $pdo->prepare("
        INSERT IGNORE INTO usuarios (username, password_hash, email, nombre_completo, role, area_responsabilidad, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    
    foreach ($usuarios as $user) {
        $passwordHash = password_hash($user['password'], PASSWORD_DEFAULT);
        $insertUser->execute([
            $user['username'],
            $passwordHash,
            $user['email'],
            $user['nombre_completo'],
            $user['role'],
            ucfirst(str_replace('_', ' ', $user['role']))
        ]);
        echo "✅ Usuario '{$user['username']}' creado (password: {$user['password']})\n";
    }
    
    echo "\n🎉 ¡BASE DE DATOS CONFIGURADA!\n";
    echo "🔑 Credenciales de prueba:\n";
    echo "   - super_admin / admin123\n";
    echo "   - direccion / direccion123\n";
    echo "   - regular / regular123\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>