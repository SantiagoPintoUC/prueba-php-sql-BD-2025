<?php
session_start();
require_once 'utils.php';

$fecha_inicio = $_POST['fecha_inicio'] ?? '';
$fecha_fin = $_POST['fecha_fin'] ?? '';

try {
    $db = conectarBD();

    // Transportes
    $stmt = $db->prepare("SELECT r.*, t.*, tr.*, a.*, b.*, 
        CASE WHEN tr.id IS NOT NULL THEN 'Tren' WHEN a.id IS NOT NULL THEN 'Avion' WHEN b.id IS NOT NULL THEN 'Bus' ELSE NULL END AS tipo_transporte
        FROM reserva r
        JOIN transporte t ON r.id = t.id
        LEFT JOIN tren tr ON t.id = tr.id
        LEFT JOIN avion a ON t.id = a.id
        LEFT JOIN bus b ON t.id = b.id
        WHERE r.estado_disponibilidad = 'Disponible'
        AND (t.fecha_salida BETWEEN :inicio AND :fin AND t.fecha_llegada BETWEEN :inicio AND :fin)
        ORDER BY t.fecha_salida ASC;");
    $stmt->bindParam(':inicio', $fecha_inicio);
    $stmt->bindParam(':fin', $fecha_fin);
    $stmt->execute();
    $transportes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // Hospedajes
    $stmt = $db->prepare("SELECT r.*, h.*, hot.*, air.*, 
        CASE WHEN hot.id IS NOT NULL THEN 'Hotel' WHEN air.id IS NOT NULL THEN 'AirBnB' ELSE NULL END AS tipo_hospedaje
        FROM reserva r
        JOIN hospedaje h ON r.id = h.id
        LEFT JOIN hotel hot ON h.id = hot.id
        LEFT JOIN airbnb air ON h.id = air.id
        WHERE r.estado_disponibilidad = 'Disponible'
        AND (h.fecha_checkin BETWEEN :inicio AND :fin AND h.fecha_checkout BETWEEN :inicio AND :fin)
        ORDER BY h.fecha_checkin ASC");
    $stmt->bindParam(':inicio', $fecha_inicio);
    $stmt->bindParam(':fin', $fecha_fin);
    $stmt->execute();
    $hospedajes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // Panoramas
    $stmt = $db->prepare("SELECT *
        FROM reserva r
        JOIN panorama p ON r.id = p.id
        WHERE r.estado_disponibilidad = 'Disponible'
        AND (p.fecha_panorama BETWEEN :inicio AND :fin)
        ORDER BY p.fecha_panorama ASC, p.nombre ASC");
    $stmt->bindParam(':inicio', $fecha_inicio);
    $stmt->bindParam(':fin', $fecha_fin);
    $stmt->execute();
    $panoramas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $reservas_por_tipo = [
        'transportes' => [],
        'hospedajes' => [],
        'panoramas' => []
    ];
    foreach ($transportes as $transporte) {
        if (!empty($transporte['lugar_origen']) || !empty($transporte['lugar_llegada']) || !empty($transporte['fecha_salida'])) {
            $reservas_por_tipo['transportes'][] = $transporte;}
        }
    foreach($hospedajes as $hospedaje){
        if (!empty($hospedaje['nombre']) || !empty($hospedaje['ubicacion'])) {
            $reservas_por_tipo['hospedajes'][] = $hospedaje;}
        }
    foreach($panoramas as $panorama){
        if (!empty($panorama['nombre']) || !empty($panorama['ubicacion'])) {
            $reservas_por_tipo['panoramas'][] = $panorama;
        }
    }
    $_SESSION['reservas_disponibles'] = $reservas_por_tipo;

    header('Location: crear_viaje.php');
    exit();

} catch (Exception $e) {
    header('Location: crear_viaje.php?mensaje=Error al buscar reservas');
    exit();
}
