<?php
/**
 * Test simple de escritura de archivos
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Test de Uploads - Diagnóstico Completo</h1>";

// 1. Información del script actual
echo "<h2>1. Ubicación del Script</h2>";
echo "<pre>";
echo "Script actual: " . __FILE__ . "\n";
echo "Directorio actual: " . __DIR__ . "\n";
echo "Directorio padre: " . dirname(__DIR__) . "\n";
echo "DOCUMENT_ROOT: " . ($_SERVER['DOCUMENT_ROOT'] ?? 'N/A') . "\n";
echo "SCRIPT_FILENAME: " . ($_SERVER['SCRIPT_FILENAME'] ?? 'N/A') . "\n";
echo "</pre>";

// 2. Rutas que se están usando
echo "<h2>2. Rutas Calculadas</h2>";
$base_dir = dirname(__DIR__);
$upload_dir = $base_dir . '/uploads/';
$images_dir = $upload_dir . 'images/';

echo "<pre>";
echo "Base dir: $base_dir\n";
echo "Upload dir: $upload_dir\n";
echo "Images dir: $images_dir\n";
echo "</pre>";

// 3. Verificar existencia y permisos
echo "<h2>3. Verificación de Directorios</h2>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Ruta</th><th>Existe</th><th>Es directorio</th><th>Escribible</th><th>Permisos</th></tr>";

$dirs_to_check = [
    'Base' => $base_dir,
    'Uploads' => $upload_dir,
    'Images' => $images_dir,
];

foreach ($dirs_to_check as $label => $dir) {
    $exists = file_exists($dir);
    $is_dir = is_dir($dir);
    $writable = is_writable($dir);
    $perms = $exists ? substr(sprintf('%o', fileperms($dir)), -4) : 'N/A';
    
    echo "<tr>";
    echo "<td>$label: $dir</td>";
    echo "<td>" . ($exists ? '✅ Sí' : '❌ No') . "</td>";
    echo "<td>" . ($is_dir ? '✅ Sí' : '❌ No') . "</td>";
    echo "<td>" . ($writable ? '✅ Sí' : '❌ No') . "</td>";
    echo "<td>$perms</td>";
    echo "</tr>";
}
echo "</table>";

// 4. Listar archivos existentes
echo "<h2>4. Archivos en Images</h2>";
if (is_dir($images_dir)) {
    $files = scandir($images_dir);
    $files = array_diff($files, ['.', '..']);
    
    if (empty($files)) {
        echo "<p style='color: orange;'>⚠️ El directorio está vacío</p>";
    } else {
        echo "<ul>";
        foreach ($files as $file) {
            $filepath = $images_dir . $file;
            $size = filesize($filepath);
            echo "<li>$file (" . round($size/1024, 2) . " KB)</li>";
        }
        echo "</ul>";
    }
} else {
    echo "<p style='color: red;'>❌ El directorio images no existe</p>";
}

// 5. Test de escritura
echo "<h2>5. Test de Escritura</h2>";
$test_file = $images_dir . 'test_' . time() . '.txt';
$test_content = "Test de escritura: " . date('Y-m-d H:i:s');

if (!is_dir($images_dir)) {
    echo "<p>Intentando crear directorio images...</p>";
    if (mkdir($images_dir, 0755, true)) {
        echo "<p style='color: green;'>✅ Directorio creado exitosamente</p>";
    } else {
        echo "<p style='color: red;'>❌ No se pudo crear el directorio</p>";
        echo "<pre>" . print_r(error_get_last(), true) . "</pre>";
    }
}

$bytes = @file_put_contents($test_file, $test_content);

if ($bytes !== false) {
    echo "<p style='color: green;'>✅ Archivo de prueba creado exitosamente</p>";
    echo "<p>Ruta: $test_file</p>";
    echo "<p>Bytes escritos: $bytes</p>";
    echo "<p>¿Existe?: " . (file_exists($test_file) ? '✅ Sí' : '❌ No') . "</p>";
    
    // Leer contenido
    $read_content = file_get_contents($test_file);
    echo "<p>Contenido leído: $read_content</p>";
    
    // Limpiar
    @unlink($test_file);
    echo "<p>Archivo de prueba eliminado</p>";
} else {
    echo "<p style='color: red;'>❌ No se pudo escribir el archivo de prueba</p>";
    $error = error_get_last();
    echo "<pre>" . print_r($error, true) . "</pre>";
}

// 6. Configuración PHP
echo "<h2>6. Configuración PHP de Uploads</h2>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Configuración</th><th>Valor</th></tr>";
$php_settings = [
    'file_uploads' => ini_get('file_uploads') ? 'Habilitado' : 'Deshabilitado',
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size'),
    'max_file_uploads' => ini_get('max_file_uploads'),
    'upload_tmp_dir' => ini_get('upload_tmp_dir') ?: sys_get_temp_dir(),
    'memory_limit' => ini_get('memory_limit'),
];

foreach ($php_settings as $key => $value) {
    echo "<tr><td>$key</td><td>$value</td></tr>";
}
echo "</table>";

// 7. Test de tmp_dir
echo "<h2>7. Verificación de Directorio Temporal</h2>";
$tmp_dir = ini_get('upload_tmp_dir') ?: sys_get_temp_dir();
echo "<p>Directorio temporal: $tmp_dir</p>";
echo "<p>¿Existe?: " . (is_dir($tmp_dir) ? '✅ Sí' : '❌ No') . "</p>";
echo "<p>¿Escribible?: " . (is_writable($tmp_dir) ? '✅ Sí' : '❌ No') . "</p>";

echo "<hr>";
echo "<p><strong>Diagnóstico completado: " . date('Y-m-d H:i:s') . "</strong></p>";
