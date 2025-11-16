<?php
// Test básico sin dependencias
echo "<h1>Test DDE</h1>";
echo "<p>PHP funcionando: " . phpversion() . "</p>";

// Test básico de variables
if (file_exists('.env')) {
    echo "<p>Archivo .env existe</p>";
} else {
    echo "<p>Archivo .env NO existe</p>";
}

echo "<p>Directorio actual: " . __DIR__ . "</p>";
echo "<p>Fecha: " . date('Y-m-d H:i:s') . "</p>";
?>