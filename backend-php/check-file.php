<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

$filename = $_GET['file'] ?? '';
$type = $_GET['type'] ?? 'image';

if (empty($filename)) {
    echo json_encode(['exists' => false, 'error' => 'No filename provided']);
    exit;
}

// Sanitizar nombre del archivo
$filename = basename($filename);

// Rutas posibles donde buscar el archivo
$possiblePaths = [
    __DIR__ . "/../uploads/images/{$filename}",
    __DIR__ . "/../uploads/pdf/{$filename}",
    "/home/ddecocha/public_html/web_dde/uploads/images/{$filename}",
    "/home/ddecocha/public_html/web_dde/uploads/pdf/{$filename}"
];

$foundPath = null;
foreach ($possiblePaths as $path) {
    if (file_exists($path)) {
        $foundPath = $path;
        break;
    }
}

if ($foundPath) {
    // Determinar la URL correcta para acceder al archivo
    $webPath = '';
    if (strpos($foundPath, __DIR__ . '/../') === 0) {
        // Archivo en directorio local relativo
        $webPath = str_replace(__DIR__ . '/../', '', $foundPath);
        $webPath = str_replace('\\', '/', $webPath);
    } else {
        // Archivo en directorio absoluto del servidor - usar serve-file.php
        $webPath = "serve-file.php?type={$type}&file=" . urlencode($filename);
    }
    
    echo json_encode([
        'exists' => true,
        'path' => $foundPath,
        'webPath' => $webPath,
        'size' => filesize($foundPath),
        'type' => mime_content_type($foundPath)
    ]);
} else {
    echo json_encode([
        'exists' => false,
        'searchedPaths' => $possiblePaths,
        'filename' => $filename
    ]);
}
?>