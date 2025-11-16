<?php
/**
 * Script para verificar y corregir usuario_creador_id en contenidos
 */

header('Content-Type: text/html; charset=utf-8');

try {
    // Cargar .env
    if (file_exists('.env')) {
        $lines = file('.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
                list($key, $value) = explode('=', $line, 2);
                $_ENV[trim($key)] = trim($value);
            }
        }
    }

    $host = $_ENV['DB_HOST'] ?? 'localhost';
    $dbname = $_ENV['DB_NAME'] ?? 'ddecocha_educacion_cochabamba';
    $username = $_ENV['DB_USER'] ?? 'ddecocha';
    $password = $_ENV['DB_PASSWORD'] ?? '';
    
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<pre style='background:#000;color:#0f0;padding:20px;'>";
    echo "🔄 VERIFICANDO Y CORRIGIENDO CONTENIDOS\n";
    echo str_repeat("=", 70) . "\n\n";
    
    // Ver usuarios existentes
    echo "👥 USUARIOS EN LA BD:\n";
    $stmt = $pdo->query("SELECT id, email, rol FROM usuarios");
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($usuarios as $u) {
        echo "  ID {$u['id']}: {$u['email']} (rol: {$u['rol']})\n";
    }
    
    echo "\n📋 CONTENIDOS:\n";
    $stmt = $pdo->query("SELECT id, titulo, usuario_creador_id FROM contenidos WHERE activo = 1");
    $contenidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($contenidos as $c) {
        echo "  Contenido ID {$c['id']}: '{$c['titulo']}' → usuario_creador_id = {$c['usuario_creador_id']}\n";
        
        // Verificar si el usuario existe
        $stmt_user = $pdo->prepare("SELECT email FROM usuarios WHERE id = ?");
        $stmt_user->execute([$c['usuario_creador_id']]);
        $user = $stmt_user->fetch();
        
        if ($user) {
            echo "    ✅ Usuario existe: {$user['email']}\n";
        } else {
            echo "    ❌ Usuario NO existe (ID {$c['usuario_creador_id']})\n";
            echo "    → Corrigiendo a usuario ID 2 (direccion_depto)...\n";
            
            $stmt_update = $pdo->prepare("UPDATE contenidos SET usuario_creador_id = 2 WHERE id = ?");
            $stmt_update->execute([$c['id']]);
            
            echo "    ✅ Corregido\n";
        }
    }
    
    echo "\n" . str_repeat("=", 70) . "\n";
    echo "✅ VERIFICACIÓN COMPLETADA\n";
    echo "\nAhora recarga el dashboard y deberías ver los contenidos.\n";
    echo "</pre>";
    
} catch (Exception $e) {
    echo "<pre style='color:red;'>";
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo "</pre>";
}
?>
