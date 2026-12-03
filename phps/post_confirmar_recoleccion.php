<?php
// Confirma la recolección de un cultivo ya cosechado: lo elimina de la base de datos (y con ello del mapa).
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
if (!$idCultivo || $idCultivo < 1) {
    responder('error', 'Solicitud no válida.', [], 422);
}

try {
    $cultivo = cargar_cultivo($pdo, $idCultivo, $idUsuario);
    if ($cultivo === null) {
        responder('error', 'No encontramos ese cultivo.', [], 404);
    }

    $pdo->beginTransaction();

    // Solo se puede confirmar la recolección de un cultivo ya cosechado
    $hechas = acciones_realizadas($pdo, $idCultivo, true);
    if (!isset($hechas['Cosechado'])) {
        $pdo->rollBack();
        responder('error', 'Primero confirma que el cultivo ya fue cosechado.', [], 409);
    }

    // Registros que dependen del cultivo (llaves foráneas): recolecciones -> cosechas -> acciones -> cultivo
    $borrarRecolecciones = $pdo->prepare(
        'DELETE r FROM recolecciones r
         JOIN cosechas c ON c.id_cosecha = r.id_cosecha
         WHERE c.id_cultivo = :cultivo'
    );
    $borrarRecolecciones->execute([':cultivo' => $idCultivo]);
    $nRecolecciones = $borrarRecolecciones->rowCount();

    $borrarCosechas = $pdo->prepare('DELETE FROM cosechas WHERE id_cultivo = :cultivo');
    $borrarCosechas->execute([':cultivo' => $idCultivo]);
    $nCosechas = $borrarCosechas->rowCount();

    $pdo->prepare('DELETE FROM acciones_cultivo WHERE id_cultivo = :cultivo')->execute([':cultivo' => $idCultivo]);
    $pdo->prepare('DELETE FROM cultivos WHERE id_cultivo = :cultivo')->execute([':cultivo' => $idCultivo]);

    // La auditoría conserva constancia de lo que se eliminó
    registrar_auditoria($pdo, $idUsuario, 'CONFIRMAR_RECOLECCION', 'cultivos', [
        'id_cultivo'              => $idCultivo,
        'especie'                 => $cultivo['especie'],
        'fecha_siembra'           => $cultivo['fecha_siembra'],
        'id_huerto'               => (int) $cultivo['id_huerto'],
        'cosechas_eliminadas'     => $nCosechas,
        'recolecciones_eliminadas' => $nRecolecciones,
    ]);

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('AGRA post_confirmar_recoleccion: ' . $e->getMessage());
    if ($e->getCode() === '42S02') {
        responder('error', 'Falta actualizar la base de datos (ejecuta agra_prediccion.sql).', [], 500);
    }
    responder('error', 'No se pudo confirmar la recolección. Intenta más tarde.', [], 500);
}

responder('ok', 'Se ha confirmado la recolección.');
