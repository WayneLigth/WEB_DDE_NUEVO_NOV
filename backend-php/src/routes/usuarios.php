<?php
/**
 * Rutas de Usuarios - Migrado desde usuarios.js
 * Maneja CRUD de usuarios
 */

require_once __DIR__ . '/../models/UsuariosModel.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

/**
 * GET /api/usuarios - Listar todos los usuarios
 */
function usuarios_index_handler() {
    try {
        // Verificar autenticación
        if (!AuthMiddleware::verificarToken()) {
            return; // Error ya enviado
        }
        
        // Solo super_admin y direccion_departamental pueden ver todos los usuarios
        if (!AuthMiddleware::verificarRol(['super_admin', 'direccion_departamental'])) {
            return; // Error ya enviado
        }
        
        $usuariosModel = new UsuariosModel();
        $usuarios = $usuariosModel->obtenerTodos();
        
        echo json_encode([
            'success' => true,
            'data' => $usuarios,
            'total' => count($usuarios)
        ]);
        
    } catch (Exception $e) {
        error_log('❌ Error obteniendo usuarios: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Error interno del servidor'
        ]);
    }
}

/**
 * GET /api/usuarios/:id - Obtener usuario específico
 */
function usuarios_show_handler($id) {
    try {
        if (!$id) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'ID de usuario requerido'
            ]);
            return;
        }
        
        // Verificar autenticación
        if (!AuthMiddleware::verificarToken()) {
            return;
        }
        
        $usuarioActual = AuthMiddleware::getUsuarioActual();
        
        // Solo puede ver su propio perfil o ser admin
        if ($usuarioActual['id'] != $id && !AuthMiddleware::verificarRol(['super_admin', 'direccion_departamental'])) {
            return;
        }
        
        $usuariosModel = new UsuariosModel();
        $usuario = $usuariosModel->obtenerPorId($id);
        
        if (!$usuario) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'error' => 'Usuario no encontrado'
            ]);
            return;
        }
        
        echo json_encode([
            'success' => true,
            'data' => $usuario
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
 * POST /api/usuarios - Crear nuevo usuario
 */
function usuarios_create_handler() {
    try {
        // Verificar autenticación
        if (!AuthMiddleware::verificarToken()) {
            return;
        }
        
        // Solo super_admin puede crear usuarios
        if (!AuthMiddleware::verificarRol(['super_admin'])) {
            return;
        }
        
        // Validar campos
        $validationRules = [
            'username' => [
                ['type' => 'required', 'message' => 'Username es requerido'],
                ['type' => 'min_length', 'value' => 3, 'message' => 'Username debe tener al menos 3 caracteres']
            ],
            'password' => [
                ['type' => 'required', 'message' => 'Password es requerido'],
                ['type' => 'min_length', 'value' => 6, 'message' => 'Password debe tener al menos 6 caracteres']
            ],
            'email' => [
                ['type' => 'required', 'message' => 'Email es requerido'],
                ['type' => 'email', 'message' => 'Email debe ser válido']
            ],
            'nombre_completo' => [
                ['type' => 'required', 'message' => 'Nombre completo es requerido']
            ],
            'role' => [
                ['type' => 'required', 'message' => 'Rol es requerido']
            ]
        ];
        
        $data = AuthMiddleware::validarCampos($validationRules);
        if (!$data) return;
        
        $usuariosModel = new UsuariosModel();
        $nuevoUsuario = $usuariosModel->crear($data);
        
        echo json_encode([
            'success' => true,
            'message' => 'Usuario creado exitosamente',
            'data' => $nuevoUsuario
        ]);
        
    } catch (Exception $e) {
        error_log('❌ Error creando usuario: ' . $e->getMessage());
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
}

/**
 * PUT /api/usuarios/:id - Actualizar usuario
 */
function usuarios_update_handler($id) {
    try {
        if (!$id) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'ID de usuario requerido'
            ]);
            return;
        }
        
        // Verificar autenticación
        if (!AuthMiddleware::verificarToken()) {
            return;
        }
        
        $usuarioActual = AuthMiddleware::getUsuarioActual();
        
        // Solo puede editar su propio perfil o ser admin
        if ($usuarioActual['id'] != $id && !AuthMiddleware::verificarRol(['super_admin'])) {
            return;
        }
        
        // Obtener datos del request
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        
        if (empty($data)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'No hay datos para actualizar'
            ]);
            return;
        }
        
        $usuariosModel = new UsuariosModel();
        $usuarioActualizado = $usuariosModel->actualizar($id, $data);
        
        echo json_encode([
            'success' => true,
            'message' => 'Usuario actualizado exitosamente',
            'data' => $usuarioActualizado
        ]);
        
    } catch (Exception $e) {
        error_log('❌ Error actualizando usuario: ' . $e->getMessage());
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
}

/**
 * DELETE /api/usuarios/:id - Eliminar usuario
 */
function usuarios_delete_handler($id) {
    try {
        if (!$id) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'ID de usuario requerido'
            ]);
            return;
        }
        
        // Verificar autenticación
        if (!AuthMiddleware::verificarToken()) {
            return;
        }
        
        // Solo super_admin puede eliminar usuarios
        if (!AuthMiddleware::verificarRol(['super_admin'])) {
            return;
        }
        
        $usuarioActual = AuthMiddleware::getUsuarioActual();
        
        // No puede eliminarse a sí mismo
        if ($usuarioActual['id'] == $id) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'No puedes eliminar tu propio usuario'
            ]);
            return;
        }
        
        $usuariosModel = new UsuariosModel();
        $usuariosModel->eliminar($id);
        
        echo json_encode([
            'success' => true,
            'message' => 'Usuario eliminado exitosamente'
        ]);
        
    } catch (Exception $e) {
        error_log('❌ Error eliminando usuario: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Error interno del servidor'
        ]);
    }
}
?>