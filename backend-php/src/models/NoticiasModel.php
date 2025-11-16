<?php
/**
 * Modelo de Noticias - Migrado desde NoticiasModel.js
 * Maneja todas las operaciones relacionadas con noticias y contenidos
 */

require_once __DIR__ . '/../Database.php';

class NoticiasModel {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Crear una nueva noticia
     * Migrado desde: crear()
     */
    public function crear($noticia) {
        // Validar datos requeridos
        $required = ['titulo', 'contenido', 'categoria_id', 'autor_id'];
        foreach ($required as $field) {
            if (empty($noticia[$field])) {
                throw new Exception("Campo requerido: {$field}");
            }
        }
        
        // Valores por defecto
        $noticia['estado'] = $noticia['estado'] ?? 'borrador';
        $noticia['destacado'] = $noticia['destacado'] ?? false;
        $noticia['tags'] = $noticia['tags'] ?? [];
        
        // Generar slug único
        $slug = $this->generarSlugUnico($noticia['titulo']);
        
        // Generar UUID (equivalente a uuidv4() de Node.js)
        $id = $this->generarUUID();
        
        $sql = "
            INSERT INTO noticias (
                id, titulo, slug, resumen, contenido, categoria_id, autor_id,
                imagen_principal, estado, destacado, fecha_evento, ubicacion, tags,
                fecha_publicacion, created_at, updated_at
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW()
            )
        ";
        
        $fechaPublicacion = ($noticia['estado'] === 'publicado') ? date('Y-m-d H:i:s') : null;
        
        $params = [
            $id,
            $noticia['titulo'],
            $slug,
            $noticia['resumen'] ?? null,
            $noticia['contenido'],
            $noticia['categoria_id'],
            $noticia['autor_id'],
            $noticia['imagen_principal'] ?? null,
            $noticia['estado'],
            $noticia['destacado'] ? 1 : 0,
            $noticia['fecha_evento'] ?? null,
            $noticia['ubicacion'] ?? null,
            json_encode($noticia['tags']),
            $fechaPublicacion
        ];
        
        $this->db->query($sql, $params);
        
        return $this->obtenerPorId($id);
    }
    
    /**
     * Obtener noticia por ID
     */
    public function obtenerPorId($id) {
        $sql = "
            SELECT n.*, u.nombre_completo as autor_nombre, c.nombre as categoria_nombre
            FROM noticias n
            LEFT JOIN usuarios u ON n.autor_id = u.id
            LEFT JOIN categorias c ON n.categoria_id = c.id
            WHERE n.id = ?
        ";
        
        $noticia = $this->db->queryOne($sql, [$id]);
        
        if ($noticia && $noticia['tags']) {
            $noticia['tags'] = json_decode($noticia['tags'], true) ?? [];
        }
        
        return $noticia;
    }
    
    /**
     * Obtener todas las noticias con filtros
     */
    public function obtenerTodas($filtros = []) {
        $where = ['1=1'];
        $params = [];
        
        // Filtros disponibles
        if (!empty($filtros['estado'])) {
            $where[] = 'n.estado = ?';
            $params[] = $filtros['estado'];
        }
        
        if (!empty($filtros['categoria_id'])) {
            $where[] = 'n.categoria_id = ?';
            $params[] = $filtros['categoria_id'];
        }
        
        if (!empty($filtros['autor_id'])) {
            $where[] = 'n.autor_id = ?';
            $params[] = $filtros['autor_id'];
        }
        
        if (isset($filtros['destacado'])) {
            $where[] = 'n.destacado = ?';
            $params[] = $filtros['destacado'] ? 1 : 0;
        }
        
        if (!empty($filtros['busqueda'])) {
            $where[] = '(n.titulo LIKE ? OR n.contenido LIKE ? OR n.resumen LIKE ?)';
            $busqueda = '%' . $filtros['busqueda'] . '%';
            $params[] = $busqueda;
            $params[] = $busqueda;
            $params[] = $busqueda;
        }
        
        // Paginación
        $limit = (int)($filtros['limit'] ?? 10);
        $offset = (int)($filtros['offset'] ?? 0);
        
        // Ordenamiento
        $orderBy = $filtros['orderBy'] ?? 'fecha_publicacion';
        $orderDir = ($filtros['orderDir'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';
        
        $sql = "
            SELECT 
                n.*, 
                u.nombre_completo as autor_nombre, 
                c.nombre as categoria_nombre
            FROM noticias n
            LEFT JOIN usuarios u ON n.autor_id = u.id
            LEFT JOIN categorias c ON n.categoria_id = c.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY n.{$orderBy} {$orderDir}
            LIMIT {$limit} OFFSET {$offset}
        ";
        
        $result = $this->db->query($sql, $params);
        
        // Procesar tags JSON
        foreach ($result['rows'] as &$noticia) {
            if ($noticia['tags']) {
                $noticia['tags'] = json_decode($noticia['tags'], true) ?? [];
            }
        }
        
        return $result['rows'];
    }
    
    /**
     * Actualizar noticia
     */
    public function actualizar($id, $datosNoticia) {
        $noticia = $this->obtenerPorId($id);
        if (!$noticia) {
            throw new Exception("Noticia no encontrada");
        }
        
        $updates = [];
        $params = [];
        
        // Campos actualizables
        $allowedFields = [
            'titulo', 'resumen', 'contenido', 'categoria_id',
            'imagen_principal', 'estado', 'destacado', 'fecha_evento',
            'ubicacion', 'tags'
        ];
        
        foreach ($allowedFields as $field) {
            if (isset($datosNoticia[$field])) {
                if ($field === 'tags') {
                    $updates[] = "{$field} = ?";
                    $params[] = json_encode($datosNoticia[$field]);
                } elseif ($field === 'destacado') {
                    $updates[] = "{$field} = ?";
                    $params[] = $datosNoticia[$field] ? 1 : 0;
                } else {
                    $updates[] = "{$field} = ?";
                    $params[] = $datosNoticia[$field];
                }
            }
        }
        
        // Actualizar slug si se cambió el título
        if (isset($datosNoticia['titulo']) && $datosNoticia['titulo'] !== $noticia['titulo']) {
            $updates[] = "slug = ?";
            $params[] = $this->generarSlugUnico($datosNoticia['titulo'], $id);
        }
        
        // Actualizar fecha de publicación si cambia a publicado
        if (isset($datosNoticia['estado']) && $datosNoticia['estado'] === 'publicado' && $noticia['estado'] !== 'publicado') {
            $updates[] = "fecha_publicacion = NOW()";
        }
        
        if (empty($updates)) {
            throw new Exception("No hay campos para actualizar");
        }
        
        $updates[] = "updated_at = NOW()";
        $params[] = $id; // Para la condición WHERE
        
        $sql = "
            UPDATE noticias 
            SET " . implode(', ', $updates) . "
            WHERE id = ?
        ";
        
        $this->db->query($sql, $params);
        
        return $this->obtenerPorId($id);
    }
    
    /**
     * Eliminar noticia
     */
    public function eliminar($id) {
        $sql = "DELETE FROM noticias WHERE id = ?";
        return $this->db->query($sql, [$id]);
    }
    
    /**
     * Generar slug único
     */
    private function generarSlugUnico($titulo, $excludeId = null) {
        $slug = $this->generarSlug($titulo);
        $originalSlug = $slug;
        $counter = 1;
        
        while ($this->existeSlug($slug, $excludeId)) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }
        
        return $slug;
    }
    
    /**
     * Generar slug desde título
     */
    private function generarSlug($titulo) {
        // Convertir a minúsculas
        $slug = strtolower($titulo);
        
        // Reemplazar caracteres especiales
        $slug = str_replace(['á', 'é', 'í', 'ó', 'ú', 'ñ'], ['a', 'e', 'i', 'o', 'u', 'n'], $slug);
        
        // Remover caracteres no alfanuméricos excepto espacios y guiones
        $slug = preg_replace('/[^a-z0-9\s\-]/', '', $slug);
        
        // Reemplazar espacios y múltiples guiones con un solo guión
        $slug = preg_replace('/[\s\-]+/', '-', $slug);
        
        // Remover guiones al inicio y final
        $slug = trim($slug, '-');
        
        return $slug;
    }
    
    /**
     * Verificar si existe un slug
     */
    private function existeSlug($slug, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM noticias WHERE slug = ?";
        $params = [$slug];
        
        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        
        $result = $this->db->queryOne($sql, $params);
        return $result['count'] > 0;
    }
    
    /**
     * Generar UUID v4
     */
    private function generarUUID() {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
}
?>