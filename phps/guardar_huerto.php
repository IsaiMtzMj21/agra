<?php
// Guarda en una sola operación (responde JSON):
//   - un huerto nuevo con sus cultivos (cultivos opcionales), o
//   - cultivos nuevos para un huerto ya registrado (si llega id_huerto).
// Requiere las columnas de agra_registro_huerto.sql.
require_once __DIR__ . '/conexion.php';   // Crea $pdo y envía las cabeceras JSON
require_once __DIR__ . '/funciones.php';
require_once __DIR__ . '/prediccion_lib.php';   // ciclos por especie y límite de cultivos

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder('error', 'Método no permitido.', [], 405);
}

iniciar_sesion_segura();
if (empty($_SESSION['id_usuario'])) {
    responder('error', 'Tu sesión expiró. Inicia sesión de nuevo.', [], 401);
}
if ((int)($_SESSION['id_rol'] ?? 0) === 7) {
    responder('error', 'El rol de Invitado no tiene permisos para registrar huertos o cultivos.', [], 403);
}
$idUsuario = (int) $_SESSION['id_usuario'];

const ID_ESTADO_EN_CRECIMIENTO = 1;     // estados_cultivo: "En crecimiento": todos los cultivos nuevos entran así
const TIPOS_SEMILLA            = ['Natural', 'Modificada'];

function texto_post(string $campo): string {
    $valor = $_POST[$campo] ?? '';
    return is_string($valor) ? trim($valor) : '';
}

// Texto de un campo dentro de una fila de cultivo
function texto_fila(array $fila, string $campo): string {
    $valor = $fila[$campo] ?? '';
    return is_string($valor) ? trim($valor) : '';
}

// Cantidad >= 0 con hasta 2 decimales (acepta coma o punto); null si no es válida
function cantidad_post(string $campo): ?float {
    $texto = str_replace(',', '.', texto_post($campo));
    return preg_match('/^\d{1,8}(\.\d{1,2})?$/', $texto) ? (float) $texto : null;
}

$errores = [];

// ---------------------------------------------------------------------------
// Destino: huerto nuevo o huerto ya registrado
// ---------------------------------------------------------------------------
$idHuertoExistente = null;
$nombreExistente   = null;
if (texto_post('id_huerto') !== '') {
    $idHuertoExistente = filter_var(texto_post('id_huerto'), FILTER_VALIDATE_INT);
    if (!$idHuertoExistente || $idHuertoExistente < 1) {
        responder('error', 'Huerto no válido.', [], 422);
    }
    try {
        $consulta = $pdo->prepare('SELECT nombre_huerto FROM huertos WHERE id_huerto = :id AND id_productor = :usuario');
        $consulta->execute([':id' => $idHuertoExistente, ':usuario' => $idUsuario]);
        $nombreExistente = $consulta->fetchColumn();
    } catch (PDOException $e) {
        error_log('AGRA guardar_huerto: ' . $e->getMessage());
        responder('error', 'No se pudo verificar el huerto. Intenta más tarde.', [], 500);
    }
    if ($nombreExistente === false) {
        responder('error', 'No encontramos ese huerto.', [], 404);
    }
}
$esNuevo = ($idHuertoExistente === null);

// ---------------------------------------------------------------------------
// Datos del huerto (solo si es nuevo)
// ---------------------------------------------------------------------------
if ($esNuevo) {
    $direccion = texto_post('direccion');
    $ciudad    = texto_post('ciudad');
    $cp        = texto_post('codigo_postal');
    $tipo      = texto_post('tipo_cultivo');
    $fijo      = texto_post('cultivo_fijo');
    $lat       = filter_var(texto_post('latitud'), FILTER_VALIDATE_FLOAT);
    $lng       = filter_var(texto_post('longitud'), FILTER_VALIDATE_FLOAT);
    $minimo    = cantidad_post('venta_minima');
    $maximo    = cantidad_post('venta_maxima');

    if ($direccion === '' || mb_strlen($direccion, 'UTF-8') > 200) {
        $errores['direccion'] = 'Escribe la dirección del huerto (máximo 200 caracteres).';
    }
    if ($ciudad === '' || mb_strlen($ciudad, 'UTF-8') > 150) {
        $errores['ciudad'] = 'Escribe la ciudad o el municipio (máximo 150 caracteres).';
    }
    if (!preg_match('/^\d{5}$/', $cp)) {
        $errores['codigo_postal'] = 'El código postal debe tener 5 dígitos.';
    }
    if ($lat === false || $lng === false) {
        $errores['ubicacion'] = 'Elige la ubicación en el mapa.';
    } elseif ($lat < 14.0 || $lat > 33.0 || $lng < -119.0 || $lng > -86.0) {
        $errores['ubicacion'] = 'La ubicación debe estar dentro de México.';
    }
    if ($tipo === '' || mb_strlen($tipo, 'UTF-8') > 100) {
        $errores['tipo_cultivo'] = 'Escribe el tipo de cultivo (máximo 100 caracteres).';
    }
    if (!in_array($fijo, ['Fijo', 'Variable'], true)) {
        $errores['cultivo_fijo'] = 'Elige si el cultivo es fijo o variable.';
    }
    if ($minimo === null) {
        $errores['venta_minima'] = 'Escribe una cantidad en kg (0 o más).';
    }
    if ($maximo === null) {
        $errores['venta_maxima'] = 'Escribe una cantidad en kg (0 o más).';
    } elseif ($minimo !== null && $maximo < $minimo) {
        $errores['venta_maxima'] = 'El máximo no puede ser menor que el mínimo.';
    }
}

// ---------------------------------------------------------------------------
// Cultivos: cultivos[n][especie|variedad|fecha_siembra|tipo_semilla|observaciones]
// ---------------------------------------------------------------------------
$crudos = $_POST['cultivos'] ?? [];
if (!is_array($crudos)) {
    $crudos = [];
}
if (!$esNuevo && !$crudos) {
    responder('error', 'Agrega al menos un cultivo.', [], 422);
}

// Límite por cuenta: cultivos ya registrados + los nuevos
if ($crudos) {
    try {
        $actuales = contar_cultivos_usuario($pdo, $idUsuario);
    } catch (PDOException $e) {
        error_log('AGRA guardar_huerto: ' . $e->getMessage());
        responder('error', 'No se pudo verificar tus cultivos. Intenta más tarde.', [], 500);
    }
    if ($actuales + count($crudos) > MAX_CULTIVOS_POR_CUENTA) {
        $disponibles = max(0, MAX_CULTIVOS_POR_CUENTA - $actuales);
        responder('error', 'Tu cuenta permite hasta ' . MAX_CULTIVOS_POR_CUENTA . ' cultivos y ya tienes ' . $actuales . '. '
            . ($disponibles > 0
                ? 'Puedes agregar ' . $disponibles . ' más.'
                : 'Confirma la recolección de alguno para agregar más.'), [], 422);
    }
}

$manana    = date('Y-m-d', strtotime('+1 day'));   // un día de margen por la zona horaria del navegador
$cultivos  = [];
foreach ($crudos as $n => $fila) {
    if (!is_array($fila)) {
        responder('error', 'Solicitud no válida.', [], 422);
    }
    $clave = 'cultivo-' . preg_replace('/\D/', '', (string) $n);

    $opcion   = texto_fila($fila, 'especie_opcion');   // una de ESPECIES_RECOMENDADAS u "Otro"
    $otro     = (string) preg_replace('/\s+/u', ' ', texto_fila($fila, 'especie_otro'));   // un solo espacio entre palabras
    $variedad = texto_fila($fila, 'variedad');
    $fecha   = texto_fila($fila, 'fecha_siembra');
    $semilla = texto_fila($fila, 'tipo_semilla');
    $notas   = texto_fila($fila, 'observaciones');

    // Especie y días de ciclo que le corresponden ("Otro" usa el ciclo estándar)
    $especie = '';
    $dias    = null;
    if (isset(ESPECIES_RECOMENDADAS[$opcion])) {
        $especie = $opcion;
        $dias    = DIAS_A_COSECHA[ESPECIES_RECOMENDADAS[$opcion]];
    } elseif ($opcion === 'Otro') {
        $conocida = $otro !== '' ? clave_especie($otro) : null;
        if ($otro === '' || mb_strlen($otro, 'UTF-8') > 100) {
            $errores[$clave . '-especie_otro'] = 'Escribe el nombre de la especie (máximo 100 caracteres).';
        } elseif ($conocida !== null) {
            $enLista = array_search($conocida, ESPECIES_RECOMENDADAS, true);
            $errores[$clave . '-especie_otro'] = 'Esa especie está en la lista: elige «' . ($enLista !== false ? $enLista : $conocida)
                . '» arriba y escribe el tipo en Variedad.';
        } else {
            $especie = $otro;
            $dias    = DIAS_A_COSECHA_DEFECTO;
        }
    } else {
        $errores[$clave . '-especie'] = 'Elige una especie de la lista u «Otro».';
    }
    if (mb_strlen($variedad, 'UTF-8') > 100) {
        $errores[$clave . '-variedad'] = 'La variedad admite hasta 100 caracteres.';
    }

    $fechaValida = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fecha, $p) && checkdate((int) $p[2], (int) $p[3], (int) $p[1]);
    if (!$fechaValida) {
        $errores[$clave . '-fecha_siembra'] = 'Elige la fecha de siembra.';
    } elseif ($fecha > $manana) {
        $errores[$clave . '-fecha_siembra'] = 'La fecha de siembra no puede ser futura.';
    } elseif ($dias !== null && $fecha < date('Y-m-d', strtotime('-' . ($dias + 1) . ' days'))) {
        // Coherencia con el ciclo: si ya pasó el ciclo completo, el cultivo no puede estar "En crecimiento"
        $errores[$clave . '-fecha_siembra'] = 'Con un ciclo de unos ' . $dias . ' días, la fecha de siembra no puede ser anterior al '
            . date('d/m/Y', strtotime('-' . $dias . ' days')) . ': el cultivo ya habría terminado su ciclo.';
    }

    if ($semilla !== '' && !in_array($semilla, TIPOS_SEMILLA, true)) {
        $errores[$clave . '-tipo_semilla'] = 'Elige un tipo de semilla de la lista.';
    }
    if (mb_strlen($notas, 'UTF-8') > 500) {
        $errores[$clave . '-observaciones'] = 'Las observaciones admiten hasta 500 caracteres.';
    }

    $cultivos[] = [
        'especie'       => $especie,
        'variedad'      => $variedad !== '' ? $variedad : null,
        'fecha_siembra' => $fecha,
        'tipo_semilla'  => $semilla !== '' ? $semilla : null,
        'observaciones' => $notas !== '' ? $notas : null,
    ];
}

if ($errores) {
    responder('error', 'Revisa los campos marcados.', ['errores' => $errores], 422);
}

// ---------------------------------------------------------------------------
// Guardado: todo junto o nada
// ---------------------------------------------------------------------------
try {
    $pdo->beginTransaction();

    if ($esNuevo) {
        // La pantalla no pide nombre: se arma con la dirección (la columna nombre_huerto es obligatoria)
        $nombre = mb_substr('Huerto en ' . $direccion, 0, 100, 'UTF-8');
        // POINT(longitud latitud), igual que los huertos ya guardados; %F no depende del idioma del servidor
        $punto = sprintf('POINT(%.7F %.7F)', $lng, $lat);

        $pdo->prepare(
            'INSERT INTO huertos (id_productor, nombre_huerto, localidad, coordenadas, direccion, codigo_postal,
                                  tipo_cultivo, cultivo_fijo, venta_minima, venta_maxima)
             VALUES (:productor, :nombre, :localidad, ST_GeomFromText(:punto), :direccion, :cp,
                     :tipo, :fijo, :minimo, :maximo)'
        )->execute([
            ':productor' => $idUsuario,
            ':nombre'    => $nombre,
            ':localidad' => $ciudad,
            ':punto'     => $punto,
            ':direccion' => $direccion,
            ':cp'        => $cp,
            ':tipo'      => $tipo,
            ':fijo'      => $fijo,
            ':minimo'    => $minimo,
            ':maximo'    => $maximo,
        ]);
        $idHuerto = (int) $pdo->lastInsertId();
    } else {
        $idHuerto = $idHuertoExistente;
        $nombre   = $nombreExistente;
    }

    if ($cultivos) {
        $insertar = $pdo->prepare(
            'INSERT INTO cultivos (id_huerto, especie, variedad, fecha_siembra, id_estado_cultivo, tipo_semilla, observaciones)
             VALUES (:huerto, :especie, :variedad, :fecha, :estado, :semilla, :notas)'
        );
        foreach ($cultivos as $c) {
            $insertar->execute([
                ':huerto'   => $idHuerto,
                ':especie'  => $c['especie'],
                ':variedad' => $c['variedad'],
                ':fecha'    => $c['fecha_siembra'],
                ':estado'   => ID_ESTADO_EN_CRECIMIENTO,
                ':semilla'  => $c['tipo_semilla'],
                ':notas'    => $c['observaciones'],
            ]);
        }
    }

    $pdo->prepare(
        'INSERT INTO auditoria (id_usuario, accion, tabla_afectada, resultado, detalles)
         VALUES (:id, :accion, :tabla, :resultado, :detalles)'
    )->execute([
        ':id'        => $idUsuario,
        ':accion'    => $esNuevo ? 'REGISTRO_HUERTO' : 'AGREGAR_CULTIVOS',
        ':tabla'     => $esNuevo ? 'huertos' : 'cultivos',
        ':resultado' => 'Exitoso',
        ':detalles'  => json_encode([
            'id_huerto' => $idHuerto,
            'nombre'    => $nombre,
            'cultivos'  => array_column($cultivos, 'especie'),
        ], JSON_UNESCAPED_UNICODE),
    ]);

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('AGRA guardar_huerto: ' . $e->getMessage());   // Causa real, visible en el log de Apache
    if ($e->getCode() === '42S22') {   // columna desconocida: falta ejecutar agra_registro_huerto.sql
        responder('error', 'Falta actualizar la base de datos (ejecuta agra_registro_huerto.sql).', [], 500);
    }
    responder('error', 'No se pudo guardar. Intenta más tarde.', [], 500);
}

responder('ok', $esNuevo ? 'Huerto registrado.' : 'Cultivos agregados.', [
    'id_huerto' => $idHuerto,
    'cultivos'  => count($cultivos),
    'aviso'     => $esNuevo ? 'huerto' : 'cultivos',
]);