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
// 1. PROCESAR CAMBIO DE AVATAR / FOTO (POST)
// ==========================================
if (isset($_POST['btn_guardar_avatar'])) {
    $origen = $_POST['origen_avatar'] ?? '';

    if ($origen === 'galeria') {
        // Opción B: Avatar predeterminado seleccionado de la galería
        $avatar_seleccionado = trim($_POST['avatar_elegido'] ?? '');
        $avatares_permitidos = [
            'img/avatares/avatar_taco.svg',
            'img/avatares/avatar_chef.svg',
            'img/avatares/avatar_chile.svg',
            'img/avatares/avatar_aguacate.svg',
            'img/avatares/avatar_limon.svg',
            'img/avatares/avatar_refresco.svg'
        ];

        if (in_array($avatar_seleccionado, $avatares_permitidos, true)) {
            $stmt_av = $conn->prepare("UPDATE usuarios SET foto_perfil = ? WHERE id_usuario = ?");
            $stmt_av->bind_param("si", $avatar_seleccionado, $id_usuario);
            if ($stmt_av->execute()) {
                $_SESSION['foto_perfil'] = $avatar_seleccionado;
                $alerta_tipo = "success";
                $alerta_titulo = "¡Avatar actualizado!";
                $alerta_mensaje = "Tu nuevo avatar taquero se guardó con éxito.";
            } else {
                $alerta_tipo = "error";
                $alerta_titulo = "Error";
                $alerta_mensaje = "No se pudo actualizar el avatar en la base de datos: " . $conn->error;
            }
            $stmt_av->close();
        } else {
            $alerta_tipo = "warning";
            $alerta_titulo = "Avatar no válido";
            $alerta_mensaje = "Por favor selecciona uno de los avatares disponibles.";
        }
    } elseif ($origen === 'subida') {
        // Opción A: Subida de archivo propio desde el dispositivo
        if (isset($_FILES['foto_archivo']) && $_FILES['foto_archivo']['error'] === UPLOAD_ERR_OK) {
            $archivoTmp  = $_FILES['foto_archivo']['tmp_name'];
            $tamanoBytes = $_FILES['foto_archivo']['size'];
            $limiteBytes = 3 * 1024 * 1024; // 3 Megabytes

            if ($tamanoBytes > $limiteBytes) {
                $alerta_tipo = "warning";
                $alerta_titulo = "Imagen muy pesada";
                $alerta_mensaje = "La imagen no debe superar los 3 MB de tamaño.";
            } else {
                // Validar tipo MIME real de la imagen
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mimeReal = finfo_file($finfo, $archivoTmp);
                finfo_close($finfo);

                $mimesPermitidos = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp'
                ];

                if (!array_key_exists($mimeReal, $mimesPermitidos)) {
                    $alerta_tipo = "error";
                    $alerta_titulo = "Formato no permitido";
                    $alerta_mensaje = "Solo se permiten imágenes JPG, PNG o WEBP.";
                } else {
                    $extension = $mimesPermitidos[$mimeReal];
                    $nombreUnico = "avatar_" . $id_usuario . "_" . time() . "." . $extension;
                    $rutaDestinoFisica = __DIR__ . "/../img/perfiles/" . $nombreUnico;
                    $rutaWebRelativa   = "img/perfiles/" . $nombreUnico;

                    if (move_uploaded_file($archivoTmp, $rutaDestinoFisica)) {
                        $stmt_foto = $conn->prepare("UPDATE usuarios SET foto_perfil = ? WHERE id_usuario = ?");
                        $stmt_foto->bind_param("si", $rutaWebRelativa, $id_usuario);
                        if ($stmt_foto->execute()) {
                            $_SESSION['foto_perfil'] = $rutaWebRelativa;
                            $alerta_tipo = "success";
                            $alerta_titulo = "¡Foto subida con éxito!";
                            $alerta_mensaje = "Tu nueva foto de perfil ya está activa en tu cuenta.";
                        } else {
                            $alerta_tipo = "error";
                            $alerta_titulo = "Error";
                            $alerta_mensaje = "Error al actualizar la base de datos: " . $conn->error;
                        }
                        $stmt_foto->close();
                    } else {
                        $alerta_tipo = "error";
                        $alerta_titulo = "Error de servidor";
                        $alerta_mensaje = "No fue posible guardar el archivo en el servidor. Revisa los permisos.";
                    }
                }
            }
        } else {
            $alerta_tipo = "warning";
            $alerta_titulo = "Sin archivo";
            $alerta_mensaje = "Por favor selecciona un archivo de imagen válido.";
        }
    }
}

// ==========================================
// 2. PROCESAR ACTUALIZACIÓN DE DATOS (POST)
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
                $password_hash = password_hash($password_nueva, PASSWORD_DEFAULT);
                $stmt_update = $conn->prepare("UPDATE usuarios SET nombre = ?, apellido_paterno = ?, apellido_materno = ?, telefono = ?, password = ? WHERE id_usuario = ?");
                $stmt_update->bind_param("sssssi", $nombre, $apellido_paterno, $apellido_materno, $telefono, $password_hash, $id_usuario);

                if ($stmt_update->execute()) {
                    $_SESSION['nombre'] = $nombre;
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
                $_SESSION['nombre'] = $nombre;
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
// 3. CONSULTAR DATOS FRESCOS DEL USUARIO
// ==========================================
$stmt_consulta = $conn->prepare("SELECT id_usuario, nombre, apellido_paterno, apellido_materno, correo, telefono, foto_perfil, fecha_registro FROM usuarios WHERE id_usuario = ?");
$stmt_consulta->bind_param("i", $id_usuario);
$stmt_consulta->execute();
$resultado = $stmt_consulta->get_result();

if ($resultado->num_rows > 0) {
    $usuario = $resultado->fetch_assoc();
} else {
    header("Location: logout.php");
    exit();
}
$stmt_consulta->close();

// Iniciales de respaldo si no tiene foto
$iniciales = strtoupper(substr($usuario['nombre'], 0, 1) . substr($usuario['apellido_paterno'], 0, 1));
$fecha_formateada = date("d/m/Y", strtotime($usuario['fecha_registro']));
$foto_perfil_actual = $usuario['foto_perfil'] ?? null;
$_SESSION['foto_perfil'] = $foto_perfil_actual;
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
    <link rel="stylesheet" href="../css/style.css?v=2.1">
</head>

<body>

    <!-- Header y Menú semántico -->
    <header>
        <nav class="navbar navbar-expand-lg navbar-custom py-3">
            <div class="container">
                <a class="navbar-brand d-flex align-items-center gap-2" href="../html/index.php">
                    <img src="../img/logo.png" alt="Logo Tacos Andablo" height="40">
                    <span>Tacos Andablo</span>
                </a>

                <!-- Hamburguesa CORREGIDA para Bootstrap 5 -->
                <button class="navbar-toggler text-white border-0" type="button" data-bs-toggle="collapse"
                    data-bs-target="#menuPrincipal" aria-controls="menuPrincipal" aria-expanded="false" aria-label="Abrir menú">
                    <i class="fa-solid fa-bars fa-lg text-white"></i>
                </button>

                <div class="collapse navbar-collapse" id="menuPrincipal">
                    <ul class="navbar-nav ms-auto gap-2 align-items-lg-center">
                        <li class="nav-item"><a class="nav-link" href="../html/index.php">Inicio</a></li>
                        <li class="nav-item"><a class="nav-link" href="../html/menu.html">Menú</a></li>
                        <li class="nav-item"><a class="nav-link" href="../html/promociones.html">Promociones</a></li>
                        <li class="nav-item"><a class="nav-link" href="../html/pedidos.php">Pedidos</a></li>
                        <li class="nav-item"><a class="nav-link" href="../html/nosotros.html">Nosotros</a></li>
                        <li class="nav-item">
                            <a class="nav-link active" href="perfil.php">
                                <?php if (!empty($foto_perfil_actual)): ?>
                                    <img src="../<?= htmlspecialchars($foto_perfil_actual) ?>" alt="Avatar" class="nav-avatar-mini me-1">
                                <?php else: ?>
                                    <i class="fa-solid fa-user me-1"></i>
                                <?php endif; ?>
                                Mi Perfil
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
                    
                    <!-- Avatar con foto o iniciales -->
                    <div class="avatar-perfil mb-3" aria-hidden="true">
                        <?php if (!empty($foto_perfil_actual)): ?>
                            <img src="../<?= htmlspecialchars($foto_perfil_actual) ?>" alt="Foto de perfil">
                        <?php else: ?>
                            <?= htmlspecialchars($iniciales) ?>
                        <?php endif; ?>
                    </div>

                    <!-- Botón para abrir modal de cambio de foto -->
                    <button type="button" class="btn btn-sm btn-outline-danger fw-bold rounded-pill px-3 mb-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalAvatar">
                        <i class="fa-solid fa-camera me-1"></i>Cambiar Foto / Avatar
                    </button>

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
                            <a href="../html/index.php" class="btn btn-outline-secondary rounded-pill px-4 fw-bold">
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

    <!-- ==========================================================
         MODAL INTERACTIVO: CAMBIAR FOTO / AVATAR (OPCIÓN A + B)
         ========================================================== -->
    <div class="modal fade" id="modalAvatar" tabindex="-1" aria-labelledby="modalAvatarLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold text-danger" id="modalAvatarLabel">
                        <i class="fa-solid fa-wand-magic-sparkles me-2"></i>Elige tu Imagen de Perfil
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body pt-2">
                    <!-- Pestañas de Navegación del Modal -->
                    <ul class="nav nav-pills nav-fill mb-3" id="pills-tab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active fw-bold" id="pills-galeria-tab" data-bs-toggle="pill" data-bs-target="#pills-galeria" type="button" role="tab">
                                <i class="fa-solid fa-icons me-1"></i>Avatares Taqueros
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-bold" id="pills-subir-tab" data-bs-toggle="pill" data-bs-target="#pills-subir" type="button" role="tab">
                                <i class="fa-solid fa-cloud-arrow-up me-1"></i>Subir Mi Foto
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content" id="pills-tabContent">
                        <!-- Pestaña 1: Galería de Avatares Rápidos -->
                        <div class="tab-pane fade show active" id="pills-galeria" role="tabpanel">
                            <p class="text-muted small mb-3">Elige un avatar representativo para tu cuenta:</p>
                            
                            <form action="perfil.php" method="POST">
                                <input type="hidden" name="origen_avatar" value="galeria">
                                <input type="hidden" name="avatar_elegido" id="input_avatar_elegido" value="img/avatares/avatar_taco.svg">

                                <div class="row g-3 justify-content-center mb-3">
                                    <div class="col-4 text-center">
                                        <img src="../img/avatares/avatar_taco.svg" alt="Taco" class="avatar-picker-item active" data-src="img/avatares/avatar_taco.svg" style="width: 70px; height: 70px;">
                                        <small class="d-block mt-1 fw-bold">El Taquero</small>
                                    </div>
                                    <div class="col-4 text-center">
                                        <img src="../img/avatares/avatar_chef.svg" alt="Chef" class="avatar-picker-item" data-src="img/avatares/avatar_chef.svg" style="width: 70px; height: 70px;">
                                        <small class="d-block mt-1 fw-bold">El Chef</small>
                                    </div>
                                    <div class="col-4 text-center">
                                        <img src="../img/avatares/avatar_chile.svg" alt="Chile" class="avatar-picker-item" data-src="img/avatares/avatar_chile.svg" style="width: 70px; height: 70px;">
                                        <small class="d-block mt-1 fw-bold">Bravo 🌶️</small>
                                    </div>
                                    <div class="col-4 text-center">
                                        <img src="../img/avatares/avatar_aguacate.svg" alt="Aguacate" class="avatar-picker-item" data-src="img/avatares/avatar_aguacate.svg" style="width: 70px; height: 70px;">
                                        <small class="d-block mt-1 fw-bold">Guacamole</small>
                                    </div>
                                    <div class="col-4 text-center">
                                        <img src="../img/avatares/avatar_limon.svg" alt="Limón" class="avatar-picker-item" data-src="img/avatares/avatar_limon.svg" style="width: 70px; height: 70px;">
                                        <small class="d-block mt-1 fw-bold">Con Limón</small>
                                    </div>
                                    <div class="col-4 text-center">
                                        <img src="../img/avatares/avatar_refresco.svg" alt="Refresco" class="avatar-picker-item" data-src="img/avatares/avatar_refresco.svg" style="width: 70px; height: 70px;">
                                        <small class="d-block mt-1 fw-bold">Refresco</small>
                                    </div>
                                </div>

                                <button type="submit" name="btn_guardar_avatar" class="btn btn-crunch w-100 fw-bold py-2">
                                    <i class="fa-solid fa-check me-2"></i>Usar Este Avatar
                                </button>
                            </form>
                        </div>

                        <!-- Pestaña 2: Subida de Foto Propia -->
                        <div class="tab-pane fade" id="pills-subir" role="tabpanel">
                            <p class="text-muted small mb-3">Sube una fotografía desde tu computadora o celular (JPG, PNG, WEBP, máx 3MB):</p>
                            
                            <form action="perfil.php" method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="origen_avatar" value="subida">
                                
                                <div class="text-center mb-3">
                                    <div id="preview-container" class="avatar-perfil mb-2" style="width: 90px; height: 90px;">
                                        <i class="fa-solid fa-image text-white fs-3"></i>
                                    </div>
                                    <small class="text-muted d-block" id="preview-text">Vista previa</small>
                                </div>

                                <div class="mb-3">
                                    <input class="form-control" type="file" id="foto_archivo" name="foto_archivo" accept="image/jpeg,image/png,image/webp" required>
                                </div>

                                <button type="submit" name="btn_guardar_avatar" class="btn btn-crunch w-100 fw-bold py-2">
                                    <i class="fa-solid fa-cloud-arrow-up me-2"></i>Subir y Guardar Foto
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <div class="container text-center">
            <p class="mb-0">© <?= date('Y') ?> Tacos Andablo · Calidad y Sabor Tradicional.</p>
        </div>
    </footer>

    <!-- Bootstrap 5 JS Bundle OFICIAL Y LIMPIO -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>

    <!-- Script Global de Tacos Andablo (Modo Oscuro Universal) -->
    <script src="../js/script.js?v=3.0"></script>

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
            // 2. SELECCIÓN DE AVATAR EN LA GALERÍA
            // ==========================================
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

            // ==========================================
            // 3. VISTA PREVIA DE SUBIDA DE IMAGEN
            // ==========================================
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
                            previewContainer.innerHTML = `<img src="${e.target.result}" style="width:100%; height:100%; object-fit:cover; border-radius:50%;">`;
                            if (previewText) previewText.textContent = file.name;
                        };
                        reader.readAsDataURL(file);
                    }
                });
            }

            // ==========================================
            // 4. CONFIRMACIÓN PARA CERRAR SESIÓN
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