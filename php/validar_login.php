<?php
session_start();
require_once 'utils.php';

$usuario = $_POST['usuario'] ?? '';
$contrasena = $_POST['contrasena'] ?? '';

$db = conectarBD();

$query = "SELECT persona.username, persona.contrasena FROM persona JOIN usuario ON persona.correo = usuario.correo WHERE persona.username = :usuario";
$stmt = $db->prepare($query);
$stmt->bindParam(':usuario', $usuario);
$stmt->execute();

$resultado = $stmt->fetch();

// si el username no esta en la tabla join por correo, el usuario no existe
if (!$resultado) {
    header('Location: index.php?error=Usuario no existe');
    exit();
}
else{
    // en otro caso, se verifica la contraseña
if ($resultado['contrasena'] === $contrasena) {
    $_SESSION['usuario'] = $usuario;
    header('Location: main.php');
    exit();
} else {
    header('Location: index.php?error=Clave errónea');
    exit();
}
}
?>
