<?php
/**
 * Script para detectar credenciales MySQL correctas
 */

echo "=== DETECTOR DE CREDENCIALES MYSQL ===\n\n";

$hosts = ['localhost', '127.0.0.1'];
$users = ['root', 'ddecocha', ''];
$passwords = ['', 'root', 'password', 'mh@aWLyo1f780w%'];
$database = 'ddecocha_educacion_cochabamba';

foreach ($hosts as $host) {
    foreach ($users as $user) {
        foreach ($passwords as $password) {
            try {
                $dsn = "mysql:host={$host};port=3306;charset=utf8mb4";
                $pdo = new PDO($dsn, $user, $password);
                
                echo "✅ CONEXIÓN EXITOSA:\n";
                echo "   Host: {$host}\n";
                echo "   Usuario: " . ($user ?: '(vacío)') . "\n";
                echo "   Password: " . ($password ?: '(vacío)') . "\n\n";
                
                // Verificar si existe la base de datos
                $stmt = $pdo->query("SHOW DATABASES LIKE '{$database}'");
                if ($stmt->rowCount() > 0) {
                    echo "✅ Base de datos '{$database}' EXISTE\n";
                } else {
                    echo "❌ Base de datos '{$database}' NO EXISTE\n";
                    echo "🔧 Necesitas crearla en phpMyAdmin\n";
                }
                
                // Mostrar todas las bases de datos
                echo "\n📊 Bases de datos disponibles:\n";
                $stmt = $pdo->query("SHOW DATABASES");
                while ($row = $stmt->fetch()) {
                    echo "   - {$row[0]}\n";
                }
                
                exit(0); // Salir al encontrar la primera conexión exitosa
                
            } catch (PDOException $e) {
                // Continuar probando
                continue;
            }
        }
    }
}

echo "❌ No se pudo conectar con ninguna combinación de credenciales\n";
echo "🔧 Verifica que MySQL esté corriendo\n";
?>