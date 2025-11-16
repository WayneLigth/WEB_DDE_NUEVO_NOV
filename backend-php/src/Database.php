<?php
/**
 * Configuración de la base de datos MySQL
 * Equivalente al database.js de Node.js
 */

class Database {
    private static $instance = null;
    private $connection;
    
    private $host;
    private $port;
    private $database;
    private $username;
    private $password;
    private $charset;
    
    private function __construct() {
        $this->loadConfig();
        $this->connect();
    }
    
    /**
     * Singleton pattern para mantener una sola conexión
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Cargar configuración desde .env
     */
    private function loadConfig() {
        $this->host = $_ENV['DB_HOST'] ?? 'localhost';
        $this->port = $_ENV['DB_PORT'] ?? 3306;
        $this->database = $_ENV['DB_NAME'] ?? 'ddecocha_educacion_cochabamba';
        $this->username = $_ENV['DB_USER'] ?? 'ddecocha';
        $this->password = $_ENV['DB_PASSWORD'] ?? 'mh@aWLyo1f780w%';
        $this->charset = $_ENV['DB_CHARSET'] ?? 'utf8mb4';
    }
    
    /**
     * Establecer conexión con MySQL usando PDO
     */
    private function connect() {
        try {
            $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->database};charset={$this->charset}";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$this->charset}",
                PDO::ATTR_PERSISTENT => true
            ];
            
            $this->connection = new PDO($dsn, $this->username, $this->password, $options);
            
            if ($_ENV['DEBUG_MODE'] ?? false) {
                error_log("✅ Conectado a MySQL - Base de datos: {$this->database}");
            }
            
        } catch (PDOException $e) {
            error_log("❌ Error de conexión a MySQL: " . $e->getMessage());
            throw new Exception("Error de conexión a la base de datos");
        }
    }
    
    /**
     * Ejecutar query con parámetros (equivalente a pool.execute de Node.js)
     */
    public function query($sql, $params = []) {
        try {
            $start = microtime(true);
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            
            $duration = round((microtime(true) - $start) * 1000, 2);
            $rowCount = $stmt->rowCount();
            
            if ($_ENV['DEBUG_MODE'] ?? false) {
                error_log("🔍 Query ejecutado: {$duration}ms - {$rowCount} filas");
            }
            
            return [
                'rows' => $stmt->fetchAll(),
                'rowCount' => $rowCount,
                'lastInsertId' => $this->connection->lastInsertId()
            ];
            
        } catch (PDOException $e) {
            error_log("❌ Error en query: " . $e->getMessage());
            error_log("SQL: " . $sql);
            error_log("Params: " . json_encode($params));
            throw new Exception("Error en consulta de base de datos: " . $e->getMessage());
        }
    }
    
    /**
     * Obtener una sola fila
     */
    public function queryOne($sql, $params = []) {
        $result = $this->query($sql, $params);
        return $result['rows'][0] ?? null;
    }
    
    /**
     * Iniciar transacción
     */
    public function beginTransaction() {
        return $this->connection->beginTransaction();
    }
    
    /**
     * Confirmar transacción
     */
    public function commit() {
        return $this->connection->commit();
    }
    
    /**
     * Revertir transacción
     */
    public function rollback() {
        return $this->connection->rollback();
    }
    
    /**
     * Obtener conexión directa (para casos especiales)
     */
    public function getConnection() {
        return $this->connection;
    }
    
    /**
     * Cerrar conexión
     */
    public function close() {
        $this->connection = null;
    }
    
    /**
     * Verificar si la conexión está activa
     */
    public function isConnected() {
        try {
            $this->connection->query('SELECT 1');
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
}
?>