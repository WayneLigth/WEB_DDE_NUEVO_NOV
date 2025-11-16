<?php
header('Content-Type: application/json');

$base_dir = __DIR__ . '/..';
$uploads_dir = $base_dir . '/uploads';
$images_dir = $uploads_dir . '/images';

$resultado = [
    'base_dir' => $base_dir,
    'uploads_dir' => $uploads_dir,
    'images_dir' => $images_dir,
    'uploads_exists' => is_dir($uploads_dir),
    'uploads_writable' => is_writable($uploads_dir),
    'uploads_permissions' => substr(sprintf('%o', fileperms($uploads_dir)), -4),
    'images_exists' => is_dir($images_dir),
    'images_writable' => is_writable($images_dir),
    'images_permissions' => substr(sprintf('%o', fileperms($images_dir)), -4),
    'php_user' => get_current_user(),
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size'),
];

// Listar archivos en la carpeta
if (is_dir($images_dir)) {
    $files = scandir($images_dir);
    $resultado['archivos_en_carpeta'] = array_values(array_diff($files, ['.', '..']));
    $resultado['total_archivos'] = count($resultado['archivos_en_carpeta']);
}

// Test de escritura
$test_file = $images_dir . '/test_' . time() . '.txt';
$write_test = @file_put_contents($test_file, 'test');
$resultado['test_escritura'] = $write_test !== false;

if ($write_test !== false) {
    $resultado['test_file_created'] = $test_file;
    @unlink($test_file); // Eliminar archivo de prueba
}

echo json_encode($resultado, JSON_PRETTY_PRINT);
