<?php
/**
 * Servir archivos de manera segura (imágenes y documentos) - Versión actualizada
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

// Validar parámetros
$type = $_GET['type'] ?? '';
$file = $_GET['file'] ?? '';

if (empty($type) || empty($file)) {
    http_response_code(400);
    die('Parámetros faltantes');
}

// Sanitizar nombre del archivo para evitar path traversal
$file = basename($file);

// Determinar directorio según el tipo
$baseDir = __DIR__ . '/uploads/';
if ($type === 'image') {
    $filepath = $baseDir . 'images/' . $file;
} elseif ($type === 'pdf') {
    $filepath = $baseDir . 'pdf/' . $file;
} else {
    http_response_code(400);
    die('Tipo de archivo no válido');
}

// Verificar que el archivo existe
if (!file_exists($filepath)) {
    // Intentar con la ruta absoluta como fallback
    $fallbackPath = "/home/ddecocha/public_html/web_dde/uploads/" . ($type === 'image' ? 'images' : 'pdf') . '/' . $file;
    if (file_exists($fallbackPath)) {
        $filepath = $fallbackPath;
    } else {
        http_response_code(404);
        die('Archivo no encontrado: ' . $filepath);
    }
}

// Determinar MIME type
$fileInfo = pathinfo($filepath);
$extension = strtolower($fileInfo['extension']);

$mimeTypes = [
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif',
    'webp' => 'image/webp',
    'pdf' => 'application/pdf',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
];

$mimeType = $mimeTypes[$extension] ?? 'application/octet-stream';

// Enviar headers apropiados
header('Content-Type: ' . $mimeType);
header('Content-Length: ' . filesize($filepath));
header('Cache-Control: public, max-age=3600');

// Para imágenes, permitir visualización en navegador
if (strpos($mimeType, 'image/') === 0) {
    header('Content-Disposition: inline; filename="' . $file . '"');
} else {
    header('Content-Disposition: attachment; filename="' . $file . '"');
}

// Servir el archivo
readfile($filepath);
exit;
?>