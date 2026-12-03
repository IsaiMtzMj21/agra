<?php
require_once __DIR__ . '/../phps/funciones.php';

iniciar_sesion_segura();

/* ── Acceso: solo usuarios con sesión y que NO sean Invitado (rol 7) ── */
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

/* Redirigir Invitados */
if ($idRol === 7) {
    header('Location: home.php');
    exit;
}

/* ── Cargar los huertos del usuario (o todos si es admin) ── */
if ($esAdmin) {
    $stmt = $pdo->prepare(
        'SELECT h.id_huerto, h.nombre_huerto, h.localidad,
                COUNT(DISTINCT cu.id_cultivo)  AS num_cultivos,
                COUNT(DISTINCT co.id_cosecha)  AS num_cosechas,
                u.nombre_completo              AS dueno
         FROM huertos h
         LEFT JOIN cultivos cu  ON cu.id_huerto  = h.id_huerto
         LEFT JOIN cosechas co  ON co.id_cultivo = cu.id_cultivo
         LEFT JOIN usuarios u   ON u.id_usuario  = h.id_productor
         GROUP BY h.id_huerto
         ORDER BY h.nombre_huerto'
    );
    $stmt->execute();
} else {
    $stmt = $pdo->prepare(
        'SELECT h.id_huerto, h.nombre_huerto, h.localidad,
                COUNT(DISTINCT cu.id_cultivo) AS num_cultivos,
                COUNT(DISTINCT co.id_cosecha) AS num_cosechas,
                NULL AS dueno
         FROM huertos h
         LEFT JOIN cultivos cu ON cu.id_huerto  = h.id_huerto
         LEFT JOIN cosechas co ON co.id_cultivo = cu.id_cultivo
         WHERE h.id_productor = :uid
         GROUP BY h.id_huerto
         ORDER BY h.nombre_huerto'
    );
    $stmt->execute([':uid' => $idUsuario]);
}

$huertos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AGRA | Eliminar Huertos</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700&family=Noto+Sans:wght@400;700&family=Ubuntu:wght@400;500&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="../css/home.css?v=10">
  <link rel="stylesheet" href="../css/cultivos.css">
  <link rel="stylesheet" href="../css/eliminar-huertos.css?v=2">

  <script src="../js/menus.js?v=10" defer></script>
</head>
<body>

  <?php require __DIR__ . '/../phps/barra.php'; ?>

  <main>
    <div class="eliminar-wrap">

      <h1 class="eliminar-titulo">🗑️ Eliminar Huertos</h1>
      <p class="eliminar-subtitulo">
        <?php if ($esAdmin): ?>
          Como administrador puedes eliminar cualquier huerto registrado en la plataforma.
        <?php else: ?>
          Selecciona el huerto que deseas eliminar. Esta acción es <strong>permanente</strong> e incluirá sus cultivos y cosechas.
        <?php endif; ?>
      </p>

      <!-- Alerta dinámica -->
      <div id="alerta-eliminar" class="alerta-eliminar" style="display:none;" role="alert" aria-live="polite"></div>

      <!-- Lista de huertos -->
      <?php if (empty($huertos)): ?>
        <div class="eliminar-vacio">
          <span class="eliminar-vacio__icon">🌱</span>
          <?php if ($esAdmin): ?>
            No hay huertos registrados en la plataforma.
          <?php else: ?>
            Aún no tienes huertos registrados. Puedes crear uno desde <a href="registrar-huerto.php">Registrar Huerto</a>.
          <?php endif; ?>
        </div>
      <?php else: ?>
        <ul class="eliminar-lista" id="lista-huertos">
          <?php foreach ($huertos as $h): ?>
            <li class="eliminar-card" data-id="<?= (int)$h['id_huerto'] ?>">
              <div class="eliminar-card__icono" aria-hidden="true">🌿</div>
              <div class="eliminar-card__info">
                <span class="eliminar-card__nombre"><?= e($h['nombre_huerto']) ?></span>
                <div class="eliminar-card__meta">
                  <span>📍 <?= e($h['localidad'] ?: 'Localidad no especificada') ?></span>
                  <span>🌱 <?= (int)$h['num_cultivos'] ?> cultivo<?= $h['num_cultivos'] != 1 ? 's' : '' ?></span>
                  <span>🌾 <?= (int)$h['num_cosechas'] ?> cosecha<?= $h['num_cosechas'] != 1 ? 's' : '' ?></span>
                  <?php if ($esAdmin && !empty($h['dueno'])): ?>
                    <span>👤 <?= e($h['dueno']) ?></span>
                  <?php endif; ?>
                </div>
              </div>
              <div class="eliminar-card__acciones">
                <button
                  class="btn-eliminar-huerto"
                  data-id="<?= (int)$h['id_huerto'] ?>"
                  data-nombre="<?= htmlspecialchars($h['nombre_huerto'], ENT_QUOTES) ?>"
                >
                  🗑️ Eliminar
                </button>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

    </div><!-- /eliminar-wrap -->
  </main>

  <!-- Dialog de confirmación -->
  <dialog id="dialogo-confirmar" class="dialogo-confirmar-eliminar" aria-modal="true">
    <div class="dialogo-confirmar-eliminar__caja">
      <div class="dialogo-confirmar-eliminar__icon" aria-hidden="true">⚠️</div>
      <h2>¿Eliminar este huerto?</h2>
      <p>Estás a punto de eliminar permanentemente el huerto<br>
         <strong id="confirm-nombre-huerto">—</strong>.<br>
         Se eliminarán también todos sus cultivos y cosechas.</p>
      <div class="confirmar-botones">
        <button class="btn-no-eliminar" id="btn-cancelar-confirm">Cancelar</button>
        <button class="btn-si-eliminar" id="btn-confirmar-elim">Sí, eliminar</button>
      </div>
    </div>
  </dialog>

  <script>
  (function () {
    const dialogo     = document.getElementById('dialogo-confirmar');
    const lblNombre   = document.getElementById('confirm-nombre-huerto');
    const btnCancelar = document.getElementById('btn-cancelar-confirm');
    const btnConfirm  = document.getElementById('btn-confirmar-elim');
    const alerta      = document.getElementById('alerta-eliminar');

    let idPendiente     = null;
    let nombrePendiente = '';

    /* ── Abrir dialog al pulsar "Eliminar" ── */
    document.getElementById('lista-huertos')?.addEventListener('click', function (e) {
      const btn = e.target.closest('.btn-eliminar-huerto');
      if (!btn) return;
      idPendiente     = parseInt(btn.dataset.id, 10);
      nombrePendiente = btn.dataset.nombre;
      lblNombre.textContent = nombrePendiente;
      alerta.style.display = 'none';
      dialogo.showModal();
    });

    /* ── Cancelar ── */
    btnCancelar.addEventListener('click', () => {
      dialogo.close();
      idPendiente = null;
    });

    /* ── Cerrar con Escape ── */
    dialogo.addEventListener('cancel', () => { idPendiente = null; });

    /* ── Confirmar eliminación ── */
    btnConfirm.addEventListener('click', async () => {
      if (!idPendiente) return;

      btnConfirm.disabled = true;
      btnConfirm.textContent = 'Eliminando…';

      try {
        const form = new FormData();
        form.append('id_huerto', idPendiente);

        const res  = await fetch('../phps/post_eliminar_huerto.php', { method: 'POST', body: form });
        let data;
        try {
          data = await res.json();
        } catch (jsonErr) {
          const textErr = await res.text();
          throw new Error(textErr || 'Respuesta inválida del servidor');
        }

        dialogo.close();

        mostrarAlerta(data.message, data.status === 'ok' ? 'exito' : 'error');

        if (data.status === 'ok') {
          /* Quitar la tarjeta del DOM */
          const card = document.querySelector(`.eliminar-card[data-id="${idPendiente}"]`);
          if (card) {
            card.style.transition = 'opacity 0.4s, transform 0.4s';
            card.style.opacity  = '0';
            card.style.transform = 'translateX(40px)';
            setTimeout(() => card.remove(), 420);
          }
        }

      } catch (err) {
        dialogo.close();
        mostrarAlerta('Error de red. Inténtalo de nuevo.', 'error');
      } finally {
        btnConfirm.disabled = false;
        btnConfirm.textContent = 'Sí, eliminar';
        idPendiente = null;
      }
    });

    function mostrarAlerta(msg, tipo) {
      alerta.textContent = msg;
      alerta.className   = `alerta-eliminar alerta-eliminar--${tipo}`;
      alerta.style.display = 'block';
      alerta.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
  })();
  </script>

</body>
</html>


