<?php
/**
 * Rutas de Autenticación - Migrado desde auth.js
 * Maneja login, logout y verificación de usuario
 */

require_once __DIR__ . '/../models/UsuariosModel.php';
require_once __DIR__ . '/../JWT.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

/**
 * POST /api/auth/login - Iniciar sesión
 * Migrado desde router.post('/login')
 */
function auth_login_handler() {
    try {
        // Validar campos requeridos
        $validationRules = [
            'username' => [
                ['type' => 'required', 'message' => 'Username es requerido']
            ],
            'password' => [
                ['type' => 'required', 'message' => 'Password es requerido']
            ]
        ];
        
        $data = AuthMiddleware::validarCampos($validationRules);
        if (!$data) return; // Error ya enviado por validarCampos
        
        $username = $data['username'];
        $password = $data['password'];
        
        // Verificar credenciales
        $usuariosModel = new UsuariosModel();
        $usuario = $usuariosModel->verificarContrasena($username, $password);
        
        if (!$usuario) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'error' => 'Credenciales incorrectas'
            ]);
            return;
        }
        
        // Generar JWT
        $secret = $_ENV['JWT_SECRET'] ?? 'ddecocha_educacion_cochabamba_jwt_secret_2025';
        $expiresIn = (int)($_ENV['JWT_EXPIRES_IN'] ?? 86400); // 24 horas
        
        $payload = [
            'id' => $usuario['id'],
            'username' => $usuario['username'],
            'role' => $usuario['role'],
            'area' => $usuario['area_responsabilidad']
        ];
        
        $token = JWT::encode($payload, $secret, $expiresIn);
        
        // Obtener información del rol
        $infoRol = UsuariosModel::obtenerInfoRol($usuario['role']);
        
        echo json_encode([
            'success' => true,
            'message' => 'Login exitoso',
            'data' => [
                'user' => [
                    'id' => $usuario['id'],
                    'username' => $usuario['username'],
                    'nombre_completo' => $usuario['nombre_completo'],
                    'role' => $usuario['role'],
                    'area_responsabilidad' => $usuario['area_responsabilidad'],
                    'email' => $usuario['email'],
                    'rol_info' => $infoRol
                ],
                'token' => $token,
                'expires_in' => $expiresIn
            ]
        ]);
        
    } catch (Exception $e) {
        error_log('❌ Error en login: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Error interno del servidor'
        ]);
    }
}

/**
 * GET /api/auth/me - Obtener información del usuario actual
 * Migrado desde router.get('/me')
 */
function auth_me_handler() {
    try {
        // Verificar token
        if (!AuthMiddleware::verificarToken()) {
            return; // Error ya enviado por verificarToken
        }
        
        $usuario = AuthMiddleware::getUsuarioActual();
        $infoRol = UsuariosModel::obtenerInfoRol($usuario['role']);
        
        echo json_encode([
            'success' => true,
            'data' => [
                'id' => $usuario['id'],
                'username' => $usuario['username'],
                'nombre_completo' => $usuario['nombre_completo'],
                'role' => $usuario['role'],
                'area_responsabilidad' => $usuario['area_responsabilidad'],
                'email' => $usuario['email'],
                'ultimo_acceso' => $usuario['ultimo_acceso'],
                'rol_info' => $infoRol
            ]
        ]);
        
    } catch (Exception $e) {
        error_log('❌ Error obteniendo usuario: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Error interno del servidor'
        ]);
    }
}

/**
 * POST /api/auth/logout - Cerrar sesión
 * Nota: En JWT stateless, el logout se maneja en el frontend
 */
function auth_logout_handler() {
    try {
        // En JWT stateless, simplemente confirmamos la acción
        // El frontend debe eliminar el token
        echo json_encode([
            'success' => true,
            'message' => 'Logout exitoso'
        ]);
        
    } catch (Exception $e) {
        error_log('❌ Error en logout: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Error interno del servidor'
        ]);
    }
}
?>