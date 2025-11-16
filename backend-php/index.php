<?php
/**
 * Punto de entrada principal del API PHP
 * Equivalente al server.js de Node.js
 */

// Configuración de errores
error_reporting(E_ALL);
ini_set('display_errors', 0); // No mostrar errores en producción
ini_set('log_errors', 1);

// Cargar clases necesarias
require_once __DIR__ . '/src/EnvLoader.php';
require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/middleware/AuthMiddleware.php';

try {
    // Cargar variables de entorno
    EnvLoader::load(__DIR__ . '/.env');
    
    // Configurar CORS
    AuthMiddleware::configurarCORS();
    
    // Configurar headers de respuesta
    header('Content-Type: application/json; charset=utf-8');
    
    // Obtener la ruta solicitada
    $requestUri = $_SERVER['REQUEST_URI'];
    $requestMethod = $_SERVER['REQUEST_METHOD'];
    
    // Remover query parameters y slash final
    $path = parse_url($requestUri, PHP_URL_PATH);
    $path = rtrim($path, '/');
    
    // Remover el prefijo del directorio si existe
    $scriptName = dirname($_SERVER['SCRIPT_NAME']);
    if ($scriptName !== '/') {
        $path = substr($path, strlen($scriptName));
    }
    
    // Router simple
    $routes = [
        // Rutas de autenticación
        'POST:/api/auth/login' => 'auth_login',
        'GET:/api/auth/me' => 'auth_me',
        'POST:/api/auth/logout' => 'auth_logout',
        
        // Rutas de usuarios
        'GET:/api/usuarios' => 'usuarios_index',
        'GET:/api/usuarios/:id' => 'usuarios_show',
        'POST:/api/usuarios' => 'usuarios_create',
        'PUT:/api/usuarios/:id' => 'usuarios_update',
        'DELETE:/api/usuarios/:id' => 'usuarios_delete',
        
        // Rutas de noticias
        'GET:/api/noticias' => 'noticias_index',
        'GET:/api/noticias/:id' => 'noticias_show',
        'POST:/api/noticias' => 'noticias_create',
        'PUT:/api/noticias/:id' => 'noticias_update',
        'DELETE:/api/noticias/:id' => 'noticias_delete',
        
        // Rutas de uploads
        'POST:/api/upload/image' => 'upload_image',
        'POST:/api/upload/pdf' => 'upload_pdf',
        
        // Ruta por defecto
        'GET:/' => 'api_info'
    ];
    
    // Buscar ruta coincidente
    $handler = null;
    $params = [];
    
    foreach ($routes as $route => $handlerName) {
        list($method, $pattern) = explode(':', $route, 2);
        
        if ($method !== $requestMethod) {
            continue;
        }
        
        // Convertir patrón con parámetros a regex
        $regex = preg_replace('/:\w+/', '([^/]+)', $pattern);
        $regex = '#^' . $regex . '$#';
        
        if (preg_match($regex, $path, $matches)) {
            $handler = $handlerName;
            $params = array_slice($matches, 1);
            break;
        }
    }
    
    // Ejecutar handler
    if ($handler) {
        call_user_func($handler, $params);
    } else {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'error' => 'Endpoint no encontrado',
            'path' => $path,
            'method' => $requestMethod
        ]);
    }
    
} catch (Exception $e) {
    error_log("Error en API: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Error interno del servidor',
        'message' => ($_ENV['DEBUG_MODE'] ?? false) ? $e->getMessage() : 'Error interno'
    ]);
}

// ==================== HANDLERS ====================

/**
 * Información de la API
 */
function api_info($params) {
    echo json_encode([
        'success' => true,
        'message' => 'API Backend Educación Cochabamba - PHP',
        'version' => '1.0.0',
        'timestamp' => date('Y-m-d H:i:s'),
        'endpoints' => [
            'auth' => '/api/auth/*',
            'usuarios' => '/api/usuarios/*',
            'noticias' => '/api/noticias/*',
            'uploads' => '/api/upload/*'
        ]
    ]);
}

/**
 * Login de usuario
 */
function auth_login($params) {
    require_once __DIR__ . '/src/routes/auth.php';
    auth_login_handler();
}

/**
 * Información del usuario actual
 */
function auth_me($params) {
    require_once __DIR__ . '/src/routes/auth.php';
    auth_me_handler();
}

/**
 * Logout de usuario
 */
function auth_logout($params) {
    require_once __DIR__ . '/src/routes/auth.php';
    auth_logout_handler();
}

/**
 * Listar usuarios
 */
function usuarios_index($params) {
    require_once __DIR__ . '/src/routes/usuarios.php';
    usuarios_index_handler();
}

/**
 * Mostrar usuario específico
 */
function usuarios_show($params) {
    require_once __DIR__ . '/src/routes/usuarios.php';
    usuarios_show_handler($params[0] ?? null);
}

/**
 * Crear nuevo usuario
 */
function usuarios_create($params) {
    require_once __DIR__ . '/src/routes/usuarios.php';
    usuarios_create_handler();
}

/**
 * Actualizar usuario
 */
function usuarios_update($params) {
    require_once __DIR__ . '/src/routes/usuarios.php';
    usuarios_update_handler($params[0] ?? null);
}

/**
 * Eliminar usuario
 */
function usuarios_delete($params) {
    require_once __DIR__ . '/src/routes/usuarios.php';
    usuarios_delete_handler($params[0] ?? null);
}

/**
 * Listar noticias
 */
function noticias_index($params) {
    require_once __DIR__ . '/src/routes/noticias.php';
    noticias_index_handler();
}

/**
 * Mostrar noticia específica
 */
function noticias_show($params) {
    require_once __DIR__ . '/src/routes/noticias.php';
    noticias_show_handler($params[0] ?? null);
}

/**
 * Crear nueva noticia
 */
function noticias_create($params) {
    require_once __DIR__ . '/src/routes/noticias.php';
    noticias_create_handler();
}

/**
 * Actualizar noticia
 */
function noticias_update($params) {
    require_once __DIR__ . '/src/routes/noticias.php';
    noticias_update_handler($params[0] ?? null);
}

/**
 * Eliminar noticia
 */
function noticias_delete($params) {
    require_once __DIR__ . '/src/routes/noticias.php';
    noticias_delete_handler($params[0] ?? null);
}

/**
 * Subir imagen
 */
function upload_image($params) {
    require_once __DIR__ . '/src/routes/uploads.php';
    upload_image_handler();
}

/**
 * Subir PDF
 */
function upload_pdf($params) {
    require_once __DIR__ . '/src/routes/uploads.php';
    upload_pdf_handler();
}
?>