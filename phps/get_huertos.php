<?php
require_once '/conexion.php';

try {
    $stmt = $pdo->query("SELECT id_huerto, nombre_huerto, localidad, superficie_aprox, tipo_huerto, metodo_riego FROM Huertos");
    $huertos = $stmt->fetchAll();

    echo json_encode([
        "status" => "success",
        "data" => $huertos
    ], JSON_PRETTY_PRINT);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>