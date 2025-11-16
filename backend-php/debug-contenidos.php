<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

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
    $username = $_ENV['DB_USER'] ?? 'root';
    $password = $_ENV['DB_PASSWORD'] ?? '';
    
    echo json_encode([
        'debug_info' => [
            'host' => $host,
            'database' => $dbname,
            'username' => $username,
            'password_length' => strlen($password)
        ]
    ], JSON_PRETTY_PRINT);
    
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $debug_data = [
        'status' => 'SUCCESS',
        'connection' => 'OK',
        'database' => $dbname
    ];

    // 1. Verificar si las tablas existen
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $debug_data['tables'] = $tables;

    if (in_array('contenidos', $tables)) {
        // 2. Contar contenidos totales
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM contenidos");
        $total = $stmt->fetch(PDO::FETCH_ASSOC);
        $debug_data['total_contenidos'] = $total['total'];

        // 3. Contenidos por área
        $stmt = $pdo->query("SELECT area_origen, COUNT(*) as cantidad FROM contenidos GROUP BY area_origen");
        $por_area = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $debug_data['contenidos_por_area'] = $por_area;

        // 4. Últimos 5 contenidos
        $stmt = $pdo->query("SELECT id, titulo, tipo_contenido, area_origen, usuario_creador_id, fecha_publicacion, activo FROM contenidos ORDER BY id DESC LIMIT 5");
        $ultimos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $debug_data['ultimos_contenidos'] = $ultimos;

        // 5. Estructura de la tabla contenidos
        $stmt = $pdo->query("DESCRIBE contenidos");
        $estructura = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $debug_data['estructura_contenidos'] = $estructura;
    } else {
        $debug_data['error'] = 'Tabla contenidos no existe';
    }

    if (in_array('usuarios', $tables)) {
        // 6. Verificar usuarios
        $stmt = $pdo->query("SELECT id, usuario, nombre_completo, rol FROM usuarios LIMIT 10");
        $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $debug_data['usuarios'] = $usuarios;
    } else {
        $debug_data['error_usuarios'] = 'Tabla usuarios no existe';
    }

    // 7. Simular consulta del contenido-usuario.php
    if (in_array('contenidos', $tables)) {
        $stmt = $pdo->query("SELECT id, titulo, descripcion, tipo_contenido, area_origen, fecha_publicacion, activo, destacado FROM contenidos WHERE activo = 1 ORDER BY fecha_publicacion DESC LIMIT 50");
        $contenidos_activos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $debug_data['contenidos_activos'] = $contenidos_activos;
        $debug_data['count_contenidos_activos'] = count($contenidos_activos);
    }

    echo json_encode($debug_data, JSON_PRETTY_PRINT);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'ERROR',
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ], JSON_PRETTY_PRINT);
}
?>