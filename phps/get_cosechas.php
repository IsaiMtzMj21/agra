<?php
require_once '/conexion.php';

try {
    $sql = "SELECT c.id_cosecha, cu.especie, c.cantidad, c.nombre_unidad, c.fecha_proyectada 
            FROM cosechas c 
            JOIN cultivos cu ON c.id_cultivo = cu.id_cultivo 
            WHERE c.estado_disponibilidad = TRUE";
            
    $stmt = $pdo->query($sql);
    $cosechas = $stmt->fetchAll();

    echo json_encode([
        "status" => "success",
        "data" => $cosechas
    ], JSON_PRETTY_PRINT);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>