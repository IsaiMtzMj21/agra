<?php
// Funciones compartidas por los scripts PHP de AGRA

// Inicia la sesión con cookie protegida (no accesible desde JavaScript)
function iniciar_sesion_segura(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
        session_start();
    }
}

// Envía una respuesta JSON y termina el script
function responder(string $status, string $message, array $extra = [], int $codigo = 200): void {
    http_response_code($codigo);
    echo json_encode(array_merge(['status' => $status, 'message' => $message], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

// Escapa texto antes de imprimirlo en HTML
function e(string $texto): string {
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}
