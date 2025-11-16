<?php
/**
 * Script para migrar imágenes del campo archivo_nombre a la tabla archivos_multimedia
 */

require_once 'src/Database.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $db = new Database();
    $pdo = $db->getConnection();
    
    echo "🔄 Iniciando migración de imágenes...\n\n";
    
    // 1. Verificar si la tabla archivos_multimedia existe
    $stmt = $pdo->query("SHOW TABLES LIKE 'archivos_multimedia'");
    $tableExists = $stmt->fetch();
    
    if (!$tableExists) {
        echo "❌ La tabla archivos_multimedia no existe. Creándola...\n";
        
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS archivos_multimedia (
                id INT AUTO_INCREMENT PRIMARY KEY,
                contenido_id INT NOT NULL,
                nombre_original VARCHAR(255) NOT NULL,
                nombre_archivo VARCHAR(255) NOT NULL,
                tipo_archivo VARCHAR(100) NOT NULL,
                tamano_archivo INT NOT NULL,
                es_imagen TINYINT(1) DEFAULT 1,
                ruta_archivo VARCHAR(500) NOT NULL,
                fecha_subida TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (contenido_id) REFERENCES contenidos(id) ON DELETE CASCADE
            )
        ");
        
        echo "✅ Tabla archivos_multimedia creada exitosamente\n\n";
    } else {
        echo "✅ La tabla archivos_multimedia ya existe\n\n";
    }
    
    // 2. Obtener todos los contenidos que tienen archivo_nombre
    $stmt = $pdo->query("
        SELECT id, archivo_nombre, archivo_tipo, archivo_tamano 
        FROM contenidos 
        WHERE archivo_nombre IS NOT NULL AND archivo_nombre != ''
    ");
    $contenidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "📊 Encontrados " . count($contenidos) . " contenidos con archivos\n\n";
    
    $migrados = 0;
    $errores = 0;
    
    foreach ($contenidos as $contenido) {
        $contenidoId = $contenido['id'];
        $archivosString = $contenido['archivo_nombre'];
        
        // Verificar si ya tiene registros en archivos_multimedia
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM archivos_multimedia WHERE contenido_id = ?");
        $stmt->execute([$contenidoId]);
        $yaExiste = $stmt->fetchColumn();
        
        if ($yaExiste > 0) {
            echo "⏭️  Contenido ID {$contenidoId}: Ya tiene {$yaExiste} archivo(s) en archivos_multimedia. Saltando...\n";
            continue;
        }
        
        // Separar archivos por coma
        $archivos = explode(',', $archivosString);
        
        echo "🔄 Contenido ID {$contenidoId}: Migrando " . count($archivos) . " archivo(s)...\n";
        
        foreach ($archivos as $archivo) {
            $archivo = trim($archivo);
            
            if (empty($archivo)) {
                continue;
            }
            
            try {
                // Determinar si es imagen o PDF
                $extension = strtolower(pathinfo($archivo, PATHINFO_EXTENSION));
                $esImagen = in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                
                // Obtener tamaño del archivo si existe
                $rutaArchivo = __DIR__ . '/../uploads/images/' . $archivo;
                $tamano = file_exists($rutaArchivo) ? filesize($rutaArchivo) : ($contenido['archivo_tamano'] ?: 0);
                
                // Insertar en archivos_multimedia
                $stmt = $pdo->prepare("
                    INSERT INTO archivos_multimedia 
                    (contenido_id, nombre_original, nombre_archivo, tipo_archivo, tamano_archivo, es_imagen, ruta_archivo) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $contenidoId,
                    $archivo, // nombre_original
                    $archivo, // nombre_archivo
                    $contenido['archivo_tipo'] ?: ($esImagen ? 'image/jpeg' : 'application/pdf'),
                    $tamano,
                    $esImagen ? 1 : 0,
                    'uploads/images/' . $archivo
                ]);
                
                echo "   ✅ Migrado: {$archivo}\n";
                $migrados++;
                
            } catch (Exception $e) {
                echo "   ❌ Error al migrar {$archivo}: " . $e->getMessage() . "\n";
                $errores++;
            }
        }
        
        echo "\n";
    }
    
    echo "\n" . str_repeat("=", 50) . "\n";
    echo "✅ Migración completada!\n";
    echo "📊 Total archivos migrados: {$migrados}\n";
    echo "❌ Errores: {$errores}\n";
    echo str_repeat("=", 50) . "\n\n";
    
    // 3. Verificar resultado
    $stmt = $pdo->query("SELECT COUNT(*) FROM archivos_multimedia");
    $totalRegistros = $stmt->fetchColumn();
    
    echo "📊 Total de registros en archivos_multimedia: {$totalRegistros}\n\n";
    
    // 4. Mostrar algunos ejemplos
    $stmt = $pdo->query("
        SELECT c.id, c.titulo, COUNT(a.id) as num_archivos
        FROM contenidos c
        LEFT JOIN archivos_multimedia a ON c.id = a.contenido_id
        GROUP BY c.id
        HAVING num_archivos > 0
        ORDER BY c.id DESC
        LIMIT 10
    ");
    $ejemplos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "📋 Ejemplos de contenidos con archivos:\n";
    foreach ($ejemplos as $ejemplo) {
        echo "   • ID {$ejemplo['id']}: {$ejemplo['titulo']} - {$ejemplo['num_archivos']} archivo(s)\n";
    }
    
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}
