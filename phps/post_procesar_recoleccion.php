<?php
require_once '/conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);

    if (isset($data['id_recoleccion'])) {
        try {
            // Llamada al Stored Procedure de MySQL
            $stmt = $pdo->prepare("CALL procesar_inventario_recoleccion(?)");
            $stmt->execute([$data['id_recoleccion']]);

            http_response_code(200);
            echo json_encode(["status" => "success", "message" => "Recolección procesada e inventario actualizado."]);

        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
    } else {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "ID de recolección requerido."]);
    }
}
?>