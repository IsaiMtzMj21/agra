<?php
// Plantilla de configuración SMTP para envío de correos (recuperación de contraseña).
// Copia este archivo como "mail_config.php" en esta misma carpeta y coloca tus credenciales.

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587); // 587 para TLS, 465 para SSL
define('SMTP_SECURE', 'tls'); // 'tls' o 'ssl'
define('SMTP_USER', 'tu_correo@gmail.com'); // Correo remitente
define('SMTP_PASS', 'tu_contrasena_de_aplicacion'); // Contraseña de aplicación de 16 caracteres
define('SMTP_FROM_NAME', 'AGRA Soporte');

