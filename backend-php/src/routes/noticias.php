<?php
/**
 * Rutas de Noticias - Migrado desde noticias.js
 * Maneja CRUD de noticias y contenidos
 */

require_once __DIR__ . '/../models/NoticiasModel.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

/**
 * GET /api/noticias - Listar noticias con filtros
 */
function noticias_index_handler() {
    try {
        // Obtener parámetros de query
        $filtros = [
            'estado' => $_GET['estado'] ?? null,
            'categoria_id' => $_GET['categoria_id'] ?? null,
            'autor_id' => $_GET['autor_id'] ?? null,
            'destacado' => isset($_GET['destacado']) ? (bool)$_GET['destacado'] : null,
            'busqueda' => $_GET['busqueda'] ?? null,
            'limit' => (int)($_GET['limit'] ?? 10),
            'offset' => (int)($_GET['offset'] ?? 0),
            'orderBy' => $_GET['orderBy'] ?? 'fecha_publicacion',
            'orderDir' => $_GET['orderDir'] ?? 'DESC'
        ];
        
        // Remover filtros vacíos
        $filtros = array_filter($filtros, function($value) {
            return $value !== null && $value !== '';
        });
        
        $noticiasModel = new NoticiasModel();
        $noticias = $noticiasModel->obtenerTodas($filtros);
        
        echo json_encode([
            'success' => true,
            'data' => $noticias,
            'total' => count($noticias),
            'filtros' => $filtros
        ]);
        
    } catch (Exception $e) {
        error_log('❌ Error obteniendo noticias: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Error interno del servidor'
        ]);
    }
}

/**
 * GET /api/noticias/:id - Obtener noticia específica
 */
function noticias_show_handler($id) {
    try {
        if (!$id) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'ID de noticia requerido'
            ]);
            return;
        }
        
        $noticiasModel = new NoticiasModel();
        $noticia = $noticiasModel->obtenerPorId($id);
        
        if (!$noticia) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'error' => 'Noticia no encontrada'
            ]);
            return;
        }
        
        echo json_encode([
            'success' => true,
            'data' => $noticia
        ]);
        
    } catch (Exception $e) {
        error_log('❌ Error obteniendo noticia: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Error interno del servidor'
        ]);
    }
}

/**
 * POST /api/noticias - Crear nueva noticia
 */
function noticias_create_handler() {
    try {
        // Verificar autenticación
        if (!AuthMiddleware::verificarToken()) {
            return;
        }
        
        // Verificar permisos de creación
        if (!AuthMiddleware::verificarRol(['super_admin', 'direccion_departamental', 'subdireccion_regular', 'subdireccion_alternativa', 'subdireccion_superior'])) {
            return;
        }
        
        // Validar campos
        $validationRules = [
            'titulo' => [
                ['type' => 'required', 'message' => 'Título es requerido'],
                ['type' => 'max_length', 'value' => 255, 'message' => 'Título no puede exceder 255 caracteres']
            ],
            'contenido' => [
                ['type' => 'required', 'message' => 'Contenido es requerido']
            ],
            'categoria_id' => [
                ['type' => 'required', 'message' => 'Categoría es requerida']
            ]
        ];
        
        $data = AuthMiddleware::validarCampos($validationRules);
        if (!$data) return;
        
        // Agregar autor actual
        $usuarioActual = AuthMiddleware::getUsuarioActual();
        $data['autor_id'] = $usuarioActual['id'];
        
        $noticiasModel = new NoticiasModel();
        $nuevaNoticia = $noticiasModel->crear($data);
        
        echo json_encode([
            'success' => true,
            'message' => 'Noticia creada exitosamente',
            'data' => $nuevaNoticia
        ]);
        
    } catch (Exception $e) {
        error_log('❌ Error creando noticia: ' . $e->getMessage());
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
}

/**
 * PUT /api/noticias/:id - Actualizar noticia
 */
function noticias_update_handler($id) {
    try {
        if (!$id) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'ID de noticia requerido'
            ]);
            return;
        }
        
        // Verificar autenticación
        if (!AuthMiddleware::verificarToken()) {
            return;
        }
        
        // Verificar que la noticia existe
        $noticiasModel = new NoticiasModel();
        $noticia = $noticiasModel->obtenerPorId($id);
        
        if (!$noticia) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'error' => 'Noticia no encontrada'
            ]);
            return;
        }
        
        // Verificar permisos de edición
        if (!AuthMiddleware::puedeEditarContenido($noticia['autor_id'])) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'error' => 'No tienes permisos para editar esta noticia'
            ]);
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
        
        $noticiaActualizada = $noticiasModel->actualizar($id, $data);
        
        echo json_encode([
            'success' => true,
            'message' => 'Noticia actualizada exitosamente',
            'data' => $noticiaActualizada
        ]);
        
    } catch (Exception $e) {
        error_log('❌ Error actualizando noticia: ' . $e->getMessage());
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
}

/**
 * DELETE /api/noticias/:id - Eliminar noticia
 */
function noticias_delete_handler($id) {
    try {
        if (!$id) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'ID de noticia requerido'
            ]);
            return;
        }
        
        // Verificar autenticación
        if (!AuthMiddleware::verificarToken()) {
            return;
        }
        
        // Verificar que la noticia existe
        $noticiasModel = new NoticiasModel();
        $noticia = $noticiasModel->obtenerPorId($id);
        
        if (!$noticia) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'error' => 'Noticia no encontrada'
            ]);
            return;
        }
        
        // Verificar permisos de eliminación
        if (!AuthMiddleware::puedeEditarContenido($noticia['autor_id'])) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'error' => 'No tienes permisos para eliminar esta noticia'
            ]);
            return;
        }
        
        $noticiasModel->eliminar($id);
        
        echo json_encode([
            'success' => true,
            'message' => 'Noticia eliminada exitosamente'
        ]);
        
    } catch (Exception $e) {
        error_log('❌ Error eliminando noticia: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Error interno del servidor'
        ]);
    }
}
?>