<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Manejar preflight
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
    
    // Extraer información del usuario desde el token JWT
    $authHeader = '';
    $token = null;
    
    // MÉTODO 1: Desde parámetro GET/POST (más compatible con cPanel)
    if (isset($_GET['token'])) {
        $token = $_GET['token'];
        error_log("🔑 Token recibido desde GET parameter");
    } elseif (isset($_POST['token'])) {
        $token = $_POST['token'];
        error_log("🔑 Token recibido desde POST parameter");
    }
    
    // MÉTODO 2: Desde header Authorization (estándar pero puede fallar en cPanel)
    if (!$token) {
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
        }
        
        if (empty($authHeader)) {
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        }
        
        if (empty($authHeader) && isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $authHeader = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }
        
        if (!empty($authHeader) && preg_match('/Bearer\s+(.+)/', $authHeader, $matches)) {
            $token = $matches[1];
            error_log("🔑 Token recibido desde Authorization header");
        }
    }
    
    // Inicializar variables de usuario
    $user_id = null;
    $user_role = null;
    
    if (!empty($token)) {
        error_log("🔑 Token extraído (primeros 30 chars): " . substr($token, 0, 30) . "...");
        
        // Decodificar token simple (base64)
        $decoded = json_decode(base64_decode($token), true);
        error_log("🔓 Decodificación: " . ($decoded ? json_encode($decoded) : "FALLO"));
        
        if ($decoded && isset($decoded['user_id']) && isset($decoded['role'])) {
            $user_id = $decoded['user_id'];
            $user_role = $decoded['role'];
            
            $_SERVER['HTTP_USER_ID'] = $user_id;
            $_SERVER['HTTP_USER_ROLE'] = $user_role;
            
            error_log("🔐 Token decodificado exitosamente: user_id={$user_id}, role={$user_role}");
        } else {
            error_log("⚠️ Token decodificado pero sin user_id o role. Contenido: " . json_encode($decoded));
        }
    } else {
        error_log("⚠️ No se encontró token de autorización (ni en header ni en parámetros)");
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Crear nuevo contenido - manejar tanto JSON como FormData
        $input = [];
        
        if (isset($_POST['titulo'])) {
            // Es FormData
            $input = $_POST;
        } else {
            // Es JSON
            $json_input = json_decode(file_get_contents('php://input'), true);
            if ($json_input) {
                $input = $json_input;
            }
        }
        
        $titulo = $input['titulo'] ?? '';
        $descripcion = $input['contenido'] ?? $input['descripcion'] ?? '';
        $tipo_contenido_raw = $input['tipo'] ?? $input['tipo_contenido'] ?? 'circulares';
        $fecha_publicacion = $input['fecha_publicacion'] ?? date('Y-m-d H:i:s');
        
        // Mapear tipos de contenido del frontend (plural/minúsculas) a valores ENUM (singular/mayúsculas)
        $tipo_map = [
            'noticias' => 'Noticia',
            'noticia' => 'Noticia',
            'eventos' => 'Evento',
            'evento' => 'Evento',
            'circulares' => 'Circular',
            'circular' => 'Circular',
            'comunicados' => 'Comunicado',
            'comunicado' => 'Comunicado',
            'convocatorias' => 'Convocatoria',
            'convocatoria' => 'Convocatoria',
            'instructivos' => 'Instructivo',
            'instructivo' => 'Instructivo'
        ];
        
        $tipo_contenido = $tipo_map[strtolower($tipo_contenido_raw)] ?? 'Circular';
        
        error_log("📝 Tipo recibido: $tipo_contenido_raw -> Tipo convertido: $tipo_contenido");
        
        // Obtener información del usuario desde múltiples fuentes
        $user_role = $_SERVER['HTTP_USER_ROLE'] ?? $input['user_role'] ?? 'direccion_depto';
        $user_id = $_SERVER['HTTP_USER_ID'] ?? $input['user_id'] ?? 2;
        
        // Mapear roles a áreas de origen según la nueva estructura de la BD
        $role_to_area_map = [
            'super_admin' => 'Administración',
            'direccion_depto' => 'Dirección Departamental',
            'subdir_regular' => 'Subdirección Regular',
            'subdir_alternativa' => 'Subdirección Alternativa',
            'subdir_superior' => 'Subdirección Superior',
            // Retrocompatibilidad con nombres antiguos
            'direccion_departamental' => 'Dirección Departamental',
            'subdireccion_regular' => 'Subdirección Regular',
            'subdireccion_alternativa' => 'Subdirección Alternativa', 
            'subdireccion_superior' => 'Subdirección Superior'
        ];
        
        $area_origen = $role_to_area_map[$user_role] ?? 'Dirección Departamental';
        
        // Variables para archivos - ahora soporta múltiples
        $archivos_procesados = [];
        $primer_archivo_nombre = null;
        $primer_archivo_tipo = null;
        $primer_archivo_tamano = null;
        
        // DEBUG: Ver qué archivos llegan
        error_log("=== DEBUG ARCHIVOS ===");
        error_log("$_FILES completo: " . print_r($_FILES, true));
        error_log("Cantidad de claves en \$_FILES: " . count($_FILES));
        
        // Procesar múltiples archivos - soporta tanto 'archivos' como 'archivos[]'
        $files_to_process = null;
        
        if (isset($_FILES['archivos']) && is_array($_FILES['archivos']['name'])) {
            error_log("✅ Detectados archivos en \$_FILES['archivos']");
            $files_to_process = $_FILES['archivos'];
        } elseif (isset($_FILES['archivos_']) && is_array($_FILES['archivos_']['name'])) {
            error_log("✅ Detectados archivos en \$_FILES['archivos_']");
            $files_to_process = $_FILES['archivos_'];
        } else {
            // Buscar cualquier clave que contenga 'archivo'
            foreach ($_FILES as $key => $file_data) {
                error_log("🔍 Revisando clave: $key");
                if (strpos($key, 'archivo') !== false && is_array($file_data) && isset($file_data['name'])) {
                    if (is_array($file_data['name'])) {
                        error_log("✅ Detectados archivos en \$_FILES['$key']");
                        $files_to_process = $file_data;
                        break;
                    }
                }
            }
        }
        
        if ($files_to_process && is_array($files_to_process['name'])) {
            error_log("✅ Procesando archivos múltiples");
            // Múltiples archivos
            $files_count = count($files_to_process['name']);
            error_log("📊 Total de archivos a procesar: $files_count");
            for ($i = 0; $i < $files_count; $i++) {
                if ($files_to_process['error'][$i] === UPLOAD_ERR_OK) {
                    $archivo_info = [
                        'name' => $files_to_process['name'][$i],
                        'type' => $files_to_process['type'][$i],
                        'size' => $files_to_process['size'][$i],
                        'tmp_name' => $files_to_process['tmp_name'][$i]
                    ];
                    $archivos_procesados[] = $archivo_info;
                    error_log("  ✅ Archivo $i procesado: " . $files_to_process['name'][$i]);
                } else {
                    error_log("  ❌ Archivo $i con error: " . $files_to_process['error'][$i]);
                }
            }
        } elseif (isset($_FILES['archivo']) && $_FILES['archivo']['error'] === UPLOAD_ERR_OK) {
            error_log("✅ Detectado archivo único en \$_FILES['archivo']");
            // Archivo único (compatibilidad con versión anterior)
            $archivo_info = [
                'name' => $_FILES['archivo']['name'],
                'type' => $_FILES['archivo']['type'],
                'size' => $_FILES['archivo']['size'],
                'tmp_name' => $_FILES['archivo']['tmp_name']
            ];
            $archivos_procesados[] = $archivo_info;
            error_log("  ✅ Archivo único procesado: " . $_FILES['archivo']['name']);
        } else {
            error_log("⚠️ No se detectaron archivos en \$_FILES");
        }
        
        error_log("📊 Total de archivos procesados: " . count($archivos_procesados));

        // Procesar archivos y subirlos al servidor
        $archivos_guardados = [];
        
        // Usar ruta relativa desde el directorio actual del script
        $base_dir = dirname(__DIR__); // Sube un nivel desde backend-php
        $upload_dir = $base_dir . '/uploads/';
        
        error_log("📂 Directorio base: $base_dir");
        error_log("📂 Directorio uploads: $upload_dir");
        
        // Crear directorio de uploads si no existe
        if (!is_dir($upload_dir)) {
            if (mkdir($upload_dir, 0755, true)) {
                error_log("✅ Directorio uploads creado");
            } else {
                error_log("❌ No se pudo crear directorio uploads");
            }
        }
        
        foreach ($archivos_procesados as $archivo) {
            $archivo_original = $archivo['name'];
            $archivo_tipo = $archivo['type'];
            $archivo_tamano = $archivo['size'];
            
            // Determinar subdirectorio según tipo de archivo
            $extension = strtolower(pathinfo($archivo_original, PATHINFO_EXTENSION));
            $is_image = (strpos($archivo_tipo, 'image/') === 0) || 
                       in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp']);
            
            $subdir = $is_image ? 'images/' : 'pdf/';
            $final_dir = $upload_dir . $subdir;
            
            // Crear subdirectorio si no existe
            if (!is_dir($final_dir)) {
                if (mkdir($final_dir, 0755, true)) {
                    error_log("✅ Subdirectorio $subdir creado");
                } else {
                    error_log("❌ No se pudo crear subdirectorio $subdir");
                }
            }
            
            // Generar nombre único para el archivo
            $nombre_unico = time() . '_' . uniqid() . '.' . $extension;
            $ruta_completa = $final_dir . $nombre_unico;
            
            error_log("📁 Intentando subir archivo a: $ruta_completa");
            error_log("📁 Archivo temporal: " . $archivo['tmp_name']);
            error_log("📁 ¿Archivo temporal existe? " . (file_exists($archivo['tmp_name']) ? 'SÍ' : 'NO'));
            error_log("📁 ¿Directorio escribible? " . (is_writable($final_dir) ? 'SÍ' : 'NO'));
            
            // Mover archivo - SOLO guardar en BD si se sube correctamente
            if (move_uploaded_file($archivo['tmp_name'], $ruta_completa)) {
                // Verificar que el archivo realmente se creó
                if (file_exists($ruta_completa)) {
                    $archivos_guardados[] = [
                        'nombre_original' => $archivo_original,
                        'nombre_archivo' => $nombre_unico,
                        'tipo' => $archivo_tipo,
                        'tamano' => $archivo_tamano,
                        'es_imagen' => $is_image
                    ];
                    error_log("✅ Archivo subido exitosamente: $archivo_original -> $ruta_completa");
                } else {
                    error_log("❌ move_uploaded_file retornó true pero el archivo NO existe: $ruta_completa");
                }
            } else {
                $error_code = error_get_last();
                error_log("❌ Error al subir archivo: $archivo_original");
                error_log("❌ Código de error: " . print_r($error_code, true));
            }
        }
        
        // Para compatibilidad con la tabla actual, usar el primer archivo como principal
        if (!empty($archivos_guardados)) {
            $primer_archivo_nombre = $archivos_guardados[0]['nombre_archivo'];
            $primer_archivo_tipo = $archivos_guardados[0]['tipo'];
            $primer_archivo_tamano = $archivos_guardados[0]['tamano'];
        }
        
        // Log para debug
        error_log("Creando contenido - User ID: $user_id, Role: $user_role, Area: $area_origen, Tipo: $tipo_contenido");
        error_log("Archivos procesados: " . count($archivos_guardados));
        
        // Insertar en la tabla contenidos con todas las columnas necesarias
        $stmt = $pdo->prepare("INSERT INTO contenidos (titulo, descripcion, tipo_contenido, area_origen, usuario_creador_id, fecha_publicacion, activo, destacado, visualizaciones, archivo_nombre, archivo_tipo, archivo_tamano) VALUES (?, ?, ?, ?, ?, ?, 1, 0, 0, ?, ?, ?)");
        $result = $stmt->execute([$titulo, $descripcion, $tipo_contenido, $area_origen, $user_id, $fecha_publicacion, $primer_archivo_nombre, $primer_archivo_tipo, $primer_archivo_tamano]);
        
        if ($result) {
            $new_id = $pdo->lastInsertId();
            
            // Guardar todos los archivos en la tabla archivos_multimedia
            foreach ($archivos_guardados as $archivo_info) {
                // Primero verificar si las columnas existen
                try {
                    $stmt_archivo = $pdo->prepare("
                        INSERT INTO archivos_multimedia 
                        (contenido_id, nombre_original, nombre_archivo, tipo_archivo, tamano_archivo, es_imagen, ruta_archivo) 
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    $ruta = '/uploads/' . ($archivo_info['es_imagen'] ? 'images/' : 'pdf/') . $archivo_info['nombre_archivo'];
                    $stmt_archivo->execute([
                        $new_id,
                        $archivo_info['nombre_original'],
                        $archivo_info['nombre_archivo'],
                        $archivo_info['tipo'],
                        $archivo_info['tamano'],
                        $archivo_info['es_imagen'] ? 1 : 0,
                        $ruta
                    ]);
                } catch (PDOException $e) {
                    // Si falla, intentar sin nombre_original y es_imagen (columnas antiguas)
                    error_log("⚠️ Intentando INSERT con estructura antigua: " . $e->getMessage());
                    $stmt_archivo = $pdo->prepare("
                        INSERT INTO archivos_multimedia 
                        (contenido_id, nombre_archivo, tipo_archivo, tamano_archivo, ruta_archivo) 
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $ruta = '/uploads/' . ($archivo_info['es_imagen'] ? 'images/' : 'pdf/') . $archivo_info['nombre_archivo'];
                    $stmt_archivo->execute([
                        $new_id,
                        $archivo_info['nombre_archivo'],
                        $archivo_info['tipo'],
                        $archivo_info['tamano'],
                        $ruta
                    ]);
                }
            }
            
            // Obtener el contenido recién creado para devolverlo
            $stmt = $pdo->prepare("SELECT id, titulo, descripcion, tipo_contenido, area_origen, fecha_publicacion, activo, destacado, archivo_nombre, archivo_tipo, archivo_tamano FROM contenidos WHERE id = ?");
            $stmt->execute([$new_id]);
            $nuevo_contenido = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Añadir información de archivos adicionales desde archivos_multimedia
            $stmt_archivos = $pdo->prepare("
                SELECT nombre_archivo, nombre_original, tipo_archivo, tamano_archivo, es_imagen, ruta_archivo 
                FROM archivos_multimedia 
                WHERE contenido_id = ?
            ");
            $stmt_archivos->execute([$new_id]);
            $archivos_adicionales = $stmt_archivos->fetchAll(PDO::FETCH_ASSOC);
            
            // Separar imágenes y otros archivos
            $imagenes = array_filter($archivos_adicionales, function($archivo) {
                return isset($archivo['es_imagen']) && $archivo['es_imagen'] == 1;
            });
            $pdfs = array_filter($archivos_adicionales, function($archivo) {
                return !isset($archivo['es_imagen']) || $archivo['es_imagen'] == 0;
            });
            
            // Agregar arrays al contenido
            $nuevo_contenido['imagenes'] = array_values($imagenes);
            $nuevo_contenido['archivos_adicionales'] = array_values($pdfs);
            $nuevo_contenido['total_imagenes'] = count($imagenes);
            $nuevo_contenido['total_archivos'] = count($archivos_adicionales);
            
            echo json_encode([
                'success' => true,
                'message' => 'Contenido creado exitosamente',
                'id' => $new_id,
                'titulo' => $nuevo_contenido['titulo'],
                'contenido' => $nuevo_contenido, // Agregar contenido completo con imagenes
                'data' => $nuevo_contenido, // Mantener compatibilidad
                'archivos' => $archivos_adicionales,
                'total_archivos' => count($archivos_adicionales)
            ]);
        } else {
            throw new Exception('Error al crear el contenido');
        }
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Obtener usuario y rol del token (ya decodificado al inicio del archivo)
        // Usar las variables globales $user_id y $user_role que ya fueron asignadas
        
        error_log("🔍 GET Contenidos - User ID: " . var_export($user_id ?? null, true) . ", Role: " . var_export($user_role ?? null, true));
        
        // PERMITIR ACCESO PÚBLICO SOLO A CONTENIDOS ACTIVOS (sin autenticación)
        $isPublicAccess = !$user_id;
        
        if ($isPublicAccess) {
            error_log("🌐 Acceso público solicitado - devolviendo solo contenidos activos");
        } else if (!$user_id) {
            error_log("❌ PROBLEMA: user_id es NULL - Token no se decodificó correctamente");
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'error' => 'No autorizado - Token inválido',
                'debug' => [
                    'user_id' => $user_id ?? null,
                    'user_role' => $user_role ?? null,
                    'auth_header' => $authHeader ? substr($authHeader, 0, 50) : 'NO_HEADER',
                    'token_extraido' => isset($token) ? substr($token, 0, 30) : 'NO_TOKEN'
                ]
            ]);
            exit;
        }
        
        // Verificar si se solicita un contenido específico por ID
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $pathParts = explode('/', $path);
        $contentId = null;
        
        // Buscar ID en la URL (formato: /contenidos.php/123 o /contenidos.php?id=123)
        if (isset($_GET['id'])) {
            $contentId = $_GET['id'];
        } elseif (count($pathParts) > 1) {
            $lastPart = end($pathParts);
            if (is_numeric($lastPart)) {
                $contentId = $lastPart;
            }
        }
        
        if ($contentId) {
            // Obtener contenido específico por ID
            $stmt = $pdo->prepare("SELECT id, titulo, descripcion, tipo_contenido, area_origen, fecha_publicacion, activo, destacado, archivo_nombre, archivo_tipo, archivo_tamano, usuario_creador_id FROM contenidos WHERE id = ? AND activo = 1");
            $stmt->execute([$contentId]);
            $contenido = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($contenido) {
                // Obtener archivos multimedia (imágenes y PDFs)
                try {
                    $stmt_archivos = $pdo->prepare("
                        SELECT nombre_original, nombre_archivo, tipo_archivo, tamano_archivo, es_imagen, ruta_archivo 
                        FROM archivos_multimedia 
                        WHERE contenido_id = ? 
                        ORDER BY id ASC
                    ");
                    $stmt_archivos->execute([$contentId]);
                    $archivos = $stmt_archivos->fetchAll(PDO::FETCH_ASSOC);
                    
                    // Separar imágenes y otros archivos
                    $imagenes = array_filter($archivos, function($archivo) {
                        return isset($archivo['es_imagen']) && $archivo['es_imagen'] == 1;
                    });
                    $pdfs = array_filter($archivos, function($archivo) {
                        return !isset($archivo['es_imagen']) || $archivo['es_imagen'] == 0;
                    });
                    
                    $contenido['imagenes'] = array_values($imagenes);
                    $contenido['archivos_adicionales'] = array_values($pdfs);
                    $contenido['total_imagenes'] = count($imagenes);
                    $contenido['total_archivos'] = count($archivos);
                    
                } catch (PDOException $e) {
                    // Si falla (tabla no existe o estructura incorrecta), continuar sin archivos
                    error_log("⚠️ Error al obtener archivos multimedia: " . $e->getMessage());
                    $contenido['imagenes'] = [];
                    $contenido['archivos_adicionales'] = [];
                    $contenido['total_imagenes'] = 0;
                    $contenido['total_archivos'] = 0;
                }
                
                echo json_encode([
                    'success' => true,
                    'data' => $contenido
                ]);
            } else {
                http_response_code(404);
                echo json_encode([
                    'success' => false,
                    'error' => 'Contenido no encontrado'
                ]);
            }
        } else {
            // Listar contenidos filtrados por rol
            
            if ($isPublicAccess) {
                // ACCESO PÚBLICO: Mostrar todos los contenidos activos
                $stmt = $pdo->query("SELECT id, titulo, descripcion, tipo_contenido, area_origen, fecha_publicacion, activo, destacado, archivo_nombre, archivo_tipo, archivo_tamano, usuario_creador_id FROM contenidos WHERE activo = 1 ORDER BY fecha_publicacion DESC, id DESC LIMIT 100");
                $contenidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
                error_log("🌐 Acceso público: " . count($contenidos) . " contenidos activos");
            } else {
                error_log("📋 GET Contenidos - User ID: $user_id, Role: $user_role");
                
                if ($user_role === 'super_admin') {
                    // Super admin ve todos los contenidos
                    $stmt = $pdo->query("SELECT id, titulo, descripcion, tipo_contenido, area_origen, fecha_publicacion, activo, destacado, archivo_nombre, archivo_tipo, archivo_tamano, usuario_creador_id FROM contenidos WHERE activo = 1 ORDER BY fecha_publicacion DESC, id DESC LIMIT 100");
                    $contenidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    error_log("✅ Super admin ve todos: " . count($contenidos) . " contenidos");
                } else {
                    // Usuarios normales solo ven SUS contenidos (filtrado por usuario_creador_id)
                    $stmt = $pdo->prepare("SELECT id, titulo, descripcion, tipo_contenido, area_origen, fecha_publicacion, activo, destacado, archivo_nombre, archivo_tipo, archivo_tamano, usuario_creador_id FROM contenidos WHERE activo = 1 AND usuario_creador_id = ? ORDER BY fecha_publicacion DESC, id DESC LIMIT 100");
                    $stmt->execute([$user_id]);
                    $contenidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    error_log("✅ Usuario $user_id ($user_role) ve sus contenidos: " . count($contenidos));
                }
            }
            
            error_log("📋 Total contenidos devueltos: " . count($contenidos));
            
            // Añadir información de archivos multimedia para cada contenido
            foreach ($contenidos as &$contenido) {
                try {
                    // Obtener TODAS las imágenes del contenido
                    $stmt_archivos = $pdo->prepare("
                        SELECT nombre_original, nombre_archivo, tipo_archivo, tamano_archivo, es_imagen, ruta_archivo 
                        FROM archivos_multimedia 
                        WHERE contenido_id = ? 
                        ORDER BY id ASC
                    ");
                    $stmt_archivos->execute([$contenido['id']]);
                    $archivos = $stmt_archivos->fetchAll(PDO::FETCH_ASSOC);
                    
                    // Separar imágenes y otros archivos
                    $imagenes = array_filter($archivos, function($archivo) {
                        return isset($archivo['es_imagen']) && $archivo['es_imagen'] == 1;
                    });
                    $pdfs = array_filter($archivos, function($archivo) {
                        return !isset($archivo['es_imagen']) || $archivo['es_imagen'] == 0;
                    });
                    
                    // Agregar arrays completos de archivos
                    $contenido['imagenes'] = array_values($imagenes);
                    $contenido['archivos_adicionales'] = array_values($pdfs);
                    $contenido['total_imagenes'] = count($imagenes);
                    $contenido['total_archivos'] = count($archivos);
                    
                } catch (PDOException $e) {
                    error_log("⚠️ Error al obtener archivos multimedia: " . $e->getMessage());
                    $contenido['imagenes'] = [];
                    $contenido['archivos_adicionales'] = [];
                    $contenido['total_imagenes'] = 0;
                    $contenido['total_archivos'] = 0;
                }
            }
            unset($contenido); // Romper la referencia
            
            echo json_encode([
                'success' => true,
                'data' => $contenidos
            ]);
        }
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
        // Actualizar contenido existente
        $contentId = $_GET['id'] ?? null;
        
        if (!$contentId) {
            throw new Exception('ID de contenido requerido para actualización');
        }
        
        // Verificar que el contenido existe
        $stmt = $pdo->prepare("SELECT id, usuario_creador_id FROM contenidos WHERE id = ? AND activo = 1");
        $stmt->execute([$contentId]);
        $existingContent = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$existingContent) {
            throw new Exception('Contenido no encontrado');
        }
        
        // Obtener datos del formulario (FormData en PUT se maneja diferente)
        parse_str(file_get_contents('php://input'), $input);
        
        $titulo = $input['titulo'] ?? '';
        $descripcion = $input['descripcion'] ?? '';
        $fecha_publicacion = $input['fecha_publicacion'] ?? date('Y-m-d H:i:s');
        
        if (empty($titulo) || empty($descripcion)) {
            throw new Exception('Título y descripción son requeridos');
        }
        
        // Actualizar el contenido (sin archivos por ahora)
        $stmt = $pdo->prepare("UPDATE contenidos SET titulo = ?, descripcion = ?, fecha_publicacion = ?, fecha_modificacion = NOW() WHERE id = ?");
        $result = $stmt->execute([$titulo, $descripcion, $fecha_publicacion, $contentId]);
        
        if ($result) {
            // Obtener el contenido actualizado
            $stmt = $pdo->prepare("SELECT id, titulo, descripcion, tipo_contenido, area_origen, fecha_publicacion, activo, destacado, archivo_nombre, archivo_tipo, archivo_tamano FROM contenidos WHERE id = ?");
            $stmt->execute([$contentId]);
            $updated_content = $stmt->fetch(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'message' => 'Contenido actualizado exitosamente',
                'data' => $updated_content
            ]);
        } else {
            throw new Exception('Error al actualizar el contenido');
        }
        
    } elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
        // Eliminar contenido
        // Obtener usuario y rol para verificar permisos
        $user_id = $_SERVER['HTTP_USER_ID'] ?? null;
        $user_role = $_SERVER['HTTP_USER_ROLE'] ?? 'usuario';
        
        error_log("🗑️ DELETE - User ID: $user_id, Role: $user_role");
        
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $pathParts = explode('/', $path);
        $contentId = null;
        
        // Buscar ID en la URL (formato: /contenidos.php/123 o /contenidos.php?id=123)
        if (isset($_GET['id'])) {
            $contentId = $_GET['id'];
        } elseif (count($pathParts) > 1) {
            $lastPart = end($pathParts);
            if (is_numeric($lastPart)) {
                $contentId = $lastPart;
            }
        }
        
        if (!$contentId) {
            throw new Exception('ID del contenido requerido para eliminar');
        }
        
        error_log("🗑️ Intentando eliminar contenido ID: $contentId");
        
        // Verificar que el contenido existe y verificar permisos
        $stmt = $pdo->prepare("SELECT id, usuario_creador_id, archivo_nombre FROM contenidos WHERE id = ? AND activo = 1");
        $stmt->execute([$contentId]);
        $contenido = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$contenido) {
            throw new Exception('Contenido no encontrado');
        }
        
        error_log("🗑️ Contenido encontrado, creador_id: {$contenido['usuario_creador_id']}");
        
        // Verificar permisos: super_admin puede eliminar todo, otros solo lo suyo
        if ($user_role !== 'super_admin' && $contenido['usuario_creador_id'] != $user_id) {
            error_log("❌ Permiso denegado - Role: $user_role, Creador: {$contenido['usuario_creador_id']}, User: $user_id");
            http_response_code(403);
            throw new Exception('No tienes permisos para eliminar este contenido');
        }
        
        error_log("✅ Permiso concedido - Role: $user_role");
        
        // Eliminar archivo físico si existe
        if ($contenido['archivo_nombre']) {
            $archivo_nombre = $contenido['archivo_nombre'];
            $extension = strtolower(pathinfo($archivo_nombre, PATHINFO_EXTENSION));
            $subdir = in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp']) ? 'images' : 'pdf';
            $archivo_path = "/home/ddecocha/public_html/web_dde/uploads/{$subdir}/" . $archivo_nombre;
            
            if (file_exists($archivo_path)) {
                unlink($archivo_path);
                error_log("✅ Archivo eliminado: {$archivo_path}");
            }
        }
        
        // Eliminar contenido de la base de datos
        $stmt = $pdo->prepare("DELETE FROM contenidos WHERE id = ?");
        $result = $stmt->execute([$contentId]);
        
        if ($result) {
            echo json_encode([
                'success' => true,
                'message' => 'Contenido eliminado exitosamente'
            ]);
        } else {
            throw new Exception('Error al eliminar el contenido');
        }
        
    } else {
        throw new Exception('Método no soportado');
    }

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>