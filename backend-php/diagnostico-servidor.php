<?php
// Script simple para verificar el estado de las imágenes en el servidor
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$resultado = [
    'servidor' => [],
    'base_datos' => [],
    'problemas' => []
];

try {
    // 1. Verificar información del servidor
    $resultado['servidor']['php_version'] = phpversion();
    $resultado['servidor']['upload_max_filesize'] = ini_get('upload_max_filesize');
    $resultado['servidor']['post_max_size'] = ini_get('post_max_size');
    $resultado['servidor']['max_file_uploads'] = ini_get('max_file_uploads');
    
    // 2. Verificar rutas de uploads
    $upload_dir = '/home/ddecocha/public_html/web_dde/uploads/';
    $images_dir = $upload_dir . 'images/';
    $pdf_dir = $upload_dir . 'pdf/';
    
    $resultado['servidor']['upload_dir_exists'] = is_dir($upload_dir);
    $resultado['servidor']['upload_dir_writable'] = is_writable($upload_dir);
    $resultado['servidor']['images_dir_exists'] = is_dir($images_dir);
    $resultado['servidor']['images_dir_writable'] = is_writable($images_dir);
    
    // Contar archivos en el directorio
    if (is_dir($images_dir)) {
        $files = scandir($images_dir);
        $image_files = array_filter($files, function($file) {
            return !in_array($file, ['.', '..']);
        });
        $resultado['servidor']['total_archivos_fisicos'] = count($image_files);
        $resultado['servidor']['archivos_ejemplo'] = array_slice($image_files, 0, 10);
    } else {
        $resultado['problemas'][] = "❌ El directorio $images_dir NO existe";
    }
    
    // 3. Conectar a base de datos
    if (file_exists('.env')) {
        $lines = file('.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
                list($key, $value) = explode('=', $line, 2);
                $_ENV[trim($key)] = trim($value);
            }
        }
    }

    $host = $_ENV['DB_HOST'] ?? 'localhost';
    $dbname = $_ENV['DB_NAME'] ?? 'ddecocha_educacion_cochabamba';
    $username = $_ENV['DB_USER'] ?? 'ddecocha';
    $password = $_ENV['DB_PASSWORD'] ?? '';
    
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $resultado['base_datos']['conexion'] = '✅ Conectado';
    
    // Verificar tabla archivos_multimedia
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM archivos_multimedia");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $resultado['base_datos']['total_registros_archivos_multimedia'] = $row['total'];
    
    if ($row['total'] == 0) {
        $resultado['problemas'][] = "⚠️ La tabla archivos_multimedia está VACÍA - Las imágenes NO se están guardando en la BD";
    }
    
    // Obtener últimos 10 registros
    $stmt = $pdo->query("
        SELECT id, contenido_id, nombre_original, nombre_archivo, es_imagen, ruta_archivo 
        FROM archivos_multimedia 
        ORDER BY id DESC 
        LIMIT 10
    ");
    $resultado['base_datos']['ultimos_registros'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Contar imágenes por contenido
    $stmt = $pdo->query("
        SELECT contenido_id, COUNT(*) as total 
        FROM archivos_multimedia 
        GROUP BY contenido_id 
        HAVING COUNT(*) > 1
        ORDER BY total DESC
    ");
    $resultado['base_datos']['contenidos_con_multiples_imagenes'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Verificar contenidos
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM contenidos");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $resultado['base_datos']['total_contenidos'] = $row['total'];
    
    // 4. Diagnóstico
    $resultado['diagnostico'] = [];
    
    if ($resultado['base_datos']['total_registros_archivos_multimedia'] == 0) {
        $resultado['diagnostico'][] = "🔴 PROBLEMA CRÍTICO: No hay imágenes guardadas en archivos_multimedia";
        $resultado['diagnostico'][] = "→ Las imágenes NO se están insertando en la base de datos";
        $resultado['diagnostico'][] = "→ Revisar el código de inserción en contenidos.php";
    } elseif (empty($resultado['base_datos']['contenidos_con_multiples_imagenes'])) {
        $resultado['diagnostico'][] = "🟡 ADVERTENCIA: Hay imágenes pero ningún contenido tiene más de 1 imagen";
        $resultado['diagnostico'][] = "→ El problema está en guardar MÚLTIPLES imágenes";
        $resultado['diagnostico'][] = "→ Solo se está guardando la primera imagen";
    } else {
        $resultado['diagnostico'][] = "✅ Hay contenidos con múltiples imágenes en la BD";
        $resultado['diagnostico'][] = "→ El problema puede estar en la visualización, no en el guardado";
    }
    
    // Verificar discrepancia entre archivos físicos y BD
    $archivos_fisicos = $resultado['servidor']['total_archivos_fisicos'] ?? 0;
    $archivos_bd = $resultado['base_datos']['total_registros_archivos_multimedia'];
    
    if ($archivos_fisicos > $archivos_bd) {
        $diferencia = $archivos_fisicos - $archivos_bd;
        $resultado['diagnostico'][] = "⚠️ Hay $diferencia archivo(s) físico(s) SIN registro en la BD";
        $resultado['diagnostico'][] = "→ Los archivos se están subiendo al servidor pero NO a la base de datos";
    } elseif ($archivos_bd > $archivos_fisicos) {
        $diferencia = $archivos_bd - $archivos_fisicos;
        $resultado['diagnostico'][] = "⚠️ Hay $diferencia registro(s) en BD SIN archivo físico";
        $resultado['diagnostico'][] = "→ Los archivos se borraron del servidor pero quedan en la BD";
    } else {
        $resultado['diagnostico'][] = "✅ Los archivos físicos coinciden con los registros de BD";
    }
    
    $resultado['success'] = true;
    
} catch (PDOException $e) {
    $resultado['success'] = false;
    $resultado['error'] = 'Error de base de datos: ' . $e->getMessage();
} catch (Exception $e) {
    $resultado['success'] = false;
    $resultado['error'] = 'Error general: ' . $e->getMessage();
}

echo json_encode($resultado, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
