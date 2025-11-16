<?php
/**
 * Rutas de Uploads - Migrado del sistema Multer de Node.js
 * Maneja la subida de archivos (imágenes y PDFs)
 */

require_once __DIR__ . '/../middleware/AuthMiddleware.php';

/**
 * POST /api/upload/image - Subir imagen
 * Equivalente a Multer para imágenes
 */
function upload_image_handler() {
    try {
        // Verificar autenticación
        if (!AuthMiddleware::verificarToken()) {
            return;
        }
        
        // Verificar permisos de upload
        if (!AuthMiddleware::verificarRol(['super_admin', 'direccion_departamental', 'subdireccion_regular', 'subdireccion_alternativa', 'subdireccion_superior'])) {
            return;
        }
        
        // Verificar que se subió un archivo
        if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'No se recibió ningún archivo o hubo un error en la subida'
            ]);
            return;
        }
        
        $file = $_FILES['image'];
        
        // Validar tipo de archivo
        $allowedTypes = explode(',', $_ENV['ALLOWED_IMAGE_TYPES'] ?? 'image/jpeg,image/jpg,image/png,image/gif,image/webp');
        if (!in_array($file['type'], $allowedTypes)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'Tipo de archivo no permitido. Tipos permitidos: ' . implode(', ', $allowedTypes)
            ]);
            return;
        }
        
        // Validar tamaño
        $maxSize = (int)($_ENV['UPLOAD_MAX_SIZE'] ?? 10485760); // 10MB por defecto
        if ($file['size'] > $maxSize) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'Archivo demasiado grande. Tamaño máximo: ' . formatBytes($maxSize)
            ]);
            return;
        }
        
        // Generar nombre único
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $fileName = time() . '-' . mt_rand(100000000, 999999999) . '.' . $extension;
        
        // Directorio de destino
        $uploadDir = __DIR__ . '/../../uploads/images/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $filePath = $uploadDir . $fileName;
        
        // Mover archivo
        if (!move_uploaded_file($file['tmp_name'], $filePath)) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Error al guardar el archivo'
            ]);
            return;
        }
        
        // URL accesible
        $fileUrl = '/backend-php/uploads/images/' . $fileName;
        
        echo json_encode([
            'success' => true,
            'message' => 'Imagen subida exitosamente',
            'data' => [
                'filename' => $fileName,
                'original_name' => $file['name'],
                'url' => $fileUrl,
                'size' => $file['size'],
                'type' => $file['type']
            ]
        ]);
        
    } catch (Exception $e) {
        error_log('❌ Error subiendo imagen: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Error interno del servidor'
        ]);
    }
}

/**
 * POST /api/upload/pdf - Subir PDF
 * Equivalente a Multer para PDFs
 */
function upload_pdf_handler() {
    try {
        // Verificar autenticación
        if (!AuthMiddleware::verificarToken()) {
            return;
        }
        
        // Verificar permisos de upload
        if (!AuthMiddleware::verificarRol(['super_admin', 'direccion_departamental', 'subdireccion_regular', 'subdireccion_alternativa', 'subdireccion_superior'])) {
            return;
        }
        
        // Verificar que se subió un archivo
        if (!isset($_FILES['pdf']) || $_FILES['pdf']['error'] !== UPLOAD_ERR_OK) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'No se recibió ningún archivo o hubo un error en la subida'
            ]);
            return;
        }
        
        $file = $_FILES['pdf'];
        
        // Validar tipo de archivo
        $allowedTypes = explode(',', $_ENV['ALLOWED_PDF_TYPES'] ?? 'application/pdf');
        if (!in_array($file['type'], $allowedTypes)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'Tipo de archivo no permitido. Solo se permiten archivos PDF'
            ]);
            return;
        }
        
        // Validar tamaño
        $maxSize = (int)($_ENV['UPLOAD_MAX_SIZE'] ?? 10485760); // 10MB por defecto
        if ($file['size'] > $maxSize) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'Archivo demasiado grande. Tamaño máximo: ' . formatBytes($maxSize)
            ]);
            return;
        }
        
        // Generar nombre único
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $fileName = time() . '-' . mt_rand(100000000, 999999999) . '.' . $extension;
        
        // Directorio de destino
        $uploadDir = __DIR__ . '/../../uploads/pdf/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $filePath = $uploadDir . $fileName;
        
        // Mover archivo
        if (!move_uploaded_file($file['tmp_name'], $filePath)) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Error al guardar el archivo'
            ]);
            return;
        }
        
        // URL accesible
        $fileUrl = '/backend-php/uploads/pdf/' . $fileName;
        
        echo json_encode([
            'success' => true,
            'message' => 'PDF subido exitosamente',
            'data' => [
                'filename' => $fileName,
                'original_name' => $file['name'],
                'url' => $fileUrl,
                'size' => $file['size'],
                'type' => $file['type']
            ]
        ]);
        
    } catch (Exception $e) {
        error_log('❌ Error subiendo PDF: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Error interno del servidor'
        ]);
    }
}

/**
 * Formatear bytes a formato legible
 */
function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    for ($i = 0; $bytes > 1024; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}
?>