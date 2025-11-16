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
    
    echo "<h1>🔍 Estructura de las tablas de contenido</h1>";
    
    // Mostrar todas las tablas de la base de datos
    echo "<h2>Todas las tablas de la base de datos:</h2>";
    $stmt = $pdo->query("SHOW TABLES");
    $all_tables = $stmt->fetchAll(PDO::FETCH_NUM);
    
    echo "<ul>";
    foreach ($all_tables as $table) {
        echo "<li><strong>" . $table[0] . "</strong></li>";
    }
    echo "</ul>";
    
    // Buscar tablas relacionadas con contenido
    echo "<h2>Tablas que podrían contener contenido:</h2>";
    $content_tables = [];
    foreach ($all_tables as $table) {
        $table_name = $table[0];
        if (strpos($table_name, 'content') !== false || 
            strpos($table_name, 'contenid') !== false || 
            strpos($table_name, 'notic') !== false ||
            strpos($table_name, 'circular') !== false ||
            strpos($table_name, 'document') !== false) {
            $content_tables[] = $table_name;
            echo "<p>📄 <strong>{$table_name}</strong></p>";
        }
    }
    
    // Si existe la tabla noticias, mostrar su estructura
    if (in_array('noticias', array_column($all_tables, 0))) {
        echo "<h2>Estructura de la tabla 'noticias':</h2>";
        $stmt = $pdo->query("DESCRIBE noticias");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr style='background: #f0f0f0;'><th style='padding: 8px;'>Campo</th><th style='padding: 8px;'>Tipo</th><th style='padding: 8px;'>Null</th><th style='padding: 8px;'>Key</th><th style='padding: 8px;'>Default</th></tr>";
        
        foreach ($columns as $col) {
            echo "<tr>";
            echo "<td style='padding: 8px;'>" . $col['Field'] . "</td>";
            echo "<td style='padding: 8px;'>" . $col['Type'] . "</td>";
            echo "<td style='padding: 8px;'>" . $col['Null'] . "</td>";
            echo "<td style='padding: 8px;'>" . $col['Key'] . "</td>";
            echo "<td style='padding: 8px;'>" . $col['Default'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Mostrar algunos registros de ejemplo
        echo "<h3>Registros de ejemplo:</h3>";
        $stmt = $pdo->query("SELECT * FROM noticias LIMIT 3");
        $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if ($records) {
            echo "<pre>";
            print_r($records);
            echo "</pre>";
        } else {
            echo "<p>No hay registros en la tabla.</p>";
        }
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>