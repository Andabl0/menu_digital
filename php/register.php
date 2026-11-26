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
                
                <!-- 1. Campo de Nombre Completo -->
                <div class="form-group">
                    <div class="input-container">
                        <input 
                            type="text" 
                            id="name" 
                            name="name" 
                            class="form-input" 
                            placeholder="Nombre completo" 
                            required 
                            autocomplete="name"
                        >
                    </div>
                </div>

                <!-- 2. Campo de Correo Electrónico -->
                <div class="form-group">
                    <div class="input-container">
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            class="form-input" 
                            placeholder="Ingresa tu correo" 
                            required 
                            autocomplete="email"
                        >
                    </div>
                </div>

                <!-- 3. Campo de Contraseña -->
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

                <!-- 4. Campo de Confirmar Contraseña -->
                <div class="form-group">
                    <div class="input-container">
                        <input 
                            type="password" 
                            id="confirm-password" 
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

    <!-- Script básico para alternar los ojitos de ambas contraseñas -->
    <script>
        function configurarOjito(btnId, inputId, iconId) {
            const btn = document.querySelector(btnId);
            const input = document.querySelector(inputId);
            const icon = document.querySelector(iconId);

            if (btn && input && icon) {
                btn.addEventListener('click', () => {
                    const esPassword = input.getAttribute('type') === 'password';
                    input.setAttribute('type', esPassword ? 'text' : 'password');
                    icon.classList.toggle('fa-eye');
                    icon.classList.toggle('fa-eye-slash');
                });
            }
        }

        // Activamos los ojitos para ambos campos
        configurarOjito('#btn-toggle-password', '#password', '#eye-icon');
        configurarOjito('#btn-toggle-confirm', '#confirm-password', '#eye-icon-confirm');
    </script>
</body>
</html>
