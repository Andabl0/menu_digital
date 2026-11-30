// ==========================================================================
// MODO OSCURO GLOBAL (ACCESIBILIDAD) CON ANIMACIÓN SUAVE
// ==========================================================================
function aplicarTemaInicial() {
  const temaGuardado = localStorage.getItem('andablo_theme');
  if (temaGuardado === 'dark') {
    document.body.classList.add('dark-mode');
  }
}

// Aplicar de inmediato al cargar el DOM
if (document.body) {
  aplicarTemaInicial();
} else {
  document.addEventListener('DOMContentLoaded', aplicarTemaInicial);
}

// Función global para alternar el tema
function alternarModoOscuro(forzarEstado = null) {
  let esOscuro;
  if (forzarEstado !== null) {
    esOscuro = Boolean(forzarEstado);
    document.body.classList.toggle('dark-mode', esOscuro);
  } else {
    esOscuro = document.body.classList.toggle('dark-mode');
  }
  
  const nuevoTema = esOscuro ? 'dark' : 'light';
  localStorage.setItem('andablo_theme', nuevoTema);
  actualizarIconosTema(esOscuro);
}

// Hacerla accesible en ventana global
window.alternarModoOscuro = alternarModoOscuro;

// Sincronizar los iconos y switches en la pantalla
function actualizarIconosTema(esOscuro) {
  // 1. Switch en Perfil (si existe en la página)
  const switchTema = document.getElementById('switchTema');
  if (switchTema && switchTema.checked !== esOscuro) {
    switchTema.checked = esOscuro;
  }
  
  const themeIconPerfil = document.getElementById('theme-icon');
  if (themeIconPerfil) {
    themeIconPerfil.className = esOscuro
      ? 'fa-solid fa-moon text-warning fs-5'
      : 'fa-solid fa-circle-half-stroke text-danger fs-5';
  }
}

document.addEventListener('DOMContentLoaded', () => {
  // Inicializar estado de los iconos
  const estaEnOscuro = document.body.classList.contains('dark-mode');
  actualizarIconosTema(estaEnOscuro);

  // Escuchar switch en página de perfil si existe
  const switchTema = document.getElementById('switchTema');
  if (switchTema) {
    switchTema.addEventListener('change', () => {
      alternarModoOscuro(switchTema.checked);
    });
  }

  // ==========================================
  // PEDIDOS (LocalStorage y Formulario)
  // ==========================================
  const formulario = document.querySelector('#form-pedido');
  const contenedorResumen = document.querySelector('#resumen-pedido');

  if (formulario) {
    formulario.addEventListener('submit', (evento) => {
      evento.preventDefault();

      const inputNombre = document.querySelector('#nombre');
      const inputTelefono = document.querySelector('#telefono');
      const selectTaco = document.querySelector('#taco');
      const inputCantidad = document.querySelector('#cantidad');
      const textareaNotas = document.querySelector('#notas');
      const botonEnviar = formulario.querySelector('button[type="submit"]');

      // 1. Validación 
      if (!inputNombre.value.trim() || !inputTelefono.value.trim() || !selectTaco.value || inputCantidad.value < 1) {
        inputNombre.classList.add('is-invalid');
        Swal.fire({
          icon: 'warning',
          title: 'Campos incompletos',
          text: 'Por favor llena todos los datos requeridos para tu orden.',
          confirmButtonColor: '#C8281E'
        });
        return;
      }

      inputNombre.classList.remove('is-invalid');
      inputNombre.classList.add('is-valid');

      // 2. Guardamos los datos de la orden
      const pedido = {
        cliente: inputNombre.value.trim(),
        telefono: inputTelefono.value.trim(),
        especialidad: selectTaco.value,
        piezas: inputCantidad.value,
        notas: textareaNotas.value.trim() || 'Sin notas especiales',
        fecha: new Date().toLocaleTimeString()
      };

  
      // 3. Animación de carga y envío al Backend con Fetch API
      botonEnviar.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Enviando a cocina...';
      botonEnviar.disabled = true;

      Swal.fire({
        title: 'Enviando tu pedido a cocina...',
        html: 'Estamos confirmando los ingredientes con el taquero 🌮',
        allowOutsideClick: false,
        didOpen: () => {
          Swal.showLoading();
        }
      });

      // Enviamos los datos reales a procesar_pedido.php
      const formData = new FormData(formulario);

      fetch('../php/procesar_pedido.php', {
        method: 'POST',
        body: formData
      })
      .then(response => {
        if (!response.ok) {
          throw new Error('Error en el servidor (' + response.status + ')');
        }
        return response.json();
      })
      .then(data => {
        // Restauramos el botón
        botonEnviar.innerHTML = '<i class="fa-solid fa-paper-plane me-2"></i>Confirmar Pedido';
        botonEnviar.disabled = false;

        // Caso 1: El usuario no ha iniciado sesión
        if (data.status === 'error_auth') {
          Swal.fire({
            icon: 'warning',
            title: '¡Inicia sesión primero!',
            text: data.mensaje || 'Necesitas iniciar sesión para registrar tu pedido.',
            showCancelButton: true,
            confirmButtonColor: '#C8281E',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="fa-solid fa-right-to-bracket me-1"></i> Iniciar Sesión',
            cancelButtonText: 'Cancelar'
          }).then((result) => {
            if (result.isConfirmed) {
              window.location.href = '../php/login.php';
            }
          });
          return;
        }

        // Caso 2: Error de validación o stock
        if (data.status === 'error') {
          Swal.fire({
            icon: 'error',
            title: 'No se pudo procesar',
            text: data.mensaje || 'Ocurrió un error inesperado.',
            confirmButtonColor: '#C8281E'
          });
          return;
        }

        // Caso 3: Éxito total en MySQL
        if (data.status === 'success') {
          const resumenPedido = {
            folio: data.folio,
            cliente: inputNombre.value.trim(),
            telefono: inputTelefono.value.trim(),
            platillo: data.platillo,
            cantidad: data.cantidad,
            total: data.total,
            servicio: data.servicio,
            notas: textareaNotas.value.trim() || 'Sin notas especiales',
            fecha: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
          };

          // Guardar en localStorage de respaldo
          localStorage.setItem('ultimoPedidoAndablo', JSON.stringify(resumenPedido));

          // Renderizar en el DOM la comanda
          renderizarConfirmacion(resumenPedido);

          // Modal de felicitación con folio real
          Swal.fire({
            icon: 'success',
            title: `¡Orden #${data.folio} Recibida!`,
            html: `Gracias <b>${resumenPedido.cliente}</b>.<br>Tu pedido de <b>${data.cantidad}</b> orden(es) de <b>${data.platillo}</b> ya se guardó en el sistema.<br><br><span class="badge bg-danger fs-6">Total: $${data.total} MXN</span>`,
            confirmButtonColor: '#1B7A3D',
            confirmButtonText: '¡A la orden, taquero!'
          });

          // Limpiamos el formulario
          formulario.reset();
          inputNombre.classList.remove('is-valid');
        }
      })
      .catch(error => {
        botonEnviar.innerHTML = '<i class="fa-solid fa-paper-plane me-2"></i>Confirmar Pedido';
        botonEnviar.disabled = false;

        Swal.fire({
          icon: 'error',
          title: 'Error de conexión',
          text: 'No pudimos comunicarnos con el servidor: ' + error.message,
          confirmButtonColor: '#C8281E'
        });
      });
    });
  }

  // Función para pintar la tarjeta verde en la pantalla con el Folio real
  function renderizarConfirmacion(pedido) {
    if (!contenedorResumen) return;

    contenedorResumen.innerHTML = `
      <div class="alert alert-success mt-4 p-4 border-2 shadow-sm rounded-4" role="alert">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h4 class="alert-heading m-0 fw-bold">🌮 ¡Comanda #${pedido.folio} Confirmada!</h4>
          <span class="badge bg-success fs-6">$${pedido.total} MXN</span>
        </div>
        <p class="mb-1"><strong>Cliente:</strong> ${pedido.cliente} (${pedido.telefono})</p>
        <p class="mb-1"><strong>Orden:</strong> ${pedido.cantidad} x ${pedido.platillo}</p>
        <p class="mb-1"><strong>Servicio:</strong> ${pedido.servicio}</p>
        <p class="mb-1"><strong>Indicaciones:</strong> ${pedido.notas}</p>
        <hr class="my-2">
        <p class="mb-0 text-muted"><small><i class="fa-solid fa-clock me-1"></i>Registrado a las: ${pedido.fecha}</small></p>
      </div>
    `;
  }
});