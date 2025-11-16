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
    $username = $_ENV['DB_USER'] ?? 'ddecocha';
    $password = $_ENV['DB_PASSWORD'] ?? '';
    
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Obtener estadísticas reales
    
    // Total de contenidos activos
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM contenidos WHERE activo = 1");
    $totalContent = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Usuarios activos (usuarios con contenidos)
    $stmt = $pdo->query("SELECT COUNT(DISTINCT usuario_creador_id) as active_users FROM contenidos WHERE activo = 1");
    $activeUsers = $stmt->fetch(PDO::FETCH_ASSOC)['active_users'];
    
    // Contenidos por área
    $stmt = $pdo->query("SELECT area_origen, COUNT(*) as cantidad FROM contenidos WHERE activo = 1 GROUP BY area_origen");
    $contentByRole = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Transformar para el formato esperado por el frontend
    $contentByRoleFormatted = [];
    foreach ($contentByRole as $item) {
        $contentByRoleFormatted[] = [
            'role' => $item['area_origen'],
            'total_contenidos' => (int)$item['cantidad'],  // Cambiar 'count' por 'total_contenidos'
            'nombre_completo' => 'Sin asignar'  // Por ahora, puedes mejorarlo después
        ];
    }

    echo json_encode([
        'success' => true,
        'data' => [
            'totalContent' => (int)$totalContent,
            'activeUsers' => (int)$activeUsers,
            'contentByRole' => $contentByRoleFormatted
        ]
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'data' => [
            'totalContent' => 0,
            'activeUsers' => 0,
            'contentByRole' => []
        ]
    ]);
}
?>