<?php
/**
 * Cargador de variables de entorno
 * Equivalente a dotenv de Node.js
 */

class EnvLoader {
    public static function load($path = '.env') {
        if (!file_exists($path)) {
            throw new Exception("Archivo .env no encontrado: {$path}");
        }
        
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        foreach ($lines as $line) {
            // Saltar comentarios
            if (strpos($line, '#') === 0) {
                continue;
            }
            
            // Procesar línea con formato KEY=VALUE
            if (strpos($line, '=') !== false) {
                list($key, $value) = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);
                
                // Remover comillas si existen
                if (preg_match('/^(["\'])(.*)\\1$/', $value, $matches)) {
                    $value = $matches[2];
                }
                
                $_ENV[$key] = $value;
                putenv("{$key}={$value}");
            }
        }
    }
    
    public static function get($key, $default = null) {
        return $_ENV[$key] ?? $default;
    }
}
?>