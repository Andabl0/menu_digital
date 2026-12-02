<?php
// Conexion con el archivo connect.php
require_once 'connect.php';

$registro_exitoso = false;
$mensaje_error = "";

if (isset($_POST['btn_register'])) {
    $nombre           = trim($_POST['nombre'] ?? '');
    $apellido_paterno = trim($_POST['apellido_paterno'] ?? '');
    $apellido_materno = trim($_POST['apellido_materno'] ?? '');
    $correo           = trim($_POST['correo'] ?? '');
    $telefono         = trim($_POST['telefono'] ?? '');
    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($nombre) || empty($apellido_paterno) || empty($correo) || empty($telefono) || empty($password)) {
        $mensaje_error = "Por favor completa todos los campos obligatorios.";
    } elseif ($password !== $confirm_password) {
        $mensaje_error = "Las contraseñas no coinciden. Verifícalas de nuevo.";
    } elseif (strlen($password) < 6) {
        $mensaje_error = "La contraseña debe tener al menos 6 caracteres.";
    } else {
        // Verificar si el correo ya existe usando consulta preparada
        $stmt_check = $conn->prepare("SELECT id_usuario FROM usuarios WHERE correo = ?");
        $stmt_check->bind_param("s", $correo);
        $stmt_check->execute();
        $res_check = $stmt_check->get_result();

        if ($res_check->num_rows > 0) {
            $mensaje_error = "Ya existe una cuenta registrada con ese correo electrónico.";
        } else {
            // Contraseña hash
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // Insertar usuario con consulta preparada (proteccion contra Inyeccion SQL)
            $stmt_insert = $conn->prepare("INSERT INTO usuarios (nombre, apellido_paterno, apellido_materno, correo, telefono, password) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt_insert->bind_param("ssssss", $nombre, $apellido_paterno, $apellido_materno, $correo, $telefono, $password_hash);

            if ($stmt_insert->execute()) {
                $registro_exitoso = true;
            } else {
                $mensaje_error = "No se pudo completar el registro. Inténtalo de nuevo.";
            }
            $stmt_insert->close();
        }
        $stmt_check->close();
    }
}
?>
    


<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear Cuenta · Tacos Andablo</title>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">

    <!-- FontAwesome para los iconos de ojito -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Estilos compartidos con el Login -->
    <link rel="stylesheet" href="../css/login.css">
</head>
<body>

    <!-- Tarjeta Principal Dividida en 2 Columnas -->
    <div class="login-card">

        <!-- Lado Izquierdo: Banner visual con degradado Andablo -->
        <div class="login-banner">
            <!-- Círculos decorativos traslúcidos -->
            <div class="circle-decor circle-decor-top"></div>
            <div class="circle-decor circle-decor-bottom"></div>

            <div class="login-banner-content">
                <img src="../img/logo.png" alt="Logo Tacos Andablo" class="login-banner-logo">
                <h1 class="login-banner-title">¡Únete a la familia!</h1>
                <p class="login-banner-text">Crea tu cuenta para disfrutar de nuestras promociones exclusivas y ordenar tus tacos favoritos más rápido.</p>
            </div>
        </div>

        <!-- Lado Derecho: Formulario de Registro -->
        <div class="login-form-side">
            <h2 class="login-form-title">Crear Cuenta</h2>

            <!-- Formulario listo para procesar en PHP -->
            <form id="form-register" method="POST" action="register.php">
                
                <!-- 1. Campo de Nombre(s) -->
                <div class="form-group">
                    <div class="input-container">
                        <input 
                            type="text" 
                            id="nombre" 
                            name="nombre" 
                            class="form-input" 
                            placeholder="Nombre(s)" 
                            required 
                            autocomplete="given-name"
                        >
                    </div>
                </div>

                <!-- 2. Apellidos en dos columnas -->
                <div class="form-row-names">
                    <!-- Apellido Paterno -->
                    <div class="form-group form-col">
                        <div class="input-container">
                            <input 
                                type="text" 
                                id="apellido_paterno" 
                                name="apellido_paterno" 
                                class="form-input" 
                                placeholder="Apellido Paterno" 
                                required 
                                autocomplete="family-name"
                            >
                        </div>
                    </div>

                    <!-- Apellido Materno -->
                    <div class="form-group form-col">
                        <div class="input-container">
                            <input 
                                type="text" 
                                id="apellido_materno" 
                                name="apellido_materno" 
                                class="form-input" 
                                placeholder="Apellido Materno" 
                                autocomplete="additional-name"
                            >
                        </div>
                    </div>
                </div>

                <!-- 3. Campo de Correo Electrónico -->
                <div class="form-group">
                    <div class="input-container">
                        <input 
                            type="email" 
                            id="correo" 
                            name="correo" 
                            class="form-input" 
                            placeholder="Ingresa tu correo" 
                            required 
                            autocomplete="email"
                        >
                    </div>
                </div>

                <!-- 4. Campo de Teléfono -->
                <div class="form-group">
                    <div class="input-container">
                        <input 
                            type="tel" 
                            id="telefono" 
                            name="telefono" 
                            class="form-input" 
                            placeholder="Teléfono celular (10 dígitos)" 
                            maxlength="10" 
                            pattern="[0-9]{10}" 
                            title="Ingresa un número telefónico válido de 10 dígitos" 
                            required 
                            autocomplete="tel"
                        >
                    </div>
                </div>

                <!-- 5. Campo de Contraseña -->
                <div class="form-group">
                    <div class="input-container">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-input input-with-icon" 
                            placeholder="Contraseña" 
                            required 
                            autocomplete="new-password"
                        >
                        <button type="button" id="btn-toggle-password" class="btn-toggle-eye" aria-label="Mostrar u ocultar contraseña">
                            <i class="fa-regular fa-eye" id="eye-icon"></i>
                        </button>
                    </div>
                </div>

                <!-- 5. Campo de Confirmar Contraseña -->
                <div class="form-group">
                    <div class="input-container">
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            class="form-input input-with-icon" 
                            placeholder="Confirmar contraseña" 
                            required 
                            autocomplete="new-password"
                        >
                        <button type="button" id="btn-toggle-confirm" class="btn-toggle-eye" aria-label="Mostrar u ocultar confirmación de contraseña">
                            <i class="fa-regular fa-eye" id="eye-icon-confirm"></i>
                        </button>
                    </div>
                </div>

                <!-- Botón Principal de Envío -->
                <button type="submit" id="btn-register" name="btn_register" class="btn-submit-login">
                    Registrarse
                </button>

                <!-- Enlace inferior para regresar al Login -->
                <p class="login-footer-text">
                    ¿Ya tienes una cuenta? <a href="login.php" id="link-login">Iniciar Sesión</a>
                </p>

            </form>
        </div>

    </div>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../js/session.js"></script>

    <?php if ($registro_exitoso): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'success',
                title: '¡Registrado correctamente!',
                text: 'Bienvenido a la familia de Tacos Andablo 🌮',
                timer: 2500,
                timerProgressBar: true,
                showConfirmButton: false,
                allowOutsideClick: false
            }).then(() => {
                window.location.href = 'login.php';
            });
        });
    </script>
    <?php elseif (!empty($mensaje_error)): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'error',
                title: 'Error en el registro',
                text: <?= json_encode($mensaje_error) ?>,
                confirmButtonColor: '#C8281E',
                confirmButtonText: 'Revisar'
            });
        });
    </script>
    <?php endif; ?>

</body>
</html>
