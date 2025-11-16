<?php
/**
 * Modelo de Usuarios - Migrado desde UsuariosModel.js
 * Maneja todas las operaciones relacionadas con usuarios
 */

require_once __DIR__ . '/../Database.php';

class UsuariosModel {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Obtener todos los usuarios
     * Migrado desde: obtenerTodos()
     */
    public function obtenerTodos() {
        $sql = "
            SELECT 
                id, username, email, nombre_completo, role, 
                area_responsabilidad, descripcion_area, activo,
                ultimo_acceso, created_at
            FROM usuarios 
            ORDER BY 
                CASE role 
                    WHEN 'super_admin' THEN 1
                    WHEN 'direccion_departamental' THEN 2
                    ELSE 3
                END,
                nombre_completo
        ";
        
        $result = $this->db->query($sql);
        return $result['rows'];
    }
    
    /**
     * Obtener usuario por username
     * Migrado desde: obtenerPorUsername()
     */
    public function obtenerPorUsername($username) {
        $sql = "
            SELECT * FROM usuarios 
            WHERE username = ? AND activo = true
        ";
        
        return $this->db->queryOne($sql, [$username]);
    }
    
    /**
     * Obtener usuario por ID
     */
    public function obtenerPorId($id) {
        $sql = "
            SELECT 
                id, username, email, nombre_completo, role, 
                area_responsabilidad, descripcion_area, activo,
                ultimo_acceso, created_at
            FROM usuarios 
            WHERE id = ? AND activo = true
        ";
        
        return $this->db->queryOne($sql, [$id]);
    }
    
    /**
     * Verificar contraseña
     * Migrado desde: verificarContraseña()
     */
    public function verificarContrasena($username, $password) {
        $usuario = $this->obtenerPorUsername($username);
        
        if (!$usuario) {
            return null;
        }
        
        // Verificar contraseña con password_verify (equivalente a bcrypt.compare)
        $passwordValido = password_verify($password, $usuario['password_hash']);
        
        if ($passwordValido) {
            // Actualizar último acceso
            $this->actualizarUltimoAcceso($usuario['id']);
            
            // No retornar la contraseña en el resultado
            unset($usuario['password_hash']);
            return $usuario;
        }
        
        return null;
    }
    
    /**
     * Actualizar último acceso
     * Migrado desde: actualizarUltimoAcceso()
     */
    public function actualizarUltimoAcceso($userId) {
        $sql = "
            UPDATE usuarios 
            SET ultimo_acceso = NOW() 
            WHERE id = ?
        ";
        
        return $this->db->query($sql, [$userId]);
    }
    
    /**
     * Crear nuevo usuario
     * Migrado desde: crear()
     */
    public function crear($datosUsuario) {
        // Validar datos requeridos
        $required = ['username', 'password', 'email', 'nombre_completo', 'role'];
        foreach ($required as $field) {
            if (empty($datosUsuario[$field])) {
                throw new Exception("Campo requerido: {$field}");
            }
        }
        
        // Verificar si el username ya existe
        if ($this->obtenerPorUsername($datosUsuario['username'])) {
            throw new Exception("El username ya existe");
        }
        
        // Hashear contraseña
        $passwordHash = password_hash($datosUsuario['password'], PASSWORD_DEFAULT);
        
        $sql = "
            INSERT INTO usuarios (
                username, password_hash, email, nombre_completo, 
                role, area_responsabilidad, descripcion_area, 
                activo, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, true, NOW())
        ";
        
        $params = [
            $datosUsuario['username'],
            $passwordHash,
            $datosUsuario['email'],
            $datosUsuario['nombre_completo'],
            $datosUsuario['role'],
            $datosUsuario['area_responsabilidad'] ?? null,
            $datosUsuario['descripcion_area'] ?? null
        ];
        
        $result = $this->db->query($sql, $params);
        
        return [
            'id' => $result['lastInsertId'],
            'username' => $datosUsuario['username'],
            'email' => $datosUsuario['email'],
            'nombre_completo' => $datosUsuario['nombre_completo'],
            'role' => $datosUsuario['role']
        ];
    }
    
    /**
     * Actualizar usuario
     * Migrado desde: actualizar()
     */
    public function actualizar($id, $datosUsuario) {
        $usuario = $this->obtenerPorId($id);
        if (!$usuario) {
            throw new Exception("Usuario no encontrado");
        }
        
        $updates = [];
        $params = [];
        
        // Campos actualizables
        $allowedFields = [
            'email', 'nombre_completo', 'role', 
            'area_responsabilidad', 'descripcion_area', 'activo'
        ];
        
        foreach ($allowedFields as $field) {
            if (isset($datosUsuario[$field])) {
                $updates[] = "{$field} = ?";
                $params[] = $datosUsuario[$field];
            }
        }
        
        // Actualizar contraseña si se proporciona
        if (!empty($datosUsuario['password'])) {
            $updates[] = "password_hash = ?";
            $params[] = password_hash($datosUsuario['password'], PASSWORD_DEFAULT);
        }
        
        if (empty($updates)) {
            throw new Exception("No hay campos para actualizar");
        }
        
        $params[] = $id; // Para la condición WHERE
        
        $sql = "
            UPDATE usuarios 
            SET " . implode(', ', $updates) . "
            WHERE id = ?
        ";
        
        $this->db->query($sql, $params);
        
        return $this->obtenerPorId($id);
    }
    
    /**
     * Eliminar usuario (soft delete)
     */
    public function eliminar($id) {
        $sql = "UPDATE usuarios SET activo = false WHERE id = ?";
        return $this->db->query($sql, [$id]);
    }
    
    /**
     * Obtener información del rol
     * Migrado desde: obtenerInfoRol()
     */
    public static function obtenerInfoRol($role) {
        $roles = [
            'super_admin' => [
                'nombre' => 'Super Administrador',
                'descripcion' => 'Acceso completo al sistema',
                'permisos' => ['todas']
            ],
            'direccion_departamental' => [
                'nombre' => 'Dirección Departamental',
                'descripcion' => 'Gestión de contenidos de dirección',
                'permisos' => ['crear', 'editar', 'eliminar', 'publicar']
            ],
            'subdireccion_regular' => [
                'nombre' => 'Subdirección Regular',
                'descripcion' => 'Gestión de contenidos de educación regular',
                'permisos' => ['crear', 'editar', 'publicar']
            ],
            'subdireccion_alternativa' => [
                'nombre' => 'Subdirección Alternativa',
                'descripcion' => 'Gestión de contenidos de educación alternativa',
                'permisos' => ['crear', 'editar', 'publicar']
            ],
            'subdireccion_superior' => [
                'nombre' => 'Subdirección Superior',
                'descripcion' => 'Gestión de contenidos de educación superior',
                'permisos' => ['crear', 'editar', 'publicar']
            ]
        ];
        
        return $roles[$role] ?? [
            'nombre' => 'Usuario',
            'descripcion' => 'Usuario básico',
            'permisos' => ['ver']
        ];
    }
}
?>