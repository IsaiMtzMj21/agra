/* ==========================================================
   AGRA · Lógica de Administrar Cuenta
   ========================================================== */

(function () {
  "use strict";

  // Botón no funcional de foto
  var btnFoto = document.getElementById("btn-cambiar-foto");
  if (btnFoto) {
    btnFoto.addEventListener("click", function () {
      alert("La subida y personalización de foto de perfil estará disponible en la próxima actualización de AGRA.");
    });
  }

  /* ----------------------------------------------------
     Formulario 1: Actualizar Nombre
  ---------------------------------------------------- */
  var formNombre = document.getElementById("form-nombre");
  var alertaNombre = document.getElementById("alerta-nombre");
  var btnGuardarNombre = document.getElementById("btn-guardar-nombre");

  function mostrarAlerta(el, texto, esExito) {
    el.textContent = texto;
    el.className = "alerta-cuenta " + (esExito ? "alerta-cuenta--exito" : "alerta-cuenta--error");
    el.hidden = false;
  }

  if (formNombre) {
    formNombre.addEventListener("submit", function (e) {
      e.preventDefault();
      alertaNombre.hidden = true;

      var nombre = document.getElementById("campo-nombre").value.trim();
      if (!nombre) return;

      btnGuardarNombre.disabled = true;
      btnGuardarNombre.textContent = "Guardando…";

      var fd = new FormData();
      fd.append("nombre", nombre);

      fetch("../phps/actualizar_perfil.php", { method: "POST", body: fd, credentials: "same-origin" })
        .then(function (res) { return res.json(); })
        .then(function (res) {
          btnGuardarNombre.disabled = false;
          btnGuardarNombre.textContent = "Guardar cambios";

          if (res.status === "ok") {
            mostrarAlerta(alertaNombre, res.message || "Nombre actualizado con éxito.", true);
            // Actualizar nombre en la barra superior si existe
            var spanUsuario = document.querySelector(".usuario__nombre");
            if (spanUsuario) spanUsuario.textContent = nombre;
          } else {
            mostrarAlerta(alertaNombre, res.message || "Error al actualizar el nombre.", false);
          }
        })
        .catch(function () {
          btnGuardarNombre.disabled = false;
          btnGuardarNombre.textContent = "Guardar cambios";
          mostrarAlerta(alertaNombre, "No se pudo conectar con el servidor.", false);
        });
    });
  }

  /* ----------------------------------------------------
     Formulario 2: Cambiar Contraseña con verificación actual
  ---------------------------------------------------- */
  var formPass = document.getElementById("form-password");
  var alertaPass = document.getElementById("alerta-pass");
  var btnGuardarPass = document.getElementById("btn-guardar-pass");

  if (formPass) {
    formPass.addEventListener("submit", function (e) {
      e.preventDefault();
      alertaPass.hidden = true;

      var actual = document.getElementById("password-actual").value;
      var nueva = document.getElementById("password-nueva").value;
      var confirm = document.getElementById("password-confirm").value;

      if (nueva.length < 8) {
        mostrarAlerta(alertaPass, "La nueva contraseña debe tener al menos 8 caracteres.", false);
        return;
      }

      if (nueva !== confirm) {
        mostrarAlerta(alertaPass, "La nueva contraseña y su confirmación no coinciden.", false);
        return;
      }

      btnGuardarPass.disabled = true;
      btnGuardarPass.textContent = "Verificando y actualizando…";

      var fd = new FormData();
      fd.append("password_actual", actual);
      fd.append("password_nueva", nueva);
      fd.append("password_confirm", confirm);

      fetch("../phps/cambiar_password_cuenta.php", { method: "POST", body: fd, credentials: "same-origin" })
        .then(function (res) { return res.json(); })
        .then(function (res) {
          btnGuardarPass.disabled = false;
          btnGuardarPass.textContent = "Actualizar contraseña";

          if (res.status === "ok") {
            mostrarAlerta(alertaPass, res.message || "¡Contraseña cambiada exitosamente!", true);
            formPass.reset();
          } else {
            mostrarAlerta(alertaPass, res.message || "Error al cambiar la contraseña.", false);
          }
        })
        .catch(function () {
          btnGuardarPass.disabled = false;
          btnGuardarPass.textContent = "Actualizar contraseña";
          mostrarAlerta(alertaPass, "Error de conexión con el servidor.", false);
        });
    });
  }

})();

