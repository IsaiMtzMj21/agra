<?php
// Devuelve (JSON) las solicitudes pendientes y los empleados de los huertos del administrador.
require_once __DIR__ . '/conexion.php';   // Crea $pdo y envía las cabeceras JSON
require_once __DIR__ . '/funciones.php';
require_once __DIR__ . '/roles_lib.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responder('error', 'Método no permitido.', [], 405);
}

$idAdmin = exigir_administrador($pdo);
header('Cache-Control: no-store');

try {
    $roles = roles_asignables($pdo);

    // Quién pidió unirse a alguno de mis huertos
    $consulta = $pdo->prepare(
        "SELECT ht.id_trabajador, u.nombre_completo, u.correo, r.nombre_rol, h.nombre_huerto, ht.fecha_solicitud
         FROM huerto_trabajadores ht
         JOIN huertos  h ON h.id_huerto  = ht.id_huerto
         JOIN usuarios u ON u.id_usuario = ht.id_usuario
         JOIN roles    r ON r.id_rol     = u.id_rol
         WHERE h.id_productor = :admin AND ht.estado = 'Pendiente'
         ORDER BY ht.fecha_solicitud, ht.id_trabajador"
    );
    $consulta->execute([':admin' => $idAdmin]);
    $filasSolicitudes = $consulta->fetchAll();

    // Quién ya trabaja en mis huertos (una fila por persona y huerto)
    $consulta = $pdo->prepare(
        "SELECT u.id_usuario, u.nombre_completo, u.correo, u.id_rol, r.nombre_rol, h.nombre_huerto
         FROM huerto_trabajadores ht
         JOIN huertos  h ON h.id_huerto  = ht.id_huerto
         JOIN usuarios u ON u.id_usuario = ht.id_usuario
         JOIN roles    r ON r.id_rol     = u.id_rol
         WHERE h.id_productor = :admin AND ht.estado = 'Activo'
         ORDER BY u.nombre_completo, h.nombre_huerto"
    );
    $consulta->execute([':admin' => $idAdmin]);
    $filasEmpleados = $consulta->fetchAll();
} catch (PDOException $e) {
    error_log('AGRA get_trabajadores: ' . $e->getMessage());
    if (falta_migracion_roles($e)) {
        responder('error', 'Falta actualizar la base de datos (ejecuta agra_roles.sql).', [], 500);
    }
    responder('error', 'No se pudo cargar la información. Intenta más tarde.', [], 500);
}

$solicitudes = [];
foreach ($filasSolicitudes as $f) {
    $solicitudes[] = [
        'id_trabajador'   => (int) $f['id_trabajador'],
        'nombre'          => $f['nombre_completo'],
        'correo'          => $f['correo'],
        'rol'             => $f['nombre_rol'],
        'huerto'          => $f['nombre_huerto'],
        'fecha_solicitud' => $f['fecha_solicitud'],
    ];
}

// Una fila por persona, con la lista de sus huertos
$empleados = [];
foreach ($filasEmpleados as $f) {
    $id = (int) $f['id_usuario'];
    if (!isset($empleados[$id])) {
        $empleados[$id] = [
            'id_usuario' => $id,
            'nombre'     => $f['nombre_completo'],
            'correo'     => $f['correo'],
            'id_rol'     => (int) $f['id_rol'],
            'rol'        => $f['nombre_rol'],
            'huertos'    => [],
        ];
    }
    $empleados[$id]['huertos'][] = $f['nombre_huerto'];
}

responder('ok', '', [
    'roles'       => $roles,
    'solicitudes' => $solicitudes,
    'empleados'   => array_values($empleados),
]);
