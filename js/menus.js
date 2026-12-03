/* ==========================================================
   AGRA · Menús del home (hamburguesa, perfil y cambio de rol)
   ========================================================== */
(function () {
  "use strict";

  var toggles = Array.prototype.slice.call(document.querySelectorAll("[data-menu-toggle]"));
  var botonSubmenu = document.querySelector("[data-submenu-toggle]");
  var botonPerfil = document.querySelector('[aria-controls="menu-perfil"]');

  /* ---------- Abrir y cerrar paneles ---------- */
  function alternar(boton, abrir) {
    var panel = document.getElementById(boton.getAttribute("aria-controls"));
    boton.setAttribute("aria-expanded", String(abrir));
    panel.hidden = !abrir;

    // Al cerrar el perfil se cierra también su submenú
    if (panel.id === "menu-perfil" && !abrir && botonSubmenu) {
      alternar(botonSubmenu, false);
    }
  }

  function cerrarMenus(excepto) {
    toggles.forEach(function (boton) {
      if (boton !== excepto) alternar(boton, false);
    });
  }

  toggles.forEach(function (boton) {
    boton.addEventListener("click", function () {
      var abrir = boton.getAttribute("aria-expanded") !== "true";
      cerrarMenus(boton);
      alternar(boton, abrir);
    });
  });

  // "Perfil" dentro del menú hamburguesa abre el panel "Mi perfil"
  var abrirPerfil = document.querySelector("[data-abrir-perfil]");
  if (abrirPerfil && botonPerfil) {
    abrirPerfil.addEventListener("click", function () {
      cerrarMenus(botonPerfil);
      alternar(botonPerfil, true);
      botonPerfil.focus();
    });
  }

  // Clic fuera de los menús
  document.addEventListener("click", function (evento) {
    if (evento.target.closest("[data-modal-info]") || evento.target.closest("#dialogo-info")) return;
    if (!evento.target.closest(".menu-contenedor")) cerrarMenus();
  });

  // Tecla Escape: cierra y devuelve el foco al botón que estaba abierto
  document.addEventListener("keydown", function (evento) {
    if (evento.key !== "Escape") return;
    var abierto = toggles.filter(function (b) {
      return b.getAttribute("aria-expanded") === "true";
    })[0];
    if (abierto) {
      cerrarMenus();
      abierto.focus();
    }
  });

  /* ---------- Submenú "Cambiar Rol" ---------- */
  if (!botonSubmenu) return;

  botonSubmenu.addEventListener("click", function () {
    alternar(botonSubmenu, botonSubmenu.getAttribute("aria-expanded") !== "true");
  });

  var listaRoles = document.getElementById("lista-roles");
  var opciones = document.querySelectorAll("[data-id-rol]");
  var etiquetaRol = document.getElementById("rol-actual");
  var errorRol = document.getElementById("rol-error");

  function marcarRol(idRol, nombre) {
    opciones.forEach(function (opcion) {
      opcion.setAttribute("aria-pressed", String(opcion.dataset.idRol === String(idRol)));
    });
    etiquetaRol.querySelector("strong").textContent = nombre;
    etiquetaRol.hidden = false;
  }

  function mostrarErrorRol(texto) {
    errorRol.textContent = texto;
    errorRol.hidden = false;
  }

  opciones.forEach(function (opcion) {
    opcion.addEventListener("click", function () {
      errorRol.hidden = true;
      var datos = new FormData();
      datos.append("id_rol", opcion.dataset.idRol);

      fetch(listaRoles.dataset.url, { method: "POST", body: datos, credentials: "same-origin" })
        .then(function (respuesta) { return respuesta.json(); })
        .then(function (resultado) {
          if (resultado.status === "ok") {
            marcarRol(opcion.dataset.idRol, resultado.rol);
            alternar(botonSubmenu, false);
            botonSubmenu.focus();
          } else {
            mostrarErrorRol(resultado.message || "No se pudo cambiar el rol.");
          }
        })
        .catch(function () {
          mostrarErrorRol("No se pudo conectar con el servidor.");
        });
    });
  });

  /* ---------- Modales de Información (Ayuda, Créditos, Contacto) ---------- */
  var dialogoInfo = document.getElementById("dialogo-info");
  var dialogoInfoTitulo = document.getElementById("dialogo-info-titulo");
  var dialogoInfoCuerpo = document.getElementById("dialogo-info-cuerpo");
  var btnCerrarInfo = document.getElementById("btn-cerrar-info");
  var btnEntendidoInfo = document.getElementById("btn-entendido-info");

  var contenidosInfo = {
    ayuda: {
      titulo: "¿Cómo funciona AGRA?",
      cuerpo:
        "<p><strong>Bienvenido a AGRA:</strong> Plataforma para la gestión integral de huertos, cultivos y predicciones agrícolas.</p>" +
        "<div class='info-item'><strong>1. Explorar Huertos:</strong> Consulta huertos en la región, disponibilidad de cosechas, comparativa de precios y rutas de llegada en el mapa interactivo.</div>" +
        "<div class='info-item'><strong>2. Gestión de Cultivos:</strong> Registra tus parcelas, supervisa etapas de siembra y crecimiento, y proyecta fechas de cosecha.</div>" +
        "<div class='info-item'><strong>3. Roles y Personal:</strong> Administra accesos de trabajadores, jornaleros, jefes de campo y administradores desde tu perfil.</div>"
    },
    creditos: {
      titulo: "Créditos",
      cuerpo:
        "<div class='info-item'><strong>Empresa Desarrolladora:</strong><span>Codexia</span></div>" +
        "<div class='info-item'><strong>Sistema:</strong><span>AGRA (Agricultura y Gestión Rural Avanzada)</span></div>" +
        "<div class='info-item'><strong>Ubicación:</strong><span>Mixquiahuala de Juárez, Hidalgo, México</span></div>"
    },
    contacto: {
      titulo: "Contacto y Soporte",
      cuerpo:
        "<div class='info-item'><strong>Correo Electrónico:</strong><a href='mailto:agra.sistemas@gmail.com'>agra.sistemas@gmail.com</a></div>" +
        "<p style='margin-top:0.9rem;'>Puedes escribirnos a este correo ante cualquier duda, sugerencia de mejora, reporte de fallas o quejas sobre el funcionamiento del sistema. Nuestro equipo de atención te responderá a la brevedad.</p>"
    }
  };

  function abrirModalInfo(tipo) {
    if (!dialogoInfo || !contenidosInfo[tipo]) return;
    cerrarMenus();
    var info = contenidosInfo[tipo];
    dialogoInfoTitulo.textContent = info.titulo;
    dialogoInfoCuerpo.innerHTML = info.cuerpo;

    if (typeof dialogoInfo.showModal === "function") {
      dialogoInfo.showModal();
    } else {
      dialogoInfo.setAttribute("open", "");
    }
  }

  function cerrarModalInfo() {
    if (!dialogoInfo) return;
    if (typeof dialogoInfo.close === "function") {
      dialogoInfo.close();
    } else {
      dialogoInfo.removeAttribute("open");
    }
  }

  var botonesInfo = document.querySelectorAll("[data-modal-info]");
  botonesInfo.forEach(function (btn) {
    btn.addEventListener("click", function () {
      var tipo = btn.getAttribute("data-modal-info");
      abrirModalInfo(tipo);
    });
  });

  if (btnCerrarInfo) btnCerrarInfo.addEventListener("click", cerrarModalInfo);
  if (btnEntendidoInfo) btnEntendidoInfo.addEventListener("click", cerrarModalInfo);

  if (dialogoInfo) {
    dialogoInfo.addEventListener("click", function (e) {
      if (e.target === dialogoInfo) cerrarModalInfo();
    });
  }
})();
