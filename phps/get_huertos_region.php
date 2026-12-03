<?php
require_once __DIR__ . '/../phps/funciones.php';
iniciar_sesion_segura();
if (empty($_SESSION['id_usuario'])) { responder('error','No autenticado',[],401); }
require_once __DIR__ . '/../phps/conexion.php';
header('Content-Type: application/json; charset=UTF-8');

try {
    $stmt = $pdo->query("
        SELECT 
            h.id_huerto,
            h.nombre_huerto,
            h.localidad,
            h.direccion,
            h.tipo_huerto,
            h.tipo_cultivo,
            h.venta_minima,
            h.venta_maxima,
            h.superficie_aprox,
            h.metodo_riego,
            h.observaciones AS obs_huerto,
            ST_Y(h.coordenadas) AS lat,
            ST_X(h.coordenadas) AS lng
        FROM huertos h
        ORDER BY h.nombre_huerto
    ");
    $huertos = $stmt->fetchAll();

    // Para cada huerto obtener cultivos con cosechas disponibles
    $stmtCult = $pdo->prepare("
        SELECT 
            c.id_cultivo,
            c.especie,
            c.variedad,
            c.fecha_siembra,
            c.tipo_semilla,
            c.observaciones,
            ec.nombre_estado,
            co.id_cosecha,
            co.cantidad,
            co.fecha_proyectada,
            co.estado_disponibilidad,
            u.nombre_unidad
        FROM cultivos c
        JOIN estados_cultivo ec ON c.id_estado_cultivo = ec.id_estado_cultivo
        LEFT JOIN cosechas co ON co.id_cultivo = c.id_cultivo AND co.estado_disponibilidad = 1
        LEFT JOIN unidades_medida u ON co.id_unidad = u.id_unidad
        WHERE c.id_huerto = :id_huerto
        ORDER BY c.especie
    ");

    foreach ($huertos as &$h) {
        $stmtCult->execute([':id_huerto' => $h['id_huerto']]);
        $cultivos = $stmtCult->fetchAll();
        // Agrupar cosechas por cultivo
        $cultivosMap = [];
        foreach ($cultivos as $c) {
            $k = $c['id_cultivo'];
            if (!isset($cultivosMap[$k])) {
                $cultivosMap[$k] = [
                    'id_cultivo'   => $c['id_cultivo'],
                    'especie'      => $c['especie'],
                    'variedad'     => $c['variedad'],
                    'fecha_siembra'=> $c['fecha_siembra'],
                    'tipo_semilla' => $c['tipo_semilla'],
                    'observaciones'=> $c['observaciones'],
                    'nombre_estado'=> $c['nombre_estado'],
                    'cosechas'     => []
                ];
            }
            if ($c['id_cosecha']) {
                $cultivosMap[$k]['cosechas'][] = [
                    'id_cosecha'          => $c['id_cosecha'],
                    'cantidad'            => $c['cantidad'],
                    'nombre_unidad'       => $c['nombre_unidad'],
                    'fecha_proyectada'    => $c['fecha_proyectada'],
                    'estado_disponibilidad' => (bool)$c['estado_disponibilidad'],
                ];
            }
        }
        $h['cultivos'] = array_values($cultivosMap);
    }

    echo json_encode(['status' => 'success', 'data' => $huertos], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log('AGRA get_huertos_region: ' . $e->getMessage());
    responder('error', 'Error interno', [], 500);
}
?>
