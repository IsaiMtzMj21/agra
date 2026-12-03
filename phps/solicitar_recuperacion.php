<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/funciones.php';
require_once __DIR__ . '/mail_config.php';

require_once __DIR__ . '/../vendor/phpmailer/phpmailer/src/Exception.php';
require_once __DIR__ . '/../vendor/phpmailer/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../vendor/phpmailer/phpmailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder('error', 'Método no permitido.', [], 405);
}

$correo = trim($_POST['correo'] ?? '');

if (empty($correo) || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    responder('error', 'Ingresa un correo electrónico válido.', [], 400);
}

try {
    $stmt = $pdo->prepare('SELECT id_usuario, nombre_completo, estado_cuenta FROM usuarios WHERE correo = :correo LIMIT 1');
    $stmt->execute([':correo' => $correo]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        // Por seguridad, no decimos si existe o no, o indicamos mensaje amigable
        responder('error', 'No encontramos una cuenta registrada con ese correo.', [], 404);
    }

    if (!(int)$usuario['estado_cuenta']) {
        responder('error', 'Tu cuenta se encuentra inactiva. Contacta al administrador.', [], 403);
    }

    // Generar código numérico de 6 dígitos
    $codigo = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    $token = bin2hex(random_bytes(32)); // Token seguro para asociar la sesión/formulario
    $expira = date('Y-m-d H:i:s', strtotime('+15 minutes'));

    // Invalidar códigos anteriores no usados
    $stmtUpd = $pdo->prepare('UPDATE recuperacion_contrasena SET usado = 1 WHERE id_usuario = :id AND usado = 0');
    $stmtUpd->execute([':id' => $usuario['id_usuario']]);

    // Insertar nuevo registro
    $stmtIns = $pdo->prepare('INSERT INTO recuperacion_contrasena (id_usuario, codigo, token, expira, usado) VALUES (:id, :codigo, :token, :expira, 0)');
    $stmtIns->execute([
        ':id'     => $usuario['id_usuario'],
        ':codigo' => $codigo,
        ':token'  => $token,
        ':expira' => $expira
    ]);

    // Enviar correo con PHPMailer
    $mail = new PHPMailer(true);
    $mailSent = false;
    $mailError = '';

    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = (SMTP_SECURE === 'ssl') ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';
        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            ]
        ];

        // Remitente y destinatario
        $mail->setFrom(SMTP_USER, SMTP_FROM_NAME);
        $mail->addAddress($correo, $usuario['nombre_completo']);

        // Contenido del correo
        $mail->isHTML(true);
        $mail->Subject = 'Código de verificación para restablecer tu contraseña - AGRA';
        
        $cuerpoHtml = '
        <div style="font-family: Arial, sans-serif; max-width: 520px; margin: 0 auto; padding: 24px; border: 1px solid #e5e7eb; border-radius: 8px; background-color: #ffffff; color: #1f2937;">
          <div style="text-align: center; margin-bottom: 20px;">
            <h2 style="color: #1a7f37; margin: 0;">AGRA</h2>
            <p style="color: #6b7280; font-size: 14px; margin-top: 4px;">Recuperación de Acceso</p>
          </div>
          <p>Hola <strong>' . htmlspecialchars($usuario['nombre_completo'], ENT_QUOTES, 'UTF-8') . '</strong>,</p>
          <p>Has solicitado restablecer tu contraseña o acceder a tu cuenta en AGRA. Usa el siguiente código de verificación:</p>
          <div style="text-align: center; margin: 25px 0;">
            <span style="display: inline-block; font-size: 32px; font-weight: bold; letter-spacing: 6px; padding: 12px 24px; background: #f3f4f6; border-radius: 8px; border: 1px dashed #1a7f37; color: #1a7f37;">' . $codigo . '</span>
          </div>
          <p style="font-size: 13px; color: #6b7280;">Este código es válido durante los próximos <strong>15 minutos</strong>. Si tú no realizaste esta solicitud, puedes ignorar este mensaje de forma segura.</p>
          <hr style="border: none; border-top: 1px solid #e5e7eb; margin: 20px 0;">
          <p style="text-align: center; font-size: 11px; color: #9ca3af; margin: 0;">AGRA Web &middot; Codexia</p>
        </div>';

        $mail->Body    = $cuerpoHtml;
        $mail->AltBody = "Hola {$usuario['nombre_completo']},\n\nTu código de verificación para restablecer tu contraseña en AGRA es: {$codigo}\n\nVálido por 15 minutos.\n\nSi no lo solicitaste, ignora este correo.";

        $mail->send();
        $mailSent = true;
    } catch (Exception $e) {
        $mailError = $mail->ErrorInfo;
        error_log("AGRA PHPMailer Error: " . $mailError);
    }

    // Si aún no se han configurado credenciales reales de SMTP de Gmail, 
    // incluimos el código en modo simulación/desarrollo para que el usuario pueda probar el flujo sin trabarse
    $esSimulacion = (SMTP_USER === 'tu_correo@gmail.com' || !$mailSent);

    responder('ok', $mailSent 
        ? 'Hemos enviado un código de verificación a tu correo.' 
        : 'Código generado (Modo local/demo: ' . $codigo . '). Para recibirlo en tu bandeja, configura phps/mail_config.php con tu cuenta de Google.', 
        [
            'token' => $token,
            'correo' => $correo,
            'demo_codigo' => $esSimulacion ? $codigo : null
        ]
    );

} catch (PDOException $e) {
    error_log('AGRA solicitar_recuperacion: ' . $e->getMessage());
    responder('error', 'Error al procesar la solicitud. Intenta más tarde.', [], 500);
}

