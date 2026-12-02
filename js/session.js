// Aplicar modo oscuro si está guardado en localStorage
if (localStorage.getItem('andablo_theme') === 'dark') {
  document.body.classList.add('dark-mode');
}

const formRegister = document.getElementById("form-register");

//Variable para email
const email = document.getElementById("correo");

//Variable para password
const password = document.getElementById("password");

//Variable para confirmar constraseña
const confirmPassword = document.getElementById("confirm_password");

//Variable para el boton de registrar
const btn_registrar = document.getElementById("btn-register");

//Variable para el boton de login
const btn_login = document.getElementById("btn-login");

//Variable para el boton de mostrar y ocultar contraseña
const ojito = document.getElementById("btn-toggle-password");

// Activamos los ojitos para ambos campos
configurarOjito("#btn-toggle-password", "#password", "#eye-icon");
configurarOjito("#btn-toggle-confirm", "#confirm_password", "#eye-icon-confirm",
);

//Configuracion para mostrar contraseña
function configurarOjito(btnId, inputId, iconId) {
  const btn = document.querySelector(btnId);
  const input = document.querySelector(inputId);
  const icon = document.querySelector(iconId);

  if (btn && input && icon) {
    btn.addEventListener("click", () => {
      const esPassword = input.getAttribute("type") === "password";
      input.setAttribute("type", esPassword ? "text" : "password");
      icon.classList.toggle("fa-eye");
      icon.classList.toggle("fa-eye-slash");
    });
  }
}

//Validacion de Contraseña



function sonContrasenasIguales() {
  return password.value !== "" && password.value === confirmPassword.value;
}

if (formRegister) {
  formRegister.addEventListener("submit", (event) => {
    if (!sonContrasenasIguales()) {
      event.preventDefault(); // 1. Detiene el envío a PHP

      // 2. Aquí va el SweetAlert2 interactivo
      Swal.fire({
        icon: 'error',
        title: '¡Ups! Contraseñas distintas',
        text: 'Las contraseñas no coinciden o dejaste el campo vacío.',
        confirmButtonColor: '#C8281E', // Rojo oficial de Tacos Andablo
        confirmButtonText: 'Revisar'
      });

    } else {
      console.log("Contraseñas válidas, enviando a PHP...");
    }
  });
}

// ==========================================
// ALERTAS DE PHP EN LOGIN Y REGISTRO (sin JS inline)
// ==========================================
document.addEventListener("DOMContentLoaded", () => {
  const alertaSesion = document.getElementById("session-alert");
  if (!alertaSesion || !alertaSesion.dataset.tipo) return;

  const tipo     = alertaSesion.dataset.tipo;
  const titulo   = alertaSesion.dataset.titulo || "";
  const texto    = alertaSesion.dataset.texto || "";
  const redirect = alertaSesion.dataset.redirect || "";
  const timer    = parseInt(alertaSesion.dataset.timer, 10) || 0;

  const config = {
    icon: tipo,
    title: titulo,
    text: texto,
    confirmButtonColor: "#C8281E"
  };

  if (timer > 0) {
    config.timer = timer;
    config.timerProgressBar = true;
    config.showConfirmButton = false;
    config.allowOutsideClick = false;
  } else if (alertaSesion.dataset.btn) {
    config.confirmButtonText = alertaSesion.dataset.btn;
  }

  Swal.fire(config).then(() => {
    if (redirect) {
      window.location.href = redirect;
    }
  });
});