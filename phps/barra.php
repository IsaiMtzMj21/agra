<?php
// AGRA · Barra superior compartida (usuario, perfil, cambio de rol y menú hamburguesa)
//
// Se incluye dentro del body de las páginas con sesión iniciada, con:
//     require __DIR__ . '/../phps/barra.php';
// Requiere haber cargado antes funciones.php y conexion.php (crea $pdo)
// y tener la sesión iniciada. Los enlaces son relativos a /paginas/.

$nombre = e($_SESSION['nombre']);

// Roles disponibles y rol actual del usuario
try {
    $consulta = $pdo->prepare('SELECT id_rol FROM usuarios WHERE id_usuario = :id');
    $consulta->execute([':id' => $_SESSION['id_usuario']]);
    $rolActual = (int) $consulta->fetchColumn();

    // Solo los administradores pueden ver todos los roles (para pruebas/depuración).
    // Para el resto de usuarios, el rol Administrador (id_rol = 6) queda estrictamente oculto.
    if ($rolActual === 6) {
        $roles = $pdo->query('SELECT id_rol, nombre_rol FROM roles ORDER BY id_rol')->fetchAll();
    } else {
        $roles = $pdo->query('SELECT id_rol, nombre_rol FROM roles WHERE id_rol != 6 ORDER BY id_rol')->fetchAll();
    }
} catch (PDOException $e) {
    error_log('AGRA home: ' . $e->getMessage());
    $roles = [];
    $rolActual = 0;
}

$nombreRolActual = '';
foreach ($roles as $r) {
    if ((int) $r['id_rol'] === $rolActual) {
        $nombreRolActual = $r['nombre_rol'];
    }
}
$esInvitadoBarra = ($rolActual === 7);
?>
  <header class="barra">
    <a class="marca" href="home.php" aria-label="AGRA, inicio">
      <span class="marca__logo"><img src="../img/logo-agra-text.png" alt=""></span>
      <span class="marca__nombre">AGRA</span>
    </a>

    <!-- Enlace directo a Desarrollo Sustentable -->
    <a class="barra__enlace-sustentable" href="desarrollo-sustentable.php">
      🌱 Desarrollo Sustentable
    </a>

    <!-- Menú principal (hamburguesa) y Usuario a la derecha -->
    <div class="barra__derecha">
      <!-- Usuario y menú de perfil -->
      <div class="menu-contenedor menu-contenedor--usuario">
        <button class="usuario" type="button" aria-expanded="false" aria-controls="menu-perfil" data-menu-toggle>
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg>
          <span class="usuario__nombre"><?= $nombre ?></span>
        </button>

        <section class="panel panel--perfil" id="menu-perfil" aria-label="Mi perfil" hidden>
          <h2 class="panel__titulo">Mi perfil</h2>
          <div class="perfil">
            <div class="perfil__lateral">
              <!-- Espacio para la foto de perfil -->
              <div class="perfil__foto" aria-hidden="true">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 22c0-4.6 3.6-7.5 8-7.5s8 2.9 8 7.5z"/></svg>
              </div>
              <p class="perfil__rol" id="rol-actual"<?= $nombreRolActual === '' ? ' hidden' : '' ?>>Rol: <strong><?= e($nombreRolActual) ?></strong></p>
              <p class="perfil__rol perfil__rol--error" id="rol-error" role="alert" hidden></p>
            </div>

            <ul class="perfil__acciones">
              <li><a class="boton-menu" href="administrar-cuenta.php">Administrar Cuenta</a></li>
              <?php if (!$esInvitadoBarra): ?>
              <li class="con-submenu">
                <button class="boton-menu" type="button" aria-expanded="false" aria-controls="submenu-roles" data-submenu-toggle>Cambiar Rol</button>
                <div class="submenu" id="submenu-roles" hidden>
                  <h3 class="submenu__titulo">Cambiar Rol</h3>
                  <ul id="lista-roles" data-url="../phps/cambiar_rol.php">
                    <?php foreach ($roles as $r): ?>
                    <li><button class="opcion-rol" type="button" data-id-rol="<?= (int) $r['id_rol'] ?>" aria-pressed="<?= (int) $r['id_rol'] === $rolActual ? 'true' : 'false' ?>"><?= e($r['nombre_rol']) ?></button></li>
                    <?php endforeach; ?>
                    <?php if (!$roles): ?><li>No hay roles disponibles.</li><?php endif; ?>
                  </ul>
                </div>
              </li>
              <li><a class="boton-menu" href="pedidos.php">Gestionar Pedidos</a></li>
              <li><a class="boton-menu" href="eliminar-huertos.php">Eliminar Huertos</a></li>
              <?php endif; ?>
            </ul>
          </div>
        </section>
      </div>

      <!-- Menú principal (hamburguesa) -->
      <div class="menu-contenedor menu-contenedor--derecha">
        <button class="hamburguesa" type="button" aria-label="Menú" aria-expanded="false" aria-controls="menu-principal" data-menu-toggle>
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
        </button>

        <nav class="panel panel--principal" id="menu-principal" aria-label="Menú principal" hidden>
          <ul>
            <li><a href="../phps/logout.php">Cerrar sesión</a></li>
            <li><button type="button" class="btn-menu-lateral" data-modal-info="ayuda">Ayuda</button></li>
            <li><button type="button" class="btn-menu-lateral" data-modal-info="creditos">Créditos</button></li>
            <li><button type="button" class="btn-menu-lateral" data-modal-info="contacto">Contacto</button></li>
            <li><button type="button" data-abrir-perfil>Perfil</button></li>
          </ul>
        </nav>
      </div>
    </div>
  </header>

  <!-- Diálogo modal informativo reutilizable para Ayuda, Créditos y Contacto -->
  <dialog class="dialogo-modal-info" id="dialogo-info" aria-labelledby="dialogo-info-titulo">
    <div class="dialogo-modal-info__caja">
      <header class="dialogo-modal-info__cab">
        <h2 id="dialogo-info-titulo"></h2>
        <button type="button" class="dialogo-modal-info__cerrar" id="btn-cerrar-info" aria-label="Cerrar">
          <svg viewBox="0 0 24 24" width="18" height="18" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </button>
      </header>
      <div class="dialogo-modal-info__cuerpo" id="dialogo-info-cuerpo"></div>
      <footer class="dialogo-modal-info__pie">
        <button type="button" class="boton-cerrar-modal" id="btn-entendido-info">Entendido</button>
      </footer>
    </div>
  </dialog>

