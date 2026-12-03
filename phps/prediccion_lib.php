<?php
// AGRA · Lógica compartida de la pantalla de predicción de cosecha.
// La usan get_prediccion.php, post_accion_cultivo.php y post_confirmar_recoleccion.php.

// Acciones que el productor confirma, en el orden en que ocurren (Sembrado ya viene del registro)
const ACCIONES_CULTIVO = ['Cuidado', 'Fumigado', 'Cosechado'];

// estados_cultivo: al confirmar "Cosechado" el cultivo pasa a 4 ("Cosecha próxima", que la app muestra como "Por recolectar")
const ID_ESTADO_POR_RECOLECTAR = 4;

const ETIQUETA_ESTADO = [
    1 => ['crecimiento', 'En crecimiento'],
    4 => ['recolectar',  'Por recolectar'],
];

// ---------------------------------------------------------------------------
// CALENDARIO APROXIMADO
// Días desde la siembra hasta la cosecha. Son valores de referencia: AJÚSTALOS
// a tu región, variedades y época de siembra. Las llaves van en minúsculas y sin acentos.
// ---------------------------------------------------------------------------
const DIAS_A_COSECHA = [
    // Granos y leguminosas
    'maiz' => 150, 'frijol' => 100, 'haba' => 120, 'chicharo' => 90,
    'avena' => 120, 'trigo' => 150, 'cebada' => 140, 'sorgo' => 120,
    // Frutos
    'jitomate' => 120, 'tomate' => 100, 'chile' => 130, 'pimiento' => 120, 'berenjena' => 110,
    'calabacita' => 55, 'calabaza' => 100, 'pepino' => 60, 'sandia' => 90, 'melon' => 90,
    // Hojas y crucíferas
    'lechuga' => 65, 'espinaca' => 45, 'acelga' => 60, 'cilantro' => 50, 'perejil' => 70,
    'col' => 100, 'repollo' => 100, 'coliflor' => 90, 'brocoli' => 90,
    // Raíces y bulbos
    'rabano' => 30, 'zanahoria' => 100, 'betabel' => 70, 'cebolla' => 150, 'ajo' => 180,
    'papa' => 110, 'camote' => 120,
];
const DIAS_A_COSECHA_DEFECTO = 90;   // "Otro": especie que no está en la lista

// Máximo de cultivos registrados al mismo tiempo por cuenta
const MAX_CULTIVOS_POR_CUENTA = 20;

// Opciones que se ofrecen al registrar un cultivo: nombre que se guarda => llave de DIAS_A_COSECHA
const ESPECIES_RECOMENDADAS = [
    'Maíz' => 'maiz', 'Frijol' => 'frijol', 'Haba' => 'haba', 'Chícharo' => 'chicharo',
    'Avena' => 'avena', 'Trigo' => 'trigo', 'Cebada' => 'cebada', 'Sorgo' => 'sorgo',
    'Jitomate' => 'jitomate', 'Tomate' => 'tomate', 'Chile' => 'chile', 'Pimiento' => 'pimiento',
    'Berenjena' => 'berenjena', 'Calabacita' => 'calabacita', 'Calabaza' => 'calabaza',
    'Pepino' => 'pepino', 'Sandía' => 'sandia', 'Melón' => 'melon',
    'Lechuga' => 'lechuga', 'Espinaca' => 'espinaca', 'Acelga' => 'acelga', 'Cilantro' => 'cilantro',
    'Perejil' => 'perejil', 'Col' => 'col', 'Repollo' => 'repollo', 'Coliflor' => 'coliflor',
    'Brócoli' => 'brocoli', 'Rábano' => 'rabano', 'Zanahoria' => 'zanahoria', 'Betabel' => 'betabel',
    'Cebolla' => 'cebolla', 'Ajo' => 'ajo', 'Papa' => 'papa', 'Camote' => 'camote',
];

// Cuidado y fumigado se ubican en esta proporción del ciclo (0.35 = al 35 % de los días)
const AVANCE_CUIDADO  = 0.35;
const AVANCE_FUMIGADO = 0.65;

const DESCRIPCION_ETAPA = [
    'Sembrado'  => 'Fecha de siembra registrada.',
    'Cuidado'   => 'Riego, deshierbe y fertilización.',
    'Fumigado'  => 'Control preventivo de plagas y enfermedades.',
    'Cosechado' => 'Cosecha estimada según el ciclo del cultivo.',
];

function normalizar_texto(string $texto): string {
    $texto = mb_strtolower(trim($texto), 'UTF-8');
    return strtr($texto, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
}

// Busca la especie por palabras ("Maíz blanco" -> maiz, "Tomates" -> tomate); null si no la conoce
function clave_especie(string $especie): ?string {
    $palabras = preg_split('/[^a-z0-9]+/', normalizar_texto($especie), -1, PREG_SPLIT_NO_EMPTY);
    foreach ($palabras as $palabra) {
        $variantes = [$palabra];
        if (substr($palabra, -2) === 'es') {
            $variantes[] = substr($palabra, 0, -2);
        }
        if (substr($palabra, -1) === 's') {
            $variantes[] = substr($palabra, 0, -1);
        }
        foreach ($variantes as $variante) {
            if (isset(DIAS_A_COSECHA[$variante])) {
                return $variante;
            }
        }
    }
    return null;
}

function dias_a_cosecha(string $especie): int {
    $clave = clave_especie($especie);
    return $clave !== null ? DIAS_A_COSECHA[$clave] : DIAS_A_COSECHA_DEFECTO;
}

// ---------------------------------------------------------------------------
// Consultas
// ---------------------------------------------------------------------------

// Cultivo con su huerto, solo si pertenece al usuario
function cargar_cultivo(PDO $pdo, int $idCultivo, int $idUsuario): ?array {
    $consulta = $pdo->prepare(
        'SELECT DISTINCT cu.id_cultivo, cu.especie, cu.variedad, cu.fecha_siembra, cu.id_estado_cultivo,
                ec.nombre_estado, h.id_huerto, h.nombre_huerto, h.localidad, h.direccion
         FROM cultivos cu
         JOIN huertos h ON h.id_huerto = cu.id_huerto
         JOIN estados_cultivo ec ON ec.id_estado_cultivo = cu.id_estado_cultivo
         LEFT JOIN huerto_trabajadores ht ON ht.id_huerto = h.id_huerto AND ht.id_usuario = :trabajador AND ht.estado = \'Activo\'
         WHERE cu.id_cultivo = :cultivo AND (h.id_productor = :usuario OR ht.id_trabajador IS NOT NULL)'
    );
    $consulta->execute([
        ':cultivo'    => $idCultivo,
        ':usuario'    => $idUsuario,
        ':trabajador' => $idUsuario
    ]);
    $fila = $consulta->fetch();
    return $fila ?: null;
}

// Cultivos que tiene registrados el usuario (cuenta para el límite por cuenta)
function contar_cultivos_usuario(PDO $pdo, int $idUsuario): int {
    $consulta = $pdo->prepare(
        'SELECT COUNT(*) FROM cultivos cu JOIN huertos h ON h.id_huerto = cu.id_huerto WHERE h.id_productor = :usuario'
    );
    $consulta->execute([':usuario' => $idUsuario]);
    return (int) $consulta->fetchColumn();
}

// ['Cuidado' => '2026-06-20 10:15:00', ...]
function acciones_realizadas(PDO $pdo, int $idCultivo, bool $bloquear = false): array {
    $consulta = $pdo->prepare(
        'SELECT accion, fecha_realizada FROM acciones_cultivo WHERE id_cultivo = :cultivo'
        . ($bloquear ? ' FOR UPDATE' : '')
    );
    $consulta->execute([':cultivo' => $idCultivo]);
    $hechas = [];
    foreach ($consulta->fetchAll() as $fila) {
        $hechas[$fila['accion']] = $fila['fecha_realizada'];
    }
    return $hechas;
}

function registrar_auditoria(PDO $pdo, int $idUsuario, string $accion, string $tabla, array $detalles): void {
    $pdo->prepare(
        'INSERT INTO auditoria (id_usuario, accion, tabla_afectada, resultado, detalles)
         VALUES (:usuario, :accion, :tabla, :resultado, :detalles)'
    )->execute([
        ':usuario'   => $idUsuario,
        ':accion'    => $accion,
        ':tabla'     => $tabla,
        ':resultado' => 'Exitoso',
        ':detalles'  => json_encode($detalles, JSON_UNESCAPED_UNICODE),
    ]);
}

// ---------------------------------------------------------------------------
// Datos que consume la pantalla
// ---------------------------------------------------------------------------
function construir_prediccion(PDO $pdo, int $idCultivo, int $idUsuario): ?array {
    $c = cargar_cultivo($pdo, $idCultivo, $idUsuario);
    if ($c === null) {
        return null;
    }

    $hechas  = acciones_realizadas($pdo, $idCultivo);
    $dias    = dias_a_cosecha($c['especie']);
    $siembra = new DateTimeImmutable($c['fecha_siembra']);
    $sumar   = function (int $n) use ($siembra): string {
        return $siembra->modify('+' . $n . ' days')->format('Y-m-d');
    };

    $estimadas = [
        'Cuidado'   => $sumar(max(1, (int) round($dias * AVANCE_CUIDADO))),
        'Fumigado'  => $sumar(max(2, (int) round($dias * AVANCE_FUMIGADO))),
        'Cosechado' => $sumar($dias),
    ];

    $etapas = [[
        'clave'           => 'sembrado',
        'nombre'          => 'Sembrado',
        'descripcion'     => DESCRIPCION_ETAPA['Sembrado'],
        'fecha_estimada'  => $c['fecha_siembra'],
        'fecha_realizada' => $c['fecha_siembra'],
        'realizada'       => true,
    ]];
    $actual = 'sembrado';

    foreach (ACCIONES_CULTIVO as $accion) {
        $hecha = isset($hechas[$accion]);
        $etapas[] = [
            'clave'           => strtolower($accion),
            'nombre'          => $accion,
            'descripcion'     => DESCRIPCION_ETAPA[$accion],
            'fecha_estimada'  => $estimadas[$accion],
            'fecha_realizada' => $hecha ? $hechas[$accion] : null,
            'realizada'       => $hecha,
        ];
        if ($hecha) {
            $actual = strtolower($accion);
        }
    }

    $idEstado = (int) $c['id_estado_cultivo'];
    [$claveEstado, $textoEstado] = ETIQUETA_ESTADO[$idEstado] ?? ['otro', $c['nombre_estado']];

    $direccion = trim((string) $c['direccion']);
    if ($direccion === '') {   // huertos registrados antes de existir ese campo
        $direccion = $c['nombre_huerto'] . ', ' . $c['localidad'];
    }

    return [
        'cultivo' => [
            'id_cultivo'    => (int) $c['id_cultivo'],
            'especie'       => $c['especie'],
            'fecha_siembra' => $c['fecha_siembra'],
            'estado'        => $textoEstado,
            'estado_clave'  => $claveEstado,
            'dias_ciclo'    => $dias,
            'huerto'        => ['nombre' => $c['nombre_huerto'], 'direccion' => $direccion],
        ],
        'etapas'                      => $etapas,
        'etapa_actual'                => $actual,
        'puede_confirmar_recoleccion' => isset($hechas['Cosechado']),
    ];
}