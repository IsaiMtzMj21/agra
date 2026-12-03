<?php
/**
 * post_eliminar_huerto.php
 * Endpoint POST — eliminar un huerto propio (o cualquiera si es Admin).
 */

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/funciones.php';

iniciar_sesion_segura();

header('Content-Type: application/json; charset=utf-8');

/* ── Solo POST ─────────────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder('error', 'Método no permitido.', [], 405);
}

/* ── Sesión requerida ──────────────────────────────────────── */
if (empty($_SESSION['id_usuario'])) {
    responder('error', 'Debes iniciar sesión para realizar esta acción.', [], 401);
}

$idUsuario = (int) $_SESSION['id_usuario'];
$idRol     = (int) ($_SESSION['id_rol'] ?? 0);
$esAdmin   = ($idRol === 6);

/* ── Input ─────────────────────────────────────────────────── */
$idHuerto = (int) ($_POST['id_huerto'] ?? 0);

if ($idHuerto <= 0) {
    responder('error', 'Huerto no especificado.', [], 400);
}

/* ── Verificar existencia y propiedad ──────────────────────── */
$sql = 'SELECT id_huerto, nombre_huerto FROM huertos WHERE id_huerto = :id';
if (!$esAdmin) {
    $sql .= ' AND id_productor = :uid';
}

$stmtOwn = $pdo->prepare($sql);
$stmtOwn->bindValue(':id', $idHuerto, PDO::PARAM_INT);
if (!$esAdmin) {
    $stmtOwn->bindValue(':uid', $idUsuario, PDO::PARAM_INT);
}
$stmtOwn->execute();
$huerto = $stmtOwn->fetch(PDO::FETCH_ASSOC);

if (!$huerto) {
    responder('error', 'No tienes permiso para eliminar este huerto o no existe.', [], 403);
}

/* ── Verificar apartados pendientes ────────────────────────── */
$stmtApart = $pdo->prepare(
    "SELECT COUNT(*) AS total
     FROM apartados_cosecha ac
     JOIN cosechas co ON co.id_cosecha = ac.id_cosecha
     JOIN cultivos cu ON cu.id_cultivo = co.id_cultivo
     WHERE cu.id_huerto = :id AND ac.estado_apartado = 'Pendiente'"
);
$stmtApart->execute([':id' => $idHuerto]);
$pendientes = (int) $stmtApart->fetchColumn();

if ($pendientes > 0) {
    responder(
        'error',
        "No es posible eliminar el huerto «{$huerto['nombre_huerto']}» porque tiene {$pendientes} reserva(s) pendiente(s). Cancélalas o finalízalas primero.",
        [],
        409
    );
}

/* ── Eliminar en cascada respetando llaves foráneas ────────── */
try {
    $pdo->beginTransaction();

    /* 1. Recolecciones ligadas a cosechas de este huerto */
    $pdo->prepare(
        'DELETE r FROM recolecciones r
         JOIN cosechas co ON co.id_cosecha = r.id_cosecha
         JOIN cultivos cu ON cu.id_cultivo = co.id_cultivo
         WHERE cu.id_huerto = :id'
    )->execute([':id' => $idHuerto]);

    /* 2. Apartados de cosecha */
    $pdo->prepare(
        'DELETE ac FROM apartados_cosecha ac
         JOIN cosechas co ON co.id_cosecha = ac.id_cosecha
         JOIN cultivos cu ON cu.id_cultivo = co.id_cultivo
         WHERE cu.id_huerto = :id'
    )->execute([':id' => $idHuerto]);

    /* 3. Cosechas */
    $pdo->prepare(
        'DELETE co FROM cosechas co
         JOIN cultivos cu ON cu.id_cultivo = co.id_cultivo
         WHERE cu.id_huerto = :id'
    )->execute([':id' => $idHuerto]);

    /* 4. Acciones de cultivo ligadas a este huerto */
    $pdo->prepare(
        'DELETE a FROM acciones_cultivo a
         JOIN cultivos cu ON cu.id_cultivo = a.id_cultivo
         WHERE cu.id_huerto = :id'
    )->execute([':id' => $idHuerto]);

    /* 5. Cultivos */
    $pdo->prepare('DELETE FROM cultivos WHERE id_huerto = :id')
        ->execute([':id' => $idHuerto]);

    /* 6. Alertas sanitarias */
    $pdo->prepare('DELETE FROM alertas_sanitarias WHERE id_huerto = :id')
        ->execute([':id' => $idHuerto]);

    /* 7. Trabajadores asignados al huerto */
    $pdo->prepare('DELETE FROM huerto_trabajadores WHERE id_huerto = :id')
        ->execute([':id' => $idHuerto]);

    /* 8. Finalmente, el huerto */
    $pdo->prepare('DELETE FROM huertos WHERE id_huerto = :id')
        ->execute([':id' => $idHuerto]);

    $pdo->commit();

    responder('ok', "El huerto «{$huerto['nombre_huerto']}» fue eliminado correctamente.");

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('AGRA error eliminar huerto: ' . $e->getMessage());
    responder('error', 'Error interno al eliminar el huerto: ' . $e->getMessage(), [], 500);
}
