<?php
//Sesion Abierta
session_start();

//Conexion 
require_once 'connect.php';

//Variables
$login_exitoso = false;
$mensaje_error = "";
$nombre_usuario = "";

if (isset($_POST['btn_login'])) {

    // Limpiamos los datos recibidos
    $correo   = trim($_POST['correo'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validamos que no vengan vacíos
    if (!empty($correo) && !empty($password)) {

        // 4. CONSULTA PREPARADA CON EL '?' (Ciberseguridad contra Inyección SQL)
        $stmt = $conn->prepare("SELECT id_usuario, nombre, password, foto_perfil FROM usuarios WHERE correo = ?");
        $stmt->bind_param("s", $correo); // "s" = string (texto)
        $stmt->execute();
        $resultado = $stmt->get_result();

        // 5. ¿El correo existe en la base de datos?
        if ($resultado->num_rows > 0) {
            $usuario = $resultado->fetch_assoc();

            // 6. VERIFICAR LA CONTRASEÑA ENCRIPTADA
            if (password_verify($password, $usuario['password'])) {
                
                // 🎉 ¡LOGIN CORRECTO!
                // Guardamos los datos en la memoria de la sesión
                $_SESSION['id_usuario']  = $usuario['id_usuario'];
                $_SESSION['nombre']      = $usuario['nombre'];
                $_SESSION['foto_perfil'] = $usuario['foto_perfil'] ?? null;

                $nombre_usuario = $usuario['nombre'];
                $login_exitoso  = true;

            } else {
                // Contraseña incorrecta
                $mensaje_error = "La contraseña ingresada es incorrecta.";
            }

        } else {
            // El correo no está registrado
            $mensaje_error = "No existe ninguna cuenta registrada con este correo.";
        }

        // Cerramos la consulta preparada
        $stmt->close();

    } else {
        $mensaje_error = "Por favor llena todos los campos.";
    }

    if($login_exitoso){
    echo "
     <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'success',
                title: '¡Bienvenido, $nombre_usuario!',
                text: 'Accediendo a Tacos Andablo 🌮',
                timer: 2000,
                timerProgressBar: true,
                showConfirmButton: false,
                allowOutsideClick: false
            }).then(() => {
                // Redirige al menú principal:
                window.location.href = '../html/index.php';
            });
            });
        </script>
        
    ";
}


    
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión · Tacos Andablo</title>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Bowlby+One&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">

    <!-- FontAwesome para el ojito de la contraseña -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Estilos específicos del Login -->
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
                <h1 class="login-banner-title">¡Bienvenido de nuevo!</h1>
                <p class="login-banner-text">Inicia sesión para acceder a tu cuenta y gestionar tus pedidos.</p>
            </div>
        </div>

        <!-- Lado Derecho: Formulario Limpio -->
        <div class="login-form-side">
            <h2 class="login-form-title">Iniciar Sesión</h2>

            <!-- Formulario listo para procesar en PHP -->
            <form id="form-login" method="POST" action="login.php">
                
                <!-- Campo de Correo Electrónico -->
                <div class="form-group">
                    <div class="input-container">
                        <input 
                            type="email" 
                            id="correo" 
                            name="correo" 
                            class="form-input" 
                            placeholder="Ingresa tu correo" 
                            value="<?= htmlspecialchars($_POST['correo'] ?? '') ?>"
                            required 
                            autocomplete="email"
                        >
                    </div>
                </div>

                <!-- Campo de Contraseña con botón de ojito -->
                <div class="form-group">
                    <div class="input-container">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-input input-with-icon" 
                            placeholder="Contraseña" 
                            required 
                            autocomplete="current-password"
                        >
                        <button type="button" id="btn-toggle-password" class="btn-toggle-eye" aria-label="Mostrar u ocultar contraseña">
                            <i class="fa-regular fa-eye" id="eye-icon"></i>
                        </button>
                    </div>
                </div>

                <!-- Botón Principal de Envío -->
                <button type="submit" id="btn-login" name="btn_login" class="btn-submit-login">
                    Iniciar Sesión
                </button>

                <!-- Enlace inferior -->
                <p class="login-footer-text">
                    ¿Eres nuevo aquí? <a href="register.php" id="link-register">Crear una cuenta</a>
                </p>

                 <p class="login-footer-text">
                    <a href="../html/index.php" id="link-register">Continuar como visitante</a>
                </p>

            </form>
        </div>

    </div>

    <!-- Script opcional y súper básico de 6 líneas para alternar el ojito de la contraseña -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../js/session.js"></script>

    <?php if (!empty($mensaje_error)): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'error',
                title: 'No se pudo iniciar sesión',
                text: <?= json_encode($mensaje_error) ?>,
                confirmButtonColor: '#C8281E',
                confirmButtonText: 'Intentar de nuevo'
            });
        });
    </script>
    <?php endif; ?>
</body>
</html>
