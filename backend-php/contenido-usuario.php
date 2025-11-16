<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    // Cargar variables de entorno
    if (file_exists('.env')) {
        $lines = file('.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
                list($key, $value) = explode('=', $line, 2);
                $_ENV[trim($key)] = trim($value);
            }
        }
    }

    // Conectar a la base de datos
    $host = $_ENV['DB_HOST'] ?? 'localhost';
    $dbname = $_ENV['DB_NAME'] ?? 'ddecocha_educacion_cochabamba';
    $username = $_ENV['DB_USER'] ?? 'ddecocha';
    $password = $_ENV['DB_PASSWORD'] ?? '';
    
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Obtener parámetros
    $role = $_GET['role'] ?? '';
    $user_id = $_GET['user_id'] ?? '';

    error_log("=== CONTENIDO-USUARIO DEBUG ===");
    error_log("Role recibido: '$role'");
    error_log("User ID recibido: '$user_id'");

    // Lógica corregida: priorizar el rol sobre el user_id
    if ($role === 'super_admin') {
        // Super admin ve TODOS los contenidos con información del autor
        error_log("Super Admin detectado - mostrando TODOS los contenidos con datos de autor");
        $stmt = $pdo->query("
            SELECT 
                c.id, c.titulo, c.descripcion, c.tipo_contenido, c.area_origen, 
                c.fecha_publicacion, c.activo, c.destacado, c.archivo_nombre, 
                c.archivo_tipo, c.archivo_tamano, c.usuario_creador_id,
                u.nombre_completo as autor_nombre, u.rol as autor_rol
            FROM contenidos c 
            LEFT JOIN usuarios u ON c.usuario_creador_id = u.id 
            WHERE c.activo = 1 
            ORDER BY c.fecha_publicacion DESC, c.id DESC 
            LIMIT 100
        ");
    } else if ($role) {
        // Filtrar por área según el rol - mapeo correcto con la base de datos
        $area_map = [
            'direccion_depto' => 'direccion_departamental',  // Mapeo correcto
            'direccion_departamental' => 'direccion_departamental',
            'subdireccion_regular' => 'subdireccion_regular',
            'subdireccion_alternativa' => 'subdireccion_alternativa',
            'subdireccion_superior' => 'subdireccion_superior'
        ];
        
        $area = $area_map[$role] ?? 'direccion_departamental';
        
        error_log("Area determinada: '$area' para rol: '$role'");
        
        // Mostrar solo contenido del área específica del usuario (no el público)
        error_log("Ejecutando consulta para area: '$area'");
        $stmt = $pdo->prepare("SELECT id, titulo, descripcion, tipo_contenido, area_origen, fecha_publicacion, activo, destacado, archivo_nombre, archivo_tipo, archivo_tamano FROM contenidos WHERE area_origen = ? AND activo = 1 ORDER BY fecha_publicacion DESC, id DESC LIMIT 50");
        $stmt->execute([$area]);
    } else if ($user_id) {
        // Solo si no hay rol, buscar por user_id específico
        error_log("Consultando por user_id específico: $user_id");
        $stmt = $pdo->prepare("SELECT id, titulo, descripcion, tipo_contenido, area_origen, fecha_publicacion, activo, destacado, archivo_nombre, archivo_tipo, archivo_tamano FROM contenidos WHERE usuario_creador_id = ? AND activo = 1 ORDER BY fecha_publicacion DESC, id DESC");
        $stmt->execute([$user_id]);
    } else {
        // Todos los contenidos públicos como fallback
        error_log("Consultando TODOS los contenidos públicos (fallback)");
        $stmt = $pdo->query("SELECT id, titulo, descripcion, tipo_contenido, area_origen, fecha_publicacion, activo, destacado, archivo_nombre, archivo_tipo, archivo_tamano FROM contenidos WHERE activo = 1 ORDER BY fecha_publicacion DESC, id DESC LIMIT 50");
    }
    
    $contenidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Para cada contenido, obtener sus imágenes de archivos_multimedia
    foreach ($contenidos as &$contenido) {
        // Buscar todas las imágenes relacionadas con este contenido
        $stmtImagenes = $pdo->prepare("
            SELECT nombre_archivo, nombre_original, ruta_archivo 
            FROM archivos_multimedia 
            WHERE contenido_id = ? AND es_imagen = 1 
            ORDER BY id ASC
        ");
        $stmtImagenes->execute([$contenido['id']]);
        $imagenes = $stmtImagenes->fetchAll(PDO::FETCH_ASSOC);
        
        // Agregar las imágenes al contenido
        if (!empty($imagenes)) {
            // Crear un array con los nombres de archivo
            $imagenesNombres = array_map(function($img) {
                return $img['nombre_archivo'];
            }, $imagenes);
            
            // Agregar como string separado por comas (para compatibilidad)
            $contenido['imagen'] = implode(',', $imagenesNombres);
            
            // También agregar como array para mayor flexibilidad
            $contenido['imagenes'] = $imagenes;
            $contenido['total_imagenes'] = count($imagenes);
        } else {
            $contenido['imagen'] = '';
            $contenido['imagenes'] = [];
            $contenido['total_imagenes'] = 0;
        }
    }
    unset($contenido); // Romper la referencia
    
    error_log("Contenidos encontrados: " . count($contenidos));
    error_log("Contenidos con imágenes: " . json_encode($contenidos));
    error_log("=== FIN DEBUG ===");
    
    echo json_encode([
        'success' => true,
        'data' => $contenidos,
        'count' => count($contenidos)
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>