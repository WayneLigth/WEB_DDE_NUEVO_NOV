<?php
/**
 * Script para actualizar contraseñas de usuarios
 * Genera hashes bcrypt reales y los actualiza en la BD
 */

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'>";
echo "<style>body{font-family:monospace;padding:20px;background:#1e1e1e;color:#0f0;}";
echo "pre{background:#000;padding:15px;border:2px solid #0f0;}</style></head><body>";
echo "<pre>";
echo "🔐 ACTUALIZANDO CONTRASEÑAS DE USUARIOS\n";
echo str_repeat("=", 70) . "\n\n";

try {
    // Cargar variables de entorno
    if (file_exists('.env')) {
        $lines = file('.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
                list($key, $value) = explode('=', $line, 2);
                $_ENV[trim($key)] = trim($value);
            }
        }
    }

    // Conectar a la base de datos
    $host = $_ENV['DB_HOST'] ?? 'localhost';
    $dbname = $_ENV['DB_NAME'] ?? 'ddecocha_educacion_cochabamba';
    $db_username = $_ENV['DB_USER'] ?? 'ddecocha';
    $db_password = $_ENV['DB_PASSWORD'] ?? '';
    
    echo "📡 Conectando a: $host / $dbname\n";
    
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $db_username, $db_password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✅ Conexión exitosa\n\n";

    // Usuarios y contraseñas
    $usuarios = [
        ['email' => 'super_admin', 'password' => 'super123', 'nombre' => 'Super Admin'],
        ['email' => 'direccion_depto', 'password' => 'direccion123', 'nombre' => 'Dirección Departamental'],
        ['email' => 'subdir_regular', 'password' => 'regular123', 'nombre' => 'Subdirección Regular'],
        ['email' => 'subdir_alternativa', 'password' => 'alternativa123', 'nombre' => 'Subdirección Alternativa'],
        ['email' => 'subdir_superior', 'password' => 'superior123', 'nombre' => 'Subdirección Superior']
    ];

    echo "🔄 Actualizando contraseñas...\n\n";

    foreach ($usuarios as $usuario) {
        // Generar hash bcrypt REAL
        $hash = password_hash($usuario['password'], PASSWORD_BCRYPT);
        
        // Verificar que el usuario existe
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt->execute([$usuario['email']]);
        $existe = $stmt->fetch();
        
        if ($existe) {
            // Actualizar contraseña
            $stmt = $pdo->prepare("UPDATE usuarios SET password = ? WHERE email = ?");
            $stmt->execute([$hash, $usuario['email']]);
            
            echo "✅ {$usuario['nombre']}\n";
            echo "   Usuario: {$usuario['email']}\n";
            echo "   Password: {$usuario['password']}\n";
            echo "   Hash actualizado: " . substr($hash, 0, 30) . "...\n\n";
        } else {
            echo "⚠️  Usuario no encontrado: {$usuario['email']}\n\n";
        }
    }

    echo str_repeat("=", 70) . "\n";
    echo "✅ CONTRASEÑAS ACTUALIZADAS CORRECTAMENTE\n\n";
    
    echo "Ahora puedes hacer login con:\n";
    echo "  Usuario: super_admin\n";
    echo "  Password: super123\n\n";
    
    // Verificar que funcionó
    echo "🔍 Verificando contraseña de super_admin...\n\n";
    
    $stmt = $pdo->prepare("SELECT email, password FROM usuarios WHERE email = ?");
    $stmt->execute(['super_admin']);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && password_verify('super123', $user['password'])) {
        echo "✅ VERIFICACIÓN OK: La contraseña funciona correctamente\n";
    } else {
        echo "❌ ERROR: La contraseña no funciona\n";
    }

} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo "Archivo: " . $e->getFile() . "\n";
    echo "Línea: " . $e->getLine() . "\n";
}

echo "</pre></body></html>";
?>
echo "-- Actualizar todas las contraseñas a 'super123'\n";
echo "UPDATE usuarios SET password_hash = '{$hash}' WHERE usuario = 'super_admin';\n";
echo "UPDATE usuarios SET password_hash = '{$hash}' WHERE usuario = 'direccion_depto';\n";
echo "UPDATE usuarios SET password_hash = '{$hash}' WHERE usuario = 'subdir_regular';\n";
echo "UPDATE usuarios SET password_hash = '{$hash}' WHERE usuario = 'subdir_alternativa';\n";
echo "UPDATE usuarios SET password_hash = '{$hash}' WHERE usuario = 'subdir_superior';\n";
echo "</textarea><br><br>";

echo "<h2>Verificación:</h2>";
if (password_verify('super123', $hash)) {
    echo "✅ El hash funciona correctamente con la contraseña 'super123'";
} else {
    echo "❌ Error en el hash";
}

// También generar un hash alternativo
$hash2 = password_hash($password, PASSWORD_BCRYPT);
echo "<br><br><h2>Hash alternativo (por si acaso):</h2>";
echo "<code>{$hash2}</code>";
?>