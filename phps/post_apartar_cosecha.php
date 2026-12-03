<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/funciones.php';

iniciar_sesion_segura();

if (empty($_SESSION['id_usuario'])) {
    responder('error', 'Debes iniciar sesión para realizar un apartado.', [], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder('error', 'Método no permitido.', [], 405);
}

$idUsuario = (int)$_SESSION['id_usuario'];
$idCosecha = filter_input(INPUT_POST, 'id_cosecha', FILTER_VALIDATE_INT);
$cantidad  = filter_input(INPUT_POST, 'cantidad', FILTER_VALIDATE_FLOAT);
$nombre    = trim($_POST['nombre_contacto'] ?? '');
$telefono  = trim($_POST['telefono_contacto'] ?? '');
$notas     = trim($_POST['notas_entrega'] ?? '');

if (!$idCosecha || !$cantidad || $cantidad <= 0) {
    responder('error', 'Por favor especifica una cantidad válida a apartar.', [], 400);
}

if (empty($nombre) || empty($telefono)) {
    responder('error', 'Por favor ingresa tu nombre y número de teléfono/WhatsApp de contacto.', [], 400);
}

try {
    $pdo->beginTransaction();

    // 1. Obtener cosecha actual y verificar disponibilidad
    $stmtCosecha = $pdo->prepare("
        SELECT c.id_cosecha, c.cantidad, c.estado_disponibilidad, cu.especie, u.nombre_unidad, h.nombre_huerto
        FROM cosechas c
        JOIN cultivos cu ON c.id_cultivo = cu.id_cultivo
        JOIN huertos h ON cu.id_huerto = h.id_huerto
        JOIN unidades_medida u ON c.id_unidad = u.id_unidad
        WHERE c.id_cosecha = :id FOR UPDATE
    ");
    $stmtCosecha->execute([':id' => $idCosecha]);
    $cosecha = $stmtCosecha->fetch();

    if (!$cosecha || !(int)$cosecha['estado_disponibilidad']) {
        $pdo->rollBack();
        responder('error', 'Esta cosecha ya no se encuentra disponible.', [], 400);
    }

    $disponibleActual = (float)$cosecha['cantidad'];
    if ($cantidad > $disponibleActual) {
        $pdo->rollBack();
        responder('error', "La cantidad solicitada supera la disponibilidad actual ({$disponibleActual} {$cosecha['nombre_unidad']}).", [], 400);
    }

    // 2. Insertar el apartado
    $stmtIns = $pdo->prepare("
        INSERT INTO apartados_cosecha (id_cosecha, id_usuario, cantidad_apartada, nombre_contacto, telefono_contacto, notas_entrega, estado_apartado)
        VALUES (:cosecha, :usuario, :cant, :nombre, :tel, :notas, 'Pendiente')
    ");
    $stmtIns->execute([
        ':cosecha' => $idCosecha,
        ':usuario' => $idUsuario,
        ':cant'    => $cantidad,
        ':nombre'  => $nombre,
        ':tel'     => $telefono,
        ':notas'   => $notas ?: null
    ]);
    $idApartado = (int)$pdo->lastInsertId();

    // 3. Descontar la cantidad disponible de la cosecha
    $nuevaCantidad = $disponibleActual - $cantidad;
    $nuevoEstadoDisp = ($nuevaCantidad > 0) ? 1 : 0;

    $stmtUpd = $pdo->prepare("
        UPDATE cosechas SET cantidad = :cant, estado_disponibilidad = :disp WHERE id_cosecha = :id
    ");
    $stmtUpd->execute([
        ':cant' => $nuevaCantidad,
        ':disp' => $nuevoEstadoDisp,
        ':id'   => $idCosecha
    ]);

    $pdo->commit();

    responder('ok', "¡Tu apartado de {$cantidad} {$cosecha['nombre_unidad']} de {$cosecha['especie']} en {$cosecha['nombre_huerto']} ha sido registrado con éxito! El productor se comunicará contigo al {$telefono}.", [
        'id_apartado'     => $idApartado,
        'nueva_disponible' => $nuevaCantidad,
        'agotado'         => ($nuevoEstadoDisp === 0)
    ]);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('AGRA post_apartar_cosecha: ' . $e->getMessage());
    responder('error', 'Error interno al registrar el apartado.', [], 500);
}

