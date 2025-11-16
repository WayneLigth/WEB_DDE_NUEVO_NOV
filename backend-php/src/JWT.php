<?php
/**
 * Manejador JWT para PHP
 * Equivalente a jsonwebtoken de Node.js
 */

class JWT {
    
    /**
     * Crear un token JWT
     */
    public static function encode($payload, $secret, $expiresIn = 86400) {
        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        
        // Agregar timestamps al payload
        $now = time();
        $payload['iat'] = $now; // issued at
        $payload['exp'] = $now + $expiresIn; // expires
        
        $payload = json_encode($payload);
        
        $base64Header = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
        $base64Payload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));
        
        $signature = hash_hmac('sha256', $base64Header . "." . $base64Payload, $secret, true);
        $base64Signature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
        
        return $base64Header . "." . $base64Payload . "." . $base64Signature;
    }
    
    /**
     * Verificar y decodificar un token JWT
     */
    public static function decode($token, $secret) {
        $parts = explode('.', $token);
        
        if (count($parts) !== 3) {
            throw new Exception('Token JWT inválido');
        }
        
        $header = base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[0]));
        $payload = base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[1]));
        $signature = base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[2]));
        
        $headerDecoded = json_decode($header, true);
        $payloadDecoded = json_decode($payload, true);
        
        if (!$headerDecoded || !$payloadDecoded) {
            throw new Exception('Token JWT malformado');
        }
        
        // Verificar algoritmo
        if ($headerDecoded['alg'] !== 'HS256') {
            throw new Exception('Algoritmo no soportado');
        }
        
        // Verificar firma
        $expectedSignature = hash_hmac('sha256', $parts[0] . "." . $parts[1], $secret, true);
        
        if (!hash_equals($signature, $expectedSignature)) {
            throw new Exception('Firma JWT inválida');
        }
        
        // Verificar expiración
        if (isset($payloadDecoded['exp']) && $payloadDecoded['exp'] < time()) {
            throw new Exception('Token JWT expirado');
        }
        
        return $payloadDecoded;
    }
    
    /**
     * Verificar si un token es válido sin decodificar completamente
     */
    public static function verify($token, $secret) {
        try {
            self::decode($token, $secret);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}
?>