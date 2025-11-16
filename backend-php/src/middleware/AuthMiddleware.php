<?php
/**
 * Middleware de Autenticación - Migrado desde auth.js
 * Maneja la verificación de tokens JWT y autorización
 */

require_once __DIR__ . '/../JWT.php';
require_once __DIR__ . '/../models/UsuariosModel.php';

class AuthMiddleware {
    
    /**
     * Configurar CORS para permitir requests del frontend
     */
    public static function configurarCORS() {
        // Permitir orígenes específicos
        $allowedOrigins = [
            'http://localhost',
            'http://127.0.0.1',
            'https://www.ddecochabamba.gob.bo',
            '*' // Para desarrollo
        ];
        
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
        
        if (in_array($origin, $allowedOrigins) || in_array('*', $allowedOrigins)) {
            header("Access-Control-Allow-Origin: $origin");
        }
        
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
        header('Access-Control-Allow-Credentials: true');
        
        // Responder a preflight requests
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit;
        }
    }
    
    /**
     * Verificar token JWT
     * Migrado desde: verificarToken()
     */
    public static function verificarToken() {
        try {
            // Obtener token desde Authorization header - usando múltiples métodos
            $headers = null;
            
            // Método 1: getallheaders() si está disponible
            if (function_exists('getallheaders')) {
                $headers = getallheaders();
            }
            
            // Método 2: $_SERVER para servidores que no soportan getallheaders
            if (!$headers) {
                $headers = [];
                foreach ($_SERVER as $key => $value) {
                    if (strpos($key, 'HTTP_') === 0) {
                        $header = str_replace('_', '-', substr($key, 5));
                        $headers[$header] = $value;
                    }
                }
            }
            
            $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? 
                         $headers['AUTHORIZATION'] ?? $_SERVER['HTTP_AUTHORIZATION'] ?? '';
            
            if (empty($authHeader)) {
                self::sendError('Token de acceso requerido', 401);
                return false;
            }
            
            // Verificar formato "Bearer token"
            if (!preg_match('/Bearer\s(.+)/', $authHeader, $matches)) {
                self::sendError('Formato de token inválido', 401);
                return false;
            }
            
            $token = $matches[1];
            $secret = $_ENV['JWT_SECRET'] ?? 'ddecocha_educacion_cochabamba_jwt_secret_2025';
            
            // Decodificar y verificar token
            $decoded = JWT::decode($token, $secret);
            
            // Verificar que el usuario aún existe y está activo
            $usuariosModel = new UsuariosModel();
            $usuario = $usuariosModel->obtenerPorId($decoded['id']);
            
            if (!$usuario || !$usuario['activo']) {
                self::sendError('Usuario no válido o inactivo', 401);
                return false;
            }
            
            // Guardar información del usuario en variable global para uso posterior
            $GLOBALS['current_user'] = $usuario;
            $GLOBALS['jwt_payload'] = $decoded;
            
            // Establecer variables en $_SERVER para acceso en otros archivos
            $_SERVER['HTTP_USER_ID'] = $usuario['id'];
            $_SERVER['HTTP_USER_ROLE'] = $usuario['rol'];
            $_SERVER['HTTP_USER_AREA'] = $usuario['area_origen'];
            
            error_log("🔐 Usuario autenticado: ID={$usuario['id']}, Rol={$usuario['rol']}, Área={$usuario['area_origen']}");
            
            return true;
            
        } catch (Exception $e) {
            self::sendError('Token inválido: ' . $e->getMessage(), 401);
            return false;
        }
    }
    
    /**
     * Verificar permisos por rol
     * Migrado desde: verificarPermisos()
     */
    public static function verificarRol($rolesPermitidos) {
        if (!isset($GLOBALS['current_user'])) {
            self::sendError('Usuario no autenticado', 401);
            return false;
        }
        
        $usuario = $GLOBALS['current_user'];
        
        // Convertir a array si es string
        if (is_string($rolesPermitidos)) {
            $rolesPermitidos = [$rolesPermitidos];
        }
        
        // Super admin tiene acceso a todo
        if ($usuario['role'] === 'super_admin') {
            return true;
        }
        
        // Verificar si el rol está permitido
        if (!in_array($usuario['role'], $rolesPermitidos)) {
            self::sendError('Permisos insuficientes', 403);
            return false;
        }
        
        return true;
    }
    
    /**
     * Verificar si el usuario puede editar contenido específico
     */
    public static function puedeEditarContenido($autorId) {
        if (!isset($GLOBALS['current_user'])) {
            return false;
        }
        
        $usuario = $GLOBALS['current_user'];
        
        // Super admin puede editar todo
        if ($usuario['role'] === 'super_admin') {
            return true;
        }
        
        // Dirección departamental puede editar todo
        if ($usuario['role'] === 'direccion_departamental') {
            return true;
        }
        
        // Los demás solo pueden editar su propio contenido
        return $usuario['id'] == $autorId;
    }
    
    /**
     * Obtener usuario actual
     */
    public static function getUsuarioActual() {
        return $GLOBALS['current_user'] ?? null;
    }
    
    /**
     * Enviar respuesta de error
     */
    private static function sendError($message, $code = 400) {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'error' => $message
        ]);
        exit;
    }
    
    /**
     * Middleware para validar entrada
     * Equivalente a express-validator
     */
    public static function validarCampos($rules) {
        $errors = [];
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        
        // Mergear con datos de $_POST para formularios
        $data = array_merge($_POST, $data);
        
        foreach ($rules as $field => $validators) {
            $value = $data[$field] ?? null;
            
            foreach ($validators as $validator) {
                switch ($validator['type']) {
                    case 'required':
                        if (empty($value)) {
                            $errors[] = $validator['message'] ?? "El campo {$field} es requerido";
                        }
                        break;
                        
                    case 'email':
                        if (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                            $errors[] = $validator['message'] ?? "El campo {$field} debe ser un email válido";
                        }
                        break;
                        
                    case 'min_length':
                        if (!empty($value) && strlen($value) < $validator['value']) {
                            $errors[] = $validator['message'] ?? "El campo {$field} debe tener al menos {$validator['value']} caracteres";
                        }
                        break;
                        
                    case 'max_length':
                        if (!empty($value) && strlen($value) > $validator['value']) {
                            $errors[] = $validator['message'] ?? "El campo {$field} no puede tener más de {$validator['value']} caracteres";
                        }
                        break;
                }
            }
        }
        
        if (!empty($errors)) {
            self::sendError('Datos inválidos: ' . implode(', ', $errors), 400);
            return false;
        }
        
        return $data;
    }
}
?>
?>