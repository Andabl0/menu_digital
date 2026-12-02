// Modo oscuro global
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

  // Pedidos multiproducto
  const formulario = document.querySelector('#form-pedido');
  const contenedorResumen = document.querySelector('#resumen-pedido');

  if (formulario) {
    // Referencias a elementos del ticket en vivo
    const ticketServicio       = document.querySelector('#ticket-servicio');
    const ticketItemsContainer = document.querySelector('#ticket-items-container');
    const ticketEmptyMsg       = document.querySelector('#ticket-empty-msg');
    const ticketSubtotal       = document.querySelector('#ticket-subtotal');
    const ticketTotal          = document.querySelector('#ticket-total');
    const ticketNotasBox       = document.querySelector('#ticket-notas-box');
    const ticketNotasText      = document.querySelector('#ticket-notas-text');
    const textareaNotas        = document.querySelector('#notas');
    const btnEnviar            = document.querySelector('#btn-enviar-pedido');
    const btnHint              = document.querySelector('#btn-hint');
    const deliveryCards        = document.querySelectorAll('.delivery-card');
    const salsaChips           = document.querySelectorAll('.salsa-chip');

    // ---- FUNCIÓN PRINCIPAL: recalcular el ticket ----
    function actualizarTicketMulti() {
      const inputs = document.querySelectorAll('.item-qty-input');
      let totalGeneral = 0;
      let htmlItems    = '';
      let hayItems     = false;

      inputs.forEach(inp => {
        const cant   = parseInt(inp.value) || 0;
        const precio = parseFloat(inp.dataset.precio) || 0;
        const nombre = inp.dataset.nombre || '—';

        if (cant > 0) {
          hayItems       = true;
          const subtotal = cant * precio;
          totalGeneral  += subtotal;

          htmlItems += `
            <div class="d-flex justify-content-between align-items-center py-1">
              <span class="small"><strong>${cant}x</strong> ${nombre}</span>
              <span class="text-danger fw-bold small">$${subtotal.toFixed(2)}</span>
            </div>`;
        }
      });

      // Render items o mensaje vacío
      if (hayItems) {
        ticketItemsContainer.innerHTML = htmlItems;
        ticketEmptyMsg.style.display   = 'none';
        btnEnviar.disabled             = false;
        if (btnHint) btnHint.style.display = 'none';
      } else {
        ticketItemsContainer.innerHTML = '';
        ticketEmptyMsg.style.display   = 'block';
        btnEnviar.disabled             = true;
        if (btnHint) btnHint.style.display = 'block';
      }

      // Totales
      ticketSubtotal.textContent = `$${totalGeneral.toFixed(2)} MXN`;
      ticketTotal.textContent    = `$${totalGeneral.toFixed(2)}`;

      // Notas
      const notasTexto = textareaNotas ? textareaNotas.value.trim() : '';
      if (ticketNotasBox && ticketNotasText) {
        if (notasTexto) {
          ticketNotasBox.style.display = 'block';
          ticketNotasText.textContent  = notasTexto;
        } else {
          ticketNotasBox.style.display = 'none';
        }
      }
    }

    // ---- STEPPERS: botones + / − por producto ----
    document.querySelectorAll('.btn-item-plus').forEach(btn => {
      btn.addEventListener('click', () => {
        const id  = btn.dataset.id;
        const inp = document.querySelector(`.item-qty-input[data-id="${id}"]`);
        if (inp) {
          const val = parseInt(inp.value) || 0;
          if (val < 20) inp.value = val + 1;
          actualizarTicketMulti();
        }
      });
    });

    document.querySelectorAll('.btn-item-minus').forEach(btn => {
      btn.addEventListener('click', () => {
        const id  = btn.dataset.id;
        const inp = document.querySelector(`.item-qty-input[data-id="${id}"]`);
        if (inp) {
          const val = parseInt(inp.value) || 0;
          if (val > 0) inp.value = val - 1;
          actualizarTicketMulti();
        }
      });
    });

    // ---- NOTAS al escribir ----
    if (textareaNotas) {
      textareaNotas.addEventListener('input', actualizarTicketMulti);
    }

    // ---- TARJETAS de tipo de entrega ----
    deliveryCards.forEach(card => {
      card.addEventListener('click', () => {
        deliveryCards.forEach(c => c.classList.remove('active'));
        card.classList.add('active');
        const radio = card.querySelector('input[type="radio"]');
        if (radio) radio.checked = true;

        const tipo = card.dataset.type;
        if (ticketServicio) {
          if (tipo === 'domicilio') {
            ticketServicio.className = 'badge bg-warning text-dark rounded-pill px-3 py-1';
            ticketServicio.innerHTML = '<i class="fa-solid fa-motorcycle me-1"></i> A Domicilio';
          } else {
            ticketServicio.className = 'badge bg-danger rounded-pill px-3 py-1';
            ticketServicio.innerHTML = '<i class="fa-solid fa-bag-shopping me-1"></i> Pasar a Recoger';
          }
        }
      });
    });

    // ---- CHIPS de Salsas ----
    salsaChips.forEach(chip => {
      chip.addEventListener('click', () => {
        chip.classList.toggle('active');
        const chipsActivos = Array.from(document.querySelectorAll('.salsa-chip.active')).map(c => c.dataset.salsa);
        if (textareaNotas) {
          textareaNotas.value = chipsActivos.join(' · ');
          actualizarTicketMulti();
        }
      });
    });

    // ---- Inicializar el ticket vacío ----
    actualizarTicketMulti();

    // ---- SUBMIT del formulario ----
    formulario.addEventListener('submit', (evento) => {
      evento.preventDefault();

      const inputNombre   = document.querySelector('#nombre');
      const inputTelefono = document.querySelector('#telefono');

      // Validar nombre
      if (!inputNombre.value.trim()) {
        inputNombre.classList.add('is-invalid');
        Swal.fire({
          icon: 'warning',
          title: 'Falta tu nombre',
          text: 'Por favor verifica que tu nombre esté correcto.',
          confirmButtonColor: '#C8281E'
        });
        return;
      }
      inputNombre.classList.remove('is-invalid');
      inputNombre.classList.add('is-valid');

      // Validar que haya al menos un item (doble check frontend)
      const hayAlgunItem = Array.from(document.querySelectorAll('.item-qty-input')).some(i => parseInt(i.value) > 0);
      if (!hayAlgunItem) {
        Swal.fire({
          icon: 'warning',
          title: 'Sin platillos',
          text: 'Agrega al menos un taco o platillo a tu orden.',
          confirmButtonColor: '#C8281E'
        });
        return;
      }

      // Animación de carga
      btnEnviar.innerHTML  = '<span class="spinner-border spinner-border-sm me-2"></span>Enviando a cocina...';
      btnEnviar.disabled   = true;

      Swal.fire({
        title: 'Enviando tu pedido a cocina...',
        html: 'Estamos confirmando los ingredientes con el taquero 🌮',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
      });

      // Enviar FormData (incluye todos los inputs name="productos[X]")
      const formData = new FormData(formulario);

      fetch('../php/procesar_pedido.php', {
        method: 'POST',
        body: formData
      })
      .then(response => {
        if (!response.ok) throw new Error('Error en el servidor (' + response.status + ')');
        return response.json();
      })
      .then(data => {
        btnEnviar.innerHTML = '<i class="fa-solid fa-paper-plane me-2"></i>Confirmar y Pedir';
        btnEnviar.disabled  = false;

        // Error de sesión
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
          }).then(result => {
            if (result.isConfirmed) window.location.href = '../php/login.php';
          });
          return;
        }

        // Error de validación
        if (data.status === 'error') {
          Swal.fire({
            icon: 'error',
            title: 'No se pudo procesar',
            text: data.mensaje || 'Ocurrió un error inesperado.',
            confirmButtonColor: '#C8281E'
          });
          return;
        }

        // Éxito total
        if (data.status === 'success') {
          // Construir HTML del desglose de items para el modal
          let desgloseHtml = '';
          if (data.items && data.items.length) {
            desgloseHtml = '<ul class="list-unstyled text-start mt-2 mb-0">';
            data.items.forEach(item => {
              desgloseHtml += `<li>🌮 <strong>${item.cantidad}x</strong> ${item.nombre} — <span class="text-danger">$${parseFloat(item.subtotal).toFixed(2)}</span></li>`;
            });
            desgloseHtml += '</ul>';
          }

          // Guardar en localStorage
          localStorage.setItem('ultimoPedidoAndablo', JSON.stringify({
            folio:    data.folio,
            cliente:  inputNombre.value.trim(),
            telefono: inputTelefono.value.trim(),
            items:    data.items,
            total:    data.total,
            servicio: data.servicio,
            notas:    textareaNotas ? textareaNotas.value.trim() : '',
            fecha:    new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
          }));

          // Renderizar la comanda confirmada en pantalla
          renderizarConfirmacion({
            folio:    data.folio,
            cliente:  inputNombre.value.trim(),
            telefono: inputTelefono.value.trim(),
            items:    data.items,
            total:    data.total,
            servicio: data.servicio,
            notas:    textareaNotas ? textareaNotas.value.trim() : 'Sin notas especiales',
            fecha:    new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
          });

          // Modal de éxito con desglose
          Swal.fire({
            icon: 'success',
            title: `¡Orden #${data.folio} Recibida! 🎉`,
            html: `Gracias <b>${inputNombre.value.trim()}</b>, tu comanda ya está en cocina.<br><br>${desgloseHtml}<br><span class="badge bg-danger fs-6 px-3 py-2">Total: $${data.total} MXN</span>`,
            confirmButtonColor: '#1B7A3D',
            confirmButtonText: '¡A la orden, taquero!'
          });

          // Resetear formulario y ticket
          formulario.reset();
          inputNombre.classList.remove('is-valid');
          document.querySelectorAll('.item-qty-input').forEach(i => i.value = 0);
          document.querySelectorAll('.salsa-chip.active').forEach(c => c.classList.remove('active'));
          actualizarTicketMulti();
        }
      })
      .catch(error => {
        btnEnviar.innerHTML = '<i class="fa-solid fa-paper-plane me-2"></i>Confirmar y Pedir';
        btnEnviar.disabled  = false;

        Swal.fire({
          icon: 'error',
          title: 'Error de conexión',
          text: 'No pudimos comunicarnos con el servidor: ' + error.message,
          confirmButtonColor: '#C8281E'
        });
      });
    });
  }

  // Escapar HTML para prevenir XSS al inyectar texto del usuario
  function escaparHTML(texto) {
    const div = document.createElement('div');
    div.textContent = texto || '';
    return div.innerHTML;
  }

  // Función para pintar la tarjeta verde en pantalla con el Folio real
  function renderizarConfirmacion(pedido) {
    const contenedorResumen = document.querySelector('#resumen-pedido');
    if (!contenedorResumen) return;

    let itemsHtml = '';
    if (pedido.items && pedido.items.length) {
      pedido.items.forEach(item => {
        itemsHtml += `<li><strong>${parseInt(item.cantidad, 10)}x</strong> ${escaparHTML(item.nombre)} — $${parseFloat(item.subtotal).toFixed(2)} MXN</li>`;
      });
    }

    contenedorResumen.innerHTML = `
      <div class="alert alert-success mt-4 p-4 border-2 shadow-sm rounded-4" role="alert">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h4 class="alert-heading m-0 fw-bold">🌮 ¡Comanda #${parseInt(pedido.folio, 10)} Confirmada!</h4>
          <span class="badge bg-success fs-6">$${escaparHTML(String(pedido.total))} MXN</span>
        </div>
        <p class="mb-1"><strong>Cliente:</strong> ${escaparHTML(pedido.cliente)} (${escaparHTML(pedido.telefono)})</p>
        <p class="mb-1"><strong>Servicio:</strong> ${escaparHTML(pedido.servicio)}</p>
        <ul class="mb-1 ps-3">${itemsHtml}</ul>
        <p class="mb-1"><strong>Indicaciones:</strong> ${escaparHTML(pedido.notas || 'Sin notas especiales')}</p>
        <hr class="my-2">
        <p class="mb-0 text-muted"><small><i class="fa-solid fa-clock me-1"></i>Registrado a las: ${escaparHTML(pedido.fecha)}</small></p>
      </div>
    `;
  }

  // Logica del perfil de usuario
  const formPerfil = document.getElementById('form-perfil');
  if (formPerfil) {
    // 1. Mostrar / ocultar contraseñas (ojito)
    document.querySelectorAll('.btn-toggle-pass').forEach(btn => {
      btn.addEventListener('click', function () {
        const targetId = this.getAttribute('data-target');
        const input = document.getElementById(targetId);
        const icon = this.querySelector('i');

        if (input && icon) {
          if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
          } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
          }
        }
      });
    });

    // 2. Selección de avatar en la galería
    const itemsGaleria = document.querySelectorAll('.avatar-picker-item');
    const inputOculto = document.getElementById('input_avatar_elegido');
    itemsGaleria.forEach(item => {
      item.addEventListener('click', function () {
        itemsGaleria.forEach(i => i.classList.remove('active'));
        this.classList.add('active');
        if (inputOculto) {
          inputOculto.value = this.getAttribute('data-src');
        }
      });
    });

    // 3. Vista previa de subida de imagen
    const inputArchivo = document.getElementById('foto_archivo');
    const previewContainer = document.getElementById('preview-container');
    const previewText = document.getElementById('preview-text');

    if (inputArchivo) {
      inputArchivo.addEventListener('change', function () {
        const file = this.files[0];
        if (file) {
          if (file.size > 3 * 1024 * 1024) {
            Swal.fire({
              icon: 'warning',
              title: 'Imagen muy pesada',
              text: 'El archivo supera el límite de 3MB. Por favor elige otra foto.',
              confirmButtonColor: '#C8281E'
            });
            this.value = '';
            return;
          }
          const reader = new FileReader();
          reader.onload = function (e) {
            if (previewContainer) {
              previewContainer.innerHTML = `<img src="${e.target.result}" style="width:100%; height:100%; object-fit:cover; border-radius:50%;">`;
            }
            if (previewText) previewText.textContent = file.name;
          };
          reader.readAsDataURL(file);
        }
      });
    }

    // 4. Confirmación para cerrar sesión
    const btnLogout = document.getElementById('btn-logout');
    if (btnLogout) {
      btnLogout.addEventListener('click', function (e) {
        e.preventDefault();
        Swal.fire({
          title: '¿Cerrar sesión?',
          text: 'Tendrás que volver a ingresar tus credenciales para acceder a tu perfil.',
          icon: 'question',
          showCancelButton: true,
          confirmButtonColor: '#C8281E',
          cancelButtonColor: '#6c757d',
          confirmButtonText: 'Sí, salir',
          cancelButtonText: 'Cancelar'
        }).then((result) => {
          if (result.isConfirmed) {
            window.location.href = 'logout.php';
          }
        });
      });
    }

    // 5. Disparar alertas enviadas desde PHP (sin JS inline)
    const alertaPerfil = document.getElementById('alerta-perfil');
    if (alertaPerfil && alertaPerfil.dataset.tipo) {
      Swal.fire({
        icon: alertaPerfil.dataset.tipo,
        title: alertaPerfil.dataset.titulo || '',
        text: alertaPerfil.dataset.mensaje || '',
        confirmButtonColor: '#C8281E',
        timer: alertaPerfil.dataset.tipo === 'success' ? 3000 : 5000,
        timerProgressBar: true
      });
    }
  }

  // Panel Admin: Summernote, alertas y confirmacion de borrado
  const editorSummernote = document.getElementById('summernote');
  if (editorSummernote && typeof $ !== 'undefined' && $.fn.summernote) {
    $('#summernote').summernote({
      placeholder: 'Describe los ingredientes o detalles del platillo...',
      tabsize: 2,
      height: 150,
      toolbar: [
        ['style', ['bold', 'italic', 'underline']],
        ['para', ['ul', 'ol']],
        ['color', ['color']],
        ['view', ['codeview']]
      ]
    });
  }

  document.querySelectorAll('.form-eliminar').forEach(form => {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      Swal.fire({
        title: '¿Eliminar platillo?',
        text: 'Esta accion no se puede deshacer.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#C8281E',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Si, eliminar',
        cancelButtonText: 'Cancelar'
      }).then(res => {
        if (res.isConfirmed) form.submit();
      });
    });
  });

  const alertaAdmin = document.getElementById('alerta-admin');
  if (alertaAdmin && alertaAdmin.dataset.tipo) {
    Swal.fire({
      icon: alertaAdmin.dataset.tipo,
      title: alertaAdmin.dataset.titulo || '',
      text: alertaAdmin.dataset.mensaje || '',
      confirmButtonColor: '#C8281E'
    });
  }
});