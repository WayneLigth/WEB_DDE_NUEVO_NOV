<?php
// Generar hashes para las contraseñas
$password = 'super123';

echo "Hash para contraseña 'super123':\n";
echo password_hash($password, PASSWORD_BCRYPT) . "\n\n";

// Generar hashes para todos los usuarios
$usuarios = [
    'super_admin',
    'direccion_depto', 
    'subdir_regular',
    'subdir_alternativa',
    'subdir_superior'
];

echo "Hashes para UPDATE:\n";
foreach ($usuarios as $usuario) {
    $hash = password_hash($password, PASSWORD_BCRYPT);
    echo "UPDATE usuarios SET password_hash = '{$hash}' WHERE usuario = '{$usuario}';\n";
}
?>