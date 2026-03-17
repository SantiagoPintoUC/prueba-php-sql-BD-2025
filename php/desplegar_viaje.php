<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?error=Debes iniciar sesión');
    exit();
}
require_once 'utils.php';
$mensaje = $_GET['mensaje'] ?? null;

try {
    $db = conectarBD();
    // encontrar el correo de usuario con el username del usuario loggeado
    $stmt = $db->prepare("SELECT persona.correo FROM persona JOIN usuario ON persona.correo = usuario.correo WHERE persona.username = :username");
    $stmt->bindParam(':username', $_SESSION['usuario']);
    $stmt->execute();
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    $correo = $usuario['correo'];
    // encontrar las agendas del usuario
    $stmt = $db->prepare("SELECT * FROM agenda WHERE correo_usuario = :correo ORDER BY id DESC");
    $stmt->bindParam(':correo', $correo);
    $stmt->execute();
    $agendas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    

} catch (Exception $e) {
    header('Location: desplegar_viaje.php?mensaje=Error al buscar agendas');
    exit();
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Detalles del Viaje</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="container-wide">
        <?php if ($mensaje): ?>
            <p class="success"><?= htmlspecialchars($mensaje) ?></p>
        <?php endif; ?>
        <h1>Detalles de Viaje</h1>
        <?php if ($agendas): ?>
         <?php foreach ($agendas as $agenda): ?>
            <div class="info-box">
                <h2>Agenda: <?= htmlspecialchars($agenda['etiqueta']) ?></h2>
                <?php 
                // obtener las reservas de la agenda
                // Transportes
               $stmt = $db->prepare("SELECT r.*, t.*, tr.*, a.*, b.*, 
                    CASE WHEN tr.id IS NOT NULL THEN 'Tren' WHEN a.id IS NOT NULL THEN 'Avion' WHEN b.id IS NOT NULL THEN 'Bus' ELSE NULL END AS tipo_transporte
                    FROM reserva r
                    JOIN transporte t ON r.id = t.id
                    LEFT JOIN tren tr ON t.id = tr.id
                    LEFT JOIN avion a ON t.id = a.id
                    LEFT JOIN bus b ON t.id = b.id
                    WHERE r.agenda_id = :a_id
                    ORDER BY t.fecha_salida ASC;");
                $stmt->bindParam(':a_id', $agenda['id']);
                $stmt->execute();
                $transportes = $stmt->fetchAll(PDO::FETCH_ASSOC);
                // Hospedajes
                $stmt = $db->prepare("SELECT r.*, h.*, hot.*, air.*, 
                    CASE WHEN hot.id IS NOT NULL THEN 'Hotel' WHEN air.id IS NOT NULL THEN 'AirBnB' ELSE NULL END AS tipo_hospedaje
                    FROM reserva r
                    JOIN hospedaje h ON r.id = h.id
                    LEFT JOIN hotel hot ON h.id = hot.id
                    LEFT JOIN airbnb air ON h.id = air.id
                    WHERE r.agenda_id = :a_id
                    ORDER BY h.fecha_checkin ASC");
                $stmt->bindParam(':a_id', $agenda['id']);
                $stmt->execute();
                $hospedajes = $stmt->fetchAll(PDO::FETCH_ASSOC);
                // Panoramas
                $stmt = $db->prepare("SELECT *
                    FROM reserva r
                    JOIN panorama p ON r.id = p.id
                    WHERE r.agenda_id = :a_id
                    ORDER BY p.fecha_panorama ASC, p.nombre ASC");
                $stmt->bindParam(':a_id', $agenda['id']);
                $stmt->execute();
                $panoramas = $stmt->fetchAll(PDO::FETCH_ASSOC);
                // Participantes
                $panorama_ids = array_column($panoramas, 'id');
                if (count($panorama_ids) > 0){
                $in  = str_repeat('?,', count($panorama_ids) - 1) . '?';
                $stmt = $db->prepare("SELECT *
                    FROM panorama p
                    JOIN participante par ON p.id = par.panorama_id
                    WHERE p.id IN ($in)
                    ORDER BY par.nombre ASC");
                $stmt->execute($panorama_ids);
                $participantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
                else {
                    $participantes = [];
                }
                ?>
                <!-- Mostrar reservas y participantes -->
                <?php if ($transportes): ?>
                    <h2> Transportes </h2>
                    <table class="tabla-estandar">
                        <thead>
                            <tr>
                                <th>Tipo</th>
                                <th>Correo conductor</th>
                                <th>Origen</th>
                                <th>Destino</th>
                                <th>Capacidad</th>
                                <th>Tiempo estimado</th>
                                <th>Precio asiento</th>
                                <th>Empresa</th>
                                <th>Fecha salida</th>
                                <th>Fecha llegada</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transportes as $t): ?>
                                <tr>
                                    <td><?= $t['tipo_transporte'] ?></td>
                                    <td><?= $t['correo_empleado'] ?></td>
                                    <td><?= $t['lugar_origen'] ?></td>
                                    <td><?= $t['lugar_llegada'] ?></td>
                                    <td><?= $t['capacidad'] ?></td>
                                    <td><?= $t['tiempo_estimado'] ?> horas</td>
                                    <td><?= $t['precio_asiento'] ?></td>
                                    <td><?= $t['empresa'] ?></td>
                                    <td><?= $t['fecha_salida'] ?></td>
                                    <td><?= $t['fecha_llegada'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <h3>No hay transportes asociados a esta agenda.</h3>
                <?php endif; ?>

                <?php if ($hospedajes): ?>
                    <h2> Hospedajes </h2>
                    <table class="tabla-estandar">
                        <thead>
                            <tr>
                                <th>Tipo</th>
                                <th>Nombre</th>
                                <th>Ubicacion</th>
                                <th>Precio noche</th>
                                <th>Estrellas</th>
                                <th>Comodidades</th>
                                <th>Check in</th>
                                <th>Check out</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($hospedajes as $h): ?>
                                <tr>
                                    <td><?= $h['tipo_hospedaje'] ?></td>
                                    <td><?= $h['nombre_hospedaje'] ?></td>
                                    <td><?= $h['ubicacion'] ?></td>
                                    <td><?= $h['precio_noche'] ?></td>
                                    <td><?= $h['estrellas'] ?></td>
                                    <td><?= trim($h['comodidades'], '{}') ?></td>
                                    <td><?= $h['fecha_checkin'] ?></td>
                                    <td><?= $h['fecha_checkout'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <h3>No hay hospedajes asociados a esta agenda.</h3>
                <?php endif; ?>

                <?php if ($panoramas): ?>
                    <h2> Panoramas </h2>
                    <table class="tabla-estandar">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Empresa</th>
                                <th>Ubicacion</th>
                                <th>Duracion</th>
                                <th>Precio persona</th>
                                <th>Capacidad</th>
                                <th>Fecha</th>
                                <th>Restricciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($panoramas as $p): ?>
                                <tr>
                                    <td><?= $p['nombre'] ?></td>
                                    <td><?= $p['empresa'] ?></td>
                                    <td><?= $p['ubicacion'] ?></td>
                                    <td><?= $p['duracion'] ?></td>
                                    <td><?= $p['precio_persona'] ?></td>
                                    <td><?= $p['capacidad'] ?></td>
                                    <td><?= $p['fecha_panorama'] ?></td>
                                    <?php if ($p['restricciones'] === '{}') :?>
                                    <td> Sin restricciones </td>
                                    <?php else: ?>
                                    <td><?= trim($p['restricciones'], '{}') ?></td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <h3>No hay panoramas asociados a esta agenda.</h3>
                <?php endif; ?>

                <?php if ($participantes): ?>
                    <h2> Participantes </h2>
                    <table class="tabla-estandar">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Edad</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($participantes as $par): ?>
                                <tr>
                                    <td><?= $par['nombre'] ?></td>
                                    <td><?= $par['edad'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <h3>No hay participantes asociados a esta agenda.</h3>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <?php else: ?>
            <h3>No tienes agendas asociadas.</h3>
        <?php endif; ?>
        <div style="display: flex; justify-content: center;">  
        <a href="main.php" class="btn-thin">Volver al inicio</a>
        </div>
    </div>
</body>
</html>