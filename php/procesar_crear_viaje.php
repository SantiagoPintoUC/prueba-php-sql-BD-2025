<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?error=Debes iniciar sesión');
    exit();
}
require_once 'utils.php';

$etiqueta_agenda = $_POST['etiqueta'] ?? '';
$reservas_seleccionadas = $_POST['reservas_seleccionadas'] ?? [];
$reservas_validas = [];
foreach ($reservas_seleccionadas as $key => $val) {
    if (is_numeric($val) && $val != '') {
        $reservas_validas[] = (int)$val;
    }
}

if (empty($reservas_validas)) {
    header('Location: crear_viaje.php?mensaje=Debe agregar al menos una reserva');
    exit();
}
if (!$etiqueta_agenda) {
    header('Location: crear_viaje.php?mensaje=Debe ingresar una etiqueta para la agenda');
    exit();
}

try {
    $db = conectarBD();

    // encontrar el correo de usuario con el username del usuario loggeado
    $stmt = $db->prepare("SELECT persona.correo FROM persona JOIN usuario ON persona.correo = usuario.correo WHERE persona.username = :username");
    $stmt->bindParam(':username', $_SESSION['usuario']);
    $stmt->execute();
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    $correo = $usuario['correo'];
    if (!$correo) {
        throw new Exception("No se pudo obtener el correo del usuario");
    }

    $db->beginTransaction();

    // crear la nueva agenda
    $stmt = $db->prepare("INSERT INTO agenda(correo_usuario, etiqueta) VALUES(:correo, :etiqueta)");
    $stmt->bindParam(':correo', $correo);
    $stmt->bindParam(':etiqueta', $etiqueta_agenda);
    $stmt->execute();
    
    //obtener la id de la agenda
    $agenda_id = $db->lastInsertId();
    if (!$agenda_id) {
        throw new Exception("No se pudo obtener el ID de la nueva agenda");
    }

    // actualizar el estado de las reservas y su agenda_id
    $in  = str_repeat('?,', count($reservas_validas) - 1) . '?';
    $stmt = $db->prepare("UPDATE reserva SET estado_disponibilidad = 'No disponible', agenda_id = ? WHERE id IN ($in)");
    $params = array_merge([$agenda_id], $reservas_validas);
    $stmt->execute($params);

    $db->commit();

    unset($_SESSION['reservas_disponibles']);
    $_SESSION['success'] = 'Agenda creada correctamente';
    header('Location: crear_viaje.php');
    exit();
}
catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    $_SESSION['error'] = 'No se pudo crear el viaje: ' . $e->getMessage();
    header('Location: crear_viaje.php?mensaje=No se pudo crear el viaje');
    exit();
}
?>