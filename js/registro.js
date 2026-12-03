/* ==========================================================
   AGRA · Registro de usuario
   Valida que "Contraseña" y "Confirmar Contraseña" coincidan.
   ========================================================== */
(function () {
  "use strict";

  var contrasena = document.getElementById("contrasena");
  var confirmar = document.getElementById("confirmar");
  if (!contrasena || !confirmar) return;

  function validarCoincidencia() {
    var noCoinciden = confirmar.value !== "" && confirmar.value !== contrasena.value;
    confirmar.setCustomValidity(noCoinciden ? "Las contraseñas no coinciden." : "");
  }

  contrasena.addEventListener("input", validarCoincidencia);
  confirmar.addEventListener("input", validarCoincidencia);
})();
