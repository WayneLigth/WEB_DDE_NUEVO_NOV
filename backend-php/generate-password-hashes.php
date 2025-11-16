<!DOCTYPE html>
<html>
<head>
    <title>Generar Hashes de Contraseñas</title>
    <style>
        body { font-family: monospace; padding: 20px; background: #1e1e1e; color: #d4d4d4; }
        .hash-box { background: #2d2d2d; padding: 15px; margin: 10px 0; border-left: 4px solid #4caf50; }
        h2 { color: #4caf50; }
        code { background: #333; padding: 2px 6px; border-radius: 3px; }
    </style>
</head>
<body>
    <h1>🔐 Generador de Hashes de Contraseñas</h1>
    
    <?php
    $passwords = [
        'super_admin' => 'super123',
        'direccion_depto' => 'direccion123',
        'subdir_regular' => 'regular123',
        'subdir_alternativa' => 'alternativa123',
        'subdir_superior' => 'superior123'
    ];

    echo "<h2>Hashes Generados:</h2>";
    
    foreach ($passwords as $role => $password) {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        echo "<div class='hash-box'>";
        echo "<strong>Rol:</strong> <code>{$role}</code><br>";
        echo "<strong>Password:</strong> <code>{$password}</code><br>";
        echo "<strong>Hash:</strong> <code>{$hash}</code>";
        echo "</div>";
    }
    
    echo "<hr>";
    echo "<h2>📋 SQL para copiar en tu script:</h2>";
    echo "<div class='hash-box'><pre>";
    echo "INSERT INTO usuarios (nombre_completo, email, password, rol, area_origen) VALUES\n";
    
    $users = [
        ['nombre' => 'Administrador del Sistema', 'email' => 'admin@dde.gob.bo', 'rol' => 'super_admin', 'area' => 'Administración', 'pass' => 'super123'],
        ['nombre' => 'Director Departamental', 'email' => 'direccion@dde.gob.bo', 'rol' => 'direccion_depto', 'area' => 'Dirección Departamental', 'pass' => 'direccion123'],
        ['nombre' => 'Subdirector Regular', 'email' => 'regular@dde.gob.bo', 'rol' => 'subdir_regular', 'area' => 'Subdirección Regular', 'pass' => 'regular123'],
        ['nombre' => 'Subdirector Alternativa', 'email' => 'alternativa@dde.gob.bo', 'rol' => 'subdir_alternativa', 'area' => 'Subdirección Alternativa', 'pass' => 'alternativa123'],
        ['nombre' => 'Subdirector Superior', 'email' => 'superior@dde.gob.bo', 'rol' => 'subdir_superior', 'area' => 'Subdirección Superior', 'pass' => 'superior123']
    ];
    
    $sql_lines = [];
    foreach ($users as $user) {
        $hash = password_hash($user['pass'], PASSWORD_BCRYPT);
        $sql_lines[] = "('{$user['nombre']}', '{$user['email']}', '{$hash}', '{$user['rol']}', '{$user['area']}')";
    }
    
    echo implode(",\n", $sql_lines) . ";";
    echo "</pre></div>";
    ?>
    
    <p>✅ Copia el SQL de arriba y reemplázalo en tu archivo <strong>crear-base-datos-completa.sql</strong></p>
</body>
</html>
