<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?error=Debes iniciar sesión');
    exit();
}
$mensaje_error = $_SESSION['error'] ?? null;
$mensaje_success = $_SESSION['success'] ?? null;
$reservas_disponibles = $_SESSION['reservas_disponibles'] ?? null;
unset($_SESSION['reservas_disponibles'], $_SESSION['success'], $_SESSION['error']);

$sin_reservas = !$reservas_disponibles || (empty($reservas_disponibles['transportes']) && empty($reservas_disponibles['hospedajes']) && empty($reservas_disponibles['panoramas']));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Crear Viaje</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <!-- Contenedor para busqueda de reservas -->
    <div class="container-thin">
        <h1>Buscar reservas disponibles</h1>
        <form action="procesar_busqueda.php" method="POST" class="formulario">
            <div class="form-group">
            <label for="fecha_inicio">Fecha de inicio:</label>
            <input type="date" id="fecha_inicio" name="fecha_inicio" required>

            <label for="fecha_fin">Fecha de término:</label>
            <input type="date" id="fecha_fin" name="fecha_fin" required>
            </div>

            <button type="submit">Buscar reservas disponibles</button>
        </form>
    </div>
    <!-- Contenedor para seleccionar reservas y crear la agenda -->
    <div class="container">
        <h1>Crear nuevo viaje</h1>
        <form action="procesar_crear_viaje.php" method="POST" class="formulario">
            <div class="form-group">
            <label for="etiqueta">Etiqueta de la Agenda:</label>
            <input type="text" id="etiqueta" name="etiqueta" required>
            </div>
            <button type="submit">Crear viaje</button>
            <p><a href="main.php" class="btn">Volver al inicio</a></p>

            <!-- Mensajes de error y success -->
            <?php if ($mensaje_error): ?>
                <p class="error"><?= htmlspecialchars($mensaje_error) ?></p>
            <?php elseif ($mensaje_success): ?>
                <p class="success"><?= htmlspecialchars($mensaje_success) ?></p>
            <?php endif; ?>
            <!-- Seleccion de reservas -->
                <?php if ($sin_reservas): ?>
                    <div class="info-box">
                        <h2>Reservas disponibles</h2>
                        <p>No se encontraron reservas disponibles para las fechas seleccionadas.</p>
                    </div>
                <?php else: ?>
                    <div class="info-box">
                        <h2>Reservas disponibles</h2>
                        <?php foreach (['transportes', 'hospedajes', 'panoramas'] as $tipo): ?>
                            <h3><?= ucfirst($tipo) ?></h3>
                            <?php if (!empty($reservas_disponibles[$tipo])): ?>
                                <table class="tabla-estandar">
                                    <thead>
                                        <tr>
                                            <th>Agregar</th>
                                            <?php if ($tipo === 'transportes'): ?>
                                                <th>Tipo</th>
                                                <th>Origen</th>
                                                <th>Destino</th>
                                                <th>Fecha Salida</th>
                                                <th>Fecha Llegada</th>
                                            <?php elseif ($tipo === 'hospedajes'): ?>
                                                <th>Tipo</th>
                                                <th>Nombre</th>
                                                <th>Ubicación</th>
                                                <th>Check in</th>
                                                <th>Check out</th>
                                            <?php else : ?>
                                                <th>Nombre</th>
                                                <th>Empresa</th>
                                                <th>Ubicación</th>
                                                <th>Fecha</th>
                                            <?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reservas_disponibles[$tipo] as $reserva): ?>
                                            <tr>
                                                <td>
                                                    <input type="checkbox" name="reservas_seleccionadas[]" value="<?= $reserva['id'] ?>">
                                                </td>
                                                <?php if ($tipo === 'transportes'): ?>
                                                    <td><?= $reserva['tipo_transporte'] ?></td>
                                                    <td><?= $reserva['lugar_origen'] ?></td>
                                                    <td><?= $reserva['lugar_llegada'] ?></td>
                                                    <td><?= $reserva['fecha_salida'] ?></td>
                                                    <td><?= $reserva['fecha_llegada'] ?></td>
                                                <?php elseif ($tipo === 'hospedajes'): ?>
                                                    <td><?= $reserva['tipo_hospedaje'] ?></td>
                                                    <td><?= $reserva['nombre_hospedaje'] ?></td>
                                                    <td><?= $reserva['ubicacion'] ?></td>
                                                    <td><?= $reserva['fecha_checkin'] ?></td>
                                                    <td><?= $reserva['fecha_checkout'] ?></td>
                                                <?php else: ?>
                                                    <td><?= $reserva['nombre'] ?></td>
                                                    <td><?= $reserva['empresa'] ?></td>
                                                    <td><?= $reserva['ubicacion'] ?></td>
                                                    <td><?= $reserva['fecha_panorama'] ?></td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php else: ?>
                                <p>No hay <?= $tipo ?> disponibles.</p>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </form>
    </div>
</body>
</html>
