<?php
/**
 * Script de diagnóstico para verificar configuración de uploads
 */

// Rutas a verificar
$paths = [
    'Ruta actual del script' => __FILE__,
    'Directorio actual' => __DIR__,
    'Directorio raíz (../..)' => realpath(__DIR__ . '/../..'),
    'Uploads images (relativo)' => __DIR__ . '/../../uploads/images/',
    'Uploads images (realpath)' => realpath(__DIR__ . '/../../uploads/images/'),
    'Document Root' => $_SERVER['DOCUMENT_ROOT'] ?? 'N/A',
];

// Verificar permisos y existencia
$results = [];
foreach ($paths as $label => $path) {
    $info = [
        'path' => $path,
        'exists' => file_exists($path),
        'is_dir' => is_dir($path),
        'is_writable' => is_writable($path),
        'permissions' => file_exists($path) ? substr(sprintf('%o', fileperms($path)), -4) : 'N/A',
    ];
    
    if (is_dir($path)) {
        $info['files_count'] = count(scandir($path)) - 2; // Excluir . y ..
    }
    
    $results[$label] = $info;
}

// Verificar configuración PHP
$phpConfig = [
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size'),
    'max_file_uploads' => ini_get('max_file_uploads'),
    'file_uploads' => ini_get('file_uploads') ? 'Enabled' : 'Disabled',
    'upload_tmp_dir' => ini_get('upload_tmp_dir') ?: sys_get_temp_dir(),
    'temp_dir_writable' => is_writable(ini_get('upload_tmp_dir') ?: sys_get_temp_dir()),
];

// Intentar crear archivo de prueba
$testFile = __DIR__ . '/../../uploads/images/test_' . time() . '.txt';
$writeTest = @file_put_contents($testFile, 'Test upload: ' . date('Y-m-d H:i:s'));
$writeResult = [
    'success' => $writeTest !== false,
    'bytes_written' => $writeTest,
    'file_exists' => file_exists($testFile),
    'error' => error_get_last(),
];

// Limpiar archivo de prueba
if ($writeTest !== false && file_exists($testFile)) {
    @unlink($testFile);
}

// Output JSON
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'timestamp' => date('Y-m-d H:i:s'),
    'paths' => $results,
    'php_config' => $phpConfig,
    'write_test' => $writeResult,
    'server_info' => [
        'PHP_VERSION' => PHP_VERSION,
        'SERVER_SOFTWARE' => $_SERVER['SERVER_SOFTWARE'] ?? 'N/A',
        'SCRIPT_FILENAME' => $_SERVER['SCRIPT_FILENAME'] ?? 'N/A',
    ],
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
