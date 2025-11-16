<?php
// Cargar configuración
if (file_exists('.env')) {
    $lines = file('.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            list($key, $value) = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
        }
    }
}

try {
    $host = $_ENV['DB_HOST'] ?? 'localhost';
    $dbname = $_ENV['DB_NAME'] ?? 'ddecocha_educacion_cochabamba';
    $username = $_ENV['DB_USER'] ?? 'ddecocha';
    $password = $_ENV['DB_PASSWORD'] ?? '';
    
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h1>👥 Usuarios en la base de datos del DDE</h1>";
    
    // Ver todos los usuarios
    $stmt = $pdo->query("SELECT id, usuario, password_hash, rol, nombre_completo, activo FROM usuarios");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; margin: 20px 0;'>";
    echo "<tr style='background: #f0f0f0;'>";
    echo "<th style='padding: 8px;'>ID</th>";
    echo "<th style='padding: 8px;'>Usuario</th>";
    echo "<th style='padding: 8px;'>Rol</th>";
    echo "<th style='padding: 8px;'>Nombre Completo</th>";
    echo "<th style='padding: 8px;'>Activo</th>";
    echo "<th style='padding: 8px;'>Hash Password</th>";
    echo "</tr>";
    
    foreach ($users as $user) {
        $activo = $user['activo'] ? '✅ Sí' : '❌ No';
        $hash_short = substr($user['password_hash'], 0, 20) . '...';
        
        echo "<tr>";
        echo "<td style='padding: 8px;'>" . $user['id'] . "</td>";
        echo "<td style='padding: 8px; font-weight: bold;'>" . $user['usuario'] . "</td>";
        echo "<td style='padding: 8px;'>" . $user['rol'] . "</td>";
        echo "<td style='padding: 8px;'>" . $user['nombre_completo'] . "</td>";
        echo "<td style='padding: 8px;'>" . $activo . "</td>";
        echo "<td style='padding: 8px; font-family: monospace; font-size: 11px;'>" . $hash_short . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h2>🔐 Notas importantes:</h2>";
    echo "<ul>";
    echo "<li>Los usuarios mostrados arriba son los que están en la base de datos real del DDE</li>";
    echo "<li>Las contraseñas están hasheadas con bcrypt</li>";
    echo "<li>Solo los usuarios con 'Activo = ✅' pueden hacer login</li>";
    echo "<li>Necesitarás las contraseñas originales para hacer login</li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>