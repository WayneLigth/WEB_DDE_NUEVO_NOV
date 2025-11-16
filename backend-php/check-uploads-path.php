<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

echo json_encode([
    'script_location' => __FILE__,
    'script_dir' => __DIR__,
    'parent_dir' => dirname(__DIR__),
    'uploads_path' => dirname(__DIR__) . '/uploads/',
    'images_path' => dirname(__DIR__) . '/uploads/images/',
    'uploads_exists' => is_dir(dirname(__DIR__) . '/uploads/'),
    'images_exists' => is_dir(dirname(__DIR__) . '/uploads/images/'),
    'uploads_writable' => is_writable(dirname(__DIR__) . '/uploads/'),
    'images_writable' => is_writable(dirname(__DIR__) . '/uploads/images/'),
    'uploads_permissions' => is_dir(dirname(__DIR__) . '/uploads/') ? substr(sprintf('%o', fileperms(dirname(__DIR__) . '/uploads/')), -4) : 'N/A',
    'images_permissions' => is_dir(dirname(__DIR__) . '/uploads/images/') ? substr(sprintf('%o', fileperms(dirname(__DIR__) . '/uploads/images/')), -4) : 'N/A',
    'images_count' => is_dir(dirname(__DIR__) . '/uploads/images/') ? count(glob(dirname(__DIR__) . '/uploads/images/*')) : 0,
    'sample_images' => is_dir(dirname(__DIR__) . '/uploads/images/') ? array_slice(scandir(dirname(__DIR__) . '/uploads/images/'), 0, 5) : []
], JSON_PRETTY_PRINT);
?>
