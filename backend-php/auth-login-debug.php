<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Log para debug
error_log("=== DEBUG AUTH-LOGIN ===");
error_log("Method: " . $_SERVER['REQUEST_METHOD']);
error_log("Input: " . file_get_contents('php://input'));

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

    // Incluir dependencias
    require_once 'src/Database.php';
    require_once 'src/JWT.php';

    // Obtener datos del POST
    $input = json_decode(file_get_contents('php://input'), true);
    
    error_log("Datos recibidos: " . json_encode($input));
    
    if (!$input) {
        throw new Exception('No se recibieron datos JSON válidos');
    }
    
    if (!isset($input['username']) || !isset($input['password'])) {
        throw new Exception('Usuario y contraseña requeridos');
    }

    $username = trim($input['username']);
    $password = trim($input['password']);

    error_log("Buscando usuario: " . $username);

    // Conectar a la base de datos
    $db = Database::getInstance()->getConnection();
    
    // Buscar usuario en la tabla con las columnas correctas
    $stmt = $db->prepare("SELECT id, usuario, password_hash, rol, nombre_completo FROM usuarios WHERE usuario = ? AND activo = 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    error_log("Usuario encontrado: " . json_encode($user));

    if (!$user) {
        throw new Exception('Usuario no encontrado o inactivo');
    }

    // Verificar contraseña
    if (!password_verify($password, $user['password_hash'])) {
        error_log("Password verification failed for user: " . $username);
        throw new Exception('Contraseña incorrecta');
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
    $response = [
        'success' => true,
        'token' => $token,
        'user' => [
            'id' => $user['id'],
            'username' => $user['usuario'],
            'role' => $user['rol'],
            'nombre_completo' => $user['nombre_completo']
        ]
    ];

    error_log("Respuesta exitosa: " . json_encode($response));
    echo json_encode($response);

} catch (Exception $e) {
    error_log("ERROR: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>