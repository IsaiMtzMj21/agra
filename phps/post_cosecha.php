<?php
require_once '/conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);

    if (isset($data['id_cultivo'], $data['cantidad'], $data['id_unidad'], $data['fecha_proyectada'])) {
        try {
            $stmt = $pdo->prepare("INSERT INTO Cosechas (id_cultivo, cantidad, id_unidad, fecha_proyectada, estado_disponibilidad) VALUES (?, ?, ?, ?, TRUE)");
            $stmt->execute([
                $data['id_cultivo'],
                $data['cantidad'],
                $data['id_unidad'],
                $data['fecha_proyectada']
            ]);

            http_response_code(201);
            echo json_encode(["status" => "success", "message" => "Cosecha registrada con éxito."]);

        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
    } else {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Datos incompletos en el payload."]);
    }
}
?>