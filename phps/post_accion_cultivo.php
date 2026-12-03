<?php
// Confirma una acción realizada (Cuidado, Fumigado o Cosechado) y actualiza el estado del cultivo.
require_once __DIR__ . '/conexion.php';   // Crea $pdo y envía las cabeceras JSON
require_once __DIR__ . '/funciones.php';
require_once __DIR__ . '/prediccion_lib.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder('error', 'Método no permitido.', [], 405);
}

iniciar_sesion_segura();
if (empty($_SESSION['id_usuario'])) {
    responder('error', 'Tu sesión expiró. Inicia sesión de nuevo.', [], 401);
}
$idUsuario = (int) $_SESSION['id_usuario'];

$idCultivo = filter_var($_POST['id_cultivo'] ?? null, FILTER_VALIDATE_INT);
$accion    = is_string($_POST['accion'] ?? null) ? $_POST['accion'] : '';
if (!$idCultivo || $idCultivo < 1 || !in_array($accion, ACCIONES_CULTIVO, true)) {
    responder('error', 'Solicitud no válida.', [], 422);
}
$confirmaAnteriores = ($_POST['anteriores'] ?? '') === '1';

try {
    if (cargar_cultivo($pdo, $idCultivo, $idUsuario) === null) {
        responder('error', 'No encontramos ese cultivo.', [], 404);
    }

    $pdo->beginTransaction();

    $hechas = acciones_realizadas($pdo, $idCultivo, true);
    if (isset($hechas[$accion])) {
        $pdo->rollBack();
        responder('error', 'Esta acción ya estaba confirmada.', [], 409);
    }

    // Acciones anteriores que aún no se han confirmado
    $pendientes = [];
    foreach (ACCIONES_CULTIVO as $anterior) {
        if ($anterior === $accion) {
            break;
        }
        if (!isset($hechas[$anterior])) {
            $pendientes[] = $anterior;
        }
    }
    if ($pendientes && !$confirmaAnteriores) {
        $pdo->rollBack();
        responder('error', 'Confirma primero las acciones anteriores.', [], 422);
    }

    $insertar = $pdo->prepare(
        'INSERT INTO acciones_cultivo (id_cultivo, accion, id_usuario) VALUES (:cultivo, :accion, :usuario)'
    );
    foreach (array_merge($pendientes, [$accion]) as $confirmada) {
        $insertar->execute([':cultivo' => $idCultivo, ':accion' => $confirmada, ':usuario' => $idUsuario]);
    }

    // Al cosechar, el cultivo queda "Por recolectar"
    if ($accion === 'Cosechado') {
        $pdo->prepare('UPDATE cultivos SET id_estado_cultivo = :estado WHERE id_cultivo = :cultivo')
            ->execute([':estado' => ID_ESTADO_POR_RECOLECTAR, ':cultivo' => $idCultivo]);
    }

    registrar_auditoria($pdo, $idUsuario, 'CONFIRMAR_ACCION', 'cultivos', [
        'id_cultivo' => $idCultivo,
        'accion'     => $accion,
        'incluye'    => $pendientes,
    ]);

    $pdo->commit();

    $prediccion = construir_prediccion($pdo, $idCultivo, $idUsuario);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('AGRA post_accion_cultivo: ' . $e->getMessage());
    if ($e->getCode() === '42S02') {
        responder('error', 'Falta actualizar la base de datos (ejecuta agra_prediccion.sql).', [], 500);
    }
    responder('error', 'No se pudo guardar la acción. Intenta más tarde.', [], 500);
}

responder('ok', 'Acción confirmada.', ['prediccion' => $prediccion]);
