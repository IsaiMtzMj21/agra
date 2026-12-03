<?php
/**
 * post_actualizar_apartado.php
 * Endpoint POST — Cambiar estado de una reserva/apartado:
 *   - 'Confirmado'
 *   - 'Entregado'
 *   - 'Cancelado' (devuelve la cantidad al stock de cosechas)
 *
 * Accesible solo por:
 *   - Administrador (rol 6)
 *   - Jefe de Campo (rol 4)
 *   - Productor dueño del huerto donde está la cosecha
 */

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/funciones.php';

iniciar_sesion_segura();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder('error', 'Método no permitido.', [], 405);
}

if (empty($_SESSION['id_usuario'])) {
    responder('error', 'Debes iniciar sesión.', [], 401);
}

$idUsuario = (int) $_SESSION['id_usuario'];
$idRol     = (int) ($_SESSION['id_rol'] ?? 0);
$esAdmin   = ($idRol === 6);
$esJefe    = ($idRol === 4);

$idApartado  = (int) ($_POST['id_apartado'] ?? 0);
$nuevoEstado = trim($_POST['nuevo_estado'] ?? '');

$estadosValidos = ['Confirmado', 'Entregado', 'Cancelado'];
if ($idApartado <= 0 || !in_array($nuevoEstado, $estadosValidos, true)) {
    responder('error', 'Datos de solicitud inválidos.', [], 400);
}

/* Consultar el apartado con datos del huerto y la cosecha */
$stmt = $pdo->prepare(
    'SELECT ac.id_apartado, ac.id_cosecha, ac.cantidad_apartada, ac.estado_apartado,
            cu.id_huerto, h.id_productor, h.nombre_huerto, cu.especie
     FROM apartados_cosecha ac
     JOIN cosechas co ON co.id_cosecha = ac.id_cosecha
     JOIN cultivos cu ON cu.id_cultivo = co.id_cultivo
     JOIN huertos h   ON h.id_huerto = cu.id_huerto
     WHERE ac.id_apartado = :id'
);
$stmt->execute([':id' => $idApartado]);
$apartado = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$apartado) {
    responder('error', 'El apartado no existe.', [], 404);
}

/* Validar permisos: debe ser Admin, Jefe de Campo o el productor dueño */
$esDueno = ((int) $apartado['id_productor'] === $idUsuario);
if (!$esAdmin && !$esJefe && !$esDueno) {
    responder('error', 'No tienes permisos para gestionar los pedidos de este huerto.', [], 403);
}

$estadoActual = $apartado['estado_apartado'];
if ($estadoActual === $nuevoEstado) {
    responder('ok', 'El apartado ya tenía ese estado.');
}

try {
    $pdo->beginTransaction();

    /* Si se cancela y estaba antes en Pendiente o Confirmado, regresamos el stock a cosechas */
    if ($nuevoEstado === 'Cancelado' && in_array($estadoActual, ['Pendiente', 'Confirmado'], true)) {
        $stmtStock = $pdo->prepare(
            'UPDATE cosechas
             SET cantidad = cantidad + :cant,
                 estado_disponibilidad = 1
             WHERE id_cosecha = :id_cosecha'
        );
        $stmtStock->execute([
            ':cant'       => $apartado['cantidad_apartada'],
            ':id_cosecha' => $apartado['id_cosecha']
        ]);
    }

    /* Si se pasa a Entregado o Confirmado desde Cancelado (reactivación), verificaríamos stock, pero típicamente fluye de Pendiente -> Confirmado / Entregado */

    /* Actualizar el estado del apartado */
    $stmtUp = $pdo->prepare('UPDATE apartados_cosecha SET estado_apartado = :st WHERE id_apartado = :id');
    $stmtUp->execute([
        ':st' => $nuevoEstado,
        ':id' => $idApartado
    ]);

    $pdo->commit();

    responder('ok', "El pedido #{$idApartado} ({$apartado['especie']}) fue marcado como «{$nuevoEstado}».");

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('AGRA error actualizar apartado: ' . $e->getMessage());
    responder('error', 'Error interno al actualizar el estado del pedido: ' . $e->getMessage(), [], 500);
}

