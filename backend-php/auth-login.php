<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Manejar preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Solo permitir POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit();
}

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

// Incluir dependencias
require_once 'src/Database.php';
require_once 'src/JWT.php';

try {
    // Obtener datos del POST
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || !isset($input['username']) || !isset($input['password'])) {
        throw new Exception('Usuario y contraseña requeridos');
    }

    $username = trim($input['username']);
    $password = trim($input['password']);

    // Conectar a la base de datos
    $db = Database::getInstance()->getConnection();
    
    // Buscar usuario en la tabla con las columnas correctas
    $stmt = $db->prepare("SELECT id, usuario, password_hash, rol, nombre_completo FROM usuarios WHERE usuario = ? AND activo = 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['password_hash'])) {
        throw new Exception('Credenciales inválidas');
    }

    // Generar token JWT
    $secret = $_ENV['JWT_SECRET'] ?? 'ddecocha_educacion_cochabamba_jwt_secret_2025';
    $expiresIn = $_ENV['JWT_EXPIRES_IN'] ?? 86400;
    
    $payload = [
        'user_id' => $user['id'],
        'username' => $user['usuario'],
        'role' => $user['rol'],
        'nombre_completo' => $user['nombre_completo']
    ];
    
    $token = JWT::encode($payload, $secret, $expiresIn);

    // Respuesta exitosa
    echo json_encode([
        'success' => true,
        'token' => $token,
        'user' => [
            'id' => $user['id'],
            'username' => $user['usuario'],
            'role' => $user['rol'],
            'nombre_completo' => $user['nombre_completo']
        ]
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>