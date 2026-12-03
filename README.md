# 🌱 AGRA — Red Agroalimentaria Hidalguense

Plataforma web geoespacial para la ubicación de huertos familiares, aprovechamiento de hortalizas de traspatio y logística sostenible en **Mixquiahuala de Juárez, Hidalgo, México**.

Proyecto Integrador de 5º Semestre — **Instituto Tecnológico Superior del Occidente del Estado de Hidalgo (ITSOEH)**, División de Ingeniería en Sistemas Computacionales.

---

## 🎯 Propósito del proyecto

Conectar directamente a productores de traspatio y huertos locales con los vecinos de su colonia, evitando el desperdicio de excedentes agrícolas, reduciendo la huella de carbono por transporte foráneo y fortaleciendo la economía familiar sin intermediarios.

---

## ✨ Funcionalidades principales

- **🗺️ Explorar Huertos (Mapa Interactivo):** Visualización con **Leaflet** (vista callejero OpenStreetMap y vista satelital Esri), filtrado por especie/hortaliza y detalle de cultivos y cosechas disponibles.
- **🛒 Reserva / Apartado de Cosechas:** Los usuarios invitados pueden apartar cosechas disponibles en tiempo real con descuento automático de inventario mediante transacciones PDO.
- **📦 Gestión de Pedidos:** Panel exclusivo para Jefes de Campo, productores y Administradores para confirmar, marcar como entregado o cancelar pedidos (con reintegro automático de stock) y contacto directo por WhatsApp.
- **🌿 Gestión de Huertos y Cultivos:** Alta de huertos con ubicación geoespacial (`POINT`), seguimiento de cultivos, confirmación de labores agrícolas y eliminación segura en cascada.
- **📊 Módulo de Desarrollo Sustentable:** Sección informativa e interactiva con el enfoque de Triple Resultado (Ambiental, Social, Económico), alineación con los ODS (2, 11 y 12) y simulador de huella de carbono.
- **🔐 Control de Acceso por Roles (RBAC):** Diferenciación de permisos para *Administrador*, *Jefe de Campo*, *Ingeniero Agrónomo*, *Jornalero* e *Invitado*.
- **📧 Recuperación de Contraseña:** Envío de códigos de verificación mediante SMTP (PHPMailer).

---

## 🛠️ Tecnologías utilizadas

- **Frontend:** HTML5, CSS3 personalizado, JavaScript (ES6+), Leaflet.js
- **Backend:** PHP 8+ (PDO, sesiones seguras `HttpOnly`, `password_hash`)
- **Base de datos:** MySQL / MariaDB (normalizada en 3FN, datos espaciales `POINT`, triggers y procedimientos almacenados)
- **Correo:** PHPMailer (SMTP)

---

## 📂 Estructura del repositorio

```text
agra/
├── index.html                    # Portada principal de acceso
├── css/                          # Hojas de estilo personalizadas
├── js/                           # Lógica de mapas, filtros, modales y formularios
├── img/                          # Logotipos, íconos y recursos visuales
├── paginas/                      # Vistas HTML/PHP de la aplicación
├── phps/                         # Endpoints API, conexión BD y lógica de servidor
│   └── mail_config.example.php   # Plantilla para configurar correo SMTP
└── vendor/                       # Dependencias PHP (PHPMailer)
```

---

## 🚀 Instalación local (XAMPP)

1. Clona este repositorio dentro de la carpeta `htdocs` de XAMPP (`C:\xampp\htdocs\agra`).
2. Inicia **Apache** y **MySQL** desde el panel de control de XAMPP.
3. Crea una base de datos llamada `agra` en **phpMyAdmin** (`utf8mb4_general_ci`) e importa el respaldo SQL del proyecto.
4. Verifica los datos de conexión en `phps/conexion.php` (por defecto configurado para `localhost:3306`, usuario `root`, sin contraseña).
5. Para habilitar el envío de correos de recuperación, copia `phps/mail_config.example.php` como `phps/mail_config.php` y coloca tus credenciales SMTP.
6. Abre en tu navegador: `http://localhost/agra/`.

