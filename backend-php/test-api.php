<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

echo json_encode([
    'success' => true,
    'message' => '✅ API funcionando correctamente',
    'timestamp' => date('Y-m-d H:i:s'),
    'script_path' => __FILE__,
    'files_exist' => [
        'contenidos.php' => file_exists(__DIR__ . '/contenidos.php'),
        'auth-login.php' => file_exists(__DIR__ . '/auth-login.php'),
    ],
    'current_dir' => __DIR__
], JSON_PRETTY_PRINT);
