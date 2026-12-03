<?php
// Devuelve los huertos y cultivos del usuario con sesión iniciada (JSON).
require_once __DIR__ . '/conexion.php';   // Crea $pdo y envía las cabeceras JSON
require_once __DIR__ . '/funciones.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responder('error', 'Método no permitido.', [], 405);
}

iniciar_sesion_segura();
if (empty($_SESSION['id_usuario'])) {
    responder('error', 'Tu sesión expiró. Inicia sesión de nuevo.', [], 401);
}
header('Cache-Control: no-store');

// Clave de filtro y texto que se muestra para cada estado de cultivo (id_estado_cultivo)
const ESTADOS_VISTA = [
    1 => ['crecimiento', 'En crecimiento'],
    4 => ['recolectar',  'Por recolectar'],   // en la BD: "Cosecha próxima"
];

// Huertos sin polígono guardado: cuadrado aproximado centrado en el punto,
// con el área de superficie_aprox (m²). Devuelve [[lat, lng], ...].
function limite_aproximado(float $lat, float $lng, ?float $superficie): array {
    $area   = ($superficie !== null && $superficie > 0) ? $superficie : 400.0;
    $mitad  = sqrt($area) / 2;                                  // metros
    $dLat   = $mitad / 111320;
    $dLng   = $mitad / (111320 * cos(deg2rad($lat)));
    return [
        [$lat + $dLat, $lng - $dLng],
        [$lat + $dLat, $lng + $dLng],
        [$lat - $dLat, $lng + $dLng],
        [$lat - $dLat, $lng - $dLng],
    ];
}

try {
    $idUsuario = (int) $_SESSION['id_usuario'];
    $idRol     = (int) ($_SESSION['id_rol'] ?? 0);
    $esAdmin   = ($idRol === 6);

    // Consulta de Huertos:
    // - Administrador: ve todos los huertos registrados.
    // - Productor/Trabajador: ve huertos propios O huertos donde trabaja activamente.
    if ($esAdmin) {
        $consulta = $pdo->prepare(
            'SELECT id_huerto, nombre_huerto, localidad, superficie_aprox, tipo_cultivo, cultivo_fijo,
                    ST_Y(coordenadas) AS lat, ST_X(coordenadas) AS lng
             FROM huertos
             ORDER BY nombre_huerto'
        );
        $consulta->execute();
    } else {
        $consulta = $pdo->prepare(
            'SELECT DISTINCT h.id_huerto, h.nombre_huerto, h.localidad, h.superficie_aprox, h.tipo_cultivo, h.cultivo_fijo,
                    ST_Y(h.coordenadas) AS lat, ST_X(h.coordenadas) AS lng
             FROM huertos h
             LEFT JOIN huerto_trabajadores ht ON ht.id_huerto = h.id_huerto AND ht.id_usuario = :id_trab AND ht.estado = \'Activo\'
             WHERE h.id_productor = :id_prod OR ht.id_trabajador IS NOT NULL
             ORDER BY h.nombre_huerto'
        );
        $consulta->execute([
            ':id_prod' => $idUsuario,
            ':id_trab' => $idUsuario
        ]);
    }
    $filasHuertos = $consulta->fetchAll();

    // Consulta de Cultivos:
    if ($esAdmin) {
        $consulta = $pdo->prepare(
            'SELECT cu.id_cultivo, cu.id_huerto, cu.especie, cu.variedad, cu.fecha_siembra,
                    cu.id_estado_cultivo, ec.nombre_estado
             FROM cultivos cu
             JOIN huertos h ON h.id_huerto = cu.id_huerto
             JOIN estados_cultivo ec ON ec.id_estado_cultivo = cu.id_estado_cultivo
             ORDER BY cu.fecha_siembra DESC, cu.id_cultivo DESC'
        );
        $consulta->execute();
    } else {
        $consulta = $pdo->prepare(
            'SELECT DISTINCT cu.id_cultivo, cu.id_huerto, cu.especie, cu.variedad, cu.fecha_siembra,
                    cu.id_estado_cultivo, ec.nombre_estado
             FROM cultivos cu
             JOIN huertos h ON h.id_huerto = cu.id_huerto
             JOIN estados_cultivo ec ON ec.id_estado_cultivo = cu.id_estado_cultivo
             LEFT JOIN huerto_trabajadores ht ON ht.id_huerto = h.id_huerto AND ht.id_usuario = :id_trab AND ht.estado = \'Activo\'
             WHERE h.id_productor = :id_prod OR ht.id_trabajador IS NOT NULL
             ORDER BY cu.fecha_siembra DESC, cu.id_cultivo DESC'
        );
        $consulta->execute([
            ':id_prod' => $idUsuario,
            ':id_trab' => $idUsuario
        ]);
    }
    $filasCultivos = $consulta->fetchAll();
} catch (PDOException $e) {
    error_log('AGRA get_mis_cultivos: ' . $e->getMessage());
    responder('error', 'No se pudieron cargar tus cultivos. Intenta más tarde.', [], 500);
}

$huertos = [];
foreach ($filasHuertos as $h) {
    $lat = (float) $h['lat'];
    $lng = (float) $h['lng'];
    $sup = $h['superficie_aprox'] !== null ? (float) $h['superficie_aprox'] : null;
    $huertos[] = [
        'id_huerto'  => (int) $h['id_huerto'],
        'nombre'     => $h['nombre_huerto'],
        'localidad'  => $h['localidad'],
        'superficie' => $sup,
        'tipo_cultivo' => $h['tipo_cultivo'],
        'cultivo_fijo' => $h['cultivo_fijo'],
        'lat'        => $lat,
        'lng'        => $lng,
        'limite'     => limite_aproximado($lat, $lng, $sup),
    ];
}

$cultivos = [];
foreach ($filasCultivos as $c) {
    $idEstado = (int) $c['id_estado_cultivo'];
    [$clave, $texto] = ESTADOS_VISTA[$idEstado] ?? ['otro', $c['nombre_estado']];
    $cultivos[] = [
        'id_cultivo'    => (int) $c['id_cultivo'],
        'id_huerto'     => (int) $c['id_huerto'],
        'especie'       => $c['especie'],
        'variedad'      => $c['variedad'],
        'fecha_siembra' => $c['fecha_siembra'],   // AAAA-MM-DD
        'estado_clave'  => $clave,
        'estado'        => $texto,
    ];
}

responder('ok', '', ['huertos' => $huertos, 'cultivos' => $cultivos]);