<?php
// Diagnóstico básico - sin dependencias complejas
echo "PHP funcionando correctamente<br>";
echo "Versión PHP: " . phpversion() . "<br>";
echo "Fecha: " . date('Y-m-d H:i:s') . "<br>";

// Verificar solo lo esencial
echo "<br>Extensiones PHP:<br>";
echo "PDO: " . (extension_loaded('pdo') ? 'OK' : 'NO') . "<br>";
echo "MySQL: " . (extension_loaded('pdo_mysql') ? 'OK' : 'NO') . "<br>";

echo "<br>Si ves este mensaje, PHP básico funciona.";
?>