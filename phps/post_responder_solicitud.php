<?php
// El administrador acepta o rechaza la solicitud de una persona para unirse a uno de sus huertos.
//   aceptar  -> la persona queda "Activo" en el huerto; si era Invitado pasa a Jornalero
//   rechazar -> se elimina la solicitud (la persona puede volver a solicitar)
require_once __DIR__ . '/conexion.php';   // Crea $pdo y envía las cabeceras JSON
require_once __DIR__ . '/funciones.php';
require_once __DIR__ . '/roles_lib.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder('error', 'Método no permitido.', [], 405);
}

$idAdmin = exigir_administrador($pdo);

$idSolicitud = filter_var($_POST['id_trabajador'] ?? null, FILTER_VALIDATE_INT);
$decision    = is_string($_POST['decision'] ?? null) ? $_POST['decision'] : '';
if (!$idSolicitud || $idSolicitud < 1 || !in_array($decision, ['aceptar', 'rechazar'], true)) {
    responder('error', 'Solicitud no válida.', [], 422);
}

try {
    $pdo->beginTransaction();

    // Solo solicitudes de huertos que pertenecen a este administrador
    $consulta = $pdo->prepare(
        'SELECT ht.id_trabajador, ht.id_usuario, ht.id_huerto, ht.estado,
                h.nombre_huerto, u.nombre_completo, u.id_rol
         FROM huerto_trabajadores ht
         JOIN huertos  h ON h.id_huerto  = ht.id_huerto
         JOIN usuarios u ON u.id_usuario = ht.id_usuario
         WHERE ht.id_trabajador = :solicitud AND h.id_productor = :admin
         FOR UPDATE'
    );
    $consulta->execute([':solicitud' => $idSolicitud, ':admin' => $idAdmin]);
    $solicitud = $consulta->fetch();

    if (!$solicitud) {
        $pdo->rollBack();
        responder('error', 'No encontramos esa solicitud.', [], 404);
    }
    if ($solicitud['estado'] !== 'Pendiente') {
        $pdo->rollBack();
        responder('error', 'Esa solicitud ya fue atendida.', [], 409);
    }

    $rolNuevo = null;
    if ($decision === 'aceptar') {
        $pdo->prepare("UPDATE huerto_trabajadores SET estado = 'Activo', fecha_respuesta = NOW() WHERE id_trabajador = :id")
            ->execute([':id' => $idSolicitud]);

        // Un Invitado pasa a Jornalero; quien ya tiene otro rol lo conserva
        $idInvitado   = id_rol_por_nombre($pdo, ROL_INVITADO);
        $idAlAceptar  = id_rol_por_nombre($pdo, ROL_AL_ACEPTAR);
        if ($idAlAceptar === null) {
            $pdo->rollBack();
            error_log('AGRA post_responder_solicitud: no existe el rol "' . ROL_AL_ACEPTAR . '"');
            responder('error', 'No se pudo aceptar la solicitud. Intenta más tarde.', [], 500);
        }
        if ($idInvitado !== null && (int) $solicitud['id_rol'] === $idInvitado) {
            $pdo->prepare('UPDATE usuarios SET id_rol = :rol WHERE id_usuario = :usuario')
                ->execute([':rol' => $idAlAceptar, ':usuario' => $solicitud['id_usuario']]);
            $rolNuevo = ROL_AL_ACEPTAR;
        }
    } else {
        $pdo->prepare('DELETE FROM huerto_trabajadores WHERE id_trabajador = :id')
            ->execute([':id' => $idSolicitud]);
    }

    auditar_roles($pdo, $idAdmin, $decision === 'aceptar' ? 'ACEPTAR_TRABAJADOR' : 'RECHAZAR_TRABAJADOR', 'huerto_trabajadores', [
        'id_trabajador' => $idSolicitud,
        'id_usuario'    => (int) $solicitud['id_usuario'],
        'id_huerto'     => (int) $solicitud['id_huerto'],
        'rol_nuevo'     => $rolNuevo,
    ]);

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('AGRA post_responder_solicitud: ' . $e->getMessage());
    if (falta_migracion_roles($e)) {
        responder('error', 'Falta actualizar la base de datos (ejecuta agra_roles.sql).', [], 500);
    }
    responder('error', 'No se pudo guardar la respuesta. Intenta más tarde.', [], 500);
}

responder('ok', $decision === 'aceptar'
    ? $solicitud['nombre_completo'] . ' ya es parte de ' . $solicitud['nombre_huerto'] . '.'
    : 'Solicitud de ' . $solicitud['nombre_completo'] . ' rechazada.');
