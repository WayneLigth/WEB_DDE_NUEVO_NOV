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
    
    echo "<h1>🔧 Actualizar Contraseña - DDE</h1>";
    
    // Verificar si se envió el formulario
    if ($_POST) {
        $usuario = $_POST['usuario'] ?? '';
        $nueva_password = $_POST['password'] ?? '';
        
        if ($usuario && $nueva_password) {
            // Generar hash de la nueva contraseña
            $hash = password_hash($nueva_password, PASSWORD_BCRYPT);
            
            // Actualizar en la base de datos
            $stmt = $pdo->prepare("UPDATE usuarios SET password_hash = ? WHERE usuario = ?");
            $result = $stmt->execute([$hash, $usuario]);
            
            if ($result) {
                echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
                echo "<h3>✅ Contraseña actualizada exitosamente</h3>";
                echo "<p><strong>Usuario:</strong> {$usuario}</p>";
                echo "<p><strong>Nueva contraseña:</strong> {$nueva_password}</p>";
                echo "<p>Ahora puedes hacer login con estas credenciales.</p>";
                echo "</div>";
                
                // Verificar que funciona
                $stmt = $pdo->prepare("SELECT password_hash FROM usuarios WHERE usuario = ?");
                $stmt->execute([$usuario]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($user && password_verify($nueva_password, $user['password_hash'])) {
                    echo "<p>🔍 <strong>Verificación:</strong> ✅ La nueva contraseña funciona correctamente</p>";
                } else {
                    echo "<p>🔍 <strong>Verificación:</strong> ❌ Error al verificar la nueva contraseña</p>";
                }
            } else {
                echo "<p>❌ Error al actualizar la contraseña</p>";
            }
        }
    }
    
    // Mostrar formulario
    echo "<h2>Formulario para actualizar contraseña:</h2>";
    echo "<form method='POST' style='background: #f8f9fa; padding: 20px; border-radius: 5px;'>";
    echo "<p><label>Usuario: <select name='usuario' required style='margin-left: 10px; padding: 5px;'>";
    
    // Obtener usuarios disponibles
    $stmt = $pdo->query("SELECT usuario FROM usuarios WHERE activo = 1");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($users as $user) {
        $selected = ($user['usuario'] == 'super_admin') ? 'selected' : '';
        echo "<option value='{$user['usuario']}' {$selected}>{$user['usuario']}</option>";
    }
    
    echo "</select></label></p>";
    echo "<p><label>Nueva contraseña: <input type='text' name='password' value='super123' required style='margin-left: 10px; padding: 5px;'></label></p>";
    echo "<p><button type='submit' style='background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 3px; cursor: pointer;'>Actualizar Contraseña</button></p>";
    echo "</form>";
    
    echo "<h3>Usuarios disponibles:</h3>";
    echo "<ul>";
    foreach ($users as $user) {
        echo "<li><strong>{$user['usuario']}</strong></li>";
    }
    echo "</ul>";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>