<?php
// Devuelve el calendario aproximado y el estado actual de un cultivo del usuario (JSON).
require_once __DIR__ . '/conexion.php';   // Crea $pdo y envía las cabeceras JSON
require_once __DIR__ . '/funciones.php';
require_once __DIR__ . '/prediccion_lib.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responder('error', 'Método no permitido.', [], 405);
}

iniciar_sesion_segura();
if (empty($_SESSION['id_usuario'])) {
    responder('error', 'Tu sesión expiró. Inicia sesión de nuevo.', [], 401);
}
header('Cache-Control: no-store');

$idCultivo = filter_input(INPUT_GET, 'cultivo', FILTER_VALIDATE_INT);
if (!$idCultivo || $idCultivo < 1) {
    responder('error', 'Cultivo no válido.', [], 422);
}

try {
    $prediccion = construir_prediccion($pdo, $idCultivo, (int) $_SESSION['id_usuario']);
} catch (PDOException $e) {
    error_log('AGRA get_prediccion: ' . $e->getMessage());
    if ($e->getCode() === '42S02') {   // tabla inexistente
        responder('error', 'Falta actualizar la base de datos (ejecuta agra_prediccion.sql).', [], 500);
    }
    responder('error', 'No se pudo cargar el cultivo. Intenta más tarde.', [], 500);
}

if ($prediccion === null) {
    responder('error', 'No encontramos ese cultivo.', [], 404);
}

responder('ok', '', $prediccion);
