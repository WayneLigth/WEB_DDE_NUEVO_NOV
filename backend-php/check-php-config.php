<?php
/**
 * Script para verificar y ajustar la configuración de PHP para subir hasta 10 imágenes
 */

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>⚙️ Configuración PHP - Múltiples Imágenes</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 1000px;
            margin: 30px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 { color: #333; }
        .config-item {
            background: #f8f9fa;
            padding: 15px;
            margin: 10px 0;
            border-radius: 5px;
            border-left: 4px solid #007bff;
        }
        .ok { border-left-color: #28a745; background: #d4edda; }
        .warning { border-left-color: #ffc107; background: #fff3cd; }
        .error { border-left-color: #dc3545; background: #f8d7da; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border: 1px solid #ddd;
        }
        th {
            background: #007bff;
            color: white;
        }
        tr:nth-child(even) { background: #f8f9fa; }
        .code {
            background: #263238;
            color: #aed581;
            padding: 20px;
            border-radius: 5px;
            overflow-x: auto;
            font-family: monospace;
            font-size: 14px;
            margin: 20px 0;
        }
        .recommendation {
            background: #e7f3ff;
            border: 2px solid #2196F3;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>⚙️ Configuración PHP para Múltiples Imágenes</h1>
        <p><strong>Objetivo:</strong> Permitir subir hasta 10 imágenes (máx 2MB cada una) por contenido</p>

        <h2>📊 Configuración Actual</h2>
        
        <?php
        $config = [
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size'),
            'max_file_uploads' => ini_get('max_file_uploads'),
            'memory_limit' => ini_get('memory_limit'),
            'max_execution_time' => ini_get('max_execution_time'),
            'max_input_time' => ini_get('max_input_time')
        ];

        // Convertir a bytes para comparación
        function parse_size($size) {
            $unit = preg_replace('/[^bkmgtpezy]/i', '', $size);
            $size = preg_replace('/[^0-9\.]/', '', $size);
            if ($unit) {
                return round($size * pow(1024, stripos('bkmgtpezy', $unit[0])));
            }
            return round($size);
        }

        $upload_max_bytes = parse_size($config['upload_max_filesize']);
        $post_max_bytes = parse_size($config['post_max_size']);
        $max_uploads = (int)$config['max_file_uploads'];

        // Calcular capacidad total
        $capacidad_total_mb = ($post_max_bytes / 1024 / 1024);
        $max_size_por_imagen_mb = ($upload_max_bytes / 1024 / 1024);
        $imagenes_que_caben = floor($post_max_bytes / $upload_max_bytes);
        ?>

        <table>
            <thead>
                <tr>
                    <th>Configuración</th>
                    <th>Valor Actual</th>
                    <th>Recomendado</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>upload_max_filesize</strong><br><small>Tamaño máximo por archivo</small></td>
                    <td><?php echo $config['upload_max_filesize']; ?></td>
                    <td>5M o más</td>
                    <td><?php echo $upload_max_bytes >= 5*1024*1024 ? '✅ OK' : '⚠️ Muy bajo'; ?></td>
                </tr>
                <tr>
                    <td><strong>post_max_size</strong><br><small>Tamaño total del POST</small></td>
                    <td><?php echo $config['post_max_size']; ?></td>
                    <td>50M o más</td>
                    <td><?php echo $post_max_bytes >= 50*1024*1024 ? '✅ OK' : '⚠️ Muy bajo'; ?></td>
                </tr>
                <tr>
                    <td><strong>max_file_uploads</strong><br><small>Cantidad máxima de archivos</small></td>
                    <td><?php echo $config['max_file_uploads']; ?></td>
                    <td>10 o más</td>
                    <td><?php echo $max_uploads >= 10 ? '✅ OK' : '⚠️ Muy bajo'; ?></td>
                </tr>
                <tr>
                    <td><strong>memory_limit</strong></td>
                    <td><?php echo $config['memory_limit']; ?></td>
                    <td>128M o más</td>
                    <td>ℹ️ Info</td>
                </tr>
            </tbody>
        </table>

        <h2>🔍 Análisis</h2>

        <?php
        $problemas = [];
        $ok = true;

        if ($upload_max_bytes < 2*1024*1024) {
            $problemas[] = "❌ <strong>upload_max_filesize muy bajo:</strong> Solo permite archivos de {$config['upload_max_filesize']}, debería ser al menos 5M";
            $ok = false;
        }

        if ($post_max_bytes < 50*1024*1024) {
            $problemas[] = "❌ <strong>post_max_size muy bajo:</strong> Solo permite {$config['post_max_size']} total, debería ser al menos 50M para 10 imágenes";
            $ok = false;
        }

        if ($max_uploads < 10) {
            $problemas[] = "❌ <strong>max_file_uploads muy bajo:</strong> Solo permite $max_uploads archivos, debería ser al menos 10";
            $ok = false;
        }

        if ($imagenes_que_caben < 10) {
            $problemas[] = "⚠️ <strong>Capacidad insuficiente:</strong> Con la configuración actual solo caben aproximadamente $imagenes_que_caben imagen(es) de {$config['upload_max_filesize']} cada una";
            $ok = false;
        }

        if ($ok) {
            echo '<div class="config-item ok">';
            echo '<h3>✅ Configuración Correcta</h3>';
            echo '<p>Tu servidor está configurado para permitir hasta ' . $max_uploads . ' archivos con un máximo de ' . $config['post_max_size'] . ' total.</p>';
            echo '<p>Puedes subir hasta 10 imágenes sin problemas.</p>';
            echo '</div>';
        } else {
            echo '<div class="config-item error">';
            echo '<h3>❌ Problemas Detectados</h3>';
            foreach ($problemas as $problema) {
                echo '<p>' . $problema . '</p>';
            }
            echo '</div>';
        }
        ?>

        <div class="recommendation">
            <h3>💡 Cómo Arreglar (vía cPanel)</h3>
            
            <h4>Opción 1: Crear/Editar archivo .htaccess</h4>
            <p>En cPanel, ve a <strong>Administrador de Archivos</strong> → <code>/public_html/web_dde/</code></p>
            <p>Crea o edita el archivo <code>.htaccess</code> y agrega estas líneas:</p>
            
            <div class="code">php_value upload_max_filesize 10M
php_value post_max_size 100M
php_value max_file_uploads 10
php_value max_execution_time 300
php_value max_input_time 300
php_value memory_limit 256M</div>

            <h4>Opción 2: Crear archivo php.ini</h4>
            <p>Si .htaccess no funciona, crea un archivo <code>php.ini</code> en <code>/public_html/web_dde/</code> con:</p>
            
            <div class="code">upload_max_filesize = 10M
post_max_size = 100M
max_file_uploads = 10
max_execution_time = 300
max_input_time = 300
memory_limit = 256M</div>

            <h4>Opción 3: cPanel → MultiPHP INI Editor</h4>
            <p>1. Ve a cPanel → <strong>Software</strong> → <strong>MultiPHP INI Editor</strong></p>
            <p>2. Selecciona tu dominio</p>
            <p>3. Cambia los valores:</p>
            <ul>
                <li><strong>upload_max_filesize:</strong> 10</li>
                <li><strong>post_max_size:</strong> 100</li>
                <li><strong>max_file_uploads:</strong> 10</li>
            </ul>
        </div>

        <h2>🧪 Test de Subida</h2>
        <p>Después de hacer los cambios, <a href="../test-upload-simple.html" target="_blank">haz clic aquí para probar subir múltiples imágenes</a></p>
    </div>
</body>
</html>
