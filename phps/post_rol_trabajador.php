<?php
// El administrador cambia el rol de uno de sus empleados (Jornalero, Jefe de Campo o Ingeniero Agrónomo).
require_once __DIR__ . '/conexion.php';   // Crea $pdo y envía las cabeceras JSON
require_once __DIR__ . '/funciones.php';
require_once __DIR__ . '/roles_lib.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder('error', 'Método no permitido.', [], 405);
}

$idAdmin = exigir_administrador($pdo);

$idUsuario = filter_var($_POST['id_usuario'] ?? null, FILTER_VALIDATE_INT);
$idRol     = filter_var($_POST['id_rol'] ?? null, FILTER_VALIDATE_INT);
if (!$idUsuario || $idUsuario < 1 || !$idRol || $idRol < 1) {
    responder('error', 'Solicitud no válida.', [], 422);
}
if ($idUsuario === $idAdmin) {
    responder('error', 'No puedes cambiar tu propio rol desde aquí.', [], 422);
}

try {
    // Solo se puede asignar uno de los roles permitidos
    $nombreRol = null;
    foreach (roles_asignables($pdo) as $rol) {
        if ($rol['id_rol'] === $idRol) {
            $nombreRol = $rol['nombre_rol'];
        }
    }
    if ($nombreRol === null) {
        responder('error', 'Rol no válido.', [], 422);
    }

    $pdo->beginTransaction();

    // Solo empleados activos en algún huerto de este administrador
    $consulta = $pdo->prepare(
        "SELECT u.id_rol, u.nombre_completo
         FROM usuarios u
         WHERE u.id_usuario = :usuario
           AND EXISTS (SELECT 1
                       FROM huerto_trabajadores ht
                       JOIN huertos h ON h.id_huerto = ht.id_huerto
                       WHERE ht.id_usuario = u.id_usuario
                         AND ht.estado = 'Activo'
                         AND h.id_productor = :admin)
         FOR UPDATE"
    );
    $consulta->execute([':usuario' => $idUsuario, ':admin' => $idAdmin]);
    $empleado = $consulta->fetch();

    if (!$empleado) {
        $pdo->rollBack();
        responder('error', 'No encontramos a esa persona entre tus empleados.', [], 404);
    }

    if ((int) $empleado['id_rol'] !== $idRol) {
        $pdo->prepare('UPDATE usuarios SET id_rol = :rol WHERE id_usuario = :usuario')
            ->execute([':rol' => $idRol, ':usuario' => $idUsuario]);

        auditar_roles($pdo, $idAdmin, 'CAMBIO_ROL_TRABAJADOR', 'usuarios', [
            'id_usuario'   => $idUsuario,
            'rol_anterior' => (int) $empleado['id_rol'],
            'rol_nuevo'    => $idRol,
        ]);
    }

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('AGRA post_rol_trabajador: ' . $e->getMessage());
    if (falta_migracion_roles($e)) {
        responder('error', 'Falta actualizar la base de datos (ejecuta agra_roles.sql).', [], 500);
    }
    responder('error', 'No se pudo cambiar el rol. Intenta más tarde.', [], 500);
}

responder('ok', 'Ahora ' . $empleado['nombre_completo'] . ' es ' . $nombreRol . '.', ['rol' => $nombreRol]);
