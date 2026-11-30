<?php
// Iniciar sesión
session_start();

// Validar que el usuario esté autenticado
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit();
}

// Conexión a la base de datos
require_once 'connect.php';

$id_usuario = (int)$_SESSION['id_usuario'];
$alerta_tipo = "";
$alerta_titulo = "";
$alerta_mensaje = "";

// ==========================================
// PROCESAR ACTUALIZACIÓN DE DATOS (POST)
// ==========================================
if (isset($_POST['btn_actualizar'])) {
    $nombre           = trim($_POST['nombre'] ?? '');
    $apellido_paterno = trim($_POST['apellido_paterno'] ?? '');
    $apellido_materno = trim($_POST['apellido_materno'] ?? '');
    $telefono         = trim($_POST['telefono'] ?? '');
    $password_nueva   = $_POST['password_nueva'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    // Validar campos obligatorios
    if (empty($nombre) || empty($apellido_paterno) || empty($telefono)) {
        $alerta_tipo = "warning";
        $alerta_titulo = "Campos requeridos";
        $alerta_mensaje = "Por favor completa tu nombre, apellido paterno y teléfono.";
    } else {
        // Caso 1: El usuario desea cambiar su contraseña
        if (!empty($password_nueva)) {
            if (strlen($password_nueva) < 6) {
                $alerta_tipo = "error";
                $alerta_titulo = "Contraseña débil";
                $alerta_mensaje = "La nueva contraseña debe tener al menos 6 caracteres.";
            } elseif ($password_nueva !== $password_confirm) {
                $alerta_tipo = "error";
                $alerta_titulo = "No coinciden";
                $alerta_mensaje = "Las contraseñas escritas no coinciden. Verifícalas de nuevo.";
            } else {
                // Hasheamos la contraseña de forma segura
                $password_hash = password_hash($password_nueva, PASSWORD_DEFAULT);

                $stmt_update = $conn->prepare("UPDATE usuarios SET nombre = ?, apellido_paterno = ?, apellido_materno = ?, telefono = ?, password = ? WHERE id_usuario = ?");
                $stmt_update->bind_param("sssssi", $nombre, $apellido_paterno, $apellido_materno, $telefono, $password_hash, $id_usuario);

                if ($stmt_update->execute()) {
                    $_SESSION['nombre'] = $nombre; // Actualizamos la variable de sesión
                    $alerta_tipo = "success";
                    $alerta_titulo = "¡Datos actualizados!";
                    $alerta_mensaje = "Tus datos personales y contraseña se modificaron con éxito.";
                } else {
                    $alerta_tipo = "error";
                    $alerta_titulo = "Error";
                    $alerta_mensaje = "No fue posible actualizar tus datos: " . $conn->error;
                }
                $stmt_update->close();
            }
        } else {
            // Caso 2: Solo actualiza datos personales (mantiene la misma contraseña)
            $stmt_update = $conn->prepare("UPDATE usuarios SET nombre = ?, apellido_paterno = ?, apellido_materno = ?, telefono = ? WHERE id_usuario = ?");
            $stmt_update->bind_param("ssssi", $nombre, $apellido_paterno, $apellido_materno, $telefono, $id_usuario);

            if ($stmt_update->execute()) {
                $_SESSION['nombre'] = $nombre; // Actualizamos la variable de sesión
                $alerta_tipo = "success";
                $alerta_titulo = "¡Perfil actualizado!";
                $alerta_mensaje = "Tus datos personales se han guardado correctamente.";
            } else {
                $alerta_tipo = "error";
                $alerta_titulo = "Error";
                $alerta_mensaje = "No fue posible actualizar tus datos: " . $conn->error;
            }
            $stmt_update->close();
        }
    }
}

// ==========================================
// CONSULTAR DATOS FRESCOS DEL USUARIO
// ==========================================
$stmt_consulta = $conn->prepare("SELECT id_usuario, nombre, apellido_paterno, apellido_materno, correo, telefono, fecha_registro FROM usuarios WHERE id_usuario = ?");
$stmt_consulta->bind_param("i", $id_usuario);
$stmt_consulta->execute();
$resultado = $stmt_consulta->get_result();

if ($resultado->num_rows > 0) {
    $usuario = $resultado->fetch_assoc();
} else {
    // Si el id no existe en la base de datos, forzamos cierre de sesión
    header("Location: logout.php");
    exit();
}
$stmt_consulta->close();

// Iniciales para el avatar
$iniciales = strtoupper(substr($usuario['nombre'], 0, 1) . substr($usuario['apellido_paterno'], 0, 1));
$fecha_formateada = date("d/m/Y", strtotime($usuario['fecha_registro']));
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil · Tacos Andablo</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Bowlby+One&family=Nunito:wght@400;700;800&display=swap"
        rel="stylesheet">

    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Estilos de Tacos Andablo -->
    <link rel="stylesheet" href="../css/style.css?v=2.0">
</head>

<body>

    <!-- Header y Menú semántico -->
    <header>
        <nav class="navbar navbar-expand-lg navbar-custom py-3">
            <div class="container">
                <a class="navbar-brand d-flex align-items-center gap-2" href="../html/index.html">
                    <img src="../img/logo.png" alt="Logo Tacos Andablo" height="40vh">
                    <span>Tacos Andablo</span>
                </a>

                <!-- Hamburguesa -->
                <button class="navbar-toggler text-white border-0" type="button" data-bs-toggle="collapse"
                    data-bs-target="#menuPrincipal" aria-label="Abrir menú">
                    <i class="fa-solid fa-bars fa-lg text-white"></i>
                </button>

                <div class="collapse navbar-collapse" id="menuPrincipal">
                    <ul class="navbar-nav ms-auto gap-2 align-items-lg-center">
                        <li class="nav-item"><a class="nav-link" href="../html/index.html">Inicio</a></li>
                        <li class="nav-item"><a class="nav-link" href="../html/menu.html">Menú</a></li>
                        <li class="nav-item"><a class="nav-link" href="../html/promociones.html">Promociones</a></li>
                        <li class="nav-item"><a class="nav-link" href="../html/pedidos.html">Pedidos</a></li>
                        <li class="nav-item"><a class="nav-link" href="../html/nosotros.html">Nosotros</a></li>
                        <li class="nav-item">
                            <a class="nav-link active" href="perfil.php">
                                <i class="fa-solid fa-user me-1"></i> Mi Perfil
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <!-- Contenedor Principal (Flexbox / Bootstrap) -->
    <main class="container my-5">
        <div class="row g-4">

            <!-- Columna Izquierda: Tarjeta Resumen y Accesibilidad -->
            <div class="col-12 col-lg-4">
                <div class="card-perfil p-4 text-center">
                    <!-- Avatar con iniciales -->
                    <div class="avatar-perfil mb-3" aria-hidden="true">
                        <?= htmlspecialchars($iniciales) ?>
                    </div>

                    <h2 class="h4 fw-bold mb-1">
                        <?= htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellido_paterno']) ?>
                    </h2>
                    <p class="text-muted small mb-3">
                        <i class="fa-solid fa-envelope me-1"></i> <?= htmlspecialchars($usuario['correo']) ?>
                    </p>

                    <span class="badge bg-danger rounded-pill px-3 py-2 mb-4">
                        <i class="fa-solid fa-calendar-check me-1"></i> Miembro desde: <?= $fecha_formateada ?>
                    </span>

                    <hr class="my-3">

                    <!-- Módulo de Accesibilidad: Modo Claro / Modo Oscuro -->
                    <div class="theme-switch-container mb-4 text-start">
                        <label for="switchTema" class="w-100 d-flex align-items-center justify-content-between m-0" style="cursor: pointer;">
                            <div class="d-flex align-items-center gap-2">
                                <i class="fa-solid fa-circle-half-stroke text-danger fs-5" id="theme-icon"></i>
                                <div>
                                    <strong class="d-block small" style="line-height: 1.2;">Modo Oscuro</strong>
                                    <span class="text-muted" style="font-size: 0.75rem;">Ajuste de contraste</span>
                                </div>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" role="switch" id="switchTema"
                                    style="cursor: pointer; width: 2.8em; height: 1.4em;" aria-label="Alternar modo oscuro">
                            </div>
                        </label>
                    </div>

                    <!-- Botón de Cerrar Sesión -->
                    <a href="logout.php" class="btn btn-outline-danger w-100 fw-bold py-2 rounded-pill" id="btn-logout">
                        <i class="fa-solid fa-right-from-bracket me-2"></i>Cerrar Sesión
                    </a>
                </div>
            </div>

            <!-- Columna Derecha: Formulario para Ver y Editar Datos -->
            <div class="col-12 col-lg-8">
                <div class="card-perfil p-4 p-md-5">
                    <div class="d-flex align-items-center justify-content-between mb-4 border-bottom pb-3">
                        <div>
                            <h1 class="h3 fw-bold mb-1 text-danger">Información de la Cuenta</h1>
                            <p class="text-muted mb-0 small">Puedes modificar tus datos personales o actualizar tu contraseña.</p>
                        </div>
                        <i class="fa-solid fa-id-card fa-2x text-warning"></i>
                    </div>

                    <form action="perfil.php" method="POST" id="form-perfil" novalidate>
                        
                        <!-- Sección 1: Datos Personales (Editables) -->
                        <h3 class="h5 fw-bold mb-3 text-secondary">
                            <i class="fa-solid fa-user-pen me-2 text-danger"></i>Datos Personales
                        </h3>
                        
                        <div class="row g-3 mb-4">
                            <!-- Nombre -->
                            <div class="col-12 col-md-4">
                                <label for="nombre" class="form-label fw-bold small">Nombre(s) *</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" 
                                    value="<?= htmlspecialchars($usuario['nombre']) ?>" required>
                            </div>

                            <!-- Apellido Paterno -->
                            <div class="col-12 col-md-4">
                                <label for="apellido_paterno" class="form-label fw-bold small">Apellido Paterno *</label>
                                <input type="text" class="form-control" id="apellido_paterno" name="apellido_paterno" 
                                    value="<?= htmlspecialchars($usuario['apellido_paterno']) ?>" required>
                            </div>

                            <!-- Apellido Materno -->
                            <div class="col-12 col-md-4">
                                <label for="apellido_materno" class="form-label fw-bold small">Apellido Materno</label>
                                <input type="text" class="form-control" id="apellido_materno" name="apellido_materno" 
                                    value="<?= htmlspecialchars($usuario['apellido_materno'] ?? '') ?>">
                            </div>

                            <!-- Teléfono -->
                            <div class="col-12 col-md-6">
                                <label for="telefono" class="form-label fw-bold small">Teléfono de Contacto *</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-phone"></i></span>
                                    <input type="tel" class="form-control" id="telefono" name="telefono" 
                                        value="<?= htmlspecialchars($usuario['telefono']) ?>" required maxlength="15">
                                </div>
                            </div>

                            <!-- Correo (Solo Lectura / Seguro) -->
                            <div class="col-12 col-md-6">
                                <label for="correo" class="form-label fw-bold small">
                                    Correo Electrónico <i class="fa-solid fa-lock text-muted ms-1" title="Campo bloqueado por seguridad"></i>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-envelope"></i></span>
                                    <input type="email" class="form-control bg-light" id="correo" 
                                        value="<?= htmlspecialchars($usuario['correo']) ?>" readonly disabled>
                                </div>
                                <div class="form-text small">Por seguridad, el correo electrónico registrado no se puede modificar.</div>
                            </div>
                        </div>

                        <!-- Sección 2: Seguridad (Cambio Opcional de Contraseña) -->
                        <div class="border-top pt-4 mb-4">
                            <h3 class="h5 fw-bold mb-2 text-secondary">
                                <i class="fa-solid fa-shield-halved me-2 text-warning"></i>Cambiar Contraseña
                            </h3>
                            <p class="text-muted small mb-3">Deja estos campos vacíos si deseas mantener tu contraseña actual.</p>

                            <div class="row g-3">
                                <!-- Nueva Contraseña -->
                                <div class="col-12 col-md-6">
                                    <label for="password_nueva" class="form-label fw-bold small">Nueva Contraseña</label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="password_nueva" name="password_nueva" 
                                            placeholder="Mínimo 6 caracteres" minlength="6" autocomplete="new-password">
                                        <button class="btn btn-outline-secondary btn-toggle-pass" type="button" data-target="password_nueva" aria-label="Mostrar u ocultar contraseña">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                    </div>
                                </div>

                                <!-- Confirmar Nueva Contraseña -->
                                <div class="col-12 col-md-6">
                                    <label for="password_confirm" class="form-label fw-bold small">Confirmar Nueva Contraseña</label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="password_confirm" name="password_confirm" 
                                            placeholder="Repite la contraseña" minlength="6" autocomplete="new-password">
                                        <button class="btn btn-outline-secondary btn-toggle-pass" type="button" data-target="password_confirm" aria-label="Mostrar u ocultar contraseña">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Botones de Acción -->
                        <div class="d-flex flex-wrap justify-content-end gap-2 pt-2">
                            <a href="../html/index.html" class="btn btn-outline-secondary rounded-pill px-4 fw-bold">
                                Volver al Inicio
                            </a>
                            <button type="submit" name="btn_actualizar" class="btn btn-crunch fw-bold px-4">
                                <i class="fa-solid fa-floppy-disk me-2"></i>Guardar Cambios
                            </button>
                        </div>

                    </form>
                </div>
            </div>

        </div>
    </main>

    <!-- Footer -->
    <footer>
        <div class="container text-center">
            <p class="mb-0">© <?= date('Y') ?> Tacos Andablo · Calidad y Sabor Tradicional.</p>
        </div>
    </footer>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForp5bHk7bWp4vV9pGZ1mE5u5F5g1n5f5u5F5g1n5f5u5F5g1n5f5u5F5g"
        crossorigin="anonymous"></script>

    <!-- Script Global de Tacos Andablo (Modo Oscuro Universal) -->
    <script src="../js/script.js?v=2.0"></script>

    <!-- Script de Interacciones específicas de Perfil -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // ==========================================
            // 1. MOSTRAR / OCULTAR CONTRASEÑAS (OJITO)
            // ==========================================
            const toggleButtons = document.querySelectorAll('.btn-toggle-pass');
            toggleButtons.forEach(btn => {
                btn.addEventListener('click', function () {
                    const targetId = this.getAttribute('data-target');
                    const input = document.getElementById(targetId);
                    const icon = this.querySelector('i');

                    if (input.type === 'password') {
                        input.type = 'text';
                        icon.classList.remove('fa-eye');
                        icon.classList.add('fa-eye-slash');
                    } else {
                        input.type = 'password';
                        icon.classList.remove('fa-eye-slash');
                        icon.classList.add('fa-eye');
                    }
                });
            });

            // ==========================================
            // 3. CONFIRMACIÓN PARA CERRAR SESIÓN
            // ==========================================
            const btnLogout = document.getElementById('btn-logout');
            if (btnLogout) {
                btnLogout.addEventListener('click', function (e) {
                    e.preventDefault();
                    Swal.fire({
                        title: '¿Cerrar sesión?',
                        text: "Tendrás que volver a ingresar tus credenciales para acceder a tu perfil.",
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
        });
    </script>

    <!-- Disparador de Alertas PHP con SweetAlert2 -->
    <?php if (!empty($alerta_tipo)): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            Swal.fire({
                icon: '<?= $alerta_tipo ?>',
                title: '<?= $alerta_titulo ?>',
                text: '<?= $alerta_mensaje ?>',
                confirmButtonColor: '#C8281E',
                timer: <?= $alerta_tipo === 'success' ? '3000' : '5000' ?>,
                timerProgressBar: true
            });
        });
    </script>
    <?php endif; ?>

</body>

</html>
