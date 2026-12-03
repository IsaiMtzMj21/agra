<?php
require_once __DIR__ . '/../phps/funciones.php';

iniciar_sesion_segura();

/* Validar sesión */
if (empty($_SESSION['id_usuario'])) {
    header('Location: login.html');
    exit;
}

require_once __DIR__ . '/../phps/conexion.php';
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');

$idUsuario = (int) $_SESSION['id_usuario'];
$idRol     = (int) ($_SESSION['id_rol'] ?? 0);
$esAdmin   = ($idRol === 6);
$esJefe    = ($idRol === 4);

/* Solo permitido para Administradores (rol 6), Jefes de Campo (rol 4) o Productores dueños de huerto */
if ($idRol === 7) { // Invitado fuera
    header('Location: home.php');
    exit;
}

/* Filtro por estado */
$filtroEstado = $_GET['estado'] ?? 'todos';
$estadosPermitidos = ['Pendiente', 'Confirmado', 'Entregado', 'Cancelado'];

/* Consulta de apartados/pedidos */
$sql = 'SELECT ac.id_apartado, ac.id_cosecha, ac.cantidad_apartada, ac.nombre_contacto,
               ac.telefono_contacto, ac.notas_entrega, ac.estado_apartado, ac.fecha_apartado,
               cu.especie, co.fecha_proyectada, um.nombre_unidad,
               h.nombre_huerto, h.localidad, h.id_productor,
               u_cliente.nombre_completo AS cliente_registrado
        FROM apartados_cosecha ac
        JOIN cosechas co       ON co.id_cosecha = ac.id_cosecha
        JOIN cultivos cu       ON cu.id_cultivo = co.id_cultivo
        JOIN huertos h         ON h.id_huerto = cu.id_huerto
        JOIN unidades_medida um ON um.id_unidad = co.id_unidad
        LEFT JOIN usuarios u_cliente ON u_cliente.id_usuario = ac.id_usuario
        WHERE 1=1';

$params = [];

if (!$esAdmin && !$esJefe) {
    /* Si no es Admin ni Jefe de Campo, solo ve los pedidos de sus propios huertos */
    $sql .= ' AND h.id_productor = :uid';
    $params[':uid'] = $idUsuario;
}

if (in_array($filtroEstado, $estadosPermitidos, true)) {
    $sql .= ' AND ac.estado_apartado = :estado';
    $params[':estado'] = $filtroEstado;
}

$sql .= ' ORDER BY ac.id_apartado DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AGRA | Gestión de Pedidos y Reservas</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700&family=Noto+Sans:wght@400;700&family=Ubuntu:wght@400;500&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="../css/home.css?v=10">
  <link rel="stylesheet" href="../css/cultivos.css">
  <link rel="stylesheet" href="../css/pedidos.css?v=2">

  <script src="../js/menus.js?v=10" defer></script>
</head>
<body>

  <?php require __DIR__ . '/../phps/barra.php'; ?>

  <main>
    <div class="pedidos-wrap">

      <div class="pedidos-header">
        <div>
          <h1 class="pedidos-titulo">📦 Pedidos y Reservas de Cosecha</h1>
          <p class="pedidos-subtitulo">
            <?= $esAdmin ? 'Panel de control de pedidos de todos los huertos de Mixquiahuala.' : 'Revisa y gestiona los apartados realizados por los vecinos en tus huertos.' ?>
          </p>
        </div>

        <!-- Filtros por estado -->
        <nav class="pedidos-filtros" aria-label="Filtro de estados">
          <a href="pedidos.php" class="filtro-btn <?= $filtroEstado === 'todos' ? 'activo' : '' ?>">Todos</a>
          <a href="pedidos.php?estado=Pendiente" class="filtro-btn <?= $filtroEstado === 'Pendiente' ? 'activo' : '' ?>">⏳ Pendientes</a>
          <a href="pedidos.php?estado=Confirmado" class="filtro-btn <?= $filtroEstado === 'Confirmado' ? 'activo' : '' ?>">💬 Confirmados</a>
          <a href="pedidos.php?estado=Entregado" class="filtro-btn <?= $filtroEstado === 'Entregado' ? 'activo' : '' ?>">✅ Entregados</a>
          <a href="pedidos.php?estado=Cancelado" class="filtro-btn <?= $filtroEstado === 'Cancelado' ? 'activo' : '' ?>">❌ Cancelados</a>
        </nav>
      </div>

      <!-- Alerta dinámica -->
      <div id="alerta-pedidos" class="alerta-pedidos" style="display:none;" role="alert" aria-live="polite"></div>

      <!-- Listado -->
      <?php if (empty($pedidos)): ?>
        <div class="pedidos-vacio">
          <span class="pedidos-vacio__icon">🌾</span>
          <p>No se encontraron pedidos con el filtro seleccionado.</p>
        </div>
      <?php else: ?>
        <div class="pedidos-lista" id="lista-pedidos">
          <?php foreach ($pedidos as $p): ?>
            <article class="pedido-card" data-id="<?= (int)$p['id_apartado'] ?>">
              <div class="pedido-card__top">
                <span class="pedido-card__id">Pedido #<?= (int)$p['id_apartado'] ?> · <small><?= date('d/m/Y H:i', strtotime($p['fecha_apartado'])) ?></small></span>
                <span class="pedido-badge badge--<?= e($p['estado_apartado']) ?>" id="badge-<?= (int)$p['id_apartado'] ?>">
                  <?= e($p['estado_apartado']) ?>
                </span>
              </div>

              <div class="pedido-card__cuerpo">
                <div class="pedido-dato">
                  <span class="pedido-dato__etiqueta">Huerto & Cultivo</span>
                  <span class="pedido-dato__valor">
                    <strong><?= e($p['especie']) ?></strong> (<?= (float)$p['cantidad_apartada'] ?> <?= e($p['nombre_unidad']) ?>)<br>
                    <small>📍 <?= e($p['nombre_huerto']) ?> (<?= e($p['localidad']) ?>)</small>
                  </span>
                </div>

                <div class="pedido-dato">
                  <span class="pedido-dato__etiqueta">Contacto del Cliente</span>
                  <span class="pedido-dato__valor pedido-contacto">
                    👤 <?= e($p['nombre_contacto']) ?><br>
                    <a href="https://wa.me/52<?= preg_replace('/\D/', '', $p['telefono_contacto']) ?>" target="_blank" rel="noopener">
                      📱 WhatsApp: <?= e($p['telefono_contacto']) ?>
                    </a>
                  </span>
                </div>

                <?php if (!empty($p['notas_entrega'])): ?>
                  <div class="pedido-notas">
                    <strong>Notas de entrega:</strong> <?= nl2br(e($p['notas_entrega'])) ?>
                  </div>
                <?php endif; ?>
              </div>

              <div class="pedido-card__acciones">
                <?php if ($p['estado_apartado'] === 'Pendiente'): ?>
                  <button type="button" class="btn-pedido btn-pedido--confirmar" data-accion="Confirmado" data-id="<?= (int)$p['id_apartado'] ?>">
                    💬 Confirmar con Cliente
                  </button>
                  <button type="button" class="btn-pedido btn-pedido--entregar" data-accion="Entregado" data-id="<?= (int)$p['id_apartado'] ?>">
                    ✅ Marcar Entregado
                  </button>
                  <button type="button" class="btn-pedido btn-pedido--cancelar" data-accion="Cancelado" data-id="<?= (int)$p['id_apartado'] ?>">
                    ❌ Cancelar Reserva
                  </button>
                <?php elseif ($p['estado_apartado'] === 'Confirmado'): ?>
                  <button type="button" class="btn-pedido btn-pedido--entregar" data-accion="Entregado" data-id="<?= (int)$p['id_apartado'] ?>">
                    ✅ Marcar Entregado
                  </button>
                  <button type="button" class="btn-pedido btn-pedido--cancelar" data-accion="Cancelado" data-id="<?= (int)$p['id_apartado'] ?>">
                    ❌ Cancelar Reserva
                  </button>
                <?php elseif ($p['estado_apartado'] === 'Entregado'): ?>
                  <span style="font-size:0.85rem; color:#065f46; font-weight:600;">✔️ Pedido finalizado con éxito</span>
                <?php elseif ($p['estado_apartado'] === 'Cancelado'): ?>
                  <span style="font-size:0.85rem; color:#991b1b; font-style:italic;">🚫 Reserva cancelada (stock reintegrado)</span>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    </div>
  </main>

  <script>
  (function() {
    const lista = document.getElementById('lista-pedidos');
    const alerta = document.getElementById('alerta-pedidos');

    if (!lista) return;

    lista.addEventListener('click', async function(e) {
      const btn = e.target.closest('.btn-pedido');
      if (!btn) return;

      const idApartado  = btn.dataset.id;
      const nuevoEstado = btn.dataset.accion;

      if (nuevoEstado === 'Cancelado') {
        if (!confirm(`¿Seguro que deseas cancelar el pedido #${idApartado}? La cantidad apartada se devolverá automáticamente al inventario del huerto.`)) {
          return;
        }
      }

      btn.disabled = true;

      try {
        const form = new FormData();
        form.append('id_apartado', idApartado);
        form.append('nuevo_estado', nuevoEstado);

        const res  = await fetch('../phps/post_actualizar_apartado.php', { method: 'POST', body: form });
        const data = await res.json();

        if (data.status === 'ok') {
          mostrarAlerta(data.message, 'exito');

          // Actualizar badge visualmente
          const badge = document.getElementById(`badge-${idApartado}`);
          if (badge) {
            badge.className = `pedido-badge badge--${nuevoEstado}`;
            badge.textContent = nuevoEstado;
          }

          // Deshabilitar o actualizar los botones del card
          const card = document.querySelector(`.pedido-card[data-id="${idApartado}"]`);
          const acciones = card.querySelector('.pedido-card__acciones');
          if (acciones) {
            if (nuevoEstado === 'Entregado') {
              acciones.innerHTML = '<span style="font-size:0.85rem; color:#065f46; font-weight:600;">✔️ Pedido finalizado con éxito</span>';
            } else if (nuevoEstado === 'Cancelado') {
              acciones.innerHTML = '<span style="font-size:0.85rem; color:#991b1b; font-style:italic;">🚫 Reserva cancelada (stock reintegrado)</span>';
            } else if (nuevoEstado === 'Confirmado') {
              acciones.innerHTML = `
                <button type="button" class="btn-pedido btn-pedido--entregar" data-accion="Entregado" data-id="${idApartado}">
                  ✅ Marcar Entregado
                </button>
                <button type="button" class="btn-pedido btn-pedido--cancelar" data-accion="Cancelado" data-id="${idApartado}">
                  ❌ Cancelar Reserva
                </button>
              `;
            }
          }
        } else {
          mostrarAlerta(data.message, 'error');
          btn.disabled = false;
        }
      } catch (err) {
        mostrarAlerta('Error de red al actualizar el pedido.', 'error');
        btn.disabled = false;
      }
    });

    function mostrarAlerta(msg, tipo) {
      alerta.textContent = msg;
      alerta.className = `alerta-pedidos alerta-pedidos--${tipo}`;
      alerta.style.display = 'block';
      alerta.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
  })();
  </script>
</body>
</html>


