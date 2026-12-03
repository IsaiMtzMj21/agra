<?php
// SOLO PARA PRUEBAS LOCALES: borra este archivo cuando todo funcione.
// Si la conexión falla, conexion.php mostrará aquí el motivo.
require_once __DIR__ . '/conexion.php';

$resultado = [
    'php'                  => PHP_VERSION,
    'extension_pdo_mysql'  => extension_loaded('pdo_mysql'),
    'extension_mbstring'   => extension_loaded('mbstring'),
    'conexion'             => 'ok',
];

$idRolPrueba = null;
try {
    $columnas = $pdo->query('SHOW COLUMNS FROM usuarios')->fetchAll();
    $resultado['tabla_usuarios'] = array_map(function ($c) {
        return $c['Field'] . ' ' . $c['Type'];
    }, $columnas);
    $resultado['roles'] = $pdo->query('SELECT id_rol, nombre_rol FROM roles ORDER BY id_rol')->fetchAll();
    $resultado['usuarios_registrados'] = (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();

    $idRolPrueba = $pdo->query("SELECT id_rol FROM roles WHERE nombre_rol = 'Jornalero'")->fetchColumn();
    $resultado['rol_por_defecto_jornalero'] = $idRolPrueba === false
        ? 'NO EXISTE: ejecuta sql/roles_mockup.sql'
        : 'ok (id_rol ' . $idRolPrueba . ')';
} catch (PDOException $e) {
    $resultado['tabla_usuarios'] = 'Error: ' . $e->getMessage();
}

// Inserción de prueba: misma consulta que registro.php, con el rol por defecto; se revierte al final
if ($idRolPrueba) {
    try {
        $pdo->beginTransaction();
        $prueba = $pdo->prepare(
            'INSERT INTO usuarios (id_rol, nombre_completo, correo, password_hash)
             VALUES (:rol, :nombre, :correo, :hash)'
        );
        $prueba->execute([
            ':rol'    => (int) $idRolPrueba,
            ':nombre' => 'Prueba diagnóstico',
            ':correo' => 'prueba@diagnostico.local',
            ':hash'   => password_hash('12345678', PASSWORD_DEFAULT),
        ]);
        $resultado['insercion_de_prueba'] = 'ok (se revirtió, no queda ningún registro)';
    } catch (PDOException $e) {
        $resultado['insercion_de_prueba'] = 'Error: ' . $e->getMessage();
    }
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
} else {
    $resultado['insercion_de_prueba'] = 'omitida: falta el rol Jornalero';
}

echo json_encode($resultado, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);